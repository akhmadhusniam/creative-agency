#!/usr/bin/env bash
# Uji deploy/setup-server.sh dan deploy/deploy.sh di Ubuntu 24.04 sungguhan (GitHub Actions).
# KHUSUS mesin sekali pakai: menghapus MySQL dan mengubah Apache, firewall, serta /etc/hosts.
set -Eeuo pipefail
[[ ${CI:-} == true ]] || { echo "Hanya untuk CI: skrip ini mengubah isi mesin."; exit 1; }

SRC=$(cd "$(dirname "$0")/.." && pwd)
APP=/var/www/btmd
D=btmd.test
LOG=$(mktemp)
# Anotasi ::error:: supaya penyebabnya terbaca di ringkasan run, tanpa membuka log.
trap 'echo "::error::Gagal di baris $LINENO: $BASH_COMMAND%0A$(tail -n 12 "$LOG" | sed ":a;N;\$!ba;s/\n/%0A/g")"' ERR

ok() { echo "PASS $*"; }
same() { [[ $1 == "$2" ]] || { echo "dapat: $1 | seharusnya: $2" | tee -a "$LOG"; return 1; }; ok "$3"; }
code() { curl -s -o /dev/null -w '%{http_code} %{redirect_url}' "$1"; }
sql() { sudo mariadb -N creative_agency -e "$1"; }

# Runner GitHub membawa MySQL; VPS baru tidak.
sudo systemctl stop mysql 2> /dev/null || true
sudo DEBIAN_FRONTEND=noninteractive apt-get purge -yq 'mysql-*' > "$LOG" 2>&1 || true
sudo rm -rf /var/lib/mysql /etc/mysql
echo "127.0.0.1 $D www.$D" | sudo tee -a /etc/hosts > /dev/null

# Pengganti certbot: memastikan tantangan HTTP benar-benar terjangkau lewat Apache, lalu membuat sertifikat sendiri.
sudo tee /usr/local/bin/certbot > /dev/null <<'STUB'
#!/usr/bin/env bash
set -euo pipefail
san=()
while (($#)); do
    case $1 in
        -w) root=$2; shift ;;
        --cert-name) name=$2; shift ;;
        -d*) san+=("${1#-d}") ;;
    esac
    shift
done
mkdir -p "$root/.well-known/acme-challenge"
echo tantangan > "$root/.well-known/acme-challenge/uji"
for d in "${san[@]}"; do [[ $(curl -fsS "http://$d/.well-known/acme-challenge/uji") == tantangan ]]; done
rm -r "$root/.well-known"
dir=/etc/letsencrypt/live/$name
mkdir -p "$dir"
openssl req -x509 -newkey rsa:2048 -nodes -days 2 -subj "/CN=$name" -keyout "$dir/privkey.pem" -out "$dir/fullchain.pem" \
    -addext "subjectAltName=$(printf 'DNS:%s,' "${san[@]}" | sed 's/,$//')" 2> /dev/null
cp "$dir/fullchain.pem" /usr/local/share/ca-certificates/btmd-uji.crt
update-ca-certificates > /dev/null
STUB
sudo chmod +x /usr/local/bin/certbot

git clone -q --bare "$SRC" /tmp/origin.git
git -C /tmp/origin.git branch -f main HEAD 2> /dev/null || true
sudo install -d -o "$USER" -g "$USER" "$APP"
git clone -q -b main /tmp/origin.git "$APP"
cd "$APP"

sudo bash deploy/setup-server.sh "$D" "admin@$D" > "$LOG" 2>&1
ok "setup-server.sh"
before=$(sudo md5sum .env; sql 'SELECT COUNT(*) FROM users')
sudo bash deploy/setup-server.sh "$D" "admin@$D" > "$LOG" 2>&1
same "$(sudo md5sum .env; sql 'SELECT COUNT(*) FROM users')" "$before" "setup-server.sh aman diulang"

same "$(code "http://$D/services")" "301 https://$D/services" "http ke https"
same "$(code "https://www.$D/about")" "301 https://$D/about" "www ke domain utama"
for p in / /services /portfolio /about /contact /terms /privacy /login /register /sitemap.xml /robots.txt /favicon.ico /apple-touch-icon.png /fonts/bricolage-v10-latin.woff2 /assets/og-default.png; do
    same "$(code "https://$D$p")" "200 " "halaman $p"
done
same "$(code "https://$D/tidak-ada")" "404 " "halaman 404"

