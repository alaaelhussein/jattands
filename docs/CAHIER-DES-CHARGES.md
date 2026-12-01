# jttends — Cahier des charges

> **Slogan : « Ensemble on peut aller plus loin »**

Document de cadrage du projet : produit, règles métier, sécurité, données personnelles et organisation.
L'installation et le déploiement sont décrits dans le [README](../README.md) et dans [DEPLOIEMENT.md](DEPLOIEMENT.md).

## 1. Présentation du projet

**jttends** est une application web qui aide les gens à se rencontrer et à sociabiliser autour d'un repas au restaurant, avec des **tables partagées**.

- Une personne, l'**hôte**, réserve une table dans un restaurant et la publie sur l'application en laissant **une ou plusieurs places ouvertes**.
- Elle choisit l'**intention de la table** (MVP : *juste manger* ou *échange de langues*).
- D'autres utilisateurs, les **candidats**, postulent avec leur profil (photo, âge, origine, langues).
- L'hôte **accepte ou refuse** : il garde **toujours le dernier mot**.
- Chacun **paie sa part** et commande à la carte. **Aucun paiement dans l'application.**

Pour l'hôte : points et badge d'hôte à chaque table partagée, éventuellement un petit geste offert par le restaurant.
Pour le candidat : ne pas manger seul, rencontrer des gens, pratiquer une langue, éventuellement une première sortie à prix réduit.

**Ce qui existe déjà :** Timeleft organise des dîners de six inconnus chaque mercredi dans plus de 200 villes. Chez eux, l'application choisit le groupe et le restaurant. **Chez jttends, c'est l'hôte qui choisit sa table et ses convives.** C'est la différence à garder au cœur du produit.

Contexte : projet personnel développé **en solo**, ville de lancement **Mulhouse**, destiné au portfolio et à un vrai test terrain.

## 2. Phase 0 — valider avant de coder

Avant d'écrire du code (ou en parallèle des semaines 1 et 2) :

- [ ] Créer un groupe WhatsApp « jttends Mulhouse » et y publier à la main de vraies tables (restaurant, date, places, intention).
- [ ] Contacter 3 à 5 restaurants de Mulhouse pour tester le principe (et le « petit geste » éventuel).
- [ ] Ne tester que **deux intentions** : *juste manger* et *échange de langues*.
- [ ] Noter : combien d'hôtes, combien de candidats, combien de tables réellement tenues, quels problèmes (annulations, no-show, malaise).
- [ ] Décision go / no-go avant la semaine 4 selon les résultats.

Les retours du test servent à ajuster les règles de la section 8.

## 3. Stack technique

| Couche | Choix |
|---|---|
| Front | HTML5, CSS3, JavaScript vanilla (fetch API), **mobile-first** |
| Back | PHP 8.x, PDO, architecture MVC simple, pas de framework |
| Base de données | MySQL / MariaDB |
| Temps réel | **Polling** (fetch toutes les 10 s) pour le chat de table. Pas de WebSocket (hébergement mutualisé) |
| Notifications | Email (SMTP) en MVP, Web Push en phase 2 |
| Images | Extension PHP GD : redimensionnement, conversion, **suppression des métadonnées EXIF** |
| Cartes | Leaflet + OpenStreetMap (phase 2) |
| Vérification d'identité | **Manuelle** en MVP (voir section 10), prestataire spécialisé en phase 2 |
| Versioning | Git / GitHub |
| Maquettes | Figma |
| Hébergement | Hostinger (sous-domaine, ex. `jttand.alaaelhussein.fr`) |

Contraintes : rester sur cette stack, ne pas introduire de framework front (React, Vue) ni de dépendance lourde sans demande explicite.

## 4. Rôles

