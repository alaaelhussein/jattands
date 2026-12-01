<?php
/**
 * Composant SafetyNote : à afficher avant chaque candidature.
 * @var array  $safety lignes (4 au plus)
 * @var string $noteTitle
 */
$noteId = 'sn-' . bin2hex(random_bytes(3));
?>
<aside class="jt-note" aria-labelledby="<?= $noteId ?>">
    <?= icon('shield', 'jt-note__icon') ?>
    <div>
        <h3 class="jt-note__title" id="<?= $noteId ?>"><?= e($noteTitle ?? 'Avant de demander une place') ?></h3>
        <ul>
            <?php foreach ($safety as $i => $line): ?>
                <li style="--i:<?= $i ?>"><?= check_icon($i) ?> <?= e($line) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
</aside>
