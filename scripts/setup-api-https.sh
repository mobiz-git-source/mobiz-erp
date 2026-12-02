#!/bin/bash
# (2026-12-02) Give the mobile app's API an https address next to the current http://68.183.92.8:3699.
# The current app keeps working on the old address; a new app version can switch to https://<host>/api/.
#
#   1. DNS: add an A record  <host> -> 68.183.92.8  (DNS only / no proxy), wait until it resolves.
#   2. On the server, as root:  bash /var/www/mobizerp/scripts/setup-api-https.sh api.mobiz.ae you@mobiz.ae
#
# Copies the Apache site that serves port 3699 (same folder, same PHP), puts it on port 80 for <host>, gets a free
# certificate with certbot (which also adds the 443 site and the http->https redirect), and adds <host> to
# MOBILE_API_HOSTS in .env. Undo: a2dissite <host>.conf <host>-le-ssl.conf; reload apache; remove <host> from .env.
set -e
HOST="${1:?usage: setup-api-https.sh <host> <email for the certificate>}"
EMAIL="${2:?usage: setup-api-https.sh <host> <email for the certificate>}"
APP=/var/www/mobizerp
SERVER_IP=68.183.92.8

IP=$(getent ahostsv4 "$HOST" | awk 'NR==1 {print $1}')
if [ "$IP" != "$SERVER_IP" ]; then
  echo "STOPPED: $HOST points to '${IP:-nothing}', not $SERVER_IP. Add the A record (DNS only, no proxy) and try again."; exit 1
fi

CONF=/etc/apache2/sites-available/$HOST.conf
if [ ! -f "$CONF" ]; then
  SRC=$(grep -l 'VirtualHost \*:3699' /etc/apache2/sites-enabled/* | head -1)
  [ -n "$SRC" ] || { echo "STOPPED: no Apache site for port 3699 found"; exit 1; }
  [ "$(grep -c '<VirtualHost' "$SRC")" = "1" ] || { echo "STOPPED: $SRC has more than one site in it; set up $HOST by hand"; exit 1; }
  sed -e "s#<VirtualHost \*:3699>#<VirtualHost *:80>\n    ServerName $HOST#" -e '/^\s*ServerName /{/'"$HOST"'/!d}' -e '/^\s*ServerAlias /d' \
      -e "s#\(ErrorLog .*\)/[^/ ]*\.log#\1/$HOST-error.log#" -e "s#\(CustomLog .*\)/[^/ ]*\.log#\1/$HOST-access.log#" \
      "$SRC" > "$CONF"
  echo "== new site (from $SRC):"; cat "$CONF"
fi
a2ensite -q "$HOST.conf"
apache2ctl configtest
systemctl reload apache2

command -v certbot >/dev/null || apt-get install -y certbot python3-certbot-apache
certbot --apache -d "$HOST" --non-interactive --agree-tos -m "$EMAIL" --redirect

cd "$APP"
cp .env "/root/archive/env-before-$HOST-$(date +%F).bak" 2>/dev/null || { mkdir -p /root/archive && cp .env "/root/archive/env-before-$HOST-$(date +%F).bak"; }
if grep -q '^MOBILE_API_HOSTS=' .env; then
  grep -qE "^MOBILE_API_HOSTS=.*\b${HOST//./\\.}\b" .env || sed -i "s#^MOBILE_API_HOSTS=\(.*\)#MOBILE_API_HOSTS=\1,$HOST#" .env
else
  echo "MOBILE_API_HOSTS=$SERVER_IP,$HOST" >> .env
fi
grep '^MOBILE_API_HOSTS=' .env
php artisan optimize:clear >/dev/null

echo "== checks (both should say 405: the login address only takes POST)"
printf "old http  -> "; curl -s -o /dev/null -w "%{http_code}\n" "http://$SERVER_IP:3699/api/login"
printf "new https -> "; curl -s -o /dev/null -w "%{http_code}\n" "https://$HOST/api/login"
echo "== done: the app can now use https://$HOST/api/"
