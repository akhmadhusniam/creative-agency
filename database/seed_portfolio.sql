-- ============================================================
--  Portfolio asli: 6 aplikasi web, masuk sebagai DRAFT (is_published = 0).
--  Periksa lalu publikasikan lewat /admin/portfolio.
--  Aman diulang: slug yang sudah ada tidak ditimpa, jadi suntingan di admin tetap utuh.
--  Gambarnya di public/uploads/portfolio/ (ikut di repo).
-- ============================================================

INSERT INTO portfolio (
    category_id, title, slug, client_name, year, description, challenge, solution, result,
    services_used, duration, cover_image, images, tags, meta_title, meta_description,
    is_featured, is_published, is_sample, sort_order
) VALUES
(
    (SELECT id FROM service_categories WHERE slug = 'webdev' LIMIT 1),
    'Tiketku: Pemesanan Tiket Bus', 'tiketku-pemesanan-tiket-bus', 'Proyek mandiri', 2026,
    'Aplikasi web untuk mencari jadwal bus dan shuttle, memilih kursi di denah, lalu menerima e-tiket.',
    'Memesan tiket bus punya satu risiko besar: dua orang membayar kursi yang sama. Kursi harus langsung terkunci saat dipilih, tetapi juga harus kembali tersedia kalau pemesan batal membayar.\n\nJadwalnya pun melintasi kota dengan zona waktu berbeda, jadi jam berangkat harus selalu benar menurut kota asal.',
    'Kursi dikunci 15 menit setelah pemesan melanjutkan ke pembayaran, lalu dilepas otomatis bila tidak dibayar. Denah kursi mengikuti tipe armada, lengkap dengan pintu, posisi sopir, dan toilet.\n\nTampilannya mengambil bentuk papan keberangkatan terminal: latar gelap, kuning sinyal, dan huruf rambu yang mudah dibaca. Pengelola punya panel admin untuk pemesanan, jadwal, rute, armada, terminal, dan operator.',
    'Alur lengkap dari pencarian, pilih kursi, sampai e-tiket sudah berjalan, termasuk akun pelanggan dan cek tiket dengan kode pemesanan. Alur utamanya dijaga tes otomatis, antara lain untuk kursi bentrok dan kursi yang kedaluwarsa.\n\nPembayaran di versi ini masih simulasi dan belum tersambung ke payment gateway.',
    'UI Design, Front End, Back End, Panel Admin', 'Nov–Des 2026',
    'portfolio/tiketku-beranda.png', '["portfolio/tiketku-kursi.png"]',
    'Laravel, Tiket, Web App', 'Tiketku: Aplikasi Pemesanan Tiket Bus',
    'Studi kasus Tiketku: aplikasi web pemesanan tiket bus dengan denah kursi, kunci kursi 15 menit, e-tiket, dan panel admin.',
    1, 0, 0, 1
),
(
    (SELECT id FROM service_categories WHERE slug = 'webdev' LIMIT 1),
    'Kasir Kedai Kopi Senja', 'kasir-kedai-kopi-senja', 'Proyek mandiri', 2026,
    'Aplikasi kasir untuk kedai kopi: catat pesanan, terima pembayaran, pantau stok, dan teruskan pesanan ke layar barista.',
    'Di kedai yang ramai, kasir harus cepat dan tidak boleh salah hitung. Pesanan juga perlu sampai ke barista tanpa diteriakkan, dan pembayaran tidak boleh tercatat dua kali saat koneksi putus.',
    'Layar kasir dibuat untuk dipakai cepat: menu bergambar, pintasan keyboard, dan tombol uang kertas yang menghitung kembalian sendiri. Pesanan yang sudah dibayar langsung muncul di layar barista, dan bisa disaring untuk bar atau dapur.\n\nPelanggan dapat memesan dari HP lewat kode QR di meja. Setiap pembayaran punya kunci unik, sehingga kiriman ulang tidak menghasilkan transaksi ganda, dan harga selalu dihitung ulang di server.',
    'Satu aplikasi mencakup kasir (tunai, QRIS, debit), struk, riwayat dan omzet harian, stok bahan dengan resep, layar barista, serta pemesanan lewat QR meja. Perangkat staf lain di jaringan yang sama dilindungi PIN.',
    'UI Design, Front End, Back End', NULL,
    'portfolio/kasir-senja-kasir.webp', '["portfolio/kasir-senja-barista.png"]',
    'POS, F&B, PHP', 'Kasir Kedai Kopi Senja: Aplikasi Kasir Kedai Kopi',
    'Studi kasus aplikasi kasir kedai kopi: layar kasir cepat, layar barista, stok bahan dan resep, serta pemesanan lewat QR meja.',
    1, 0, 0, 2
),
(
    (SELECT id FROM service_categories WHERE slug = 'webdev' LIMIT 1),
    'E-Pustaka: Sistem Perpustakaan Sekolah', 'e-pustaka-sistem-perpustakaan', 'SMP At Tin dan Universitas Muhammadiyah Purwokerto', 2025,
    'Sistem informasi perpustakaan sekolah untuk mengelola koleksi buku, anggota, peminjaman, denda, dan laporan.',
    'Petugas perpustakaan perlu tahu buku mana yang dipinjam, siapa yang terlambat, dan berapa dendanya, tanpa menghitung satu per satu.',
    'Dashboard menampilkan hal yang perlu ditindaklanjuti hari itu: peminjaman terlambat, perkiraan denda, dan stok yang menipis. Aturan pinjam diterapkan oleh sistem, seperti batas 7 hari, maksimal dua buku per anggota, dan denda yang dihitung otomatis.\n\nAkses dibagi dua: petugas mengurus katalog dan sirkulasi, sedangkan admin juga mengelola pengguna dan laporan.',
    'Peminjaman, pengembalian, perpanjangan, buku hilang, dan ganti rugi tercatat di satu tempat. Laporan bisa disaring per bulan atau tahun dan diekspor ke Excel.\n\nTampilan dan keamanannya kemudian diperbarui: password disimpan ter-hash, dan login dikunci sementara setelah lima kali gagal.',
    'UI Design, Front End, Back End', NULL,
    'portfolio/epustaka-dashboard.png', '["portfolio/epustaka-koleksi.png"]',
    'Pendidikan, Perpustakaan, PHP', 'E-Pustaka: Sistem Informasi Perpustakaan Sekolah',
    'Studi kasus E-Pustaka: sistem perpustakaan sekolah dengan dashboard, sirkulasi buku, denda otomatis, dan laporan Excel.',
    1, 0, 0, 3
),
(
    (SELECT id FROM service_categories WHERE slug = 'webdev' LIMIT 1),
    'Tempo Sore: Toko Online Baju Olahraga', 'tempo-sore-toko-online', 'Proyek mandiri', 2026,
    'Toko online untuk pakaian lari, padel, dan tenis, dari katalog dan pembayaran sampai admin mengirim paket.',
    'Masalah terbesar toko baju online muncul saat dua orang membeli ukuran terakhir pada detik yang sama. Stok tidak boleh terjual dua kali, dan klik ganda tidak boleh membuat dua pesanan.\n\nKabar pembayaran juga bisa datang terlambat, berulang, atau tidak berurutan.',
    'Stok dikunci saat checkout, sehingga ukuran terakhir hanya bisa dibeli satu orang. Tanda tangan dan nominal setiap kabar pembayaran diperiksa, dan pembayaran yang masuk setelah pesanan ditutup ditandai perlu refund.\n\nKatalognya disusun menurut jam: 16.30 lari, 17.30 lapangan, 18.30 santai. Jam dan garis lapangan menjadi ciri tampilan di seluruh toko.',
    'Pembeli bisa mencari menurut jadwal dan ukuran, membayar, lalu memantau pesanannya. Admin mengelola produk, diskon, stok, label kirim, refund, dan laporan CSV dari satu panel.\n\nMerek dan produknya fiktif, foto produknya render komputer, dan angka di panel admin adalah data contoh. Sambungan ke Midtrans sudah disiapkan, tetapi belum diaktifkan.',
    'UI Design, Front End, Back End, Panel Admin', 'Des 2026',
    'portfolio/tempo-sore-beranda.jpg', '["portfolio/tempo-sore-admin.png"]',
    'Laravel, Toko Online, Web App', 'Tempo Sore: Toko Online Baju Olahraga',
    'Studi kasus Tempo Sore: toko online baju olahraga dengan stok yang tidak terjual dua kali, pembayaran yang aman dari kiriman ganda, dan panel admin.',
    1, 0, 0, 4
),
(
    (SELECT id FROM service_categories WHERE slug = 'webdev' LIMIT 1),
    'SIMS: Administrasi Sekolah Dasar', 'sims-administrasi-sekolah', 'Proyek mandiri', 2026,
    'Sistem administrasi sekolah dasar untuk absensi, nilai dan rapor, SPP, buku kas, surat, dan pendaftaran murid baru.',
    'Administrasi sekolah biasanya tersebar di banyak buku dan berkas: absensi, nilai, tagihan, kas, dan surat. Yang perlu segera ditangani jadi mudah terlewat.\n\nDatanya juga menyangkut anak, jadi setiap orang hanya boleh melihat bagian yang memang urusannya.',
    'Beranda dibuka dengan daftar yang perlu perhatian: kelas yang belum mengisi absensi, siswa yang sering alpa, tagihan lewat jatuh tempo, dan pendaftar yang menunggu keputusan.\n\nAkses dibagi empat: tata usaha, kepala sekolah, guru, serta siswa dan orang tua. Orang tua bisa mengajukan izin dari akunnya, dan wali kelas menyetujuinya di halaman absensi.',
    'Absensi, jurnal mengajar, rapor, SPP, tabungan siswa, buku kas, inventaris, surat, dan pendaftaran murid baru berada di satu aplikasi. Rekap bisa diekspor ke Excel, dan cadangan data bisa diunduh dari menu Pengaturan.\n\nNama sekolah, siswa, dan angka pada gambar adalah data contoh.',
    'UI Design, Front End, Back End', 'Des 2026',
    'portfolio/sims-beranda.png', '["portfolio/sims-kas.png"]',
    'Laravel, Pendidikan, Web App', 'SIMS: Sistem Administrasi Sekolah Dasar',
    'Studi kasus SIMS: sistem administrasi sekolah dasar untuk absensi, rapor, SPP, buku kas, surat, dan pendaftaran murid baru.',
    1, 0, 0, 5
),
(
    (SELECT id FROM service_categories WHERE slug = 'webdev' LIMIT 1),
    'Situs Sekolah SD Negeri 1 Sumampir', 'situs-sd-negeri-1-sumampir', 'SD Negeri 1 Sumampir', 2026,
    'Situs informasi sekolah dasar di Purwokerto Utara, lengkap dengan panel admin dan pendaftaran murid baru online.',
    'Orang tua datang ke situs sekolah untuk hal yang jelas: pengumuman, jadwal kegiatan, berkas unduhan, dan cara mendaftar. Semua itu harus terlihat sejak layar pertama, bukan tersembunyi di dalam menu.',
    'Beranda langsung menampilkan lima pintasan yang paling dicari dan kartu "Hari ini" yang membaca agenda sekolah. Gambar gerbang sekolah menjadi ciri utamanya, dengan langit yang mengikuti jam setempat.\n\nCalon pendaftar mengisi formulir online, menerima kode pendaftaran, lalu bisa masuk lagi untuk melengkapi data dan mencetak kartu peserta.',
    'Pengumuman, agenda, berita, galeri, prestasi, unduhan, dan pesan masuk dikelola dari panel admin.\n\nSitusnya masih dalam tahap pengembangan dan belum tayang. Berita dan agenda yang tampil adalah isi contoh.',
    'UI Design, Front End, Back End, Panel Admin', 'Des 2026',
    'portfolio/sd-sumampir-beranda.png', '["portfolio/sd-sumampir-spmb.png"]',
    'CodeIgniter, Pendidikan, Website', 'Situs Sekolah SD Negeri 1 Sumampir',
    'Studi kasus situs SD Negeri 1 Sumampir: pengumuman, agenda, pendaftaran murid baru online, dan panel admin untuk sekolah.',
    1, 0, 0, 6
)
ON DUPLICATE KEY UPDATE id = id;
