#!/usr/bin/env bash
# jttends — tests de bout en bout de l'API et des règles métier, contre la stack Docker.
#
#   docker compose up -d
#   bash tests/e2e.sh            # remet la base à l'état du seed, puis teste
#
# Prérequis : bash, curl, et PHP en local (seulement pour fabriquer les images de test,
# sinon les tests d'upload sont lancés dans le conteneur).
set -u
cd "$(dirname "$0")/.."
ROOT=$(pwd)
B=${BASE_URL:-http://localhost:8080}
D=$(mktemp -d)
trap 'rm -rf "$D"' EXIT
# Chemin lisible par curl.exe sous Windows (Git Bash) ; inchangé sous Linux/macOS.
F=$(cygpath -m "$D" 2>/dev/null || echo "$D")
PASS=0; FAIL=0

sql() { docker compose exec -T db mariadb -ujttends -pjttends-dev --default-character-set=utf8mb4 jttends -N -e "$1"; }

echo "Réinitialisation de la base…"
docker compose exec -T db sh -c 'mariadb -uroot -proot-dev < /docker-entrypoint-initdb.d/01-schema.sql && mariadb -uroot -proot-dev jttends < /docker-entrypoint-initdb.d/02-seed.sql'

# Sessions : un fichier de cookies et un jeton CSRF par utilisateur
token() { curl -s -c "$D/$1" -b "$D/$1" "$B/" | grep -o 'name="csrf-token" content="[^"]*"' | sed 's/.*content="//;s/"//' > "$D/$1.csrf"; }
api() { # utilisateur méthode chemin [json] — le corps passe par stdin (UTF-8 intact sous Windows)
  local body=${4:-}
  if [ -n "$body" ]; then
    printf '%s' "$body" | curl -s -c "$D/$1" -b "$D/$1" -X "$2" -H "X-CSRF-Token: $(cat "$D/$1.csrf")" \
      -H 'Content-Type: application/json' --data-binary @- -w '\n%{http_code}' "$B$3"
  else
    curl -s -c "$D/$1" -b "$D/$1" -X "$2" -H "X-CSRF-Token: $(cat "$D/$1.csrf")" -w '\n%{http_code}' "$B$3"
  fi
}
upload() { local u=$1 p=$2; shift 2; curl -s -b "$D/$u" -c "$D/$u" -H "X-CSRF-Token: $(cat "$D/$u.csrf")" "$@" -w '\n%{http_code}' "$B$p"; }
page() { curl -s -b "$D/$1" -o /dev/null -w '\n%{http_code}' "$B$2"; }
check() { # libellé code_attendu sortie
  local code; code=$(echo "$3" | tail -n1)
  if [ "$code" = "$2" ]; then PASS=$((PASS+1)); echo "OK   $1"; else FAIL=$((FAIL+1)); echo "FAIL $1 : attendu $2, reçu $code -> $(echo "$3" | head -n1 | cut -c1-200)"; fi
}
assert() { # libellé condition(0/1)
  if [ "$2" = "0" ]; then PASS=$((PASS+1)); echo "OK   $1"; else FAIL=$((FAIL+1)); echo "FAIL $1"; fi
}
login() { token "$1"; check "Connexion $1" 200 "$(api "$1" POST /api/auth/login "{\"email\":\"$2\",\"password\":\"$3\"}")"; token "$1"; }

echo; echo "== Authentification et sécurité"
login admin admin@jttends.local Admin-jttends-2026
login samira samira@jttends.local Membre-jttends-2026
login leo leo@jttends.local Membre-jttends-2026
login karim karim@jttends.local Membre-jttends-2026
login ines ines@jttends.local Membre-jttends-2026
token anon
check "CSRF absent refusé" 403 "$(curl -s -b "$D/karim" -X POST -H 'Content-Type: application/json' -d '{}' -w '\n%{http_code}' "$B/api/tables/2/apply")"
check "JSON illisible refusé" 400 "$(api karim POST /api/tables/2/apply '{pas du json')"
check "API sans connexion" 401 "$(api anon GET /api/tables)"
check "Admin refusé à un membre" 403 "$(api karim GET /api/admin/stats)"
check "Mauvais mot de passe" 422 "$(api anon POST /api/auth/login '{"email":"karim@jttends.local","password":"faux"}')"
check "Moins de 18 ans refusé" 422 "$(api anon POST /api/auth/register "{\"email\":\"jeune@test.fr\",\"password\":\"motdepasse123\",\"first_name\":\"Jeune\",\"birth_date\":\"$(date -d '-17 years' +%Y-%m-%d)\",\"accept_terms\":true}")"
token newbie
check "Inscription adulte" 201 "$(api newbie POST /api/auth/register '{"email":"nouveau@test.fr","password":"motdepasse123","first_name":"Nora","birth_date":"1995-05-05","accept_terms":true}')"
check "E-mail déjà utilisé" 422 "$(api anon POST /api/auth/register '{"email":"nouveau@test.fr","password":"motdepasse123","first_name":"Nora","birth_date":"1995-05-05","accept_terms":true}')"

echo; echo "== Tables et candidatures"
check "Liste des tables" 200 "$(api karim GET '/api/tables?intention=eat')"
check "Fiche table" 200 "$(api karim GET /api/tables/2)"
check "Non vérifiée ne candidate pas" 403 "$(api ines POST /api/tables/2/apply '{"message":"Bonjour"}')"
check "Candidature avec accents" 201 "$(api karim POST /api/tables/2/apply '{"message":"Avec plaisir pour ce déjeuner !"}')"
check "Double candidature refusée" 409 "$(api karim POST /api/tables/2/apply '{"message":"Encore"}')"
check "Filtre d'âge respecté (25-45)" 201 "$(api karim POST /api/tables/3/apply '{"message":"Partant pour la winstub"}')"
check "L'hôte ne candidate pas chez lui" 403 "$(api leo POST /api/tables/2/apply '{"message":"moi"}')"
check "Candidatures visibles par l'hôte" 200 "$(api leo GET /api/tables/2/applications)"
check "Candidatures cachées aux autres" 403 "$(api samira GET /api/tables/2/applications)"
APP=$(sql "SELECT id FROM applications WHERE table_id=2 AND applicant_id=4")
check "Seul l'hôte accepte" 403 "$(api samira POST "/api/applications/$APP/accept")"
check "L'hôte accepte" 200 "$(api leo POST "/api/applications/$APP/accept")"
check "Deuxième candidature" 201 "$(api samira POST /api/tables/2/apply '{"message":"Je viens aussi !"}')"
APP2=$(sql "SELECT id FROM applications WHERE table_id=2 AND applicant_id=2")
OUT=$(api leo POST "/api/applications/$APP2/accept"); check "Dernière place acceptée" 200 "$OUT"
assert "La table passe à complète" "$(echo "$OUT" | grep -q '"table_status":"full"'; echo $?)"
check "Table complète : candidature refusée" 403 "$(api admin POST /api/tables/2/apply '{"message":"x"}')"
check "Retrait gratuit à plus de 24 h" 200 "$(api karim POST /api/tables/2/withdraw)"
assert "La table repasse à ouverte" "$([ "$(sql 'SELECT status FROM shared_tables WHERE id=2')" = open ]; echo $?)"
assert "Pas d'annulation tardive comptée" "$([ "$(sql 'SELECT late_cancel_count FROM users WHERE id=4')" = 0 ]; echo $?)"

echo; echo "== Publication"
D3=$(date -d '+5 days' +%Y-%m-%d)
pub() { echo "{\"restaurant_id\":${1},\"date\":\"${2}\",\"time\":\"${3}\",\"total_seats\":${4},\"open_seats\":${5},\"intention\":\"${6}\",\"languages\":${7},\"reservation_confirmed\":${8}}"; }
check "Intention dating refusée" 422 "$(api samira POST /api/tables "$(pub 2 "$D3" 20:00 4 2 dating '[]' true)")"
check "Intention meet refusée" 422 "$(api samira POST /api/tables "$(pub 2 "$D3" 20:00 4 2 meet '[]' true)")"
check "Moins de 2 h avant refusé" 422 "$(api samira POST /api/tables "$(pub 2 "$(date +%Y-%m-%d)" "$(date -d '+1 hour' +%H:%M)" 4 2 eat '[]' true)")"
check "Plus de 60 jours refusé" 422 "$(api samira POST /api/tables "$(pub 2 "$(date -d '+70 days' +%Y-%m-%d)" 20:00 4 2 eat '[]' true)")"
check "Échange sans langue refusé" 422 "$(api samira POST /api/tables "$(pub 2 "$D3" 20:00 4 2 language_exchange '[]' true)")"
check "Sans réservation refusé" 422 "$(api samira POST /api/tables "$(pub 2 "$D3" 20:00 4 2 eat '[]' false)")"
check "Places > taille refusé" 422 "$(api samira POST /api/tables "$(pub 2 "$D3" 20:00 3 3 eat '[]' true)")"
check "Table de 9 refusée" 422 "$(api samira POST /api/tables "$(pub 2 "$D3" 20:00 9 2 eat '[]' true)")"
OUT=$(api samira POST /api/tables "{\"restaurant_id\":3,\"date\":\"$D3\",\"time\":\"20:00\",\"total_seats\":4,\"open_seats\":2,\"intention\":\"language_exchange\",\"languages\":[\"en\",\"de\"],\"min_age\":\"\",\"max_age\":\"\",\"required_language\":\"\",\"description\":\"<script>alert(1)</script> On parle anglais\",\"reservation_confirmed\":true}")
check "Publication valide" 201 "$OUT"
NEWT=$(echo "$OUT" | head -n1 | sed 's/.*"id":\([0-9]*\).*/\1/')
check "Non vérifiée ne publie pas" 403 "$(api ines POST /api/tables '{}')"
check "Modification à plus de 3 h" 200 "$(api samira PUT "/api/tables/$NEWT" "{\"restaurant_id\":1,\"date\":\"$D3\",\"time\":\"20:30\",\"description\":\"Changement de lieu\"}")"
check "Modification refusée à un autre" 403 "$(api leo PUT "/api/tables/$NEWT" '{"description":"pirate"}')"
assert "Pas de XSS sur la fiche" "$(curl -s -b "$D/karim" "$B/tables/$NEWT" | grep -q '<script>alert'; [ $? -ne 0 ]; echo $?)"

echo; echo "== Chat, signalement, blocage"
check "Chat lu par un participant" 200 "$(api karim GET '/api/tables/1/messages?after=0')"
check "Chat interdit aux autres" 403 "$(api leo GET '/api/tables/1/messages?after=0')"
check "Message envoyé" 201 "$(api karim POST /api/tables/1/messages '{"content":"On se retrouve devant ?"}')"
check "Message vide refusé" 422 "$(api karim POST /api/tables/1/messages '{"content":"  "}')"
MSG=$(sql "SELECT id FROM table_messages WHERE sender_id=2 LIMIT 1")
check "Signaler un message lu" 201 "$(api karim POST /api/reports "{\"message_id\":$MSG,\"reason\":\"spam\",\"details\":\"test\"}")"
check "Signaler un message jamais lu refusé" 403 "$(api leo POST /api/reports "{\"message_id\":$MSG,\"reason\":\"spam\"}")"
check "Signaler une table" 201 "$(api karim POST /api/reports '{"table_id":3,"reason":"other","details":"test"}')"
check "Bloquer un membre" 200 "$(api karim POST /api/blocks/3)"
check "Ses tables deviennent invisibles" 404 "$(api karim GET /api/tables/3)"
check "Débloquer" 200 "$(api karim POST /api/blocks/3)"

echo; echo "== Profil, photo, origine"
check "Origine sans consentement refusée" 422 "$(api ines PUT /api/me '{"first_name":"Inès","city":"Mulhouse","bio":"","origin_label":"Lyon","origin_consent":false}')"
check "Profil enregistré (accents)" 200 "$(api ines PUT /api/me '{"first_name":"Inès","city":"Mulhouse","bio":"Bonjour","origin_label":"","origin_consent":false}')"
check "Langues" 200 "$(api ines PUT /api/me/languages '{"spoken":{"fr":"native","en":""},"learning":["de"]}')"
check "Profil non vérifié invisible" 404 "$(page karim /membres/5)"
docker compose exec -T app php -r '$i=imagecreatetruecolor(800,600); imagefill($i,0,0,imagecolorallocate($i,200,120,90)); imagejpeg($i,"/tmp/t.jpg",90); imagepng($i,"/tmp/t.png");'
docker compose cp app:/tmp/t.jpg "$D/test.jpg" >/dev/null 2>&1; docker compose cp app:/tmp/t.png "$D/test.png" >/dev/null 2>&1
printf 'GPSLatitude secret' >> "$D/test.jpg"
echo '<?php echo "pwned";' > "$D/evil.jpg"
OUT=$(upload ines /api/me/photo -F "photo=@$F/test.jpg;type=image/jpeg"); check "Photo acceptée" 200 "$OUT"
NAME=$(echo "$OUT" | head -n1 | sed 's/.*avatars\/\([a-f0-9]*\.jpg\).*/\1/')
assert "Métadonnées supprimées (re-encodage GD)" "$(grep -q GPSLatitude "$ROOT/public/uploads/avatars/$NAME"; [ $? -ne 0 ]; echo $?)"
check "Script PHP déguisé en JPEG refusé" 422 "$(upload ines /api/me/photo -F "photo=@$F/evil.jpg;type=image/jpeg")"

echo; echo "== Vérification d'identité"
check "Pièce sans selfie refusée" 422 "$(upload ines /api/me/identity -F "document=@$F/test.jpg;type=image/jpeg")"
check "Demande envoyée" 201 "$(upload ines /api/me/identity -F "document=@$F/test.jpg;type=image/jpeg" -F "selfie=@$F/test.png;type=image/png")"
check "Seconde demande refusée" 409 "$(upload ines /api/me/identity -F "document=@$F/test.jpg" -F "selfie=@$F/test.png")"
IDV=$(sql "SELECT id FROM identity_verifications WHERE user_id=5 ORDER BY id DESC LIMIT 1")
DOC=$(sql "SELECT document_path FROM identity_verifications WHERE id=$IDV")
check "Pièce inaccessible par URL" 404 "$(page anon "/storage/identity/$DOC")"
check "Pièce refusée à un membre" 403 "$(page karim "/admin/identity/$IDV/document")"
check "Pièce visible par l'admin" 200 "$(page admin "/admin/identity/$IDV/document")"
check "Refus sans motif impossible" 422 "$(api admin POST "/api/admin/identity/$IDV/reject" '{"reason":""}')"
check "Admin approuve" 200 "$(api admin POST "/api/admin/identity/$IDV/approve")"
assert "Fichiers supprimés après décision" "$([ -z "$(ls "$ROOT/storage/identity" | grep jpg)" ]; echo $?)"
check "Membre vérifié peut candidater" 201 "$(api ines POST /api/tables/1/apply '{"message":"Bonjour, je parle anglais."}')"

echo; echo "== Présence, points, anti-triche"
sql "INSERT INTO shared_tables (id, host_id, restaurant_id, starts_at, total_seats, open_seats, intention, description, reservation_confirmed, status) VALUES (90, 2, 2, DATE_SUB(NOW(), INTERVAL 5 HOUR), 3, 2, 'eat', 'Table passée', 1, 'closed');
     INSERT INTO applications (table_id, applicant_id, message, status) VALUES (90, 4, 'ok', 'accepted'), (90, 5, 'ok', 'accepted');
     INSERT INTO attendance (table_id, user_id) VALUES (90,2),(90,4),(90,5);"
check "Présence avant le repas refusée" 409 "$(api karim POST /api/tables/1/attendance '{"present":"present"}')"
check "L'hôte confirme" 200 "$(api samira POST /api/tables/90/attendance '{"guests":{"4":"present","5":"absent"}}')"
assert "Hôte seul : table pas encore tenue" "$([ "$(sql 'SELECT status FROM shared_tables WHERE id=90')" = closed ]; echo $?)"
check "Un invité confirme" 200 "$(api karim POST /api/tables/90/attendance '{"present":"present"}')"
assert "Table tenue, +10 points" "$([ "$(sql 'SELECT CONCAT(t.status, u.host_points) FROM shared_tables t JOIN users u ON u.id=t.host_id WHERE t.id=90')" = completed20 ]; echo $?)"
assert "Absence comptée" "$([ "$(sql 'SELECT no_show_count FROM users WHERE id=5')" = 1 ]; echo $?)"
api karim POST /api/tables/90/attendance '{"present":"present"}' > /dev/null
assert "Points non recomptés" "$([ "$(sql 'SELECT host_points FROM users WHERE id=2')" = 20 ]; echo $?)"

echo; echo "== Rappels (cron)"
sql "INSERT INTO shared_tables (id, host_id, restaurant_id, starts_at, total_seats, open_seats, intention, description, reservation_confirmed, status) VALUES (91, 3, 2, DATE_ADD(NOW(), INTERVAL 20 HOUR), 3, 2, 'eat', 'Demain', 1, 'open');
     INSERT INTO applications (table_id, applicant_id, message, status) VALUES (91, 4, 'ok', 'accepted');"
docker compose exec -T app php cron/send_reminders.php > /dev/null
docker compose exec -T app php cron/send_reminders.php > /dev/null
assert "Rappel 24 h envoyé une seule fois" "$([ "$(sql "SELECT COUNT(*) FROM notifications WHERE type='reminder_24h'")" = 2 ]; echo $?)"

echo; echo "== Annulation, admin, suspension"
check "Annulation par l'hôte" 200 "$(api samira POST "/api/tables/$NEWT/cancel")"
check "Double annulation refusée" 409 "$(api samira POST "/api/tables/$NEWT/cancel")"
check "Statistiques admin" 200 "$(api admin GET /api/admin/stats)"
check "Recherche d'utilisateurs" 200 "$(api admin GET '/api/admin/users?q=ka&sort=name')"
check "Export CSV" 200 "$(api admin GET /api/admin/users/export)"
check "Un admin ne se suspend pas" 409 "$(api admin POST /api/admin/users/1/suspend '{"action":"suspend"}')"
check "Avertissement (accents)" 200 "$(api admin POST /api/admin/users/4/suspend '{"action":"warn","message":"Merci de prévenir plus tôt."}')"
check "Valider un restaurant" 200 "$(api admin POST /api/admin/restaurants/5 '{"status":"approved"}')"
for p in /admin /admin/identity /admin/users /admin/users/4 /admin/tables /admin/restaurants /admin/reports /admin/logs; do check "Page admin $p" 200 "$(page admin "$p")"; done
for p in /tables /tables/1 /tables/nouvelle /tables/1/modifier /tables/1/chat /mes-tables /profil /profil/verification /membres/3 /notifications; do check "Page $p" 200 "$(page samira "$p")"; done
check "Suspendre un membre" 200 "$(api admin POST /api/admin/users/3/suspend '{"action":"suspend"}')"
check "Sa session est coupée" 401 "$(api leo GET /api/me)"
assert "Ses tables sont annulées" "$([ "$(sql "SELECT COUNT(*) FROM shared_tables WHERE host_id=3 AND status IN ('open','full')")" = 0 ]; echo $?)"
check "Il ne peut plus se connecter" 403 "$(api leo POST /api/auth/login '{"email":"leo@jttends.local","password":"Membre-jttends-2026"}')"
check "Réactivation" 200 "$(api admin POST /api/admin/users/3/suspend '{"action":"reactivate"}')"

echo; echo "== RGPD et limitation"
check "Export de mes données" 200 "$(page ines /api/me/export)"
check "Suppression : mauvais mot de passe" 422 "$(api ines DELETE /api/me '{"password":"faux"}')"
check "Suppression du compte" 200 "$(api ines DELETE /api/me '{"password":"Membre-jttends-2026"}')"
assert "Compte et photo effacés" "$([ "$(sql 'SELECT COUNT(*) FROM users WHERE id=5')" = 0 ] && [ ! -f "$ROOT/public/uploads/avatars/$NAME" ]; echo $?)"
for i in 1 2 3 4 5; do api anon POST /api/auth/login '{"email":"cible@test.fr","password":"x"}' > /dev/null; done
check "6e tentative bloquée (429)" 429 "$(api anon POST /api/auth/login '{"email":"cible@test.fr","password":"x"}')"

echo; echo "Remise de la base à l'état du seed…"
docker compose exec -T db sh -c 'mariadb -uroot -proot-dev < /docker-entrypoint-initdb.d/01-schema.sql && mariadb -uroot -proot-dev jttends < /docker-entrypoint-initdb.d/02-seed.sql'

echo; echo "Réussis : $PASS · Échecs : $FAIL"
[ "$FAIL" -eq 0 ]
