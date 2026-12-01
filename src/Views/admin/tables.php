<?php
/** @var array $items */
use App\Core\View;
?>
<div class="container page">
    <h1 class="page-title">Tables</h1>
    <?= View::partial('admin/_nav', ['section' => 'tables']) ?>
    <nav class="jt-row filter-links" aria-label="Filtrer par statut">
        <?php foreach (['' => 'Toutes', 'open' => 'Ouvertes', 'full' => 'Complètes', 'completed' => 'Tenues', 'cancelled' => 'Annulées', 'closed' => 'Terminées'] as $k => $l): ?>
            <a class="jt-btn jt-btn--ghost jt-btn--sm" href="/admin/tables<?= $k ? '?status=' . $k : '' ?>"><?= $l ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="table-scroll">
        <table class="data-table">
            <thead><tr><th>Restaurant</th><th>Date</th><th>Hôte</th><th>Intention</th><th>Places</th><th>Statut</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($items as $t): ?>
                <tr>
                    <td><a href="/tables/<?= (int) $t['id'] ?>"><?= e($t['restaurant_name']) ?></a></td>
                    <td><?= e(format_table_date($t['starts_at'])) ?></td>
                    <td><a href="/admin/users/<?= (int) $t['host_id'] ?>"><?= e($t['host_first_name']) ?></a></td>
                    <td><?= e(intention_label($t['intention'])) ?></td>
                    <td><?= (int) $t['accepted_count'] ?> / <?= (int) $t['open_seats'] ?></td>
                    <td><?= table_status_badge($t['status']) ?></td>
                    <td>
                        <?php if (in_array($t['status'], ['open', 'full'], true)): ?>
                            <button class="jt-btn jt-btn--danger jt-btn--sm" type="button" data-api-action="/api/admin/tables/<?= (int) $t['id'] ?>/cancel"
                                    data-confirm="Annuler cette table ? Les participants seront prévenus.">Annuler</button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
