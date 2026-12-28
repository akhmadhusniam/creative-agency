#!/usr/bin/env bash
# Siapkan VPS Ubuntu 24.04 untuk situs ini: Apache, PHP, MariaDB, HTTPS, firewall, backup harian.
# Pakai (dari folder hasil git clone, domain sudah mengarah ke IP server):
#   sudo bash deploy/setup-server.sh domainanda.biz.id email@anda.com
# Aman diulang: .env dan database yang sudah ada tidak ditimpa.
set -euo pipefail

DOMAIN=${1:-}
EMAIL=${2:-}
APP_DIR=$(cd "$(dirname "$0")/.." && pwd)
DB=creative_agency

[[ $EUID -eq 0 ]] || { echo "Jalankan dengan sudo."; exit 1; }
[[ $DOMAIN =~ ^([a-z0-9-]+\.)+[a-z]{2,}$ && $EMAIL == *@*.* ]] || { echo "Pakai: sudo bash deploy/setup-server.sh domainanda.biz.id email@anda.com"; exit 1; }
OWNER=$(stat -c %U "$APP_DIR")
[[ $OWNER != root ]] || { echo "Clone repo sebagai user deploy, bukan root (lihat deploy/README.md)."; exit 1; }
sudo -u nobody test -x "$APP_DIR" || { echo "Apache tidak bisa membaca $APP_DIR. Clone ke /var/www, bukan ke folder home."; exit 1; }

echo "== Paket"
export DEBIAN_FRONTEND=noninteractive
apt-get update -q
apt-get install -yq apache2 mariadb-server php libapache2-mod-php php-cli php-mysql php-mbstring \
    certbot ufw unattended-upgrades curl

echo "== Firewall"
ufw allow OpenSSH
# Port SSH selain 22 ikut dibuka, supaya firewall tidak mengunci Anda di luar.
for port in $(grep -rhiE '^\s*Port\s+[0-9]+' /etc/ssh/sshd_config /etc/ssh/sshd_config.d/ | awk '{print $2}' || true); do
    ufw allow "$port/tcp"
done
ufw allow 'Apache Full'
ufw --force enable

echo "== PHP"
PHP_VER=$(php -r 'echo PHP_MAJOR_VERSION, ".", PHP_MINOR_VERSION;')
for sapi in apache2 cli; do
    cat > "/etc/php/$PHP_VER/$sapi/conf.d/99-btmd.ini" <<'INI'
upload_max_filesize = 25M
post_max_size = 26M
; waktu menerima upload 25 MB lewat koneksi lambat
max_input_time = 300
; sama dengan SESSION_LIFETIME di config/app.php
session.gc_maxlifetime = 7200
session.use_strict_mode = 1
expose_php = Off
INI
done

echo "== Database"
systemctl enable --now mariadb
if [[ ! -f "$APP_DIR/.env" ]]; then
    DB_PASS=$(openssl rand -hex 24)
    mariadb -e "CREATE USER IF NOT EXISTS 'btmd'@'localhost'; ALTER USER 'btmd'@'localhost' IDENTIFIED BY '$DB_PASS'; GRANT ALL PRIVILEGES ON $DB.* TO 'btmd'@'localhost';"
    install -o "$OWNER" -g www-data -m 640 /dev/null "$APP_DIR/.env"
    cat > "$APP_DIR/.env" <<ENV
APP_ENV=production
APP_URL=https://$DOMAIN

DB_HOST=localhost
DB_PORT=3306
DB_NAME=$DB
DB_USER=btmd
DB_PASS=$DB_PASS

MAIL_FROM=no-reply@$DOMAIN
MAIL_FROM_NAME=BTMD

# Isi dari penyedia email (mis. Brevo: smtp-relay.brevo.com, 587, tls)
SMTP_HOST=
SMTP_PORT=587
SMTP_USER=
SMTP_PASS=
SMTP_SECURE=tls

