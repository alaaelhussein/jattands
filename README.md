# jttends

> **Ensemble on peut aller plus loin**

**Des tables partagées au restaurant pour ne plus manger seul.** Une personne, l'hôte, réserve une table dans un restaurant, la publie avec quelques places ouvertes et **choisit elle-même ses convives** parmi les membres qui demandent une place. Chacun commande et paie sa part : aucun paiement ne passe par l'application.

Deux intentions au lancement : **Juste manger** et **Échange de langues**. Ville pilote : **Mulhouse**.

🌐 **En ligne : [jttand.alaaelhussein.fr](https://jttand.alaaelhussein.fr)** (lancement en cours)

![Page d'accueil](docs/captures/accueil.png)

---

## Pourquoi ce projet

Des services comme Timeleft réunissent des inconnus autour d'un dîner, mais c'est l'application qui compose le groupe et choisit le restaurant. **Chez jttends, c'est l'hôte qui décide** : son restaurant, son heure, ses convives. Il garde toujours le dernier mot.

Le risque central d'un tel produit est la **confiance entre inconnus**. Une grande partie du projet y répond : identité vérifiée, 18 ans et plus, lieu toujours public, signalement, blocage, modération, et données personnelles réduites au strict nécessaire.

## Aperçu

| Liste des tables | Fiche d'une table (vue de l'hôte) |
|---|---|
| ![Liste des tables](docs/captures/tables.png) | ![Fiche d'une table](docs/captures/fiche.png) |

<p align="center"><img src="docs/captures/mobile.png" alt="Version mobile" width="300"></p>

## Fonctionnalités

**Membres**
- Inscription réservée aux **18 ans et plus**, confirmation par e-mail
- Profil : photo, âge calculé, langues parlées et à pratiquer, présentation ; origine **facultative**, affichée seulement avec consentement, jamais utilisée comme filtre
- **Vérification d'identité** (pièce + selfie) relue par un administrateur ; les fichiers sont **supprimés dès la décision**
- Export de ses données et suppression du compte (RGPD)

**Tables**
- Publication : restaurant, date, places ouvertes, intention, filtres autorisés (**âge et langue uniquement**)
- Recherche par ville, date, intention et langue
- Candidature avec un petit mot ; l'hôte **accepte ou refuse sans se justifier**, le refus est annoncé de façon neutre
- Places gérées automatiquement : table complète, autres candidatures déclinées, réouverture en cas de retrait
- **Chat de table** réservé aux personnes acceptées, fermé 24 h après le repas
- Modification jusqu'à 3 h avant, annulation encadrée, rappels e-mail 24 h et 2 h avant
- Présence confirmée après le repas : **points et badges d'hôte**, avec une règle anti-triche (l'hôte **et** un invité doivent confirmer)
- Suivi de la fiabilité : annulations tardives et absences, avertissement puis examen par la modération

**Modération**
- Signalement d'un profil, d'une table ou d'un message ; blocage réciproque
- Espace admin : statistiques (Chart.js), file des vérifications d'identité, utilisateurs (suspension, bannissement, export CSV), tables, restaurants, signalements, **journal d'audit** de chaque action

## Stack et choix techniques

| Couche | Choix | Pourquoi |
|---|---|---|
| Back | **PHP 8 sans framework**, MVC maison, PDO | maîtriser chaque brique (routeur, sessions, CSRF, validation) et déployer sur un hébergement mutualisé |
| Base | MySQL / MariaDB | 16 tables, clés étrangères, index sur les recherches fréquentes |
| Front | HTML, CSS, **JavaScript vanille** (fetch, async/await), mobile d'abord | pas de dépendance lourde ; interface rapide |
| Design | design system maison (tokens, thèmes clair et sombre, composants) | cohérence visuelle, accessibilité, `prefers-reduced-motion` respecté |
| Temps réel | **interrogation toutes les 10 s** pour le chat | les WebSockets ne sont pas disponibles en hébergement mutualisé |
| E-mails | client SMTP écrit à la main (SSL / STARTTLS) | aucune dépendance ; compatible avec tout fournisseur SMTP |
| Images | extension GD | re-encodage qui supprime les métadonnées EXIF et GPS des photos |
| Tâches planifiées | cron | rappels, nettoyage des pièces d'identité et des données expirées |
| Local | Docker Compose (PHP + Apache, MariaDB, Mailpit, phpMyAdmin) | environnement identique à la production, e-mails capturés |

## Sécurité

- Requêtes **PDO préparées** partout, jamais de concaténation de valeurs
- Mots de passe `password_hash`, **limitation des tentatives** de connexion par IP et par e-mail
- Jeton **CSRF** sur toute requête qui modifie des données ; échappement systématique des sorties HTML
- Sessions `HttpOnly`, `SameSite`, `Secure` en production, identifiant régénéré à la connexion ; statut du compte relu à chaque requête (une suspension coupe la session immédiatement)
- En-têtes : **Content-Security-Policy** stricte, HSTS, `X-Frame-Options`, `nosniff`
- Contrôle d'appartenance **côté serveur** à chaque action (seul l'hôte gère sa table, seuls les acceptés lisent le chat…)
- Photos : type réel vérifié, taille limitée, re-encodage, nom aléatoire
- Pièces d'identité **hors de la racine web**, servies seulement à l'administrateur après contrôle, supprimées après décision (7 jours au plus)
- Code de l'application placé **hors de la racine web** en production ; secrets uniquement dans un fichier de configuration non versionné

