# Déploiement de jttends sur Hostinger

Guide pas à pas pour mettre le site en ligne sur `https://jttand.alaaelhussein.fr`, puis le faire vivre.
Durée de la première mise en ligne : environ 1 heure.

---

## Sommaire

1. [Ce qu'il faut avant de commencer](#1-ce-quil-faut-avant-de-commencer)
2. [Fabriquer le paquet à envoyer](#2-fabriquer-le-paquet-à-envoyer)
3. [Créer le sous-domaine et régler PHP](#3-créer-le-sous-domaine-et-régler-php)
4. [Créer la base de données](#4-créer-la-base-de-données)
5. [Configurer l'envoi des e-mails (Brevo)](#5-configurer-lenvoi-des-e-mails-brevo)
6. [Envoyer les fichiers](#6-envoyer-les-fichiers)
7. [Remplir la configuration](#7-remplir-la-configuration)
8. [Programmer les tâches automatiques (Cron)](#8-programmer-les-tâches-automatiques-cron)
9. [Créer le premier administrateur](#9-créer-le-premier-administrateur)
10. [Vérifier que tout marche](#10-vérifier-que-tout-marche)
11. [Problèmes fréquents](#11-problèmes-fréquents)
12. [Plus tard : mettre à jour le site](#12-plus-tard--mettre-à-jour-le-site)
13. [Plus tard : ce qu'on peut changer et où](#13-plus-tard--ce-quon-peut-changer-et-où)

---

## 1. Ce qu'il faut avant de commencer

- Un accès à **hPanel** (Hostinger) pour le domaine `alaaelhussein.fr`.
- Un compte **Brevo** gratuit (https://www.brevo.com) pour l'envoi des e-mails.
- Le projet sur ton ordinateur, avec PHP installé (pour fabriquer le paquet).
- Un endroit sûr pour noter les mots de passe que tu vas créer (gestionnaire de mots de passe).

> **Règle d'or :** les mots de passe ne vont **que** dans `config.php` sur le serveur. Jamais dans Git, jamais sur GitHub, jamais dans un message.

---

## 2. Fabriquer le paquet à envoyer

Sur ton ordinateur, dans le dossier du projet :

```bash
php bin/build_deploy.php
C:\Windows\System32\tar.exe -a -c -f dist/jttends-deploy.zip -C dist/jttends-deploy public_html jttends_app
```

> Utilise bien `tar.exe` et pas « Compresser » de Windows : ce dernier produit un zip mal lu par les serveurs Linux.

Tu obtiens `dist/jttends-deploy.zip`, qui contient **deux dossiers** :

| Dossier | Ce qu'il contient | Où il ira |
|---|---|---|
| `public_html/` | ce que les visiteurs peuvent charger : `index.php`, `.htaccess`, CSS, JS, images, `uploads/avatars/` | dans le **dossier du sous-domaine** (visible sur le web) |
| `jttends_app/` | le code et les données : `src/`, `config/`, `cron/`, `storage/`, `database/`, `bin/` | **à côté**, jamais dedans (invisible depuis le web) |

**Ce qui n'est PAS dans le paquet (et ne doit jamais aller en ligne) :**
`seed.sql` (comptes de test aux mots de passe connus), Docker, tests, ta config locale, les photos et pièces d'identité de test. Le script refuse de finir s'il en trouve un.

---

## 3. Créer le sous-domaine et régler PHP

1. **hPanel → Domaines → Sous-domaines** : créer `jttand`.
2. **Noter le dossier** que hPanel associe au sous-domaine. Deux cas existent :
   - **Cas A :** `domains/alaaelhussein.fr/public_html/jttand`
   - **Cas B :** `domains/jttand.alaaelhussein.fr/public_html`
3. **hPanel → Avancé → Configuration PHP** :
   - version **PHP 8.1 ou plus récente** ;
   - extensions cochées : `gd`, `pdo_mysql`, `mbstring`, `fileinfo` (et `exif` si proposée).
4. **hPanel → Sécurité → SSL** : installer le **certificat gratuit** sur `jttand.alaaelhussein.fr`.
   Obligatoire : des pièces d'identité et des mots de passe circulent.

---

## 4. Créer la base de données

1. **hPanel → Bases de données → Gestion** : créer une base.
   Note les **3 valeurs** affichées : nom de la base (ex. `u123456789_jttends`), nom d'utilisateur, mot de passe.
2. Ouvrir **phpMyAdmin** (bouton à côté de la base), cliquer sur la base à gauche, onglet **Importer**, et importer **dans cet ordre** :
   1. `jttends_app/database/schema_hostinger.sql` → crée les 16 tables ;
   2. `jttends_app/database/seed_prod.sql` → ajoute les 12 langues.

   (Ces fichiers sont dans le zip : extrais-le d'abord sur ton ordinateur pour les avoir sous la main.)

> ⚠️ **Ne jamais importer `database/seed.sql`** : il crée un administrateur de test dont le mot de passe est public sur GitHub.

---

## 5. Configurer l'envoi des e-mails (Brevo)

Le site envoie des e-mails (confirmation d'inscription, candidatures, rappels…) par **Brevo**, service français d'envoi d'e-mails : gratuit jusqu'à 300 e-mails par jour, avec un tableau de bord (envoyés, reçus, rejetés). Aucune boîte e-mail Hostinger n'est nécessaire.

1. Créer un compte gratuit sur **brevo.com**.
2. **Brevo → Expéditeurs, domaines et IP dédiées → Domaines → Ajouter un domaine** : `alaaelhussein.fr`.
   Brevo affiche 2 ou 3 enregistrements DNS (code de vérification, **DKIM**, **DMARC**).
3. **hPanel → Domaines → DNS / Serveurs de noms** : ajouter ces enregistrements **à l'identique** (type, nom, valeur).
4. Revenir dans Brevo et cliquer sur **Vérifier / Authentifier**. La propagation DNS peut prendre de quelques minutes à quelques heures.
   Sans cette authentification, les e-mails tombent en indésirables ou sont refusés.
5. **Brevo → Expéditeurs → Ajouter un expéditeur** : nom `jttends`, adresse `no-reply@alaaelhussein.fr`.
   (Aucune boîte réelle n'est nécessaire : le domaine authentifié suffit.)
6. **Brevo → SMTP & API → onglet SMTP** :
   - noter l'**identifiant SMTP** (ex. `xxxxxx@smtp-brevo.com`) ;
   - **Générer une nouvelle clé SMTP**, la nommer `jttends-production`, et la copier tout de suite (elle ne s'affiche qu'une fois).

> La clé SMTP est un secret : elle va **uniquement** dans `config.php` sur le serveur (§ 7.3).

---

## 6. Envoyer les fichiers

**Installation réelle (10/11/2026, par SSH)** :

```
/home/uXXXXXXXXX/
├── jttends_app/                                   ← application, hors de tout site web
│   ├── config/config.php        (droits 600)
│   ├── src/  cron/  bin/  database/
│   └── storage/identity/ (700)  storage/logs/
└── domains/jttand.alaaelhussein.fr/
    ├── DO_NOT_UPLOAD_HERE        ← consigne Hostinger : rien à ce niveau
    └── public_html/                               ← racine web du sous-domaine
        ├── index.php  .htaccess
        ├── css/  js/  assets/
        └── uploads/avatars/
```

`jttends_app` est dans le **dossier personnel** : Hostinger demande de ne rien mettre à côté de `public_html` (`DO_NOT_UPLOAD_HERE`), et le dossier personnel n'est touché par aucune opération sur les sites. `index.php` le trouve tout seul.

### Par SSH (méthode utilisée)

Clé SSH dédiée sur le PC : `~/.ssh/hostinger_jttand` (la partie publique est ajoutée dans **hPanel → Avancé → Accès SSH**).

```bash
SSH="ssh -i ~/.ssh/hostinger_jttand -p 65002 uXXXXXXXXX@IP_DU_SERVEUR"
scp -i ~/.ssh/hostinger_jttand -P 65002 dist/jttends-deploy.zip uXXXXXXXXX@IP_DU_SERVEUR:~/
$SSH 'WEB=~/domains/jttand.alaaelhussein.fr/public_html
  mkdir ~/deploy-tmp && unzip -q ~/jttends-deploy.zip -d ~/deploy-tmp
  cp -a ~/deploy-tmp/public_html/. "$WEB/" && mv ~/deploy-tmp/jttends_app ~/jttends_app
  rm -rf ~/deploy-tmp ~/jttends-deploy.zip
  for d in "$WEB" ~/jttends_app; do find "$d" -type d -exec chmod 755 {} +; find "$d" -type f -exec chmod 644 {} +; done
  chmod 700 ~/jttends_app/storage/identity && chmod 600 ~/jttends_app/config/config.php'
```

> **Droits obligatoires après extraction** : un zip créé sous Windows donne 777/666 (modifiable par tous). Toujours remettre **755** (dossiers), **644** (fichiers), **600** pour `config.php`, **700** pour `storage/identity`. Vérification : `find ~/jttends_app "$WEB" -perm -o+w` ne doit rien afficher.

### Sans SSH (Gestionnaire de fichiers)

1. Envoyer `jttends-deploy.zip` dans le dossier personnel (`/home/uXXXX/`), clic droit → **Extraire**.
2. Copier le **contenu** du `public_html/` extrait (fichiers cachés compris, dont `.htaccess`) dans `domains/jttand.alaaelhussein.fr/public_html/`, après avoir supprimé `default.php`.
3. Laisser `jttends_app/` dans le dossier personnel.
4. Appliquer les droits ci-dessus (clic droit → Permissions), puis supprimer le zip.

`index.php` cherche `jttends_app` dans le dossier personnel, à côté de `public_html`, ou deux niveaux au-dessus : il ne doit **jamais** être à l'intérieur d'un `public_html`.

---

## 7. Remplir la configuration

Ouvrir `jttends_app/config/config.php` (clic droit → **Modifier**) et remplacer **chaque** `A_REMPLIR`.

### 7.1 Le chemin du site

```php
'public_path' => '/home/uXXXXXXXXX/domains/jttand.alaaelhussein.fr/public_html',
```

Chemin complet du dossier du sous-domaine : il s'affiche en haut du Gestionnaire de fichiers quand tu es dedans. Il sert aux tâches Cron.

### 7.2 La base de données (valeurs de l'étape 4)

```php
'db' => [
    'host' => 'localhost',                 // ne pas changer
    'port' => 3306,                        // ne pas changer
    'name' => 'u123456789_jttends',
    'user' => 'u123456789_jttends',
    'pass' => 'mot de passe de la base',
    'charset' => 'utf8mb4',                // ne pas changer
],
```

### 7.3 Les e-mails (valeurs Brevo de l'étape 5)

```php
'mail' => [
    'driver' => 'smtp',                    // ne pas changer
    'host' => 'smtp-relay.brevo.com',      // ne pas changer
    'port' => 587,                         // ne pas changer
    'encryption' => 'tls',                 // ne pas changer (STARTTLS)
    'user' => 'xxxxxx@smtp-brevo.com',     // identifiant SMTP Brevo
    'pass' => 'la clé SMTP générée',       // PAS le mot de passe du compte Brevo
    'from' => 'no-reply@alaaelhussein.fr', // l'expéditeur ajouté dans Brevo
    'from_name' => 'jttends',
],
```

### 7.4 Déjà réglé (ne pas toucher)

| Réglage | Valeur | Pourquoi |
|---|---|---|
| `url` | `https://jttand.alaaelhussein.fr` | liens dans les e-mails |
| `env` | `prod` | les erreurs ne s'affichent jamais aux visiteurs, elles vont dans `storage/logs/` |
| `secure_cookies` | `true` | la session ne circule qu'en HTTPS |

Enregistrer. Le fichier ne doit plus contenir aucun `A_REMPLIR`.

---

## 8. Programmer les tâches automatiques (Cron)

**hPanel → Avancé → Tâches Cron**, créer deux tâches (adapter `/home/u123456789/...` au vrai chemin de `jttends_app`) :

| Quand | Commande | Rôle |
|---|---|---|
| toutes les 10 min (`*/10 * * * *`) | `/usr/bin/php /home/uXXXXXXXXX/jttends_app/cron/send_reminders.php` | rappels 24 h et 2 h, fermeture des tables commencées, demande de présence |
| chaque jour à 4 h (`0 4 * * *`) | `/usr/bin/php /home/uXXXXXXXXX/jttends_app/cron/cleanup.php` | suppression des pièces d'identité (au plus tard 7 jours), vieux messages, compteurs |

---

## 9. Créer le premier administrateur

L'inscription publique ne donne jamais le rôle admin : on le donne à la main, une seule fois.

1. Sur `https://jttand.alaaelhussein.fr/inscription`, créer ton compte avec ta vraie adresse.
2. phpMyAdmin → ta base → onglet **SQL**, coller (en mettant ton adresse) puis **Exécuter** :

   ```sql
   UPDATE users
      SET role = 'admin', identity_status = 'verified', identity_verified_at = NOW(),
          email_verified_at = COALESCE(email_verified_at, NOW())
    WHERE email = 'ton-adresse@exemple.fr';
   ```
3. Se déconnecter puis se reconnecter : le lien **Admin** apparaît.
4. **Admin → Restaurants** : ajouter les vrais restaurants de Mulhouse.

---

## 10. Vérifier que tout marche

- [ ] `http://jttand.alaaelhussein.fr` redirige vers `https://`
- [ ] `https://jttand.alaaelhussein.fr/jttends_app/config/config.php` et `/storage/` ne montrent **aucun** fichier (erreur 403 ou 404)
- [ ] Une inscription avec une autre adresse : l'e-mail « Confirme ton adresse » arrive (regarder aussi les indésirables)
- [ ] Photo de profil envoyée et affichée
- [ ] Demande de vérification d'identité, puis validation dans **Admin → Identités** (les fichiers disparaissent après la décision)
- [ ] Table publiée, candidature depuis un second compte, acceptation, message dans le chat
- [ ] Le lendemain : **Admin → Journal** et le fichier `jttends_app/storage/logs/php-error.log` (vide ou absent = parfait)
- [ ] Mentions légales : adresse de contact complétée (voir § 13)

---

## 11. Problèmes fréquents

| Symptôme | Cause probable | Solution |
|---|---|---|
| « Dossier de l'application introuvable » | `jttends_app` mal placé | le remettre à l'un des deux emplacements de l'étape 6 |
| « config/config.php manquant » | fichier absent ou mal nommé | vérifier `jttends_app/config/config.php` |
| Page « Une erreur est survenue » | base injoignable, mot de passe faux… | lire `jttends_app/storage/logs/php-error.log` |
| Aucun e-mail reçu | identifiant ou clé SMTP Brevo faux, expéditeur non validé | vérifier § 7.3 et § 5, lire le journal (`SMTP : …`), puis **Brevo → Statistiques → Logs** |
| `SMTP : 535 Authentication failed` | mot de passe du compte au lieu de la clé SMTP | générer une clé SMTP (§ 5, étape 6) |
| E-mails en indésirables | domaine non authentifié dans Brevo | § 5, étapes 2 à 4 (DKIM, DMARC) |
| Les e-mails s'arrêtent dans la journée | quota gratuit (300/jour) atteint | Brevo → Utilisation ; passer à une offre payante si besoin |
| Photo refusée « Image illisible » | extension `gd` désactivée | § 3, configuration PHP |
| Erreur 500 dès la page d'accueil | version PHP trop ancienne | PHP 8.1 ou plus |
| Pas de rappels envoyés | Cron mal configuré | vérifier le chemin exact dans § 8 |

Pour demander de l'aide : envoyer le contenu de `php-error.log` **en retirant tout mot de passe**.

---

## 12. Plus tard : mettre à jour le site

Après une modification du code (testée en local avec `bash tests/e2e.sh`, puis poussée sur GitHub) :

1. Refaire l'**étape 2** (nouveau paquet).
2. Dans le Gestionnaire de fichiers, **remplacer uniquement** :

   | À remplacer | À ne **jamais** écraser |
   |---|---|
   | `index.php`, `.htaccess`, `css/`, `js/`, `assets/` (dossier du sous-domaine) | `uploads/avatars/` (photos des membres) |
   | `jttends_app/src/` | `jttends_app/config/config.php` (tes mots de passe) |
   | `jttends_app/cron/`, `jttends_app/bin/` | `jttends_app/storage/` (pièces en attente, journaux) |

3. **Si la base a changé** (nouvelle table ou colonne) : ne jamais réimporter `schema_hostinger.sql` (il **efface toutes les données**). Exécuter seulement la requête `ALTER TABLE …` de la modification, après une **sauvegarde** (phpMyAdmin → Exporter).
4. Refaire les vérifications du § 10 qui concernent la modification.

**Sauvegardes :** activer les sauvegardes automatiques dans hPanel, et exporter la base dans phpMyAdmin avant toute modification importante.

---

## 13. Plus tard : ce qu'on peut changer et où

| Je veux changer… | Où | Remarque |
|---|---|---|
| Le mot de passe de la base | d'abord hPanel, puis `config.php` → `db.pass` | les deux doivent être identiques |
| La clé SMTP Brevo (perdue ou compromise) | Brevo → SMTP & API : générer une nouvelle clé, supprimer l'ancienne, puis `config.php` → `mail.pass` | le site n'envoie plus rien tant que `config.php` n'est pas à jour |
| L'adresse d'envoi des e-mails | ajouter l'expéditeur dans Brevo, puis `config.php` → `mail.from` | l'adresse doit être sur le domaine authentifié |
| Le fournisseur d'e-mails | `config.php` → toute la partie `mail` | aucun changement de code : n'importe quel service SMTP convient |
| L'adresse du site (autre domaine) | `config.php` → `app.url` + SSL du nouveau domaine | les liens des e-mails en dépendent |
| L'adresse de contact légale | `src/Views/legal/mentions.php` | obligatoire avant d'ouvrir au public |
| Les textes légaux | `src/Views/legal/` (`cgu.php`, `confidentialite.php`…) | dater la mise à jour |
| Les restaurants | **Admin → Restaurants** | pas besoin de toucher au code |
| Les langues proposées | phpMyAdmin, table `languages` | ajouter une ligne (code, nom) |
| Les couleurs, polices, espacements | `design/tokens.json`, puis `php bin/build_tokens.php` | régénère `css/tokens.css` |
| Les règles (délais, nombre de places…) | constantes en haut de `src/Services/TableService.php` et `ApplicationService.php` | toujours vérifiées côté serveur ; relancer les tests |
| Masquer liens et numéros dans les candidatures | `config.php` → `moderation.mask_contacts_in_first_message => true` | à activer si des abus apparaissent |
| Un nouvel administrateur | requête SQL du § 9 avec son adresse | il doit d'abord s'inscrire |
| Retirer un administrateur | phpMyAdmin : `UPDATE users SET role = 'member' WHERE email = '…'` | garder au moins un admin actif |

**Ne pas activer** les intentions « rencontrer des gens » ou « rencontre amoureuse » par la base de données : elles sont volontairement refusées par le serveur et demandent un travail de sécurité supplémentaire (voir [CAHIER-DES-CHARGES.md](CAHIER-DES-CHARGES.md), phase 2).
