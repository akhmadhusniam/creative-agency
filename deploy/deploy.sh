#!/usr/bin/env bash
# Naikkan versi terbaru dari origin/main. Jalankan sebagai user deploy (bukan root), dari server:
#   bash deploy/deploy.sh
set -euo pipefail

cd "$(dirname "$0")/.."
[[ $EUID -ne 0 ]] || { echo "Jalankan sebagai user deploy, bukan root."; exit 1; }

# Seluruh langkah di dalam fungsi: bash membacanya utuh dulu, jadi aman walau git mengganti file ini.
main() {
    git fetch -q origin main
    if [[ $(git rev-parse HEAD) == $(git rev-parse origin/main) ]]; then
        echo "Sudah versi terbaru: $(git log -1 --format='%h %s')"
    else
        git merge-base --is-ancestor HEAD origin/main || { echo "Riwayat di server berbeda dari origin/main. Periksa dulu: git status, git log."; exit 1; }
        echo "Versi sebelumnya: $(git rev-parse --short HEAD) (untuk rollback)"
        sudo btmd-backup "$PWD"
        # Migrasi lebih dulu: kode baru butuh kolom baru, kode lama tidak terganggu kolom tambahan.
        git show origin/main:database/migrations.sql | sudo mariadb --default-character-set=utf8mb4 creative_agency
        git merge --ff-only origin/main
    fi

    php tests/selfcheck.php
    sudo -u www-data php bin/preflight.php
    URL=$(sed -n 's/^APP_URL=//p' .env)
    curl -fsS -o /dev/null "$URL/" && echo "Situs menjawab: $URL"
}
main
exit
