<?php
/** @var string $section */
$links = [
    'dashboard' => ['/admin', 'Tableau de bord'],
    'identity' => ['/admin/identity', 'Identités'],
    'users' => ['/admin/users', 'Utilisateurs'],
    'tables' => ['/admin/tables', 'Tables'],
    'restaurants' => ['/admin/restaurants', 'Restaurants'],
    'reports' => ['/admin/reports', 'Signalements'],
    'logs' => ['/admin/logs', 'Journal'],
];
?>
<nav class="admin-nav" aria-label="Administration">
    <?php foreach ($links as $key => [$href, $label]): ?>
        <a href="<?= $href ?>"<?= ($section ?? '') === $key ? ' aria-current="page"' : '' ?>><?= $label ?></a>
    <?php endforeach; ?>
</nav>
