<?php
/**
 * @var int    $status
 * @var string $message
 */
?>
<div class="container page page--auth">
    <div class="form-card">
        <p class="muted">Erreur <?= (int) $status ?></p>
        <h1 class="page-title"><?= e($title ?? 'Oups') ?></h1>
        <p><?= e($message) ?></p>
        <div class="jt-row">
            <a class="jt-btn" href="/">Retour à l'accueil</a>
            <?php if ($status === 403): ?><a class="jt-btn jt-btn--secondary" href="/profil">Mon profil</a><?php endif; ?>
        </div>
    </div>
</div>
