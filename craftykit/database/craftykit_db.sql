-- ==============================================================
-- DATABASE SCHEMA: craftykit_db
-- Aplikasi Web E-Commerce Produk DIY (CraftyKit)
-- Cocok untuk Proyek Sistem Informasi Akuntansi (SIA)
-- ==============================================================

CREATE DATABASE IF NOT EXISTS `craftykit_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `craftykit_db`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `detail_pembayaran`;
DROP TABLE IF EXISTS `pembayaran`;
DROP TABLE IF EXISTS `detail_transaksi`;
DROP TABLE IF EXISTS `transaksi`;
DROP TABLE IF EXISTS `detail_keranjang`;
DROP TABLE IF EXISTS `keranjang`;
DROP TABLE IF EXISTS `produk`;
DROP TABLE IF EXISTS `kategori`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- -------------------------------------------------------------
-- 1. TABEL: users
-- -------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `nomor_telepon` VARCHAR(20) DEFAULT NULL,
  `alamat` TEXT DEFAULT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'pelanggan') NOT NULL DEFAULT 'pelanggan',
  `foto` VARCHAR(255) DEFAULT 'default-user.png',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- 2. TABEL: kategori
-- -------------------------------------------------------------
CREATE TABLE `kategori` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_kategori` VARCHAR(100) NOT NULL,
  `deskripsi` TEXT DEFAULT NULL,
  `ikon` VARCHAR(50) DEFAULT 'bi-box-seam',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- 3. TABEL: produk
