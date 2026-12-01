<?php
/**
 * @var array       $user
 * @var array       $languages
 * @var array       $mine
 * @var string|null $badge
 * @var array|null  $nextBadge
 * @var array       $blocked
 */
$spokenLevels = array_column($mine['spoken'], 'level', 'language_code');
$learningCodes = array_column($mine['learning'], 'language_code');
$identityLabel = ['unverified' => 'Non vérifiée', 'pending' => 'En cours de relecture', 'verified' => 'Vérifiée', 'rejected' => 'Refusée, à renvoyer'][$user['identity_status']];
?>
<div class="container page page--narrow">
    <header class="page-head">
        <div>
            <h1 class="page-title">Mon profil</h1>
            <p class="muted"><a href="/membres/<?= (int) $user['id'] ?>">Voir mon profil comme les autres membres</a></p>
        </div>
    </header>

    <section class="block profile-summary">
        <div class="jt-host">
            <span id="avatar-preview"><?= avatar($user, 'lg') ?></span>
            <div>
                <div class="jt-host__name"><?= e($user['first_name']) ?>, <?= age_from($user['birth_date']) ?> ans
                    <?php if ($user['identity_status'] === 'verified'): ?><?= verified_badge() ?><?php endif; ?>
                    <?= host_badge((int) $user['hosted_count']) ?>
                </div>
                <p class="muted">Identité : <?= e($identityLabel) ?>
                    <?php if (in_array($user['identity_status'], ['unverified', 'rejected'], true)): ?> · <a href="/profil/verification">Vérifier mon identité</a><?php endif; ?></p>
            </div>
        </div>
        <dl class="stats-row">
            <div><dt>Points d'hôte</dt><dd><?= (int) $user['host_points'] ?></dd></div>
            <div><dt>Tables tenues</dt><dd><?= (int) $user['hosted_count'] ?></dd></div>
            <div><dt>Repas partagés</dt><dd><?= (int) $user['attended_count'] ?></dd></div>
        </dl>
        <?php if ($badge): ?><p><span class="jt-badge jt-badge--host"><?= e($badge) ?></span></p><?php endif; ?>
        <?php if ($nextBadge): ?><p class="muted">Encore <?= e(plural($nextBadge['left'], 'table tenue', 'tables tenues')) ?> pour le badge « <?= e($nextBadge['name']) ?> ».</p><?php endif; ?>
        <?php if ((int) $user['late_cancel_count'] > 0 || (int) $user['no_show_count'] > 0): ?>
            <p class="notice">Fiabilité : <?= e(plural((int) $user['late_cancel_count'], 'annulation tardive', 'annulations tardives')) ?>, <?= e(plural((int) $user['no_show_count'], 'absence', 'absences')) ?>. À partir de 3 annulations tardives ou 2 absences, un avertissement est envoyé.</p>
        <?php endif; ?>
    </section>

    <section class="block" aria-labelledby="photo-title">
        <h2 class="block__title" id="photo-title">Photo de profil</h2>
        <form class="jt-stack" id="photo-form" data-upload="/api/me/photo">
            <div class="jt-field">
                <label class="jt-field__label" for="photo">Une photo où ton visage est bien visible</label>
                <input class="jt-input jt-file" id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" required>
                <span class="jt-field__help">JPEG, PNG ou WebP, 5 Mo au plus. Elle est recadrée et ses métadonnées (lieu, appareil) sont supprimées.</span>
                <span class="jt-field__error" role="alert"></span>
            </div>
            <p class="form-error" role="alert" hidden></p>
            <div><button class="jt-btn jt-btn--secondary" type="submit">Enregistrer la photo</button></div>
        </form>
    </section>

    <section class="block" aria-labelledby="info-title">
        <h2 class="block__title" id="info-title">Présentation</h2>
        <form class="jt-stack" data-api="/api/me" data-method="PUT" novalidate>
            <div class="form-grid">
                <div class="jt-field">
                    <label class="jt-field__label" for="first_name">Prénom</label>
                    <input class="jt-input" id="first_name" name="first_name" maxlength="50" value="<?= e($user['first_name']) ?>" required>
                    <span class="jt-field__error" role="alert"></span>
                </div>
                <div class="jt-field">
                    <label class="jt-field__label" for="city">Ville</label>
                    <input class="jt-input" id="city" name="city" maxlength="80" value="<?= e($user['city']) ?>" required>
                    <span class="jt-field__error" role="alert"></span>
                </div>
            </div>
            <div class="jt-field">
                <label class="jt-field__label" for="bio">Présentation courte <span class="jt-field__opt">(facultatif)</span></label>
                <textarea class="jt-input jt-textarea" id="bio" name="bio" rows="3" maxlength="500"><?= e($user['bio'] ?? '') ?></textarea>
                <span class="jt-field__help">Ce que tu aimes, ce qui t'amène sur jttends. 500 caractères au plus.</span>
                <span class="jt-field__error" role="alert"></span>
            </div>
            <div class="jt-field">
                <label class="jt-field__label" for="origin_label">Origine <span class="jt-field__opt">(facultatif)</span></label>
                <input class="jt-input" id="origin_label" name="origin_label" maxlength="80" value="<?= e($user['origin_label'] ?? '') ?>" placeholder="Un pays, une ville…">
                <span class="jt-field__help">C'est ton choix : tu l'écris comme tu veux, ou tu laisses vide. Elle s'affiche sur ton profil, ne sert jamais de filtre et n'entre dans aucune statistique.</span>
                <span class="jt-field__error" role="alert"></span>
            </div>
            <div class="jt-field">
                <label class="check-line"><input type="checkbox" name="origin_consent" value="1"<?= checked($user['origin_consent_at'] !== null) ?>> J'accepte que mon origine soit affichée sur mon profil.</label>
                <span class="jt-field__error" role="alert"></span>
            </div>
            <p class="form-error" role="alert" hidden></p>
            <div><button class="jt-btn" type="submit">Enregistrer mon profil</button></div>
        </form>
    </section>

    <section class="block" aria-labelledby="lang-title">
        <h2 class="block__title" id="lang-title">Mes langues</h2>
        <form class="jt-stack" data-api="/api/me/languages" data-method="PUT">
            <div class="lang-table" role="group" aria-labelledby="lang-title">
                <?php foreach ($languages as $lang): $code = $lang['code']; ?>
                    <div class="lang-row">
                        <span class="lang-row__name"><?= e($lang['label']) ?></span>
                        <label class="sr-only" for="spoken-<?= e($code) ?>">Niveau en <?= e($lang['label']) ?></label>
                        <select class="jt-input jt-input--compact" id="spoken-<?= e($code) ?>" name="spoken[<?= e($code) ?>]">
                            <option value="">Je ne la parle pas</option>
                            <?php foreach (['native', 'fluent', 'intermediate', 'beginner'] as $level): ?>
                                <option value="<?= $level ?>"<?= selected(($spokenLevels[$code] ?? '') === $level) ?>><?= e(ucfirst(level_label($level))) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label class="check-line"><input type="checkbox" name="learning[]" value="<?= e($code) ?>"<?= checked(in_array($code, $learningCodes, true)) ?>> Je veux la pratiquer</label>
                    </div>
                <?php endforeach; ?>
            </div>
            <span class="jt-field__error" role="alert" data-error-for="spoken"></span>
            <p class="form-error" role="alert" hidden></p>
            <div><button class="jt-btn jt-btn--secondary" type="submit">Enregistrer mes langues</button></div>
        </form>
    </section>

    <?php if ($blocked !== []): ?>
        <section class="block" aria-labelledby="blocked-title">
            <h2 class="block__title" id="blocked-title">Membres bloqués</h2>
            <ul class="list">
                <?php foreach ($blocked as $b): ?>
                    <li class="list__item">
                        <span class="jt-row"><?= avatar($b, 'sm') ?> <?= e($b['first_name']) ?></span>
                        <button type="button" class="jt-btn jt-btn--secondary jt-btn--sm" data-api-action="/api/blocks/<?= (int) $b['id'] ?>">Débloquer</button>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <section class="block" aria-labelledby="data-title">
        <h2 class="block__title" id="data-title">Mes données</h2>
        <p class="muted">Tu peux télécharger toutes tes données ou supprimer ton compte à tout moment.</p>
        <div class="jt-row">
            <a class="jt-btn jt-btn--secondary" href="/api/me/export" download>Télécharger mes données</a>
            <button class="jt-btn jt-btn--danger" type="button" data-open-dialog="delete-dialog">Supprimer mon compte</button>
        </div>
    </section>
</div>

<dialog class="dialog" id="delete-dialog" aria-labelledby="delete-title">
    <form class="jt-stack" data-api="/api/me" data-method="DELETE">
        <h2 class="dialog__title" id="delete-title">Supprimer mon compte</h2>
        <p>Ton profil, ta photo, tes messages et tes candidatures seront effacés. Tes tables à venir seront annulées et les convives prévenus. Cette action est définitive.</p>
        <div class="jt-field">
            <label class="jt-field__label" for="delete-password">Mot de passe</label>
            <input class="jt-input" id="delete-password" name="password" type="password" autocomplete="current-password" required>
            <span class="jt-field__error" role="alert"></span>
        </div>
        <p class="form-error" role="alert" hidden></p>
        <div class="jt-row">
            <button class="jt-btn jt-btn--danger" type="submit">Supprimer définitivement</button>
            <button class="jt-btn jt-btn--ghost" type="button" data-dialog-close>Garder mon compte</button>
        </div>
    </form>
</dialog>
