<?php
/**
 * @var array $filters
 * @var array $result
 * @var array $cities
 * @var array $languages
 * @var array $user
 */
use App\Core\View;

$verified = $user['identity_status'] === 'verified' && $user['email_verified_at'] !== null;
?>
<div class="container page">
    <header class="page-head">
        <div>
            <h1 class="page-title">Les tables de la semaine</h1>
            <p class="muted">Une table, des places ouvertes, des gens à rencontrer.</p>
        </div>
        <?php if ($verified): ?>
            <a class="jt-btn" href="/tables/nouvelle">Publier ma table</a>
        <?php endif; ?>
    </header>

    <form class="filters" method="get" action="/tables" role="search" aria-label="Filtrer les tables">
        <div class="jt-field">
            <label class="jt-field__label" for="f-city">Ville</label>
            <select class="jt-input" id="f-city" name="city">
                <option value="">Toutes</option>
                <?php foreach ($cities as $city): ?>
                    <option value="<?= e($city) ?>"<?= selected($filters['city'] === $city) ?>><?= e($city) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="jt-field">
            <label class="jt-field__label" for="f-date">Date</label>
            <input class="jt-input" type="date" id="f-date" name="date" value="<?= e($filters['date']) ?>" min="<?= now()->format('Y-m-d') ?>">
        </div>
        <div class="jt-field">
            <label class="jt-field__label" for="f-intention">Intention</label>
            <select class="jt-input" id="f-intention" name="intention">
                <option value="">Toutes</option>
                <option value="eat"<?= selected($filters['intention'] === 'eat') ?>>Juste manger</option>
                <option value="language_exchange"<?= selected($filters['intention'] === 'language_exchange') ?>>Échange de langues</option>
            </select>
        </div>
        <div class="jt-field">
            <label class="jt-field__label" for="f-language">Langue</label>
            <select class="jt-input" id="f-language" name="language">
                <option value="">Toutes</option>
                <?php foreach ($languages as $lang): ?>
                    <option value="<?= e($lang['code']) ?>"<?= selected($filters['language'] === $lang['code']) ?>><?= e($lang['label']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filters__actions">
            <button class="jt-btn jt-btn--secondary" type="submit">Filtrer</button>
            <?php if (array_filter($filters)): ?><a class="jt-btn jt-btn--ghost" href="/tables">Effacer</a><?php endif; ?>
        </div>
    </form>

    <p class="muted result-count" aria-live="polite"><?= e(plural($result['total'], 'table trouvée', 'tables trouvées')) ?></p>

    <?php if ($result['items'] === []): ?>
        <div class="empty">
            <h2>Aucune table pour l'instant</h2>
            <p>Change de filtre, ou lance la première : réserve un restaurant et garde quelques places ouvertes.</p>
            <?php if ($verified): ?><a class="jt-btn" href="/tables/nouvelle">Publier ma table</a><?php endif; ?>
        </div>
    <?php else: ?>
        <div class="card-grid">
            <?php foreach ($result['items'] as $i => $table): ?>
                <?= View::partial('tables/_card', ['table' => $table, 'i' => $i]) ?>
            <?php endforeach; ?>
        </div>
        <?= View::partial('partials/pagination', ['page' => $result['page'], 'pages' => $result['pages'], 'query' => $filters]) ?>
    <?php endif; ?>
</div>
