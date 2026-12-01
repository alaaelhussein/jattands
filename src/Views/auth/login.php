<?php
/** @var string $next */
?>
<div class="container page page--auth">
    <div class="form-card jt-reveal">
        <h1 class="page-title">Connexion</h1>
        <p class="muted">Content de te revoir.</p>
        <form class="jt-stack" data-api="/api/auth/login" data-method="POST" novalidate>
            <input type="hidden" name="next" value="<?= e($next) ?>">
            <div class="jt-field">
                <label class="jt-field__label" for="email">Adresse e-mail</label>
                <input class="jt-input" id="email" name="email" type="email" autocomplete="email" required>
                <span class="jt-field__error" role="alert"></span>
            </div>
            <div class="jt-field">
                <label class="jt-field__label" for="password">Mot de passe</label>
                <input class="jt-input" id="password" name="password" type="password" autocomplete="current-password" required>
                <span class="jt-field__error" role="alert"></span>
            </div>
            <p class="form-error" role="alert" hidden></p>
            <button class="jt-btn" type="submit">Me connecter</button>
        </form>
        <p class="muted form-card__alt">Pas encore de compte ? <a href="/inscription">Crée-le en deux minutes</a></p>
    </div>
</div>
