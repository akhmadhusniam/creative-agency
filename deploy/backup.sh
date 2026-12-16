#!/usr/bin/env bash
# Backup database + file upload + .env ke /var/backups/btmd. Dipanggil cron (root) dan deploy.sh.
# Pakai: sudo btmd-backup /var/www/btmd
# shortcut: salinan penuh tiap hari di VPS yang sama; pindahkan juga ke luar server (lihat deploy/README.md).
set -euo pipefail
umask 077

APP_DIR=${1:?folder aplikasi wajib diisi}
DEST=${BACKUP_DIR:-/var/backups/btmd}
KEEP_DAYS=14
NAME=$(date +%Y%m%d-%H%M%S)

mkdir -p "$DEST"
TMP=$(mktemp -d "$DEST/.tmp-XXXXXX")
trap 'rm -rf "$TMP"' EXIT

mariadb-dump --single-transaction --default-character-set=utf8mb4 creative_agency | gzip > "$TMP/db.sql.gz"
# Baris penutup hanya ada bila dump selesai utuh.
gzip -dc "$TMP/db.sql.gz" | tail -n 1 | grep -q 'Dump completed' || { echo "Dump database tidak utuh." >&2; exit 1; }
tar -C "$APP_DIR" -czf "$TMP/files.tar.gz" .env storage public/uploads

mv "$TMP" "$DEST/$NAME"
# Yang lama dihapus hanya setelah backup baru berhasil.
find "$DEST" -mindepth 1 -maxdepth 1 -type d -name '2*' -mtime +$KEEP_DAYS -exec rm -rf {} +
echo "Backup: $DEST/$NAME"