- **Visiteur** : voit la page d'accueil et le principe, ne voit pas les tables ni les profils.
- **Membre** : compte créé, e-mail confirmé, 18 ans ou plus. Peut compléter son profil et demander la vérification d'identité.
- **Membre vérifié** : identité validée. **Seul rôle autorisé à publier une table ou à candidater.**
- **Hôte** : un membre vérifié qui publie une table (le rôle n'est pas permanent, il dépend de la table).
- **Admin** : modère, valide les identités, traite les signalements. Voir section 11.
- **Restaurant partenaire** (phase 2) : espace pour voir les tables prévues chez lui et proposer son geste.

## 5. Parcours utilisateur

**Hôte**
1. Crée un compte, confirme son e-mail, complète son profil, fait vérifier son identité.
2. Réserve lui-même une table dans un restaurant, puis la publie : restaurant, date et heure, nombre de places ouvertes, intention, filtres (tranche d'âge, langue), petit mot.
3. Reçoit les candidatures par e-mail et dans l'application, consulte les profils.
4. Accepte ou refuse. Un groupe de discussion s'ouvre avec les personnes acceptées.
5. Après le repas, confirme la tenue de la table et gagne ses points.

**Candidat**
1. Même inscription et même vérification.
2. Parcourt les tables de sa ville, filtre par date, intention, langue.
3. Postule avec un court message. Peut retirer sa candidature.
4. S'il est accepté, accède au groupe de discussion, reçoit les rappels.
5. Vient, paie sa part, confirme sa présence.

## 6. Fonctionnalités

### MVP (priorité haute)
- [x] Inscription (date de naissance obligatoire, **refus si moins de 18 ans**), connexion, confirmation d'e-mail
- [x] Profil : photo (visage visible), prénom, âge calculé, origine (optionnelle, voir section 10), langues parlées avec niveau, langues à pratiquer, présentation courte
- [x] **Vérification d'identité manuelle** (envoi d'une pièce et d'un selfie, relecture par l'admin, suppression ensuite)
- [x] Restaurants : liste (Mulhouse au départ), ajout par l'admin ou proposé par un membre vérifié puis validé
- [x] Publier une table : restaurant, date, heure, places ouvertes, intention, filtres âge et langue
- [x] Liste et recherche des tables (ville, date, intention, langue) + fiche de table avec profil de l'hôte
- [x] Candidater avec un message, retirer sa candidature
- [x] L'hôte accepte ou refuse (**dernier mot toujours à l'hôte**), gestion automatique des places restantes
- [x] Les filtres de l'hôte sont appliqués : un candidat hors filtre ne peut pas postuler
- [x] Chat de groupe de la table, ouvert seulement aux personnes acceptées
- [x] Notifications e-mail : nouvelle candidature, acceptée, refusée, table modifiée, table annulée, rappels 24 h et 2 h avant
- [x] Annulation et modification de dernière minute encadrées (section 8)
- [x] Confirmation de présence après la table, points et badge d'hôte
- [x] **Signalement** d'un profil, d'une table ou d'un message, et **blocage** d'un membre
- [x] Espace admin (section 11)
- [x] Pages légales : CGU, politique de confidentialité, mentions légales, règles de sécurité

