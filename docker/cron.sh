#!/bin/sh
# Remplace les tâches Cron de Hostinger en local :
# rappels toutes les 10 minutes, nettoyage une fois par jour (toutes les 144 boucles).
i=0
while true; do
    php /var/www/app/cron/send_reminders.php
    if [ $((i % 144)) -eq 0 ]; then
        php /var/www/app/cron/cleanup.php
    fi
    i=$((i + 1))
    sleep 600
done
