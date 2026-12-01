<?php
/** @var array $safety */
use App\Core\View;
?>
<div class="container page page--narrow prose">
    <h1 class="page-title">Règles de sécurité</h1>
    <p class="muted">Rencontrer des inconnus autour d'un repas, c'est une belle aventure. Quelques règles simples pour qu'elle le reste.</p>

    <?= View::partial('partials/safety_note', ['safety' => $safety, 'noteTitle' => 'L\'essentiel']) ?>

    <h2>Avant la table</h2>
    <ul>
        <li>Tous les membres qui publient ou candidatent ont une identité vérifiée et ont 18 ans ou plus.</li>
        <li>Échange dans le chat de la table, ouvert seulement après acceptation. Personne ne peut t'imposer de partager ton numéro.</li>
        <li>Dis à un proche où et avec qui tu dînes.</li>
    </ul>

    <h2>Pendant la table</h2>
    <ul>
        <li>La table a toujours lieu dans un restaurant, un lieu public.</li>
        <li>Chacun commande et paie sa part. Ne prête pas d'argent, ne paie pas pour quelqu'un sous la pression.</li>
        <li>Tu peux partir à tout moment, sans te justifier.</li>
    </ul>

    <h2>Si quelque chose ne va pas</h2>
    <ul>
        <li>Utilise le bouton « Signaler » sur le profil, la table ou le message concerné.</li>
        <li>Bloque un membre : vous ne verrez plus vos profils ni vos tables.</li>
        <li>En cas de danger immédiat, appelle le <strong>17</strong> (police) ou le <strong>112</strong>.</li>
    </ul>
</div>