### Phase 2
- [ ] Intention « rencontrer des gens »
- [ ] Vérification d'identité via un prestataire spécialisé
- [ ] Espace restaurant partenaire et offres (geste de l'hôte, première sortie à prix réduit)
- [ ] Notifications Web Push
- [ ] Carte des tables (Leaflet)
- [ ] Avis privés après la table, niveaux de badge
- [ ] Autres villes

### Plus tard (hors périmètre pour l'instant)
- [ ] Intention « rencontre amoureuse » : ne pas implémenter sans demande explicite. Elle exigera un opt-in séparé et des protections supplémentaires.
- [ ] Application mobile

## 7. Base de données (schéma de base)

```sql
users (
  id, email UNIQUE, password_hash,
  role ENUM('member','admin') DEFAULT 'member',
  status ENUM('active','suspended','banned') DEFAULT 'active',
  first_name, birth_date,                      -- l'âge se calcule, on ne le stocke pas
  city, bio, photo_path,
  origin_label NULL,                           -- facultatif, saisi librement par l'utilisateur
  identity_status ENUM('unverified','pending','verified','rejected') DEFAULT 'unverified',
  identity_verified_at NULL,
  email_verified_at NULL,
  host_points INT DEFAULT 0, hosted_count INT DEFAULT 0,
  attended_count INT DEFAULT 0,
  late_cancel_count INT DEFAULT 0, no_show_count INT DEFAULT 0,
  last_login_at NULL, created_at, updated_at
)

languages (
  code PK, label                               -- 'fr', 'ar', 'en', ...
)

user_languages (
  user_id, language_code,
  kind ENUM('spoken','learning'),
  level ENUM('native','fluent','intermediate','beginner'),
  PRIMARY KEY (user_id, language_code, kind)
)

restaurants (
  id, name, address, postal_code, city, latitude NULL, longitude NULL,
  phone NULL, website NULL,
  is_partner BOOL DEFAULT 0, partner_offer NULL,
  status ENUM('pending','approved','hidden') DEFAULT 'pending',
  created_by, created_at
)

shared_tables (                                -- "table" est un mot réservé SQL
  id, host_id, restaurant_id,
  starts_at DATETIME,
  total_seats TINYINT,                         -- hôte compris
  open_seats TINYINT,                          -- places à pourvoir au départ
  intention ENUM('eat','language_exchange','meet','dating') DEFAULT 'eat',  -- MVP : 'eat' et 'language_exchange' seulement
  min_age NULL, max_age NULL,
  required_language NULL,                      -- code langue exigé des candidats
  description,
  reservation_confirmed BOOL DEFAULT 0,        -- l'hôte certifie avoir réservé
  status ENUM('open','full','closed','cancelled','completed') DEFAULT 'open',
  cancelled_at NULL, completed_at NULL,
  created_at, updated_at
)

table_languages (                              -- langues proposées à l'échange
  table_id, language_code, PRIMARY KEY (table_id, language_code)
)

applications (
  id, table_id, applicant_id, message,
  status ENUM('pending','accepted','refused','withdrawn','removed') DEFAULT 'pending',
  decided_at NULL, created_at,
  UNIQUE (table_id, applicant_id)
)

attendance (
  table_id, user_id,
  host_confirmed ENUM('unknown','present','absent') DEFAULT 'unknown',
  self_confirmed ENUM('unknown','present','absent') DEFAULT 'unknown',
  PRIMARY KEY (table_id, user_id)
)

table_messages (
  id, table_id, sender_id, content, created_at
)

blocks (
  blocker_id, blocked_id, created_at, PRIMARY KEY (blocker_id, blocked_id)
)

reports (
  id, reporter_id, reported_user_id NULL, table_id NULL, message_id NULL,
  reason ENUM('harassment','inappropriate_behavior','fake_profile','no_show','unsafe','spam','other'),
  details,
  status ENUM('open','reviewing','resolved','dismissed') DEFAULT 'open',
  handled_by NULL, resolution_note NULL,
  created_at, resolved_at NULL
)

identity_verifications (
  id, user_id,
  document_path NULL, selfie_path NULL,        -- fichiers supprimés après relecture
  status ENUM('pending','approved','rejected') DEFAULT 'pending',
  reviewed_by NULL, reviewed_at NULL, rejection_reason NULL,
  files_deleted_at NULL, created_at
)

notifications (
  id, user_id, type, payload JSON, read_at NULL, emailed_at NULL, created_at
)

admin_logs (
  id, admin_id, action, target_type, target_id, details NULL,
  ip_address, created_at
)
```

Index recommandés : `shared_tables(status, starts_at, restaurant_id)`, `applications(table_id, status)`, `applications(applicant_id, status)`, `table_messages(table_id, id)`, `reports(status, created_at)`, `users(identity_status)`, `user_languages(language_code, kind)`.

## 8. Règles métier

**Création d'une table**
- Réservée aux membres vérifiés, non suspendus.
- L'hôte coche « j'ai réservé cette table » (`reservation_confirmed`).
- Date au minimum **2 h dans le futur**, au maximum 60 jours.
- Table de 2 à 8 personnes, hôte compris, 1 à 5 places ouvertes.
- L'intention `language_exchange` demande au moins une langue dans `table_languages`.
- Les intentions `meet` et `dating` existent dans l'ENUM mais sont **refusées côté serveur** tant qu'elles ne sont pas activées.
- Maximum 3 tables ouvertes en même temps par hôte.

**Filtres de l'hôte**
- Seuls filtres autorisés : **tranche d'âge** et **langue**.
- **Interdit** : tout filtre sur l'origine, la religion, l'apparence, le sexe ou tout autre critère discriminatoire. Ne pas en ajouter, même si on le demande.

**Candidature**
- Réservée aux membres vérifiés qui respectent les filtres de la table.
- Une seule candidature par table. Maximum 3 candidatures en attente à la fois.
- Impossible de candidater à deux tables qui se chevauchent dans le temps, ni à une table dont l'hôte a bloqué le candidat (et inversement).
- L'hôte **accepte ou refuse sans avoir à se justifier**. Le refus est annoncé de façon neutre.
- Quand `places acceptées = open_seats`, la table passe à `full` et les autres candidatures en attente sont refusées automatiquement avec un message neutre.
- Si une personne acceptée se retire, la table repasse à `open`.

**Modification et annulation de dernière minute**
- Modification du restaurant, de la date ou de l'heure : possible jusqu'à **3 h avant**. Tous les acceptés sont prévenus et peuvent se retirer **sans pénalité**.
- Moins de 3 h avant : modification bloquée, seule l'annulation reste possible.
- Annulation par l'hôte : tous les acceptés sont prévenus immédiatement. Si elle a lieu à **moins de 24 h**, elle compte dans `late_cancel_count`.
- Retrait d'un candidat accepté : gratuit jusqu'à 24 h avant, ensuite compté dans `late_cancel_count`.
- Absence sans prévenir : `no_show_count` (confirmé par l'hôte et recoupé avec la déclaration de la personne).

**Fiabilité, points et badges**
- Une table est `completed` quand l'hôte la confirme **et** qu'au moins un invité confirme sa présence (anti-triche).
- L'hôte gagne des points par table réellement tenue. Badges par paliers (ex. 1, 5, 15 tables).
- Seuils d'alerte : 3 annulations tardives ou 2 absences → avertissement ; au-delà → suspension à examiner par l'admin.

**Chat**
- Ouvert seulement aux hôtes et aux personnes acceptées de la table, fermé 24 h après la table.
- Aucun échange privé entre inconnus avant acceptation. Pas de partage de numéro imposé.

## 9. Sécurité et confiance

La confiance entre inconnus est le risque central du produit.

- Application **réservée aux 18 ans et plus** : contrôle à l'inscription et via la pièce d'identité.
- **Lieu public uniquement** : une table est toujours dans un restaurant.
- Rappel de sécurité affiché avant chaque candidature et dans les e-mails : lieu public, ne pas partager son adresse, prévenir un proche, partir à tout moment.
- Bouton **Signaler** visible sur chaque profil, table et message. Un blocage masque réciproquement les deux membres.
- Un profil ne devient visible des autres qu'une fois **vérifié**.
- Requêtes SQL **uniquement via PDO préparé**, jamais de concaténation.
- `password_hash()` / `password_verify()`, limitation des tentatives de connexion (par IP et par e-mail).
- Échappement de toute sortie HTML (`htmlspecialchars`), protection **CSRF** sur toutes les actions POST.
- Sessions sécurisées (`httponly`, `samesite`, `secure` en production), régénération de l'ID à la connexion.
- Contrôle d'appartenance **côté serveur** à chaque action : seul l'hôte gère sa table, seule la personne acceptée lit le chat, seul l'admin accède à `/admin`.
- Photos : vérification du type MIME réel, taille maximale, **re-encodage avec GD** (supprime EXIF et GPS), nom de fichier aléatoire.
- Messages et textes libres limités en longueur, filtrage des liens et des coordonnées dans le premier message si abus constaté.
- Un utilisateur `suspended` ou `banned` ne peut plus se connecter, ses sessions sont invalidées, ses tables ouvertes sont annulées avec prévenance des participants.
- Un admin ne peut pas se supprimer ni se rétrograder ; toujours garder au moins un admin actif.
- Ne jamais committer `config/config.php` ni les identifiants SMTP.

## 10. Données personnelles, vérification d'identité et RGPD

Le projet manipule des données sensibles. Règles à respecter :

- **Pièce d'identité et selfie** : stockés dans `storage/identity/` (hors racine web, jamais servis directement), accessibles uniquement à l'admin via un script qui contrôle les droits. **Supprimés dès la décision** (et au plus tard 7 jours) par `cron/cleanup.php`. On ne conserve que le statut (`verified`, `rejected`) et la date.
- Ne demander que ce qui est nécessaire pour confirmer l'âge et l'identité (l'admin n'a pas besoin de stocker le numéro du document).
- **Origine** : champ **facultatif**, libre, choisi et affiché par l'utilisateur lui-même (par exemple un pays ou une ville). L'origine est une donnée sensible : pas de collecte obligatoire, pas de filtre dessus, pas de statistiques dessus, consentement explicite dans le formulaire.
- Droit d'accès, de rectification et de **suppression du compte** (efface profil, photo, messages, candidatures ; conserve uniquement ce que la loi ou un litige de sécurité impose).
- Politique de confidentialité claire, CGU qui interdisent le harcèlement, la discrimination et la sollicitation commerciale, mentions légales.
- Durée de conservation : messages de table effacés après quelques mois, signalements gardés le temps nécessaire.
- En phase 2, privilégier un **prestataire de vérification d'identité** plutôt que stocker soi-même les pièces.

## 11. Espace admin

Accessible sur `/admin`, **réservé au rôle `admin`**. Le premier compte admin est créé via un script CLI ou `seed.sql`, jamais via l'inscription publique.

**Tableau de bord (`/admin`)**
- Nombre d'**utilisateurs inscrits** : total, vérifiés, en attente de vérification, suspendus
- Nouvelles inscriptions : aujourd'hui, 7 jours, 30 jours (courbe Chart.js)
- Tables : ouvertes, complètes, tenues, annulées ; taux de remplissage
- Candidatures : en attente, acceptées, refusées, taux d'acceptation
- Taux d'annulation tardive et d'absence
- Signalements ouverts, vérifications d'identité en attente
- Tables par restaurant et par intention
- Dernières activités

**Vérifications d'identité (`/admin/identity`)**
- File des demandes `pending` : pièce et selfie affichés, approuver ou refuser (avec motif), suppression des fichiers après décision

**Utilisateurs (`/admin/users`)**
- Tableau paginé : recherche, filtres (statut, vérification), tri
- Fiche : profil, tables hébergées, candidatures, fiabilité, signalements reçus
- Actions : avertir, suspendre / réactiver, bannir, supprimer le compte (avec confirmation), export CSV

**Tables et restaurants (`/admin/tables`, `/admin/restaurants`)**
- Voir et annuler une table, valider ou masquer un restaurant, marquer un partenaire

**Signalements (`/admin/reports`)**
- File de signalements avec statut, traitement, note de résolution, action associée

**Journal d'audit (`/admin/logs`)**
- Chaque action admin est enregistrée dans `admin_logs` avec l'admin, la cible, la date et l'IP

## 12. API (JSON)

| Méthode | Route | Rôle |
|---|---|---|
| POST | `/api/auth/register` | Inscription (refus si moins de 18 ans) |
| POST | `/api/auth/login` | Connexion |
| GET/PUT | `/api/me` | Mon profil |
| POST | `/api/me/photo` | Envoyer ma photo |
| PUT | `/api/me/languages` | Mes langues |
| POST | `/api/me/identity` | Demander la vérification |
| GET | `/api/tables` | Liste (`?city=&date=&intention=&language=&page=`) |
| POST | `/api/tables` | Publier une table (membre vérifié) |
| GET | `/api/tables/{id}` | Fiche de la table |
| PUT | `/api/tables/{id}` | Modifier (hôte, règle des 3 h) |
| POST | `/api/tables/{id}/cancel` | Annuler (hôte) |
| POST | `/api/tables/{id}/apply` | Candidater |
| POST | `/api/tables/{id}/withdraw` | Retirer sa candidature |
| GET | `/api/tables/{id}/applications` | Candidatures (hôte) |
| POST | `/api/applications/{id}/accept` | Accepter (hôte) |
| POST | `/api/applications/{id}/refuse` | Refuser (hôte) |
| GET/POST | `/api/tables/{id}/messages` | Chat (acceptés seulement, polling) |
| POST | `/api/tables/{id}/attendance` | Confirmer la tenue / ma présence |
| POST | `/api/reports` | Signaler |
| POST | `/api/blocks/{userId}` | Bloquer / débloquer |
| GET | `/api/restaurants` | Restaurants approuvés |
| POST | `/api/restaurants` | Proposer un restaurant |

Routes admin (auth + rôle `admin` obligatoires) : `/api/admin/stats`, `/api/admin/users`, `/api/admin/users/{id}/suspend`, `/api/admin/identity`, `/api/admin/identity/{id}/approve|reject`, `/api/admin/tables`, `/api/admin/restaurants`, `/api/admin/reports`, `/api/admin/logs`, `/api/admin/users/export`.

Réponses en JSON avec codes HTTP corrects (200, 201, 400, 401, 403, 404, 409, 422, 429).

## 13. Notifications

- Création d'une ligne dans `notifications` à chaque événement, puis envoi d'un e-mail par `NotificationService`.
- Événements : nouvelle candidature, acceptée, refusée, table modifiée, table annulée, rappel 24 h, rappel 2 h, vérification d'identité traitée, avertissement.
- `cron/send_reminders.php` tourne **toutes les 10 minutes** ; chaque rappel est envoyé **une seule fois**.
- Les e-mails ne contiennent jamais de pièce d'identité ni d'information inutile sur les autres participants.

## 14. Conventions de code

- Code, variables, fonctions, tables et colonnes en **anglais**. Commentaires et textes d'interface en **français**.
- PHP : PSR-12, types déclarés, `declare(strict_types=1);`.
- JS : `const`/`let`, fonctions courtes, pas de `var`, `fetch` + `async/await`.
- Un contrôleur = une responsabilité ; la logique métier va dans `Services/`.
- Toute règle de la section 8 doit être appliquée **côté serveur**, jamais seulement dans l'interface.
- Commits : `feat:`, `fix:`, `docs:`, `refactor:`, `test:`.
- Une fonctionnalité = une branche `feature/nom`, merge sur `main` une fois testée.

## 15. Planning indicatif (solo, ~10 semaines)

| Semaines | Objectif |
|---|---|
| 1 | Phase 0 (groupe WhatsApp, restaurants), cadrage, maquettes Figma mobile-first, schéma BDD, seed |
| 2 | Inscription 18+, confirmation e-mail, profil (photo, langues, origine facultative) |
| 3 | Vérification d'identité manuelle (envoi, relecture admin, suppression des fichiers) |
| 4 | Restaurants, publication d'une table avec intention et filtres |
| 5 | Liste, recherche et fiche de table |
| 6 | Candidatures : postuler, accepter, refuser, gestion des places |
| 7 | Chat de table, notifications e-mail, rappels par cron |
| 8 | Modification et annulation de dernière minute, présence, fiabilité, points et badges |
| 9 | Signalement, blocage, espace admin complet |
| 10 | Sécurité, pages légales, tests, déploiement, **pilote réel à Mulhouse** |

Règle solo : finir chaque étape avant de passer à la suivante. En cas de retard, couper la phase 2 et garder un MVP propre.

## 16. Risques identifiés

| Risque | Réponse prévue |
|---|---|
| Démarrage : il faut des hôtes **et** des candidats dans la même ville au même moment | Lancer uniquement à Mulhouse, tester d'abord avec le groupe WhatsApp, viser quelques tables par semaine |
| Trois acteurs à faire coopérer (hôte, candidat, restaurant) | MVP sans restaurant dans la boucle : l'hôte réserve lui-même ; le partenariat vient en phase 2 |
| Modification de réservation à la dernière minute | Règle des 3 h, notifications immédiates, retrait sans pénalité, score de fiabilité |
| Sécurité et confiance entre inconnus | Identité vérifiée, 18+, lieu public, signalement, blocage, modération admin |
| Données sensibles (identité, origine) | Suppression rapide des pièces, origine facultative et non filtrable, RGPD |

