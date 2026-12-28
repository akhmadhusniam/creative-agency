# Deploy ke VPS

Untuk Ubuntu 24.04 dengan Apache, PHP bawaan Ubuntu, dan MariaDB.

## Siapkan dulu

- VPS Ubuntu 24.04 dan IP-nya
- Domain dengan record DNS **A** ke IP VPS (dan `www` bila ingin dipakai)
- Akun penyedia email SMTP, beserta record SPF/DKIM yang mereka minta di DNS domain
- Email, nomor WhatsApp, dan rekening asli untuk diisi di `/admin/settings`

## 1. User deploy dan kunci SSH (sekali)

Masuk sebagai root, lalu:

```bash
adduser deploy
usermod -aG sudo deploy
install -d -m 700 -o deploy -g deploy /home/deploy/.ssh
install -m 600 -o deploy -g deploy ~/.ssh/authorized_keys /home/deploy/.ssh/authorized_keys
```

Buka terminal **kedua** dan pastikan `ssh deploy@IP` serta `sudo -v` berhasil. Baru setelah itu tutup login root dan password:

```bash
printf 'PermitRootLogin no\nPasswordAuthentication no\n' | sudo tee /etc/ssh/sshd_config.d/00-btmd.conf
sudo sshd -t && sudo systemctl restart ssh
```

## 2. Pasang situs (sekali)

Sebagai `deploy`:

```bash
sudo install -d -o deploy -g deploy /var/www/btmd
git clone https://github.com/akhmadhusniam/creative-agency.git /var/www/btmd
cd /var/www/btmd
sudo bash deploy/setup-server.sh domainanda.biz.id email@anda.com
```

Skrip ini memasang paket, firewall, database, HTTPS, dan backup harian, lalu membuat `.env` dengan password database acak dan 2FA menyala. Aman diulang bila berhenti di tengah, misalnya karena DNS belum aktif.

## 3. Isi data asli

1. `nano .env`, isi `SMTP_*`. `MAIL_FROM` harus alamat yang diizinkan penyedia email.
2. `php bin/owner.php email@anda.com "Nama Anda"`, buka link yang tercetak, buat password, lalu pasang 2FA saat login. Simpan kode pemulihannya.
3. `/admin/settings`: email, telepon, WhatsApp, alamat (boleh kosong), dan rekening tujuan.
4. `/admin/users`: buat akun staf. Selama belum ada customer service, pesan kontak masuk ke lonceng owner/admin.
5. `/admin/portfolio`: periksa enam karya yang masih draft, lalu publikasikan.

## 4. Periksa sebelum diumumkan

```bash
sudo -u www-data php bin/preflight.php --mail=email@anda.com
```

Semua baris `GAGAL` harus hilang. Lalu coba sendiri: kirim form kontak, daftar akun klien dan buka email verifikasinya, buat pesanan, unggah bukti transfer.

Jangan pernah menjalankan `database/seed_dev_staff.sql` di server: password-nya publik.

## Memperbarui situs

```bash
cd /var/www/btmd && bash deploy/deploy.sh
```

Urutannya: backup, migrasi database, ambil kode dari `main`, self-check, preflight. Bila `deploy/backup.sh` berubah, pasang ulang salinannya: `sudo install -m 755 deploy/backup.sh /usr/local/sbin/btmd-backup`.

**Kembali ke versi lama** (hash-nya dicetak oleh `deploy.sh`): `git reset --hard HASH`. Migrasi hanya menambah kolom dan tabel, jadi kode lama tetap berjalan.

## Tugas harian

Setiap hari pukul 01.00 waktu server (08.00 WIB bila jam server UTC), `bin/daily.php` mengingatkan klien yang belum menanggapi hasil selama 14 hari, lalu menandai pesanannya selesai 7 hari setelah pengingat, sesuai Syarat Layanan. Klien yang menulis komentar tidak diproses otomatis. Catatannya: `journalctl -t btmd-daily`.

## Backup dan pemulihan

Setiap hari pukul 02.30 ke `/var/backups/btmd/TANGGAL/`, disimpan 14 hari. Isinya database, file upload, dan `.env`.

Backup itu masih di VPS yang sama, jadi ikut hilang bila VPS-nya hilang. Salin ke komputer Anda secara berkala, dari komputer Anda:

```bash
ssh -t deploy@IP 'sudo cp -r /var/backups/btmd/TANGGAL ~/ambil && sudo chown -R deploy ~/ambil'
scp -r deploy@IP:ambil ./backup-btmd
ssh deploy@IP 'rm -rf ~/ambil'
```

Memulihkan (menimpa data saat ini, jadi jalankan `sudo btmd-backup /var/www/btmd` dulu):

```bash
sudo sh -c 'gzip -dc /var/backups/btmd/TANGGAL/db.sql.gz | mariadb creative_agency'
sudo tar -C /var/www/btmd -xzf /var/backups/btmd/TANGGAL/files.tar.gz
```

## Bila ada masalah

- Log error: `sudo tail -f /var/log/apache2/btmd-error.log`. Kode referensi di halaman error sama dengan `[req ...]` di log.
- Owner lupa password dan email tidak jalan: ulangi `php bin/owner.php`.
- Owner kehilangan HP dan kode pemulihan 2FA: `php bin/owner.php email@anda.com "Nama Anda" --reset-2fa`. Untuk staf lain, owner memakai tombol **Reset 2FA** di `/admin/users`.
