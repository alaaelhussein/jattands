<?php
/** @var array $safety */
use App\Core\Auth;

$me = Auth::user();
$findHref = $me ? '/tables' : '/inscription';
$publishHref = $me ? '/tables/nouvelle' : '/inscription';
?>
<div class="container">
    <section class="jt-hero" aria-labelledby="hero-title">
        <div>
            <span class="jt-badge jt-badge--lang jt-hero__eyebrow">Tables partagées · Mulhouse</span>
            <h1 id="hero-title">
                <span class="jt-line" style="--i:0"><span>Une table,</span></span>
                <span class="jt-line" style="--i:1"><span>des places ouvertes,</span></span>
                <span class="jt-line" style="--i:2"><span>des gens à rencontrer.</span></span>
            </h1>
            <p class="jt-hero__lead">Réserve un restaurant, garde quelques places ouvertes et choisis avec qui partager le repas. Chacun paie sa part, et c'est toi qui as le dernier mot.</p>
            <div class="jt-row jt-hero__cta">
                <a class="jt-btn" href="<?= $findHref ?>">Trouver une table</a>
                <a class="jt-btn jt-btn--secondary" href="<?= $publishHref ?>">Publier ma table</a>
            </div>
            <div class="jt-hero__proof">
                <span class="jt-avatars" aria-hidden="true">
                    <span class="jt-avatar jt-avatar--sm" style="--i:0">S</span>
                    <span class="jt-avatar jt-avatar--sm jt-avatar--forest" style="--i:1">L</span>
                    <span class="jt-avatar jt-avatar--sm jt-avatar--honey" style="--i:2">A</span>
                </span>
                <span>Profils vérifiés, restaurants en lieu public.</span>
            </div>
        </div>
        <svg class="jt-ill" viewBox="0 0 380 380" role="img" aria-label="Une table ronde avec quatre convives et deux places libres">
            <circle class="jt-ill__ring" cx="190" cy="190" r="132"/>
            <circle class="jt-ill__table" cx="190" cy="190" r="78"/>
            <circle class="jt-ill__plate" style="--i:0" cx="190" cy="142" r="9"/>
            <circle class="jt-ill__plate" style="--i:1" cx="231.6" cy="166" r="9"/>
            <circle class="jt-ill__plate" style="--i:2" cx="231.6" cy="214" r="9"/>
            <circle class="jt-ill__plate" style="--i:3" cx="190" cy="238" r="9"/>
            <circle class="jt-ill__plate" style="--i:4" cx="148.4" cy="214" r="9"/>
            <circle class="jt-ill__plate" style="--i:5" cx="148.4" cy="166" r="9"/>
            <g class="jt-ill__seat jt-ill__seat--a" style="--i:0"><circle cx="190" cy="58" r="30"/><text x="190" y="58">S</text></g>
            <g class="jt-ill__seat jt-ill__seat--b" style="--i:1"><circle cx="304.3" cy="124" r="30"/><text x="304.3" y="124">L</text></g>
            <g class="jt-ill__seat jt-ill__seat--open" style="--i:2"><circle class="jt-ill__ping" style="--i:0" cx="304.3" cy="256" r="30"/><circle cx="304.3" cy="256" r="30"/><text x="304.3" y="256">+</text></g>
            <g class="jt-ill__seat jt-ill__seat--c" style="--i:3"><circle cx="190" cy="322" r="30"/><text x="190" y="322">A</text></g>
            <g class="jt-ill__seat jt-ill__seat--open" style="--i:4"><circle class="jt-ill__ping" style="--i:1" cx="75.7" cy="256" r="30"/><circle cx="75.7" cy="256" r="30"/><text x="75.7" y="256">+</text></g>
            <g class="jt-ill__seat jt-ill__seat--b" style="--i:5"><circle cx="75.7" cy="124" r="30"/><text x="75.7" y="124">K</text></g>
        </svg>
    </section>

    <p class="home-slogan jt-reveal">Ensemble on peut aller plus loin</p>

    <section class="section" aria-labelledby="how-title">
        <h2 class="section__title jt-reveal" id="how-title">Comment ça marche</h2>
        <ol class="steps">
            <li class="step jt-reveal" style="--i:0">
                <span class="step__num">1</span>
                <h3>Tu réserves une table</h3>
                <p>Dans le restaurant de ton choix à Mulhouse, puis tu la publies avec une ou plusieurs places ouvertes.</p>
            </li>
            <li class="step jt-reveal" style="--i:1">
                <span class="step__num">2</span>
                <h3>Tu choisis tes convives</h3>
                <p>Des membres vérifiés demandent une place avec un petit mot. C'est toi qui acceptes, sans avoir à te justifier.</p>
            </li>
            <li class="step jt-reveal" style="--i:2">
                <span class="step__num">3</span>
                <h3>Vous partagez le repas</h3>
                <p>Chacun commande à la carte et paie sa part. Rien ne passe par l'application.</p>
            </li>
        </ol>
    </section>

    <section class="section split" aria-labelledby="intent-title">
        <div class="jt-reveal">
            <h2 class="section__title" id="intent-title">Deux façons de partager une table</h2>
            <div class="intent-list">
                <div class="intent">
                    <span class="jt-badge jt-badge--eat">Juste manger</span>
                    <p>Ne mange plus seul. Une bonne table, de la conversation, rien de plus.</p>
                </div>
                <div class="intent">
                    <span class="jt-badge jt-badge--lang">Échange de langues</span>
                    <p>Pratique l'allemand, l'anglais ou l'arabe autour d'un repas, avec des gens qui parlent la langue.</p>
                </div>
            </div>
        </div>
        <aside class="jt-note" aria-labelledby="safety-title">
            <?= icon('shield', 'jt-note__icon') ?>
            <div>
                <h3 class="jt-note__title" id="safety-title">La confiance d'abord</h3>
                <ul>
                    <?php foreach ($safety as $i => $line): ?>
                        <li style="--i:<?= $i ?>"><?= check_icon($i) ?> <?= e($line) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </aside>
    </section>

    <section class="section cta-band jt-reveal" aria-labelledby="cta-title">
        <h2 id="cta-title">Ta prochaine table t'attend</h2>
        <p>Inscription gratuite, réservée aux 18 ans et plus. Identité vérifiée pour chaque membre.</p>
        <a class="jt-btn" href="<?= $findHref ?>"><?= $me ? 'Voir les tables' : 'Créer mon compte' ?></a>
    </section>
</div>