-- -------------------------------------------------------------
CREATE TABLE `produk` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `kode_produk` VARCHAR(30) NOT NULL UNIQUE,
  `kategori_id` INT NOT NULL,
  `nama_produk` VARCHAR(150) NOT NULL,
  `deskripsi` TEXT DEFAULT NULL,
  `bahan_isi` TEXT DEFAULT NULL,
  `harga_jual` DECIMAL(12,2) NOT NULL,
  `harga_modal` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `stok` INT NOT NULL DEFAULT 0,
  `satuan` VARCHAR(30) NOT NULL DEFAULT 'paket',
  `gambar` VARCHAR(255) DEFAULT 'default-kit.jpg',
  `tingkat_kesulitan` ENUM('Pemula', 'Menengah', 'Mahir') NOT NULL DEFAULT 'Pemula',
  `estimasi_pengerjaan` VARCHAR(50) NOT NULL DEFAULT '30-60 menit',
  `status` ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_produk_kategori` FOREIGN KEY (`kategori_id`) REFERENCES `kategori` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- 4. TABEL: keranjang
-- -------------------------------------------------------------
CREATE TABLE `keranjang` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL UNIQUE,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_keranjang_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- 5. TABEL: detail_keranjang
-- -------------------------------------------------------------
CREATE TABLE `detail_keranjang` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `keranjang_id` INT NOT NULL,
  `produk_id` INT NOT NULL,
  `jumlah` INT NOT NULL DEFAULT 1,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_detail_keranjang_keranjang` FOREIGN KEY (`keranjang_id`) REFERENCES `keranjang` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_detail_keranjang_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE CASCADE,
  UNIQUE KEY `uk_keranjang_produk` (`keranjang_id`, `produk_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- 6. TABEL: transaksi
-- -------------------------------------------------------------
CREATE TABLE `transaksi` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nomor_transaksi` VARCHAR(50) NOT NULL UNIQUE,
  `user_id` INT NOT NULL,
  `tanggal_transaksi` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `alamat_pengiriman` TEXT NOT NULL,
  `nomor_penerima` VARCHAR(20) DEFAULT NULL,
  `catatan` TEXT DEFAULT NULL,
  `total_harga` DECIMAL(12,2) NOT NULL,
  `metode_pembayaran` VARCHAR(50) NOT NULL,
  `status_pembayaran` ENUM('belum_dibayar', 'menunggu_verifikasi', 'lunas', 'ditolak') NOT NULL DEFAULT 'belum_dibayar',
  `status_pesanan` ENUM('Menunggu pembayaran', 'Menunggu verifikasi', 'Diproses', 'Dikirim', 'Selesai', 'Dibatalkan') NOT NULL DEFAULT 'Menunggu pembayaran',
  CONSTRAINT `fk_transaksi_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- 7. TABEL: detail_transaksi
-- -------------------------------------------------------------
CREATE TABLE `detail_transaksi` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `transaksi_id` INT NOT NULL,
  `produk_id` INT NOT NULL,
  `jumlah` INT NOT NULL,
  `harga_satuan` DECIMAL(12,2) NOT NULL,
  `harga_modal` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `subtotal` DECIMAL(12,2) NOT NULL,
  CONSTRAINT `fk_detail_transaksi_transaksi` FOREIGN KEY (`transaksi_id`) REFERENCES `transaksi` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_detail_transaksi_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- 8. TABEL: pembayaran
-- -------------------------------------------------------------
CREATE TABLE `pembayaran` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `transaksi_id` INT NOT NULL,
  `tanggal_pembayaran` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `jumlah_pembayaran` DECIMAL(12,2) NOT NULL,
  `metode_pembayaran` VARCHAR(50) NOT NULL,
  `bukti_pembayaran` VARCHAR(255) DEFAULT NULL,
  `status_verifikasi` ENUM('menunggu', 'diverifikasi', 'ditolak') NOT NULL DEFAULT 'menunggu',
  `catatan_verifikasi` TEXT DEFAULT NULL,
  CONSTRAINT `fk_pembayaran_transaksi` FOREIGN KEY (`transaksi_id`) REFERENCES `transaksi` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================
-- DATA AWAL & CONTOH PENGUJIAN (SEEDER)
-- ==============================================================

-- Data Akun Pengguna:
-- Admin: admin / admin123
-- Pelanggan: sarah / pelanggan123
-- Pelanggan: budi / pelanggan123
INSERT INTO `users` (`id`, `nama_lengkap`, `username`, `email`, `nomor_telepon`, `alamat`, `password`, `role`) VALUES
(1, 'Administrator CraftyKit', 'admin', 'admin@craftykit.com', '081234567890', 'Jl. Kreatif Mandiri No. 12, Jakarta Barat', '$2y$10$YoUJn42mLPJbdAj7cCR5JeE4.LV9XEhD2sqMte1gBv6idIn/WR6s6', 'admin'),
(2, 'Sarah Amalia', 'sarah', 'sarah@gmail.com', '085712345678', 'Jl. Flamboyan Indah Blok B4 No. 10, Bandung', '$2y$10$2E0pP5Gnc8l2GTRXM6QRxOpWIQ6u7kRdcrmu6moKmQmQRUrDkzkd6', 'pelanggan'),
(3, 'Budi Pratama', 'budi', 'budi.pratama@gmail.com', '082198765432', 'Jl. Cempaka Wangi No. 22, Yogyakarta', '$2y$10$2E0pP5Gnc8l2GTRXM6QRxOpWIQ6u7kRdcrmu6moKmQmQRUrDkzkd6', 'pelanggan');

-- Data Kategori Produk Sesuai Spesifikasi
INSERT INTO `kategori` (`id`, `nama_kategori`, `deskripsi`, `ikon`) VALUES
(1, 'DIY Bracelet Kit', 'Paket meronce gelang manik-manik estetik, kristal akrilik, dan tali elastis premium.', 'bi-gem'),
(2, 'DIY Crochet Kit', 'Paket merajut benang milk cotton lembut lengkap dengan hakpen dan pola ramah pemula.', 'bi-scissors'),
(3, 'DIY Flower Arrangement', 'Paket merangkai bunga kawat bulu (pipe cleaner) dan bunga kering estetik vintage.', 'bi-flower1'),
(4, 'DIY Keychain Kit', 'Paket membuat gantungan kunci resin UV bening dan akrilik dengan hiasan glitter.', 'bi-key'),
(5, 'DIY Painting Kit', 'Paket melukis kanvas berpola (paint by numbers) lengkap dengan set kuas dan cat akrilik.', 'bi-palette'),
(6, 'DIY Scrapbook Kit', 'Paket jurnal mini scrapbook vintage berisi kertas kraft, washi tape, stiker, dan stempel.', 'bi-journal-bookmark'),
(7, 'DIY Candle Making Kit', 'Paket membuat lilin aromaterapi dari soy wax alami, wewangian lavender, dan sumbu katun.', 'bi-fire'),
(8, 'DIY Home Decoration', 'Paket makrame dan dekorasi dinding estetik minimalis bernuansa sage green.', 'bi-house-heart');

-- Data Produk Lengkap dengan Harga Jual, Modal (HPP), Stok, Satuan, Bahan, Tingkat Kesulitan
INSERT INTO `produk` (`id`, `kode_produk`, `kategori_id`, `nama_produk`, `deskripsi`, `bahan_isi`, `harga_jual`, `harga_modal`, `stok`, `satuan`, `gambar`, `tingkat_kesulitan`, `estimasi_pengerjaan`, `status`) VALUES
(1, 'DIY001', 1, 'Pastel Beads Friendship Bracelet Kit', 'Kit membuat gelang manik-manik warna pastel lengkap dengan alphabet beads untuk membuat 6-8 gelang cantik bersama sahabat.', '300+ butir manik pastel, 50 alphabet beads, 2 meter senar elastis, gunting lipat mini, petunjuk desain', 35000.00, 20000.00, 25, 'paket', 'bracelet-pastel.jpg', 'Pemula', '30-45 menit', 'aktif'),
(2, 'DIY002', 1, 'Crystal Daisy Chain Bracelet Kit', 'Kreasi gelang motif bunga daisy mewah dengan manik kristal kaca 4mm dan clasp pengait stainless anti karat.', 'Manik kristal kaca bening & kuning, tali pancing elastis 0.6mm, 4 set lobster clasp stainless, jarum manik', 42000.00, 25000.00, 18, 'paket', 'bracelet-crystal.jpg', 'Menengah', '45-60 menit', 'aktif'),
(3, 'DIY003', 2, 'Cozy Bunny Crochet Amigurumi Kit', 'Kit merajut boneka kelinci lucu warna sage green lembut. Dilengkapi video panduan langkah demi langkah.', '2 gulung benang milk cotton sage & cream, hakpen ergonomis 3.0mm, dakron silikon 50gr, mata boneka, jarum tapestry', 58000.00, 36000.00, 14, 'paket', 'crochet-bunny.jpg', 'Pemula', '2-3 jam', 'aktif'),
(4, 'DIY004', 2, 'Boho Granny Square Coaster Kit', 'Paket merajut 4 buah tatakan cangkir motif granny square retro dengan kombinasi warna pastel bumi.', '3 gulung benang katun bali, hakpen 3.5mm, gunting benang, buklet pola bergambar langkah demi langkah', 48000.00, 28000.00, 20, 'paket', 'crochet-coaster.jpg', 'Pemula', '1-2 jam', 'aktif'),
(5, 'DIY005', 3, 'Pipe Cleaner Tulip Bouquet Kit', 'Kit membuat buket 5 tangkai bunga tulip abadi menggunakan kawat bulu beludru premium warna soft pastel.', '40 batang kawat bulu (krem, pink, sage), kawat tangkai hijau, selotip floral hijau, kertas wrapping boba, pita satin', 39000.00, 22000.00, 30, 'paket', 'flower-tulip.jpg', 'Pemula', '45-60 menit', 'aktif'),
(6, 'DIY006', 3, 'Vintage Dried Flower Glass Dome Kit', 'Merangkai bunga kering edelweiss & lavender mini di dalam tabung kaca estetik dengan lampu LED kawat peri.', 'Kubah kaca alas kayu 15cm, set bunga kering impor (lavender, edelweiss, baby breath), lem tembak mini, lampu LED kawat', 75000.00, 48000.00, 12, 'paket', 'flower-dome.jpg', 'Menengah', '1-2 jam', 'aktif'),
(7, 'DIY007', 4, 'Resin Hologram Shaker Keychain Kit', 'Membuat gantungan kunci shaker shaker berisi cairan glitter gemerlap dengan cetakan silikon bentuk bintang & hati.', 'Cairan UV resin 30ml, cetakan silikon shaker, pigmen warna pastel, baby oil, glitter hologram, 3 gantungan ring emas', 49000.00, 30000.00, 16, 'paket', 'keychain-resin.jpg', 'Menengah', '40-60 menit', 'aktif'),
(8, 'DIY008', 5, 'Paint By Numbers - Sage Garden (20x20cm)', 'Melukis kanvas estetik berpola nomor pemandangan taman sage. Sangat menenangkan pikiran dan cocok untuk pemula.', 'Kanvas berpola 20x20cm berbingkai kayu, 12 pot cat akrilik bernomor, 3 kuas nylon berbagai ukuran, lembar panduan', 55000.00, 32000.00, 22, 'paket', 'paint-garden.jpg', 'Pemula', '2-3 jam', 'aktif'),
(9, 'DIY009', 5, 'Mini Wooden Easel & Canvas Painting Kit', 'Set melukis di mini easel kayu imut ukuran 10x10cm untuk hiasan meja belajar atau meja kerja.', '1 mini standing easel kayu, 2 kanvas 10x10cm, 6 cat akrilik pastel, 2 kuas, 1 palet bunga imut', 32000.00, 18000.00, 28, 'paket', 'paint-easel.jpg', 'Pemula', '30-45 menit', 'aktif'),
(10, 'DIY010', 6, 'Vintage Botanical Scrapbook Journaling Kit', 'Paket kreasi jurnal memori bertema botanical vintage dengan puluhan kertas bertekstur, perangko, dan stempel kayu.', 'Buku jurnal kraft 40 halaman, 3 roll washi tape vintage, 60 lembar memo floral, stempel kayu botani, bantalan tinta', 65000.00, 40000.00, 15, 'paket', 'scrapbook-vintage.jpg', 'Pemula', '1-2 jam', 'aktif'),
(11, 'DIY011', 7, 'Scented Soy Wax Candle Making Kit', 'Paket membuat lilin aromaterapi ramah lingkungan dengan wangi English Pear & Freesia yang menenangkan.', '200gr 100% natural soy wax flakes, 2 gelas kaca amber 100ml, essential fragrance oil 15ml, 4 sumbu katun & holder, termometer', 68000.00, 42000.00, 10, 'paket', 'candle-soy.jpg', 'Menengah', '1 jam', 'aktif'),
(12, 'DIY012', 8, 'Nordic Sage Macrame Wall Hanging Kit', 'Dekorasi gantungan dinding makrame anyaman simpul bohemia dengan kayu ranting natural dan tali katun 4mm.', '1 batang kayu dowel 30cm, 50 meter tali katun macrame warna sage green & broken white, sisir kayu makrame, buku simpul pola', 62000.00, 37000.00, 8, 'paket', 'macrame-sage.jpg', 'Menengah', '2-3 jam', 'aktif');

-- Data Transaksi Contoh untuk Menampilkan Laporan Penjualan & Dashboard Akuntansi
INSERT INTO `transaksi` (`id`, `nomor_transaksi`, `user_id`, `tanggal_transaksi`, `alamat_pengiriman`, `nomor_penerima`, `catatan`, `total_harga`, `metode_pembayaran`, `status_pembayaran`, `status_pesanan`) VALUES
(1, 'CK-20261025-001', 2, '2026-10-25 09:30:00', 'Jl. Flamboyan Indah Blok B4 No. 10, Bandung', '085712345678', 'Tolong bubble wrap yang tebal ya kak.', 83000.00, 'Transfer BCA', 'lunas', 'Selesai'),
(2, 'CK-20261026-002', 3, '2026-10-26 14:15:00', 'Jl. Cempaka Wangi No. 22, Yogyakarta', '082198765432', 'Warna sage green jangan diganti.', 97000.00, 'QRIS', 'lunas', 'Dikirim'),
(3, 'CK-20261028-003', 2, '2026-10-28 11:00:00', 'Jl. Flamboyan Indah Blok B4 No. 10, Bandung', '085712345678', 'Mohon dikirim sore hari.', 68000.00, 'Transfer Mandiri', 'menunggu_verifikasi', 'Menunggu verifikasi'),
(4, 'CK-20261029-004', 3, '2026-10-29 16:45:00', 'Jl. Cempaka Wangi No. 22, Yogyakarta', '082198765432', 'Pesanan untuk kado ulang tahun.', 49000.00, 'GoPay', 'belum_dibayar', 'Menunggu pembayaran');

-- Rincian Detail Transaksi (Sertakan harga modal untuk kalkulasi HPP dan Laba Kotor SIA)
INSERT INTO `detail_transaksi` (`id`, `transaksi_id`, `produk_id`, `jumlah`, `harga_satuan`, `harga_modal`, `subtotal`) VALUES
(1, 1, 1, 1, 35000.00, 20000.00, 35000.00),
(2, 1, 4, 1, 48000.00, 28000.00, 48000.00),
(3, 2, 3, 1, 58000.00, 36000.00, 58000.00),
(4, 2, 5, 1, 39000.00, 22000.00, 39000.00),
(5, 3, 11, 1, 68000.00, 42000.00, 68000.00),
(6, 4, 7, 1, 49000.00, 30000.00, 49000.00);

-- Data Pembayaran Contoh
INSERT INTO `pembayaran` (`id`, `transaksi_id`, `tanggal_pembayaran`, `jumlah_pembayaran`, `metode_pembayaran`, `bukti_pembayaran`, `status_verifikasi`, `catatan_verifikasi`) VALUES
(1, 1, '2026-10-25 10:00:00', 83000.00, 'Transfer BCA', 'bukti-bca-001.jpg', 'diverifikasi', 'Dana masuk ke rek BCA a.n CraftyKit Official'),
(2, 2, '2026-10-26 14:20:00', 97000.00, 'QRIS', 'bukti-qris-002.jpg', 'diverifikasi', 'Pembayaran QRIS sukses terverifikasi otomatis'),
(3, 3, '2026-10-28 11:15:00', 68000.00, 'Transfer Mandiri', 'bukti-mandiri-003.jpg', 'menunggu', NULL);
