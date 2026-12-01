<?php
/** @var array $stats */
use App\Core\View;

$tile = static fn (string $label, $value, string $hint = ''): string =>
    '<div class="stat"><dt>' . e($label) . '</dt><dd>' . e((string) $value) . '</dd>' . ($hint !== '' ? '<p class="stat__hint">' . e($hint) . '</p>' : '') . '</div>';
?>
<div class="container page">
    <h1 class="page-title">Administration</h1>
    <?= View::partial('admin/_nav', ['section' => 'dashboard']) ?>

    <?php if ($stats['moderation']['pending_identity'] > 0 || $stats['moderation']['open_reports'] > 0): ?>
        <div class="jt-row todo">
            <?php if ($stats['moderation']['pending_identity'] > 0): ?><a class="jt-btn" href="/admin/identity"><?= e(plural($stats['moderation']['pending_identity'], 'identité à vérifier', 'identités à vérifier')) ?></a><?php endif; ?>
            <?php if ($stats['moderation']['open_reports'] > 0): ?><a class="jt-btn jt-btn--secondary" href="/admin/reports"><?= e(plural($stats['moderation']['open_reports'], 'signalement ouvert', 'signalements ouverts')) ?></a><?php endif; ?>
        </div>
    <?php endif; ?>

    <section class="block">
        <h2 class="block__title">Utilisateurs</h2>
        <dl class="stat-grid">
            <?= $tile('Inscrits', $stats['users']['total']) ?>
            <?= $tile('Vérifiés', $stats['users']['verified']) ?>
            <?= $tile('En attente de vérification', $stats['users']['pending']) ?>
            <?= $tile('Suspendus ou bannis', $stats['users']['suspended']) ?>
            <?= $tile('Inscriptions aujourd\'hui', $stats['signups']['today']) ?>
            <?= $tile('Sur 7 jours', $stats['signups']['week']) ?>
            <?= $tile('Sur 30 jours', $stats['signups']['month']) ?>
        </dl>
        <div class="chart-box">
            <canvas id="signups-chart" role="img" aria-label="Inscriptions par jour sur 30 jours"
                    data-series="<?= e(json_encode($stats['signups']['series'])) ?>"></canvas>
        </div>
    </section>

    <section class="block">
        <h2 class="block__title">Tables et candidatures</h2>
        <dl class="stat-grid">
            <?= $tile('Tables ouvertes', $stats['tables']['open']) ?>
            <?= $tile('Complètes', $stats['tables']['full']) ?>
            <?= $tile('Tenues', $stats['tables']['completed']) ?>
            <?= $tile('Annulées', $stats['tables']['cancelled']) ?>
            <?= $tile('Taux de remplissage', $stats['tables']['fill_rate'] . ' %') ?>
            <?= $tile('Candidatures en attente', $stats['applications']['pending']) ?>
            <?= $tile('Acceptées', $stats['applications']['accepted']) ?>
            <?= $tile('Refusées', $stats['applications']['refused']) ?>
            <?= $tile('Taux d\'acceptation', $stats['applications']['acceptance_rate'] . ' %') ?>
            <?= $tile('Annulations tardives', $stats['reliability']['late_cancel_rate'] . ' %', 'des engagements (tables + places acceptées)') ?>
            <?= $tile('Absences', $stats['reliability']['no_show_rate'] . ' %', 'des présences attendues') ?>
        </dl>
    </section>

    <div class="split">
        <section class="block">
            <h2 class="block__title">Tables par restaurant</h2>
            <?php if ($stats['by_restaurant'] === []): ?><p class="muted">Aucune table.</p><?php else: ?>
                <table class="data-table"><thead><tr><th>Restaurant</th><th>Tables</th></tr></thead><tbody>
                <?php foreach ($stats['by_restaurant'] as $row): ?><tr><td><?= e($row['name']) ?></td><td><?= (int) $row['n'] ?></td></tr><?php endforeach; ?>
                </tbody></table>
            <?php endif; ?>
        </section>
        <section class="block">
            <h2 class="block__title">Tables par intention</h2>
            <table class="data-table"><thead><tr><th>Intention</th><th>Tables</th></tr></thead><tbody>
            <?php foreach ($stats['by_intention'] as $row): ?><tr><td><?= e($row['label']) ?></td><td><?= (int) $row['n'] ?></td></tr><?php endforeach; ?>
            </tbody></table>
        </section>
    </div>

    <section class="block">
        <h2 class="block__title">Dernières activités</h2>
        <div class="split">
            <div>
                <h3>Inscriptions</h3>
                <ul class="plain-list">
                    <?php foreach ($stats['latest_users'] as $u): ?>
                        <li><a href="/admin/users/<?= (int) $u['id'] ?>"><?= e($u['first_name']) ?></a> · <?= e($u['identity_status']) ?> · <span class="muted"><?= e(format_time($u['created_at'])) ?></span></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div>
                <h3>Tables publiées</h3>
                <ul class="plain-list">
                    <?php foreach ($stats['latest_tables'] as $t): ?>
                        <li><a href="/tables/<?= (int) $t['id'] ?>"><?= e($t['restaurant_name']) ?></a> · <?= e($t['host_first_name']) ?> · <?= e(format_table_date($t['starts_at'])) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div>
                <h3>Actions admin</h3>
                <ul class="plain-list">
                    <?php foreach ($stats['latest_logs'] as $l): ?>
                        <li><?= e($l['action']) ?> · <?= e($l['admin_name'] ?? '—') ?> · <span class="muted"><?= e(format_time($l['created_at'])) ?></span></li>
                    <?php endforeach; ?>
                    <?php if ($stats['latest_logs'] === []): ?><li class="muted">Aucune action.</li><?php endif; ?>
                </ul>
            </div>
        </div>
    </section>
</div>
