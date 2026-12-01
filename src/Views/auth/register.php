<?php
$maxBirth = now()->modify('-18 years')->format('Y-m-d');
?>
<div class="container page page--auth">
    <div class="form-card jt-reveal">
        <h1 class="page-title">Créer mon compte</h1>
        <p class="muted">Ne mange plus seul. jttends est réservé aux personnes de 18 ans et plus.</p>

        <form class="jt-stack" data-api="/api/auth/register" data-method="POST" novalidate>
            <div class="jt-field">
                <label class="jt-field__label" for="first_name">Prénom</label>
                <input class="jt-input" id="first_name" name="first_name" autocomplete="given-name" maxlength="50" required>
                <span class="jt-field__help">Seul ton prénom est visible des autres membres.</span>
                <span class="jt-field__error" role="alert"></span>
            </div>
            <div class="jt-field">
                <label class="jt-field__label" for="email">Adresse e-mail</label>
                <input class="jt-input" id="email" name="email" type="email" autocomplete="email" maxlength="190" required>
                <span class="jt-field__error" role="alert"></span>
            </div>
            <div class="jt-field">
                <label class="jt-field__label" for="password">Mot de passe</label>
                <input class="jt-input" id="password" name="password" type="password" autocomplete="new-password" minlength="10" required>
                <span class="jt-field__help">10 caractères au minimum.</span>
                <span class="jt-field__error" role="alert"></span>
            </div>
            <div class="jt-field">
                <label class="jt-field__label" for="birth_date">Date de naissance</label>
                <input class="jt-input" id="birth_date" name="birth_date" type="date" max="<?= $maxBirth ?>" autocomplete="bday" required>
                <span class="jt-field__help">Elle sert à vérifier que tu as 18 ans. Les autres ne voient que ton âge.</span>
                <span class="jt-field__error" role="alert"></span>
            </div>
            <div class="jt-field">
                <label class="check-line"><input type="checkbox" name="accept_terms" value="1" required>
                    J'accepte les <a href="/cgu" target="_blank" rel="noopener">conditions d'utilisation</a> et la <a href="/confidentialite" target="_blank" rel="noopener">politique de confidentialité</a>.</label>
                <span class="jt-field__error" role="alert"></span>
            </div>
            <p class="form-error" role="alert" hidden></p>
            <button class="jt-btn" type="submit">Créer mon compte</button>
        </form>
        <p class="muted form-card__alt">Déjà membre ? <a href="/connexion">Connecte-toi</a></p>
    </div>
</div>
