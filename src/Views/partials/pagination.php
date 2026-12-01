<?php
/**
 * @var int   $page
 * @var int   $pages
 * @var array $query paramètres à conserver
 */
if ($pages <= 1) {
    return;
}
$link = static fn (int $p): string => '?' . http_build_query(array_filter($query + ['page' => $p], static fn ($v) => $v !== '' && $v !== null));
?>
<nav class="pagination" aria-label="Pagination">
    <?php if ($page > 1): ?><a class="jt-btn jt-btn--secondary jt-btn--sm" href="<?= e($link($page - 1)) ?>">Page précédente</a><?php endif; ?>
    <span class="muted">Page <?= $page ?> sur <?= $pages ?></span>
    <?php if ($page < $pages): ?><a class="jt-btn jt-btn--secondary jt-btn--sm" href="<?= e($link($page + 1)) ?>">Page suivante</a><?php endif; ?>
</nav>
