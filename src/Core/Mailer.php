<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Envoi d'e-mails : pilote 'log' (développement) ou 'smtp' (production, SSL ou STARTTLS).
 * Client SMTP minimal sans dépendance, identifiants lus dans config/config.php uniquement.
 */
final class Mailer
{
    public static function send(string $to, string $subject, string $html, string $text): bool
    {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $subject = str_replace(["\r", "\n"], ' ', $subject);

        if (Config::get('mail.driver', 'log') !== 'smtp') {
            $entry = sprintf("[%s] À : %s\nSujet : %s\n\n%s\n%s\n", date('c'), $to, $subject, $text, str_repeat('-', 60));
            file_put_contents(BASE_PATH . '/storage/logs/mail.log', $entry, FILE_APPEND | LOCK_EX);
            return true;
        }

        try {
            self::smtp($to, $subject, $html, $text);
            return true;
        } catch (\RuntimeException $e) {
            error_log('SMTP : ' . $e->getMessage());
            return false;
        }
    }

    private static function smtp(string $to, string $subject, string $html, string $text): void
    {
        $c = Config::get('mail');
        $encryption = (string) ($c['encryption'] ?? '');
        $remote = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . $c['host'] . ':' . (int) $c['port'];

        $fp = @stream_socket_client($remote, $errno, $errstr, 15);
        if ($fp === false) {
            throw new \RuntimeException("connexion impossible ($errstr)");
        }
        stream_set_timeout($fp, 15);

        try {
            $domain = parse_url((string) Config::get('app.url'), PHP_URL_HOST) ?: 'localhost';
            self::expect($fp, [220]);
            self::command($fp, "EHLO $domain", [250]);
            if ($encryption === 'tls') {
                self::command($fp, 'STARTTLS', [220]);
                if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new \RuntimeException('STARTTLS a échoué');
                }
                self::command($fp, "EHLO $domain", [250]);
            }
            if (($c['user'] ?? '') !== '') {
                self::command($fp, 'AUTH LOGIN', [334]);
                self::command($fp, base64_encode((string) $c['user']), [334]);
                self::command($fp, base64_encode((string) $c['pass']), [235]);
            }
            self::command($fp, 'MAIL FROM:<' . $c['from'] . '>', [250]);
            self::command($fp, 'RCPT TO:<' . $to . '>', [250, 251]);
            self::command($fp, 'DATA', [354]);
            fwrite($fp, self::message($to, $subject, $html, $text, $c) . "\r\n.\r\n");
            self::expect($fp, [250]);
            self::command($fp, 'QUIT', [221]);
        } finally {
            fclose($fp);
        }
    }

    private static function message(string $to, string $subject, string $html, string $text, array $c): string
    {
        $boundary = 'jt_' . bin2hex(random_bytes(12));
        $encode = static fn (string $s): string => '=?UTF-8?B?' . base64_encode($s) . '?=';
        $headers = [
            'Date: ' . date('r'),
            'From: ' . $encode((string) $c['from_name']) . ' <' . $c['from'] . '>',
            'To: <' . $to . '>',
            'Subject: ' . $encode($subject),
            'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . substr((string) strrchr((string) $c['from'], '@'), 1) . '>',
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        ];
        $part = static fn (string $type, string $body): string => "--$boundary\r\n"
            . "Content-Type: $type; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . rtrim(chunk_split(base64_encode($body))) . "\r\n";

        return implode("\r\n", $headers) . "\r\n\r\n"
            . $part('text/plain', $text) . $part('text/html', $html) . "--$boundary--";
    }

    /** @param resource $fp */
    private static function command($fp, string $command, array $codes): string
    {
        fwrite($fp, $command . "\r\n");
        return self::expect($fp, $codes);
    }

    /** @param resource $fp */
    private static function expect($fp, array $codes): string
    {
        $response = '';
        while (($line = fgets($fp, 515)) !== false) {
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        if (!in_array((int) substr($response, 0, 3), $codes, true)) {
            throw new \RuntimeException(trim($response) ?: 'réponse vide');
        }
        return $response;
    }
}
