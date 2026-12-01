<?php
/**
 * Chat de table (polling toutes les 10 s, voir public/js/chat.js).
 * @var array $table
 * @var array $messages
 * @var bool  $open
 * @var int   $userId
 * @var array $reasons
 */
use App\Core\View;

$lastId = $messages !== [] ? (int) end($messages)['id'] : 0;
?>
<div class="container page page--narrow">
    <a class="back-link" href="/tables/<?= (int) $table['id'] ?>">← <?= e($table['restaurant_name']) ?></a>
    <header class="page-head">
        <div>
            <h1 class="page-title">Chat de la table</h1>
            <p class="muted"><?= e(format_table_date($table['starts_at'])) ?> · <?= e($table['restaurant_name']) ?></p>
        </div>
    </header>
    <p class="muted chat-rules">Réservé à l'hôte et aux convives acceptés. Le chat ferme 24 h après la table. Ne partage pas ton adresse.</p>

    <div class="chat-box">
        <div class="jt-chat" id="chat" role="log" aria-live="polite" aria-label="Messages de la table"
             data-table-id="<?= (int) $table['id'] ?>" data-last-id="<?= $lastId ?>">
            <?php if ($messages === []): ?>
                <p class="muted chat-empty">Aucun message pour l'instant. Lance la conversation !</p>
            <?php endif; ?>
            <?php foreach ($messages as $i => $m): $me = (int) $m['sender_id'] === $userId; ?>
                <div class="jt-msg<?= $me ? ' jt-msg--me' : '' ?>" style="--i:<?= min($i, 5) ?>" data-id="<?= (int) $m['id'] ?>">
                    <span class="jt-msg__who"><?= $me ? 'Toi' : e($m['first_name']) ?><?= $m['is_host'] ? ' · hôte' : '' ?></span>
                    <div class="jt-msg__body"><?= nl2br(e($m['content'])) ?></div>
                    <span class="jt-msg__time"><?= e(format_time($m['created_at'])) ?>
                        <?php if (!$me): ?> · <button type="button" class="link-button" data-report-type="message_id" data-report-id="<?= (int) $m['id'] ?>">Signaler</button><?php endif; ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if ($open): ?>
        <form class="chat-form" id="chat-form">
            <label class="sr-only" for="chat-input">Ton message</label>
            <textarea class="jt-input jt-textarea" id="chat-input" name="content" rows="2" maxlength="1000" required placeholder="Écris à la table…"></textarea>
            <button class="jt-btn" type="submit">Envoyer</button>
        </form>
        <p class="form-error" id="chat-error" role="alert" hidden></p>
    <?php else: ?>
        <p class="notice">Ce chat est fermé.</p>
    <?php endif; ?>
</div>

<?= View::partial('partials/report_dialog', ['reasons' => $reasons]) ?>
