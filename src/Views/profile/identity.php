<?php
/**
 * @var array      $user
 * @var array|null $latest
 */
$status = $user['identity_status'];
?>
<div class="container page page--narrow">
    <a class="back-link" href="/profil">← Mon profil</a>
    <h1 class="page-title">Vérifier mon identité</h1>
    <p class="muted">La confiance entre inconnus est au cœur de jttends : chaque membre qui publie une table ou demande une place a une identité vérifiée.</p>

    <?php if ($status === 'verified'): ?>
        <div class="block"><p><?= verified_badge() ?></p><p>Ton identité est vérifiée depuis le <?= e(format_day((string) $user['identity_verified_at'])) ?>. Tes documents ont été supprimés.</p>
            <a class="jt-btn" href="/tables">Voir les tables</a></div>
    <?php elseif ($status === 'pending'): ?>
        <div class="block"><p><span class="jt-badge jt-badge--pending">En cours de relecture</span></p>
            <p>Ta demande a bien été reçue. Un membre de l'équipe la relit à la main, en général sous 48 h. Tu recevras un e-mail.</p></div>
    <?php elseif ($user['email_verified_at'] === null): ?>
        <div class="block"><p class="notice">Confirme d'abord ton adresse e-mail avec le lien reçu à l'inscription.</p>
            <button type="button" class="jt-btn jt-btn--secondary" data-api-action="/api/auth/resend">Renvoyer le lien</button></div>
    <?php else: ?>
        <?php if ($status === 'rejected' && $latest && $latest['rejection_reason']): ?>
            <p class="notice">Ta précédente demande n'a pas pu être validée : <?= e($latest['rejection_reason']) ?>. Tu peux en envoyer une nouvelle.</p>
        <?php endif; ?>

        <aside class="jt-note">
            <?= icon('shield', 'jt-note__icon') ?>
            <div>
                <h2 class="jt-note__title">Ce que nous faisons de tes documents</h2>
                <ul>
                    <li style="--i:0"><?= check_icon(0) ?> Ils servent uniquement à confirmer ton âge et ton identité.</li>
                    <li style="--i:1"><?= check_icon(1) ?> Ils sont stockés hors ligne publique, visibles seulement par l'équipe de modération.</li>
                    <li style="--i:2"><?= check_icon(2) ?> Ils sont supprimés dès la décision, et au plus tard 7 jours après l'envoi.</li>
                    <li style="--i:3"><?= check_icon(3) ?> Nous ne gardons que le résultat (vérifié ou non) et sa date.</li>
                </ul>
            </div>
        </aside>

        <form class="form-card jt-stack" data-upload="/api/me/identity" novalidate>
            <div class="jt-field">
                <label class="jt-field__label" for="document">Photo de ta pièce d'identité</label>
                <input class="jt-input jt-file" id="document" name="document" type="file" accept="image/jpeg,image/png,image/webp" required>
                <span class="jt-field__help">Carte d'identité, passeport ou titre de séjour, recto. Tu peux masquer le numéro du document : nous n'en avons pas besoin.</span>
                <span class="jt-field__error" role="alert"></span>
            </div>
            <div class="jt-field">
                <label class="jt-field__label" for="selfie">Un selfie</label>
                <input class="jt-input jt-file" id="selfie" name="selfie" type="file" accept="image/jpeg,image/png,image/webp" capture="user" required>
                <span class="jt-field__help">Ton visage bien éclairé, pour comparer avec la pièce.</span>
                <span class="jt-field__error" role="alert"></span>
            </div>
            <p class="form-error" role="alert" hidden></p>
            <div><button class="jt-btn" type="submit">Envoyer pour vérification</button></div>
        </form>
    <?php endif; ?>
</div>
