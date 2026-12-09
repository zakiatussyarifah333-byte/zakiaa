<?php
/**
 * CraftyKit - Halaman Beranda (Homepage)
 */
require_once __DIR__ . '/config/database.php';

$pageTitle = 'CraftyKit - Create Something Beautiful | Toko Paket DIY & Kerajinan Tangan';
$pageDesc = 'Platform penjualan perlengkapan kerajinan tangan dan paket DIY terbaik. Ciptakan karya estetik dan unik dengan mudah bersama CraftyKit.';

// Ambil Kategori beserta jumlah produknya
$stmtKat = $pdo->query("SELECT k.*, COUNT(p.id) as total_produk 
                        FROM kategori k 
                        LEFT JOIN produk p ON k.id = p.kategori_id AND p.status = 'aktif' 
                        GROUP BY k.id 
                        ORDER BY k.id ASC");
$kategoriList = $stmtKat->fetchAll();

// Ambil Produk Terlaris (berdasarkan transaksi selesai, atau produk unggulan)
$stmtBest = $pdo->query("SELECT p.*, k.nama_kategori, COALESCE(SUM(dt.jumlah), 0) as terjual 
                         FROM produk p 
                         JOIN kategori k ON p.kategori_id = k.id 
                         LEFT JOIN detail_transaksi dt ON p.id = dt.produk_id 
                         WHERE p.status = 'aktif' 
                         GROUP BY p.id 
                         ORDER BY terjual DESC, p.id ASC 
                         LIMIT 4");
$bestSellers = $stmtBest->fetchAll();

// Ambil Produk Terbaru
$stmtNew = $pdo->query("SELECT p.*, k.nama_kategori 
                        FROM produk p 
                        JOIN kategori k ON p.kategori_id = k.id 
                        WHERE p.status = 'aktif' 
                        ORDER BY p.id DESC 
                        LIMIT 8");
$newArrivals = $stmtNew->fetchAll();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<!-- ==============================================================
     HERO SECTION
     ============================================================== -->
<section class="hero-crafty">
    <div class="container position-relative">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="hero-tag">
                    <i class="bi bi-stars text-warning"></i> #1 Toko Perlengkapan & Paket DIY Indonesia
                </span>
                <h1 class="hero-title">
                    Create Something <br>
                    <span style="color: var(--ck-sage-primary);">Beautiful</span> with CraftyKit
                </h1>
                <p class="hero-desc">
                    Temukan inspirasi dan kegembiraan merangkai kerajinan tangan impianmu. Dari gelang manik-manik, boneka rajut, lilin aromaterapi hingga lukisan kanvas—semua paket lengkap dengan bahan premium dan panduan ramah pemula.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="<?= BASE_URL ?>pelanggan/katalog.php" class="btn btn-crafty-primary btn-lg shadow">
                        <i class="bi bi-bag-check-fill"></i> Belanja Sekarang
                    </a>
                    <a href="#kategori" class="btn btn-crafty-outline btn-lg">
                        <i class="bi bi-grid-fill"></i> Jelajahi Kategori
                    </a>
                </div>

                <div class="row g-4 mt-4 pt-3 border-top border-success-subtle">
                    <div class="col-4">
                        <h4 class="fw-bold mb-0 text-success">50+</h4>
                        <small class="text-muted">Paket DIY Kreatif</small>
                    </div>
                    <div class="col-4">
                        <h4 class="fw-bold mb-0 text-success">2.400+</h4>
                        <small class="text-muted">Karya Dibuat</small>
                    </div>
                    <div class="col-4">
                        <h4 class="fw-bold mb-0 text-success">4.9/5</h4>
                        <small class="text-muted">Ulasan Pelanggan</small>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="hero-banner-frame">
                    <img src="<?= BASE_URL ?>assets/images/hero-banner.jpg" alt="CraftyKit DIY Flatlay" class="img-fluid">
                    <div class="hero-floating-card">
                        <div class="rounded-circle bg-success-subtle p-2 text-success">
                            <i class="bi bi-patch-check-fill fs-4"></i>
                        </div>
                        <div>
                            <span class="d-block fw-bold small text-dark">Paket Siap Kreasi</span>
                            <small class="text-muted">Lengkap alat, bahan & video tutorial</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==============================================================
     KATEGORI PRODUK
     ============================================================== -->
<section id="kategori" class="py-5 bg-white">
    <div class="container py-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4">
            <div>
                <span class="text-success fw-bold text-uppercase small letter-spacing-1">Koleksi Pilihan</span>
                <h2 class="h2 fw-bold text-dark mt-1">Kategori Produk DIY</h2>
            </div>
            <a href="<?= BASE_URL ?>pelanggan/katalog.php" class="text-success text-decoration-none fw-semibold mt-2 mt-md-0">
                Lihat Semua Koleksi <i class="bi bi-arrow-right"></i>
            </a>
        </div>

        <div class="row g-3 g-md-4">
            <?php foreach ($kategoriList as $kat): ?>
                <div class="col-6 col-md-4 col-lg-3">
                    <a href="<?= BASE_URL ?>pelanggan/katalog.php?kategori=<?= $kat['id'] ?>" class="card-category">
                        <div class="category-icon">
                            <i class="bi <?= htmlspecialchars($kat['ikon']) ?>"></i>
                        </div>
                        <h3 class="category-name"><?= htmlspecialchars($kat['nama_kategori']) ?></h3>
                        <span class="category-count"><?= $kat['total_produk'] ?> Produk Tersedia</span>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ==============================================================
     PRODUK TERLARIS (BEST SELLERS)
     ============================================================== -->
<section class="py-5" style="background-color: var(--ck-sage-bg);">
    <div class="container py-3">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4">
            <div>
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-1 rounded-pill mb-2">
                    <i class="bi bi-fire me-1"></i> Favorit Komunitas
                </span>
                <h2 class="h2 fw-bold text-dark mb-0">Produk DIY Terlaris</h2>
            </div>
            <a href="<?= BASE_URL ?>pelanggan/katalog.php?sort=terlaris" class="text-success text-decoration-none fw-semibold mt-2 mt-md-0">
                Semua Terlaris <i class="bi bi-arrow-right"></i>
            </a>
        </div>

        <div class="row g-4">
            <?php foreach ($bestSellers as $prod): ?>
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="card-product">
                        <div class="card-product-img-wrap">
                            <span class="card-product-badge-top badge bg-success-subtle text-success border border-success-subtle">
                                <i class="bi bi-trophy-fill me-1 text-warning"></i> Best Seller
                            </span>
                            <img src="<?= BASE_URL ?>uploads/produk/<?= htmlspecialchars($prod['gambar']) ?>" alt="<?= htmlspecialchars($prod['nama_produk']) ?>" onerror="this.src='<?= BASE_URL ?>uploads/produk/default-kit.jpg'">
                        </div>
                        <div class="card-product-body">
                            <span class="card-product-category"><?= htmlspecialchars($prod['nama_kategori']) ?></span>
                            <h3 class="card-product-title">
                                <a href="<?= BASE_URL ?>pelanggan/detail_produk.php?id=<?= $prod['id'] ?>">
                                    <?= htmlspecialchars($prod['nama_produk']) ?>
                                </a>
                            </h3>
                            <div class="card-product-meta">
                                <span class="badge badge-diff-<?= strtolower($prod['tingkat_kesulitan']) ?> rounded-pill px-2 py-1">
                                    <i class="bi bi-bar-chart-fill me-1"></i><?= $prod['tingkat_kesulitan'] ?>
                                </span>
                                <span><i class="bi bi-clock me-1"></i><?= htmlspecialchars($prod['estimasi_pengerjaan']) ?></span>
                            </div>
                            <div class="card-product-footer">
                                <div>
                                    <small class="text-muted d-block" style="font-size: 0.72rem;">Harga Satuan</small>
                                    <span class="card-product-price"><?= format_rupiah($prod['harga_jual']) ?></span>
                                </div>
                                <a href="<?= BASE_URL ?>pelanggan/detail_produk.php?id=<?= $prod['id'] ?>" class="btn btn-crafty-primary btn-sm rounded-pill px-3">
                                    <i class="bi bi-eye"></i> Detail
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ==============================================================
     PRODUK TERBARU
     ============================================================== -->
<section class="py-5 bg-white">
    <div class="container py-3">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4">
            <div>
                <span class="text-success fw-bold text-uppercase small letter-spacing-1">Update Mingguan</span>
                <h2 class="h2 fw-bold text-dark mt-1">Koleksi Kit Terbaru</h2>
            </div>
            <a href="<?= BASE_URL ?>pelanggan/katalog.php" class="text-success text-decoration-none fw-semibold mt-2 mt-md-0">
                Buka Katalog Lengkap <i class="bi bi-arrow-right"></i>
            </a>
        </div>

        <div class="row g-4">
            <?php foreach ($newArrivals as $prod): ?>
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="card-product">
                        <div class="card-product-img-wrap">
                            <span class="card-product-badge-top badge bg-white text-dark shadow-sm">
                                <?= ($prod['stok'] > 0) ? '<i class="bi bi-box-seam me-1 text-success"></i> Stok: ' . $prod['stok'] : '<span class="text-danger">Habis</span>' ?>
                            </span>
                            <img src="<?= BASE_URL ?>uploads/produk/<?= htmlspecialchars($prod['gambar']) ?>" alt="<?= htmlspecialchars($prod['nama_produk']) ?>" onerror="this.src='<?= BASE_URL ?>uploads/produk/default-kit.jpg'">
                        </div>
                        <div class="card-product-body">
                            <span class="card-product-category"><?= htmlspecialchars($prod['nama_kategori']) ?></span>
                            <h3 class="card-product-title">
                                <a href="<?= BASE_URL ?>pelanggan/detail_produk.php?id=<?= $prod['id'] ?>">
                                    <?= htmlspecialchars($prod['nama_produk']) ?>
                                </a>
                            </h3>
                            <div class="card-product-meta">
                                <span class="badge badge-diff-<?= strtolower($prod['tingkat_kesulitan']) ?> rounded-pill px-2 py-1">
                                    <?= $prod['tingkat_kesulitan'] ?>
                                </span>
                                <span><i class="bi bi-clock me-1"></i><?= htmlspecialchars($prod['estimasi_pengerjaan']) ?></span>
                            </div>
                            <div class="card-product-footer">
                                <div>
                                    <small class="text-muted d-block" style="font-size: 0.72rem;">Harga Satuan</small>
                                    <span class="card-product-price"><?= format_rupiah($prod['harga_jual']) ?></span>
                                </div>
                                <a href="<?= BASE_URL ?>pelanggan/detail_produk.php?id=<?= $prod['id'] ?>" class="btn btn-crafty-outline btn-sm rounded-pill px-3">
                                    Lihat
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ==============================================================
     KEUNGGULAN TOKO CRAFTYKIT
     ============================================================== -->
<section class="py-5" style="background: linear-gradient(180deg, #f7faf7 0%, #eef6ed 100%);">
    <div class="container py-4">
        <div class="text-center max-w-600 mx-auto mb-5">
            <span class="text-success fw-bold text-uppercase small">Mengapa Memilih Kami</span>
            <h2 class="h2 fw-bold text-dark mt-1">Keunggulan Berbelanja di CraftyKit</h2>
            <p class="text-muted">Kami menghadirkan pengalaman berkreasi yang menyenangkan, mudah, dan bebas repot untuk semua kalangan.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="feature-box">
                    <div class="feature-icon-wrapper">
                        <i class="bi bi-box2-heart"></i>
                    </div>
                    <h4 class="h5 fw-bold text-dark mb-2">100% Paket Lengkap</h4>
                    <p class="text-muted small mb-0">Setiap box sudah berisi seluruh bahan dan peralatan esensial. Anda tidak perlu lagi membeli perlengkapan terpisah.</p>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="feature-box">
                    <div class="feature-icon-wrapper">
                        <i class="bi bi-play-circle"></i>
                    </div>
                    <h4 class="h5 fw-bold text-dark mb-2">Tutorial Ramah Pemula</h4>
                    <p class="text-muted small mb-0">Dilengkapi buku panduan ilustrasi langkah demi langkah dan akses video tutorial interaktif berkualitas HD.</p>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="feature-box">
                    <div class="feature-icon-wrapper">
                        <i class="bi bi-shield-check"></i>
                    </div>
                    <h4 class="h5 fw-bold text-dark mb-2">Bahan Berkualitas</h4>
                    <p class="text-muted small mb-0">Hanya menggunakan bahan baku pilihan yang aman, ramah lingkungan, tidak beracun, dan nyaman di tangan.</p>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="feature-box">
                    <div class="feature-icon-wrapper">
                        <i class="bi bi-truck"></i>
                    </div>
                    <h4 class="h5 fw-bold text-dark mb-2">Packing Aman & Rapi</h4>
                    <p class="text-muted small mb-0">Pengemasan estetik dengan proteksi ekstra bubble wrap sehingga produk sampai tanpa kerusakan ke seluruh Indonesia.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==============================================================
     TESTIMONI PELANGGAN
     ============================================================== -->
<section class="py-5 bg-white">
    <div class="container py-4">
        <div class="text-center max-w-600 mx-auto mb-5">
            <span class="text-success fw-bold text-uppercase small">Kata Mereka</span>
            <h2 class="h2 fw-bold text-dark mt-1">Testimoni Sahabat CraftyKit</h2>
            <p class="text-muted">Cerita nyata dari teman-teman yang telah merasakan serunya membuat karya tangan sendiri.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="card-testimonial">
                    <div class="testi-stars">
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                    </div>
                    <p class="text-muted mb-4 fst-italic">
                        "Sebagai pemula yang sama sekali belum pernah merajut, kit amigurumi kelinci ini bener-bener ngebantu banget! Videonya jelas, benangnya lembut, dan hasilnya persis kayak di foto katalog!"
                    </p>
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold" style="width: 44px; height: 44px;">
                            SA
                        </div>
                        <div>
                            <h5 class="h6 fw-bold mb-0 text-dark">Sarah Amalia</h5>
                            <small class="text-muted">Pembeli DIY Crochet Kit</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card-testimonial">
                    <div class="testi-stars">
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                    </div>
                    <p class="text-muted mb-4 fst-italic">
                        "Kit buket bunga tulip dari kawat bulu ini cocok banget buat kado wisuda sahabat. Warnanya pastel sage estetik banget dan bahannya dapet banyak banget. Pasti order lagi buat kit lilinnya!"
                    </p>
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold" style="width: 44px; height: 44px;">
                            DA
                        </div>
                        <div>
                            <h5 class="h6 fw-bold mb-0 text-dark">Dinda Anindita</h5>
                            <small class="text-muted">Pembeli Flower Arrangement</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card-testimonial">
                    <div class="testi-stars">
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                    </div>
                    <p class="text-muted mb-4 fst-italic">
                        "Kit lilin aromaterapi soy wax wanginya enak banget dan relax di kamar. Packingannya sangat rapi dan estetik, cocok juga buat hadiah ulang tahun. Pengiriman juga super kilat!"
                    </p>
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle bg-warning text-dark d-flex align-items-center justify-content-center fw-bold" style="width: 44px; height: 44px;">
                            BP
                        </div>
                        <div>
                            <h5 class="h6 fw-bold mb-0 text-dark">Budi Pratama</h5>
                            <small class="text-muted">Pembeli Candle Making Kit</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==============================================================
     TENTANG KAMI & PROYEK SIA SECTION
     ============================================================== -->
<section id="tentang-kami" class="py-5" style="background-color: var(--ck-sage-tint);">
    <div class="container py-4">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="text-success fw-bold text-uppercase small">Mengenal CraftyKit</span>
                <h2 class="h2 fw-bold text-dark mt-1 mb-3">Kreativitas Tanpa Batas di Setiap Paket Kit DIY</h2>
                <p class="text-muted">
                    CraftyKit lahir dari kecintaan kami terhadap kerajinan tangan dan kegiatan Do It Yourself yang memberikan ketenangan (mindfulness) serta kepuasan batin saat menghasilkan karya seni buatan tangan sendiri.
                </p>
                <p class="text-muted">
                    Aplikasi ini juga dikembangkan dengan standar arsitektur <strong>Sistem Informasi Akuntansi (SIA)</strong> yang mencakup pencatatan persediaan fisik barang dagang, kalkulasi Harga Pokok Penjualan (HPP / COGS), serta pemisahan omzet kotor dan laba bersih secara akurat.
                </p>
                <div class="d-flex gap-3 mt-4">
                    <div class="p-3 bg-white rounded-3 border shadow-sm">
                        <h4 class="fw-bold text-success mb-1">100%</h4>
                        <small class="text-muted">Transparansi Stok & Harga</small>
                    </div>
                    <div class="p-3 bg-white rounded-3 border shadow-sm">
                        <h4 class="fw-bold text-success mb-1">Akurat</h4>
                        <small class="text-muted">Laporan Keuangan & HPP</small>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="bg-white p-4 p-md-5 rounded-4 border shadow-sm">
                    <h3 class="h4 fw-bold text-dark mb-3"><i class="bi bi-palette text-success me-2"></i>Mulai Petualangan DIY Anda</h3>
                    <p class="text-muted mb-4">
                        Pilih produk yang sesuai dengan minat dan tingkat keahlianmu. Dapatkan pengalaman berharga dan karya estetik untuk mempercantik ruanganmu.
                    </p>
                    <a href="<?= BASE_URL ?>pelanggan/katalog.php" class="btn btn-crafty-primary w-100 py-3">
                        <i class="bi bi-grid-3x3-gap-fill me-2"></i> Kunjungi Katalog Lengkap
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