## Tests

**115 tests de bout en bout** (`tests/e2e.sh`) passent contre la stack Docker. Ils couvrent l'authentification, chaque règle métier (délais, places, filtres, chevauchements, blocages), le chat, l'envoi de photos (y compris un script PHP déguisé en image), la vérification d'identité, les points et l'anti-triche, les rappels, la suspension, l'export RGPD, la suppression de compte et la limitation des tentatives.

```bash
docker compose up -d --build
bash tests/e2e.sh
```

## Lancer le projet

```bash
docker compose up -d --build
```

| Service | Adresse |
|---|---|
| Site | http://localhost:8080 |
| E-mails envoyés (Mailpit) | http://localhost:8025 |
| phpMyAdmin | http://localhost:8081 |

Comptes de démonstration (données fictives, uniquement en local) : `samira@jttends.local` (hôte), `karim@jttends.local` (candidat), `ines@jttends.local` (à vérifier), mot de passe `Membre-jttends-2026` ; administrateur `admin@jttends.local` / `Admin-jttends-2026`.

<details>
<summary>Sans Docker</summary>

Extensions PHP requises : `pdo_mysql`, `mbstring`, `gd`, `fileinfo`.

```bash
cp config/config.example.php config/config.php
mysql -u root -p < database/schema.sql
mysql -u root -p jttends < database/seed.sql
php -S localhost:8000 -t public public/index.php
```
</details>

## Structure

```
public/          racine web : index.php (contrôleur frontal), css/, js/, uploads/avatars/
src/Core/        routeur, requête, sessions, CSRF, authentification, vues, validation, limitation, SMTP
src/Controllers/ un contrôleur par domaine (auth, profil, tables, candidatures, chat, admin…)
src/Services/    règles métier (tables, candidatures, fiabilité, identité, images, notifications, comptes)
src/Models/      accès aux données
src/Views/       gabarits PHP
cron/            rappels et nettoyage
bin/             outils (jetons de design, paquet de déploiement, administrateur, secrets)
database/        schéma et données de démonstration
tests/           tests de bout en bout
docs/            cahier des charges, guide de déploiement, captures
```

## Documentation

- [Cahier des charges](docs/CAHIER-DES-CHARGES.md) : produit, règles métier, sécurité, RGPD, API, planning, risques
- [Guide de déploiement](docs/DEPLOIEMENT.md) : mise en ligne sur Hostinger étape par étape

## Auteur

Projet conçu et développé en solo par **Alaa EL HUSSEIN**.

Code publié à titre de portfolio. Tous droits réservés.
