<?php
/**
 * CraftyKit - Katalog Produk DIY
 * Fitur: Pencarian, Filter Kategori, Filter Rentang Harga, Tingkat Kesulitan, Pengurutan
 */
require_once __DIR__ . '/../config/database.php';

// Ambil parameter filter & sort
$search = trim($_GET['q'] ?? '');
$kategoriId = (int)($_GET['kategori'] ?? 0);
$kesulitan = trim($_GET['kesulitan'] ?? '');
$minPrice = (int)($_GET['min_price'] ?? 0);
$maxPrice = (int)($_GET['max_price'] ?? 0);
$sort = trim($_GET['sort'] ?? 'terbaru');

// Query dasar
$sql = "SELECT p.*, k.nama_kategori, COALESCE(SUM(dt.jumlah), 0) as terjual 
        FROM produk p 
        JOIN kategori k ON p.kategori_id = k.id 
        LEFT JOIN detail_transaksi dt ON p.id = dt.produk_id 
        WHERE p.status = 'aktif'";

$params = [];

if (!empty($search)) {
    $sql .= " AND (p.nama_produk LIKE ? OR p.deskripsi LIKE ? OR p.kode_produk LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

if ($kategoriId > 0) {
    $sql .= " AND p.kategori_id = ?";
    $params[] = $kategoriId;
}

if (!empty($kesulitan) && in_array($kesulitan, ['Pemula', 'Menengah', 'Mahir'])) {
    $sql .= " AND p.tingkat_kesulitan = ?";
    $params[] = $kesulitan;
}

if ($minPrice > 0) {
    $sql .= " AND p.harga_jual >= ?";
    $params[] = $minPrice;
}

if ($maxPrice > 0) {
    $sql .= " AND p.harga_jual <= ?";
    $params[] = $maxPrice;
}

$sql .= " GROUP BY p.id";

// Pengurutan
switch ($sort) {
    case 'harga_asc':
        $sql .= " ORDER BY p.harga_jual ASC";
        break;
    case 'harga_desc':
        $sql .= " ORDER BY p.harga_jual DESC";
        break;
    case 'terlaris':
        $sql .= " ORDER BY terjual DESC, p.id ASC";
        break;
    case 'terbaru':
    default:
        $sql .= " ORDER BY p.id DESC";
        break;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$produkList = $stmt->fetchAll();

// Ambil semua kategori untuk filter sidebar
$kategoriList = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori ASC")->fetchAll();

$pageTitle = 'Katalog Produk DIY - CraftyKit';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="py-4 bg-light border-bottom">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1 small">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php" class="text-success text-decoration-none">Beranda</a></li>
                <li class="breadcrumb-item active" aria-current="page">Katalog DIY</li>
            </ol>
        </nav>
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
            <div>
                <h1 class="h3 fw-bold text-dark mb-0">Katalog Perlengkapan & Paket DIY</h1>
                <p class="text-muted small mb-0">Menampilkan <?= count($produkList) ?> paket kerajinan tangan siap pakai.</p>
            </div>
            
            <!-- Mobile Filter Trigger -->
            <button class="btn btn-outline-success d-md-none rounded-pill" type="button" data-bs-toggle="collapse" data-bs-target="#filterSidebar">
                <i class="bi bi-funnel me-1"></i> Buka Filter & Kategori
            </button>
        </div>
    </div>
</div>

<div class="container py-5">
    <div class="row g-4">
        <!-- ==============================================================
             SIDEBAR FILTER
             ============================================================== -->
        <div class="col-lg-3 col-md-4">
            <div class="collapse d-md-block" id="filterSidebar">
                <form action="" method="GET" class="card border rounded-4 shadow-sm p-4 sticky-top" style="top: 100px;">
                    <!-- Pencarian Kata Kunci -->
                    <div class="mb-4">
                        <label class="form-label small fw-bold text-dark text-uppercase">Cari Produk</label>
                        <div class="input-group">
                            <input type="text" name="q" class="form-control form-control-crafty rounded-start-3" 
                                   placeholder="Cari kit, manik, rajut..." value="<?= htmlspecialchars($search) ?>">
                            <button type="submit" class="btn btn-crafty-primary rounded-end-3 px-3">
                                <i class="bi bi-search"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Filter Kategori -->
                    <div class="mb-4">
                        <label class="form-label small fw-bold text-dark text-uppercase">Kategori DIY</label>
                        <div class="d-flex flex-column gap-1">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="kategori" id="kat_all" value="0" <?= ($kategoriId == 0) ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="kat_all">Semua Kategori</label>
                            </div>
                            <?php foreach ($kategoriList as $k): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="kategori" id="kat_<?= $k['id'] ?>" value="<?= $k['id'] ?>" <?= ($kategoriId == $k['id']) ? 'checked' : '' ?>>
                                    <label class="form-check-label small" for="kat_<?= $k['id'] ?>">
                                        <?= htmlspecialchars($k['nama_kategori']) ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Filter Tingkat Kesulitan -->
                    <div class="mb-4">
                        <label class="form-label small fw-bold text-dark text-uppercase">Tingkat Kesulitan</label>
                        <div class="d-flex flex-column gap-1">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="kesulitan" id="diff_all" value="" <?= empty($kesulitan) ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="diff_all">Semua Tingkat</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="kesulitan" id="diff_pemula" value="Pemula" <?= ($kesulitan === 'Pemula') ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="diff_pemula">
                                    <span class="badge badge-diff-pemula rounded-pill me-1">Pemula</span> (Mudah)
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="kesulitan" id="diff_menengah" value="Menengah" <?= ($kesulitan === 'Menengah') ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="diff_menengah">
                                    <span class="badge badge-diff-menengah rounded-pill me-1">Menengah</span> (Sedang)
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="kesulitan" id="diff_mahir" value="Mahir" <?= ($kesulitan === 'Mahir') ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="diff_mahir">
                                    <span class="badge badge-diff-mahir rounded-pill me-1">Mahir</span> (Tantangan)
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Filter Rentang Harga -->
                    <div class="mb-4">
                        <label class="form-label small fw-bold text-dark text-uppercase">Rentang Harga (Rp)</label>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="number" name="min_price" class="form-control form-control-crafty form-control-sm" placeholder="Min" value="<?= $minPrice > 0 ? $minPrice : '' ?>" step="5000">
                            </div>
                            <div class="col-6">
                                <input type="number" name="max_price" class="form-control form-control-crafty form-control-sm" placeholder="Maks" value="<?= $maxPrice > 0 ? $maxPrice : '' ?>" step="5000">
                            </div>
                        </div>
                    </div>

                    <!-- Urutkan -->
                    <div class="mb-4">
                        <label class="form-label small fw-bold text-dark text-uppercase">Urutkan Berdasarkan</label>
                        <select name="sort" class="form-select form-control-crafty">
                            <option value="terbaru" <?= ($sort === 'terbaru') ? 'selected' : '' ?>>Produk Terbaru</option>
                            <option value="terlaris" <?= ($sort === 'terlaris') ? 'selected' : '' ?>>Produk Terlaris</option>
                            <option value="harga_asc" <?= ($sort === 'harga_asc') ? 'selected' : '' ?>>Harga: Terendah ke Tertinggi</option>
                            <option value="harga_desc" <?= ($sort === 'harga_desc') ? 'selected' : '' ?>>Harga: Tertinggi ke Terendah</option>
                        </select>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-crafty-primary">
                            <i class="bi bi-funnel-fill"></i> Terapkan Filter
                        </button>
                        <a href="<?= BASE_URL ?>pelanggan/katalog.php" class="btn btn-light border text-muted">
                            Reset Filter
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- ==============================================================
             DAFTAR PRODUK (GRID)
             ============================================================== -->
        <div class="col-lg-9 col-md-8">
            <!-- Active filter chips -->
            <?php if (!empty($search) || $kategoriId > 0 || !empty($kesulitan) || $minPrice > 0 || $maxPrice > 0): ?>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-4 p-3 bg-white border rounded-3">
                    <span class="small text-muted fw-bold">Filter Aktif:</span>
                    <?php if (!empty($search)): ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                            Pencarian: "<?= htmlspecialchars($search) ?>"
                        </span>
                    <?php endif; ?>
                    <?php if ($kategoriId > 0): 
                        $katName = '';
                        foreach ($kategoriList as $k) { if ($k['id'] == $kategoriId) $katName = $k['nama_kategori']; }
                    ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                            Kategori: <?= htmlspecialchars($katName) ?>
                        </span>
                    <?php endif; ?>
                    <?php if (!empty($kesulitan)): ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                            Kesulitan: <?= htmlspecialchars($kesulitan) ?>
                        </span>
                    <?php endif; ?>
                    <a href="<?= BASE_URL ?>pelanggan/katalog.php" class="small text-danger text-decoration-none ms-auto">
                        <i class="bi bi-x-circle me-1"></i>Hapus Semua Filter
                    </a>
                </div>
            <?php endif; ?>

            <?php if (count($produkList) > 0): ?>
                <div class="row g-4">
                    <?php foreach ($produkList as $prod): ?>
                        <div class="col-12 col-sm-6 col-xl-4">
                            <div class="card-product">
                                <div class="card-product-img-wrap">
                                    <span class="card-product-badge-top badge <?= ($prod['stok'] > 0) ? 'bg-white text-dark shadow-sm' : 'bg-danger text-white' ?>">
                                        <?= ($prod['stok'] > 0) ? '<i class="bi bi-box-seam me-1 text-success"></i> Stok: ' . $prod['stok'] : 'Stok Habis' ?>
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
                                            <small class="text-muted d-block" style="font-size: 0.72rem;">Harga</small>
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
            <?php else: ?>
                <!-- Empty State -->
                <div class="text-center py-5 bg-white rounded-4 border p-5">
                    <div class="brand-icon-box mx-auto mb-3" style="width: 70px; height: 70px; font-size: 2rem;">
                        <i class="bi bi-search"></i>
                    </div>
                    <h3 class="h4 fw-bold text-dark">Tidak Ada Produk yang Cocok</h3>
                    <p class="text-muted max-w-500 mx-auto mb-4">
                        Maaf, kami tidak dapat menemukan produk yang sesuai dengan filter atau kata kunci pencarian Anda. Coba ganti kata kunci atau reset filter.
                    </p>
                    <a href="<?= BASE_URL ?>pelanggan/katalog.php" class="btn btn-crafty-primary">
                        <i class="bi bi-arrow-clockwise"></i> Reset Semua Filter
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
