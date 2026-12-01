<?php
/**
 * Composant TableCard. Ordre fixe : intention + statut, restaurant, date et ville, hôte, petit mot, places et action.
 * Ni âge exact ni origine sur la carte publique.
 *
 * @var array $table ligne de SharedTable::find/search
 * @var int   $i     position dans la vague (cascade de 60 ms, 6 cartes au plus)
 */
$accepted = (int) $table['accepted_count'];
$left = max(0, (int) $table['open_seats'] - $accepted);
$host = ['id' => $table['host_id'], 'first_name' => $table['host_first_name'], 'photo_path' => $table['host_photo_path']];
$isFull = $table['status'] === 'full' || $left === 0;
$isMine = (int) $table['host_id'] === \App\Core\Auth::id();
$href = '/tables/' . (int) $table['id'];
?>
<article class="jt-card" style="--i:<?= (int) ($i % 6) ?>">
    <div class="jt-card__head">
        <?= intention_badge($table['intention']) ?>
        <?= table_status_badge($table['status']) ?>
    </div>
    <div>
        <h3 class="jt-card__title"><a class="card-link" href="<?= $href ?>"><?= e($table['restaurant_name']) ?></a></h3>
        <div class="jt-meta">
            <span><?= icon('calendar') ?> <?= e(format_table_date($table['starts_at'])) ?></span>
            <span><?= icon('pin') ?> <?= e($table['restaurant_city']) ?></span>
        </div>
    </div>
    <div class="jt-host">
        <?= avatar($host) ?>
        <div class="jt-host__name">
            <?= e($table['host_first_name']) ?>
            <?php if ($table['host_identity_status'] === 'verified'): ?><?= verified_badge() ?><?php endif; ?>
            <?= host_badge((int) $table['host_hosted_count']) ?>
        </div>
    </div>
    <?php if ($table['description'] !== ''): ?>
        <p class="jt-quote">« <?= e(excerpt($table['description'])) ?> »</p>
    <?php endif; ?>
    <div class="jt-card__foot">
        <?= seat_meter((int) $table['total_seats'], (int) $table['open_seats'], $accepted) ?>
        <?php if ($isMine): ?>
            <a class="jt-btn jt-btn--sm jt-btn--secondary" href="<?= $href ?>">Gérer ma table</a>
        <?php elseif ($isFull): ?>
            <button class="jt-btn jt-btn--sm" type="button" disabled>Table complète</button>
        <?php else: ?>
            <a class="jt-btn jt-btn--sm" href="<?= $href ?>#demander">Demander une place</a>
        <?php endif; ?>
    </div>
</article>
