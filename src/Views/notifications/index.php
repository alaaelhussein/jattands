<?php
/** @var array $items */
use App\Services\NotificationService;
?>
<div class="container page page--narrow">
    <h1 class="page-title">Notifications</h1>
    <?php if ($items === []): ?>
        <p class="muted">Rien de neuf pour l'instant.</p>
    <?php else: ?>
        <ul class="list">
            <?php foreach ($items as $i => $n): $d = NotificationService::describe($n['type'], json_decode($n['payload'], true) ?: []); ?>
                <li class="list__item notif<?= $n['read_at'] === null ? ' notif--unread' : '' ?> jt-reveal" style="--i:<?= min($i, 5) ?>">
                    <div>
                        <p class="list__title"><?= e($d['title']) ?><?php if ($n['read_at'] === null): ?> <span class="jt-badge jt-badge--pending">Nouveau</span><?php endif; ?></p>
                        <p><?= e($d['body']) ?></p>
                        <p class="muted"><?= e(format_time($n['created_at'])) ?></p>
                    </div>
                    <?php if ($d['link']): ?><a class="jt-btn jt-btn--secondary jt-btn--sm" href="<?= e($d['link']) ?>">Voir</a><?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
