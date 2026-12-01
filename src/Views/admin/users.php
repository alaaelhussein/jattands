<?php
/**
 * @var array $items
 * @var array $filters
 * @var int   $total
 * @var int   $page
 * @var int   $pages
 */
use App\Core\View;
?>
<div class="container page">
    <header class="page-head">
        <h1 class="page-title">Utilisateurs</h1>
        <a class="jt-btn jt-btn--secondary" href="/api/admin/users/export">Exporter en CSV</a>
    </header>
    <?= View::partial('admin/_nav', ['section' => 'users']) ?>

    <form class="filters" method="get" action="/admin/users" role="search">
        <div class="jt-field">
            <label class="jt-field__label" for="q">Recherche</label>
            <input class="jt-input" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Prénom ou e-mail">
        </div>
        <div class="jt-field">
            <label class="jt-field__label" for="status">Statut</label>
            <select class="jt-input" id="status" name="status">
                <option value="">Tous</option>
                <?php foreach (['active' => 'Actif', 'suspended' => 'Suspendu', 'banned' => 'Banni'] as $k => $l): ?>
                    <option value="<?= $k ?>"<?= selected($filters['status'] === $k) ?>><?= $l ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="jt-field">
            <label class="jt-field__label" for="identity">Vérification</label>
            <select class="jt-input" id="identity" name="identity">
                <option value="">Toutes</option>
                <?php foreach (['unverified' => 'Non vérifié', 'pending' => 'En attente', 'verified' => 'Vérifié', 'rejected' => 'Refusé'] as $k => $l): ?>
                    <option value="<?= $k ?>"<?= selected($filters['identity'] === $k) ?>><?= $l ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="jt-field">
            <label class="jt-field__label" for="sort">Tri</label>
            <select class="jt-input" id="sort" name="sort">
                <?php foreach (['recent' => 'Plus récents', 'name' => 'Prénom', 'login' => 'Dernière connexion', 'reliability' => 'Moins fiables'] as $k => $l): ?>
                    <option value="<?= $k ?>"<?= selected($filters['sort'] === $k) ?>><?= $l ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filters__actions"><button class="jt-btn jt-btn--secondary" type="submit">Filtrer</button></div>
    </form>

    <p class="muted"><?= e(plural($total, 'utilisateur', 'utilisateurs')) ?></p>
    <div class="table-scroll">
        <table class="data-table">
            <thead><tr><th>Membre</th><th>E-mail</th><th>Statut</th><th>Identité</th><th>Tables</th><th>Fiabilité</th><th>Inscrit</th></tr></thead>
            <tbody>
            <?php foreach ($items as $u): ?>
                <tr>
                    <td><a href="/admin/users/<?= (int) $u['id'] ?>"><?= e($u['first_name']) ?></a><?= $u['role'] === 'admin' ? ' <span class="jt-badge jt-badge--host">admin</span>' : '' ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><?= e($u['status']) ?></td>
                    <td><?= e($u['identity_status']) ?></td>
                    <td><?= (int) $u['hosted_count'] ?></td>
                    <td><?= (int) $u['late_cancel_count'] ?> ann. · <?= (int) $u['no_show_count'] ?> abs.</td>
                    <td><?= e(format_day($u['created_at'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= View::partial('partials/pagination', ['page' => $page, 'pages' => $pages, 'query' => array_diff_key($filters, ['page' => 1])]) ?>
</div>
