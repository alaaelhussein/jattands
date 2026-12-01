<?php
/** @var array $items */
use App\Core\View;
?>
<div class="container page">
    <h1 class="page-title">Vérifications d'identité</h1>
    <?= View::partial('admin/_nav', ['section' => 'identity']) ?>
    <p class="muted">Compare la pièce et le selfie, vérifie l'âge (18 ans ou plus) et la cohérence avec le prénom et la date de naissance déclarés. Les fichiers sont supprimés dès ta décision.</p>

    <?php if ($items === []): ?>
        <p class="empty">Aucune demande en attente.</p>
    <?php endif; ?>

    <div class="jt-stack">
        <?php foreach ($items as $v): ?>
            <article class="block idv" data-id="<?= (int) $v['id'] ?>">
                <div class="block__head">
                    <div>
                        <h2 class="block__title"><?= e($v['first_name']) ?>, <?= age_from($v['birth_date']) ?> ans</h2>
                        <p class="muted">Né·e le <?= e(format_day($v['birth_date'])) ?> · <?= e($v['email']) ?> · envoyé <?= e(format_time($v['created_at'])) ?></p>
                    </div>
                    <a class="jt-btn jt-btn--ghost jt-btn--sm" href="/admin/users/<?= (int) $v['user_id'] ?>">Fiche</a>
                </div>
                <div class="idv__images">
                    <figure><img src="/admin/identity/<?= (int) $v['id'] ?>/document" alt="Pièce d'identité de <?= e($v['first_name']) ?>" loading="lazy"><figcaption>Pièce d'identité</figcaption></figure>
                    <figure><img src="/admin/identity/<?= (int) $v['id'] ?>/selfie" alt="Selfie de <?= e($v['first_name']) ?>" loading="lazy"><figcaption>Selfie</figcaption></figure>
                </div>
                <div class="jt-row">
                    <button class="jt-btn" type="button" data-api-action="/api/admin/identity/<?= (int) $v['id'] ?>/approve"
                            data-confirm="Valider l'identité de <?= e($v['first_name']) ?> ?">Approuver</button>
                    <form class="jt-row idv__reject" data-api="/api/admin/identity/<?= (int) $v['id'] ?>/reject" data-method="POST">
                        <div class="jt-field">
                            <label class="sr-only" for="reason-<?= (int) $v['id'] ?>">Motif du refus</label>
                            <input class="jt-input" id="reason-<?= (int) $v['id'] ?>" name="reason" maxlength="255" placeholder="Motif du refus (envoyé au membre)" required>
                            <span class="jt-field__error" role="alert"></span>
                        </div>
                        <button class="jt-btn jt-btn--secondary" type="submit">Refuser</button>
                    </form>
                </div>
                <p class="form-error" role="alert" hidden></p>
            </article>
        <?php endforeach; ?>
    </div>
</div>
