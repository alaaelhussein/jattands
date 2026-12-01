<?php
/**
 * @var array $hosted
 * @var array $applications
 * @var array $user
 */
$upcoming = static fn (array $t): bool => new DateTimeImmutable($t['starts_at']) > now();
?>
<div class="container page">
    <header class="page-head">
        <h1 class="page-title">Mes tables</h1>
        <?php if ($user['identity_status'] === 'verified'): ?><a class="jt-btn" href="/tables/nouvelle">Publier ma table</a><?php endif; ?>
    </header>

    <section class="block" aria-labelledby="hosted-title">
        <h2 class="block__title" id="hosted-title">Les tables que j'organise</h2>
        <?php if ($hosted === []): ?>
            <p class="muted">Tu n'as encore publié aucune table.</p>
        <?php else: ?>
            <ul class="list">
                <?php foreach ($hosted as $t): ?>
                    <li class="list__item">
                        <div>
                            <a class="list__title" href="/tables/<?= (int) $t['id'] ?>"><?= e($t['restaurant_name']) ?></a>
                            <div class="jt-meta"><span><?= icon('calendar') ?> <?= e(format_table_date($t['starts_at'])) ?></span>
                                <span><?= e(plural((int) $t['accepted_count'], 'convive accepté', 'convives acceptés')) ?> sur <?= (int) $t['open_seats'] ?></span></div>
                        </div>
                        <div class="jt-row">
                            <?= intention_badge($t['intention']) ?>
                            <?= table_status_badge($t['status']) ?>
                            <?php if (!$upcoming($t) && in_array($t['status'], ['open', 'full', 'closed'], true)): ?>
                                <a class="jt-btn jt-btn--sm" href="/tables/<?= (int) $t['id'] ?>">Confirmer la tenue</a>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="block" aria-labelledby="apps-title">
        <h2 class="block__title" id="apps-title">Mes candidatures</h2>
        <?php if ($applications === []): ?>
            <p class="muted">Aucune candidature pour l'instant. <a href="/tables">Parcours les tables</a>.</p>
        <?php else: ?>
            <ul class="list">
                <?php foreach ($applications as $a): ?>
                    <li class="list__item">
                        <div>
                            <a class="list__title" href="/tables/<?= (int) $a['table_id'] ?>"><?= e($a['restaurant_name']) ?></a>
                            <div class="jt-meta"><span><?= icon('calendar') ?> <?= e(format_table_date($a['starts_at'])) ?></span><span>Hôte : <?= e($a['host_first_name']) ?></span></div>
                        </div>
                        <div class="jt-row">
                            <?php if ($a['table_status'] === 'cancelled'): ?>
                                <span class="jt-badge jt-badge--error">Table annulée</span>
                            <?php else: ?>
                                <span class="jt-badge <?= $a['status'] === 'accepted' ? 'jt-badge--verified' : ($a['status'] === 'pending' ? 'jt-badge--pending' : 'jt-badge--full') ?>"><?= e(application_status_label($a['status'])) ?></span>
                            <?php endif; ?>
                            <?php if ($a['status'] === 'accepted' && $a['table_status'] !== 'cancelled'): ?>
                                <a class="jt-btn jt-btn--secondary jt-btn--sm" href="/tables/<?= (int) $a['table_id'] ?>/chat">Chat</a>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
