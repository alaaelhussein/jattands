<?php
/**
 * @var array $items
 * @var int   $page
 * @var int   $pages
 */
use App\Core\View;
?>
<div class="container page">
    <h1 class="page-title">Journal d'audit</h1>
    <?= View::partial('admin/_nav', ['section' => 'logs']) ?>
    <div class="table-scroll">
        <table class="data-table">
            <thead><tr><th>Date</th><th>Admin</th><th>Action</th><th>Cible</th><th>Détails</th><th>IP</th></tr></thead>
            <tbody>
            <?php foreach ($items as $l): ?>
                <tr>
                    <td><?= e(format_day($l['created_at']) . ' ' . substr($l['created_at'], 11, 5)) ?></td>
                    <td><?= e($l['admin_name'] ?? '—') ?></td>
                    <td><?= e($l['action']) ?></td>
                    <td><?= e($l['target_type'] . ($l['target_id'] ? ' #' . $l['target_id'] : '')) ?></td>
                    <td><?= e(excerpt((string) $l['details'], 80)) ?></td>
                    <td><?= e($l['ip_address']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($items === []): ?><tr><td colspan="6" class="muted">Aucune action enregistrée.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= View::partial('partials/pagination', ['page' => $page, 'pages' => $pages, 'query' => []]) ?>
</div>
