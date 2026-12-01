<?php
/** @var array $items */
use App\Core\View;
?>
<div class="container page">
    <h1 class="page-title">Restaurants</h1>
    <?= View::partial('admin/_nav', ['section' => 'restaurants']) ?>

    <section class="block">
        <h2 class="block__title">Ajouter un restaurant</h2>
        <form class="form-grid form-grid--4" data-api="/api/admin/restaurants" data-method="POST">
            <div class="jt-field"><label class="jt-field__label" for="name">Nom</label><input class="jt-input" id="name" name="name" required maxlength="120"><span class="jt-field__error" role="alert"></span></div>
            <div class="jt-field"><label class="jt-field__label" for="address">Adresse</label><input class="jt-input" id="address" name="address" required maxlength="190"><span class="jt-field__error" role="alert"></span></div>
            <div class="jt-field"><label class="jt-field__label" for="postal_code">Code postal</label><input class="jt-input" id="postal_code" name="postal_code" required maxlength="5" inputmode="numeric"><span class="jt-field__error" role="alert"></span></div>
            <div class="jt-field"><label class="jt-field__label" for="city">Ville</label><input class="jt-input" id="city" name="city" value="Mulhouse" maxlength="80"></div>
            <p class="form-error" role="alert" hidden></p>
            <div><button class="jt-btn" type="submit">Ajouter</button></div>
        </form>
    </section>

    <div class="table-scroll">
        <table class="data-table">
            <thead><tr><th>Restaurant</th><th>Adresse</th><th>Proposé par</th><th>Tables</th><th>Statut</th><th>Partenaire</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($items as $r): $id = (int) $r['id']; ?>
                <tr>
                    <td><?= e($r['name']) ?></td>
                    <td><?= e($r['address'] . ', ' . $r['postal_code'] . ' ' . $r['city']) ?></td>
                    <td><?= e($r['creator_name'] ?? '—') ?></td>
                    <td><?= (int) $r['tables_count'] ?></td>
                    <td><span class="jt-badge <?= $r['status'] === 'approved' ? 'jt-badge--open' : ($r['status'] === 'pending' ? 'jt-badge--pending' : 'jt-badge--full') ?>"><?= e(['pending' => 'À valider', 'approved' => 'Validé', 'hidden' => 'Masqué'][$r['status']]) ?></span></td>
                    <td><?= $r['is_partner'] ? 'Oui' . ($r['partner_offer'] ? ' — ' . e($r['partner_offer']) : '') : 'Non' ?></td>
                    <td class="jt-row">
                        <?php if ($r['status'] !== 'approved'): ?>
                            <button class="jt-btn jt-btn--sm" type="button" data-api-action="/api/admin/restaurants/<?= $id ?>" data-body='{"status":"approved"}'>Valider</button>
                        <?php endif; ?>
                        <?php if ($r['status'] !== 'hidden'): ?>
                            <button class="jt-btn jt-btn--secondary jt-btn--sm" type="button" data-api-action="/api/admin/restaurants/<?= $id ?>" data-body='{"status":"hidden"}'>Masquer</button>
                        <?php endif; ?>
                        <?php if ($r['is_partner']): ?>
                            <button class="jt-btn jt-btn--ghost jt-btn--sm" type="button" data-api-action="/api/admin/restaurants/<?= $id ?>" data-body='{"is_partner":false}'>Retirer partenaire</button>
                        <?php else: ?>
                            <button class="jt-btn jt-btn--ghost jt-btn--sm" type="button" data-api-action="/api/admin/restaurants/<?= $id ?>" data-body='{"is_partner":true}'
                                    data-prompt="Geste proposé par le restaurant (facultatif)" data-prompt-field="partner_offer">Marquer partenaire</button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