# Kiriman di atas post_max_size (26 MB): jelaskan ukurannya, bukan "sesi kedaluwarsa".
# Xdebug bawaan runner membuat PHP mati di sini; VPS tidak memakainya. Dimatikan setelah modul PHP Apache terpasang.
sudo phpdismod xdebug
sudo systemctl restart apache2
head -c 28000000 /dev/zero > /tmp/besar.bin
same "$(curl -s -c /tmp/kue -b /tmp/kue -o /dev/null -w '%{http_code}' "https://$D/contact")" "200" "halaman kontak"
same "$(curl -s -c /tmp/kue -b /tmp/kue -o /dev/null -w '%{redirect_url} %{errormsg}' -e "https://$D/contact" -F file=@/tmp/besar.bin "https://$D/contact")" "https://$D/contact " "file terlalu besar kembali ke formulir"
curl -s -c /tmp/kue -b /tmp/kue "https://$D/contact" > "$LOG"
grep -q 'File terlalu besar' "$LOG"
ok "file terlalu besar dijelaskan"
curl -fsS -D "$LOG" -o /dev/null -H 'Accept-Encoding: gzip' "https://$D/"
grep -qi '^content-encoding: gzip' "$LOG"
ok "halaman dikompresi"
curl -fsS -D "$LOG" -o /dev/null "https://$D/assets/og-default.png"
grep -qi '^cache-control: max-age=2592000' "$LOG"
ok "gambar di-cache 30 hari"
same "$(sudo stat -c '%a %G' .env)" "640 www-data" ".env tertutup"
sudo -u www-data test ! -w app/controllers
ok "web server tidak bisa mengubah kode"
sudo ufw status | grep 'Apache Full' > "$LOG"
ok "firewall menyala"

test -s /etc/cron.d/btmd-daily
sudo -u www-data php bin/daily.php > "$LOG" 2>&1
ok "tugas harian berjalan sebagai www-data"

php bin/owner.php "bos@$D" "Bos" > "$LOG"
same "$(code "$(grep -o 'https://.*' "$LOG")")" "200 " "link password owner terbuka"

# Belum diisi data asli: preflight harus menolak.
if sudo -u www-data php bin/preflight.php > "$LOG"; then false; else ok "preflight menolak data contoh"; fi
sudo sed -i 's/^SMTP_HOST=.*/SMTP_HOST=smtp.btmd.test/' .env # sudo: sed -i tanpa root mengganti grup www-data
HASH=$(php -r 'echo password_hash("Rahasia#CI", PASSWORD_BCRYPT);')
sql "UPDATE users SET password = '$HASH' WHERE role = 'owner';
     UPDATE settings SET value = 'halo@$D' WHERE \`key\` = 'site_email';
     UPDATE settings SET value = '081111111111' WHERE \`key\` IN ('site_phone', 'site_whatsapp');
     UPDATE settings SET value = '' WHERE \`key\` IN ('site_address', 'site_maps_query');"
sudo -u www-data php bin/preflight.php > "$LOG"
ok "preflight lolos setelah data diisi"

# Versi baru di origin: deploy.sh harus mem-backup, memigrasi, lalu menaikkan kode.
git clone -q -b main /tmp/origin.git /tmp/kerja
git -C /tmp/kerja -c user.name=ci -c user.email=ci@$D commit -q --allow-empty -m "versi baru"
git -C /tmp/kerja push -q origin main
n=$(sudo find /var/backups/btmd -name db.sql.gz | wc -l)
bash deploy/deploy.sh > "$LOG" 2>&1
same "$(git log -1 --format=%s)" "versi baru" "deploy.sh menaikkan versi"
same "$(sudo find /var/backups/btmd -name db.sql.gz | wc -l)" "$((n + 1))" "deploy.sh mem-backup dulu"

# Pemulihan persis seperti di deploy/README.md.
B=$(sudo find /var/backups/btmd -mindepth 1 -maxdepth 1 -type d | sort | tail -n 1)
sql "DELETE FROM portfolio"
sudo sh -c "gzip -dc $B/db.sql.gz | mariadb creative_agency"
sudo tar -C "$APP" -xzf "$B/files.tar.gz"
same "$(sql 'SELECT COUNT(*) FROM portfolio')" "6" "backup bisa dipulihkan"
same "$(code "https://$D/")" "200 " "situs jalan setelah pemulihan"