TWOFA_ENABLED=1
ENV
fi
if [[ -z $(mariadb -N -e "SELECT 1 FROM information_schema.tables WHERE table_schema = '$DB' LIMIT 1") ]]; then
    mariadb --default-character-set=utf8mb4 < "$APP_DIR/install.sql"
    for f in pricing_stage1 seed_portfolio; do
        mariadb --default-character-set=utf8mb4 "$DB" < "$APP_DIR/database/$f.sql"
    done
fi

echo "== Izin folder"
# Kode milik $OWNER; web server hanya bisa menulis ke folder upload.
chown -R "$OWNER":www-data "$APP_DIR/storage" "$APP_DIR/public/uploads"
find "$APP_DIR/storage" "$APP_DIR/public/uploads" -type d -exec chmod 2775 {} +
chmod o-rwx "$APP_DIR/storage"

echo "== Apache & HTTPS"
a2enmod -q rewrite headers expires deflate ssl
a2dissite -q 000-default || true
NAMES=("$DOMAIN")
getent hosts "www.$DOMAIN" > /dev/null && NAMES+=("www.$DOMAIN")
CONF=/etc/apache2/sites-available/btmd.conf
if [[ ! -f /etc/letsencrypt/live/$DOMAIN/fullchain.pem ]]; then
    cat > "$CONF" <<VHOST
<VirtualHost *:80>
    ServerName $DOMAIN
    ServerAlias www.$DOMAIN
    DocumentRoot $APP_DIR/public
    <Directory $APP_DIR/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
VHOST
    a2ensite -q btmd
    systemctl restart apache2
    certbot certonly --webroot -w "$APP_DIR/public" --cert-name "$DOMAIN" "${NAMES[@]/#/-d}" \
        -m "$EMAIL" --agree-tos --no-eff-email -n --deploy-hook "systemctl reload apache2"
fi
cat > "$CONF" <<VHOST
ServerTokens Prod
<VirtualHost *:80>
    ServerName $DOMAIN
    ServerAlias www.$DOMAIN
    Redirect permanent / https://$DOMAIN/
</VirtualHost>
<VirtualHost *:443>
    ServerName $DOMAIN
    ServerAlias www.$DOMAIN
    DocumentRoot $APP_DIR/public
    SSLEngine on
    SSLCertificateFile /etc/letsencrypt/live/$DOMAIN/fullchain.pem
    SSLCertificateKeyFile /etc/letsencrypt/live/$DOMAIN/privkey.pem
    SSLProtocol -all +TLSv1.2 +TLSv1.3
    Header always set Strict-Transport-Security "max-age=31536000"
    RewriteEngine On
    RewriteCond %{HTTP_HOST} !=$DOMAIN [NC]
    RewriteRule ^ https://$DOMAIN%{REQUEST_URI} [R=301,L]
    <Directory $APP_DIR/public>
        AllowOverride All
        Require all granted
    </Directory>
    ErrorLog \${APACHE_LOG_DIR}/btmd-error.log
    CustomLog \${APACHE_LOG_DIR}/btmd-access.log combined
</VirtualHost>
VHOST
a2ensite -q btmd
apache2ctl configtest
systemctl restart apache2

echo "== Backup harian 02.30"
# Salinan milik root: cron root tidak boleh menjalankan skrip yang bisa diubah user lain.
install -m 755 "$APP_DIR/deploy/backup.sh" /usr/local/sbin/btmd-backup
echo "30 2 * * * root /usr/local/sbin/btmd-backup '$APP_DIR' > /dev/null" > /etc/cron.d/btmd-backup
/usr/local/sbin/btmd-backup "$APP_DIR"

echo "== Tugas harian (pengingat klien)"
# 01.00 UTC = 08.00 WIB di VPS yang jamnya UTC; hasilnya di journalctl -t btmd-daily.
echo "0 1 * * * www-data php '$APP_DIR/bin/daily.php' 2>&1 | logger -t btmd-daily" > /etc/cron.d/btmd-daily

echo
echo "Server siap. Langkah berikutnya ada di deploy/README.md (isi SMTP, akun owner, preflight)."
