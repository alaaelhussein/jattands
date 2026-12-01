<?php
/** @var string $content */
use App\Core\Auth;
use App\Core\Session;
use App\Services\NotificationService;

$me = Auth::user();
$unread = $me !== null ? NotificationService::unreadCount((int) $me['id']) : 0;
$flash = Session::pullFlash();
$scripts = $scripts ?? [];
$title = $title ?? 'jttends';
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="description" content="jttends : des tables partagées au restaurant pour ne plus manger seul. Ensemble on peut aller plus loin.">
    <title><?= e($title) ?> · jttends</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&family=Fraunces:opsz,wght@9..144,500;9..144,600&display=swap">
    <link rel="stylesheet" href="/css/tokens.css">
    <link rel="stylesheet" href="/css/bundle.css">
    <link rel="stylesheet" href="/css/app.css">
    <link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<a class="skip-link" href="#main">Aller au contenu</a>

<header class="site-header">
    <div class="container site-header__inner">
        <a class="jt-wordmark site-logo" href="<?= $me ? '/tables' : '/' ?>" aria-label="jttends, accueil">jttends</a>
        <nav class="site-nav" aria-label="Navigation principale">
            <?php if ($me): ?>
                <a href="/tables">Tables</a>
                <a href="/mes-tables">Mes tables</a>
                <a href="/notifications" class="site-nav__notif">
                    <?= icon('bell') ?><span class="sr-only">Notifications</span>
                    <?php if ($unread > 0): ?><span class="site-nav__count" aria-label="<?= $unread ?> non lues"><?= $unread > 9 ? '9+' : $unread ?></span><?php endif; ?>
                </a>
                <a href="/profil" class="site-nav__me"><?= avatar($me, 'sm') ?><span class="sr-only">Mon profil</span></a>
                <?php if ($me['role'] === 'admin'): ?><a href="/admin">Admin</a><?php endif; ?>
                <form method="post" action="/deconnexion" class="site-nav__logout">
                    <?= csrf_field() ?>
                    <button type="submit" class="jt-btn jt-btn--ghost jt-btn--sm">Déconnexion</button>
                </form>
            <?php else: ?>
                <a href="/connexion">Connexion</a>
                <a class="jt-btn jt-btn--sm" href="/inscription">Créer mon compte</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<?php if ($me && $me['email_verified_at'] === null): ?>
    <div class="banner" role="status">
        <div class="container banner__inner">
            <span>Confirme ton adresse e-mail pour continuer (lien envoyé à <?= e($me['email']) ?>).</span>
            <button type="button" class="jt-btn jt-btn--secondary jt-btn--sm" data-api-action="/api/auth/resend">Renvoyer le lien</button>
        </div>
    </div>
<?php elseif ($me && $me['identity_status'] !== 'verified' && $me['role'] !== 'admin'): ?>
    <div class="banner banner--trust" role="status">
        <div class="container banner__inner">
            <span><?= $me['identity_status'] === 'pending' ? 'Ta vérification d\'identité est en cours de relecture.' : 'Fais vérifier ton identité pour publier une table ou demander une place.' ?></span>
            <?php if ($me['identity_status'] !== 'pending'): ?><a class="jt-btn jt-btn--secondary jt-btn--sm" href="/profil/verification">Vérifier mon identité</a><?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<main id="main" class="site-main">
    <?php if ($flash): ?>
        <div class="container flash-stack" role="status" aria-live="polite">
            <?php foreach ($flash as $f): ?>
                <div class="flash flash--<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="container site-footer__inner">
        <div>
            <span class="jt-wordmark">jttends</span>
            <p class="site-footer__slogan">Ensemble on peut aller plus loin</p>
        </div>
        <nav class="site-footer__links" aria-label="Informations légales">
            <a href="/securite">Règles de sécurité</a>
            <a href="/cgu">CGU</a>
            <a href="/confidentialite">Confidentialité</a>
            <a href="/mentions-legales">Mentions légales</a>
        </nav>
    </div>
</footer>

<div class="toast" id="toast" role="status" aria-live="polite" hidden></div>

<?php if (!empty($chart)): ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js" integrity="sha512-CQBWl4fJHWbryGE+Pc7UAxWMUMNMWzWxF4SQo9CgkJIN1kx6djDQZjh3Y8SZ1d+6I+1zze6Z7kHXO7q3UyZAWw==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<?php endif; ?>
<script src="/js/bundle.js"></script>
<script src="/js/api.js"></script>
<?php foreach ($scripts as $script): ?>
    <script src="/js/<?= e($script) ?>"></script>
<?php endforeach; ?>
</body>
</html>
