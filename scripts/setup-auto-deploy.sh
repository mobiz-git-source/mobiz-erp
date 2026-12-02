#!/bin/bash
# (2026-12-02) Automatic deploy: when a pull request is merged into main on GitHub, GitHub logs in to this server with
# a key of its own and runs /usr/local/bin/mobizerp-deploy (git pull, file owner, clear caches). Nothing else.
#
# Run once on the server, as root:   bash /var/www/mobizerp/scripts/setup-auto-deploy.sh
# Then paste the two blocks it prints into GitHub: repository > Settings > Secrets and variables > Actions >
# New repository secret:   DEPLOY_SSH_KEY  and  DEPLOY_KNOWN_HOSTS
#
# The key can only run the deploy (forced command, no shell, no forwarding), and its private half is not kept here.
# Undo: delete the line ending in "github-actions-deploy" from /root/.ssh/authorized_keys and
#       rm /usr/local/bin/mobizerp-deploy   (and delete the two secrets in GitHub)
set -e
APP=/var/www/mobizerp
SERVER_IP=68.183.92.8
PORT=$(sshd -T 2>/dev/null | awk '$1 == "port" {print $2; exit}'); PORT=${PORT:-22}
ROOTLOGIN=$(sshd -T 2>/dev/null | awk '$1 == "permitrootlogin" {print $2; exit}')
if [ "$ROOTLOGIN" = "no" ]; then echo "STOPPED: root may not log in over SSH here (PermitRootLogin no) - tell Claude"; exit 1; fi

# 1. the deploy itself
cat > /usr/local/bin/mobizerp-deploy <<'DEPLOY'
#!/bin/bash
# Run by GitHub Actions (merge into main) through a forced-command key, or by hand. Log: /var/log/mobizerp-deploy.log
set -o pipefail
exec > >(tee -a /var/log/mobizerp-deploy.log) 2>&1
exec 9>/var/lock/mobizerp-deploy.lock
flock -w 120 9 || { echo "another deploy is running"; exit 1; }
set -e
cd /var/www/mobizerp
echo "== $(date '+%F %T') deploy"
OLD=$(git rev-parse HEAD)
git pull --ff-only
NEW=$(git rev-parse HEAD)
if [ "$OLD" = "$NEW" ]; then echo "already up to date ($NEW)"; else git log --oneline "$OLD..$NEW"; fi
chown -R www-data:www-data app config routes resources
php artisan optimize:clear
CHANGED=$(git diff --name-only "$OLD" "$NEW")
if echo "$CHANGED" | grep -qE '^composer\.(json|lock)$'; then echo "NOTE: composer.json/lock changed - run 'composer install --no-dev' by hand"; fi
if echo "$CHANGED" | grep -qE '^(package(-lock)?\.json|vite\.config)'; then echo "NOTE: front-end packages changed - run the npm build by hand"; fi
if echo "$CHANGED" | grep -q '^database/migrations/'; then echo "NOTE: a migration was added - its SQL comes separately"; fi
echo "== done: $(git log --oneline -1)"
DEPLOY
chmod 755 /usr/local/bin/mobizerp-deploy

# 2. a key only for GitHub, allowed to run the deploy and nothing else
mkdir -p /root/.ssh && chmod 700 /root/.ssh
touch /root/.ssh/authorized_keys && chmod 600 /root/.ssh/authorized_keys
TMP=$(mktemp -d)
ssh-keygen -q -t ed25519 -N "" -f "$TMP/key" -C "github-actions-deploy"
sed -i '/github-actions-deploy$/d' /root/.ssh/authorized_keys          # a second run replaces the old key
echo "restrict,command=\"/usr/local/bin/mobizerp-deploy\" $(cat "$TMP/key.pub")" >> /root/.ssh/authorized_keys

echo
echo "=================== 1) secret DEPLOY_SSH_KEY: copy everything between the lines (including BEGIN / END) ==================="
cat "$TMP/key"
echo "=================== 2) secret DEPLOY_KNOWN_HOSTS: copy everything between the lines ==================="
ssh-keyscan -p "$PORT" -t ed25519,rsa "$SERVER_IP" 2>/dev/null
echo "==================="
shred -u "$TMP/key" 2>/dev/null || rm -f "$TMP/key"; rm -rf "$TMP"
echo "The private key is not kept on this server. Lost it? Run this script again and paste the new one."
if command -v ufw >/dev/null && ufw status | grep -q "Status: active"; then
  echo "== firewall (SSH port $PORT must be open to everyone for GitHub to reach it; it uses the key above, not a password):"
  ufw status | grep -E "^$PORT|OpenSSH|^22" || echo "  no rule for port $PORT seen - tell Claude"
fi
echo "Test now:  /usr/local/bin/mobizerp-deploy"
