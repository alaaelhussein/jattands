<?php
/** @var bool $ok */
use App\Core\Auth;
?>
<div class="container page page--auth">
    <div class="form-card jt-reveal">
        <?php if ($ok): ?>
            <h1 class="page-title">Adresse confirmée</h1>
            <p>Merci ! Prochaine étape : compléter ton profil et faire vérifier ton identité.</p>
            <a class="jt-btn" href="<?= Auth::user() ? '/profil' : '/connexion' ?>"><?= Auth::user() ? 'Compléter mon profil' : 'Me connecter' ?></a>
        <?php else: ?>
            <h1 class="page-title">Lien invalide ou expiré</h1>
            <p>Ce lien n'est plus valable. Connecte-toi pour en recevoir un nouveau.</p>
            <a class="jt-btn" href="/connexion">Me connecter</a>
        <?php endif; ?>
    </div>
</div>
