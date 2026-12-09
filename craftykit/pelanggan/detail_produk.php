<?php
/**
 * CraftyKit - Detail Produk DIY
 * Fitur: Rincian Bahan/Isi, Tingkat Kesulitan, Estimasi Waktu, Interaktif Qty & Tambah ke Keranjang
 */
require_once __DIR__ . '/../config/database.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    set_flash('danger', 'Produk tidak ditemukan.');
    redirect('pelanggan/katalog.php');
}

$stmt = $pdo->prepare("SELECT p.*, k.nama_kategori 
                       FROM produk p 
                       JOIN kategori k ON p.kategori_id = k.id 
                       WHERE p.id = ? AND p.status = 'aktif'");
$stmt->execute([$id]);
$produk = $stmt->fetch();

if (!$produk) {
    set_flash('danger', 'Produk tidak ditemukan atau sedang tidak aktif.');
    redirect('pelanggan/katalog.php');
}

// Proses Tambah ke Keranjang
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (empty($_SESSION['user_id'])) {
        set_flash('warning', 'Silakan masuk ke akun Anda untuk menambahkan produk ke keranjang.');
        redirect('login.php');
    }

    $qty = (int)($_POST['jumlah'] ?? 1);
    if ($qty < 1) $qty = 1;
    if ($qty > $produk['stok']) $qty = $produk['stok'];

    if ($produk['stok'] <= 0) {
        set_flash('danger', 'Maaf, stok produk ini sedang habis.');
        redirect('pelanggan/detail_produk.php?id=' . $id);
    }

    $userId = $_SESSION['user_id'];

    // Dapatkan keranjang user
    $stmtCart = $pdo->prepare("SELECT id FROM keranjang WHERE user_id = ?");
    $stmtCart->execute([$userId]);
    $cartId = $stmtCart->fetchColumn();

    if (!$cartId) {
        $stmtCreateCart = $pdo->prepare("INSERT INTO keranjang (user_id) VALUES (?)");
        $stmtCreateCart->execute([$userId]);
        $cartId = $pdo->lastInsertId();
    }

    // Masukkan / update detail_keranjang
    $stmtDetail = $pdo->prepare("INSERT INTO detail_keranjang (keranjang_id, produk_id, jumlah) 
                                 VALUES (?, ?, ?) 
                                 ON DUPLICATE KEY UPDATE jumlah = jumlah + VALUES(jumlah)");
    $stmtDetail->execute([$cartId, $id, $qty]);

    // Jika tombol 'beli_langsung' ditekan, langsung redirect ke checkout
    if (isset($_POST['beli_langsung'])) {
        redirect('pelanggan/checkout.php');
    } else {
        set_flash('success', 'Produk berhasil dimasukkan ke keranjang belanja!');
        redirect('pelanggan/keranjang.php');
    }
}

// Ambil produk terkait dari kategori yang sama
$stmtRelated = $pdo->prepare("SELECT * FROM produk 
                              WHERE kategori_id = ? AND id != ? AND status = 'aktif' 
                              LIMIT 4");
$stmtRelated->execute([$produk['kategori_id'], $id]);
$relatedProducts = $stmtRelated->fetchAll();

$pageTitle = htmlspecialchars($produk['nama_produk']) . ' - CraftyKit';
$pageDesc = htmlspecialchars(substr($produk['deskripsi'], 0, 150));
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="py-3 bg-light border-bottom">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php" class="text-success text-decoration-none">Beranda</a></li>
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>pelanggan/katalog.php" class="text-success text-decoration-none">Katalog</a></li>
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>pelanggan/katalog.php?kategori=<?= $produk['kategori_id'] ?>" class="text-success text-decoration-none"><?= htmlspecialchars($produk['nama_kategori']) ?></a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($produk['nama_produk']) ?></li>
            </ol>
        </nav>
    </div>
</div>

<div class="container py-5">
    <div class="row g-5">
        <!-- Foto Produk -->
        <div class="col-lg-6">
            <div class="border rounded-4 overflow-hidden shadow-sm bg-white p-3">
                <img src="<?= BASE_URL ?>uploads/produk/<?= htmlspecialchars($produk['gambar']) ?>" 
                     alt="<?= htmlspecialchars($produk['nama_produk']) ?>" 
                     class="img-fluid rounded-4 w-100" 
                     style="max-height: 480px; object-fit: cover;"
                     onerror="this.src='<?= BASE_URL ?>uploads/produk/default-kit.jpg'">
            </div>
            <div class="d-flex align-items-center justify-content-between p-3 mt-3 bg-light rounded-3 border">
                <div class="d-flex align-items-center gap-2 small text-muted">
                    <i class="bi bi-shield-check text-success fs-5"></i>
                    <span>Jaminan Bahan Berkualitas & Aman</span>
                </div>
                <div class="d-flex align-items-center gap-2 small text-muted">
                    <i class="bi bi-box-seam text-success fs-5"></i>
                    <span>Kemasan Dus Tebal + Bubble Wrap</span>
                </div>
            </div>
        </div>

        <!-- Informasi Produk & Form Order -->
        <div class="col-lg-6">
            <div class="d-flex align-items-center gap-2 mb-2">
                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 rounded-pill">
                    <?= htmlspecialchars($produk['nama_kategori']) ?>
                </span>
                <span class="badge bg-light text-muted border px-2 py-1 rounded-pill">
                    Kode: <?= htmlspecialchars($produk['kode_produk']) ?>
                </span>
            </div>

            <h1 class="h2 fw-bold text-dark mb-3"><?= htmlspecialchars($produk['nama_produk']) ?></h1>

            <!-- Harga & Status Stok -->
            <div class="p-3 rounded-4 bg-light border mb-4 d-flex align-items-center justify-content-between">
                <div>
                    <small class="text-muted d-block">Harga Paket Lengkap</small>
                    <span class="display-6 fw-bold text-success font-heading">
                        <?= format_rupiah($produk['harga_jual']) ?>
                    </span>
                    <span class="text-muted small">/ <?= htmlspecialchars($produk['satuan']) ?></span>
                </div>
                <div class="text-end">
                    <small class="text-muted d-block">Ketersediaan</small>
                    <?php if ($produk['stok'] > 0): ?>
                        <span class="badge bg-success text-white px-3 py-2 rounded-pill">
                            <i class="bi bi-check-circle-fill me-1"></i> Tersedia (<?= $produk['stok'] ?> <?= htmlspecialchars($produk['satuan']) ?>)
                        </span>
                    <?php else: ?>
                        <span class="badge bg-danger text-white px-3 py-2 rounded-pill">
                            <i class="bi bi-x-circle-fill me-1"></i> Stok Habis
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- DIY Meta: Kesulitan & Waktu Pengerjaan -->
            <div class="row g-3 mb-4">
                <div class="col-6">
                    <div class="p-3 bg-white rounded-3 border d-flex align-items-center gap-3">
                        <div class="rounded-3 bg-success-subtle p-2 text-success">
                            <i class="bi bi-mortarboard fs-4"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block" style="font-size: 0.75rem;">Tingkat Kesulitan</small>
                            <span class="badge badge-diff-<?= strtolower($produk['tingkat_kesulitan']) ?> rounded-pill px-2 py-1">
                                <?= $produk['tingkat_kesulitan'] ?>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="col-6">
                    <div class="p-3 bg-white rounded-3 border d-flex align-items-center gap-3">
                        <div class="rounded-3 bg-primary-subtle p-2 text-primary">
                            <i class="bi bi-hourglass-split fs-4"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block" style="font-size: 0.75rem;">Estimasi Pengerjaan</small>
                            <span class="fw-bold text-dark small"><?= htmlspecialchars($produk['estimasi_pengerjaan']) ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Form Tambah ke Keranjang / Beli Sekarang -->
            <?php if ($produk['stok'] > 0): ?>
                <form action="" method="POST" class="mb-4">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    <input type="hidden" id="unitPriceValue" value="<?= $produk['harga_jual'] ?>">

                    <div class="p-4 bg-white rounded-4 border shadow-sm mb-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <label class="fw-bold text-dark mb-0">Atur Jumlah Pembelian:</label>
                            <span class="small text-muted">Maksimal: <?= $produk['stok'] ?></span>
                        </div>

                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="input-group" style="width: 140px;">
                                <button type="button" class="btn btn-outline-secondary" id="btnQtyMinus"><i class="bi bi-dash"></i></button>
                                <input type="number" name="jumlah" id="productQty" class="form-control text-center fw-bold" value="1" min="1" max="<?= $produk['stok'] ?>">
                                <button type="button" class="btn btn-outline-secondary" id="btnQtyPlus"><i class="bi bi-plus"></i></button>
                            </div>

                            <div class="flex-grow-1 text-end">
                                <small class="text-muted d-block">Subtotal:</small>
                                <span class="fs-5 fw-bold text-success" id="calcSubtotalValue"><?= format_rupiah($produk['harga_jual']) ?></span>
                            </div>
                        </div>

                        <div class="d-grid gap-2 d-sm-flex">
                            <button type="submit" name="tambah_keranjang" class="btn btn-crafty-outline flex-grow-1 py-3">
                                <i class="bi bi-cart-plus me-1"></i> Tambah ke Keranjang
                            </button>
                            <button type="submit" name="beli_langsung" value="1" class="btn btn-crafty-primary flex-grow-1 py-3">
                                <i class="bi bi-lightning-charge-fill me-1"></i> Beli Sekarang
                            </button>
                        </div>
                    </div>
                </form>
            <?php else: ?>
                <div class="alert alert-secondary rounded-4 p-4 text-center mb-4">
                    <h5 class="fw-bold mb-1 text-muted">Stok Sedang Kosong</h5>
                    <p class="small text-muted mb-0">Paket DIY ini sedang dalam proses produksi ulang oleh perajin kami. Silakan periksa kembali nanti.</p>
                </div>
            <?php endif; ?>

            <!-- Tab Rincian & Bahan -->
            <ul class="nav nav-pills mb-3 border-bottom pb-2" id="prodTab" role="tablist">
                <li class="nav-item">
                    <button class="nav-link active rounded-pill px-4 text-dark" id="desc-tab" data-bs-toggle="tab" data-bs-target="#descContent">
                        Deskripsi Produk
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link rounded-pill px-4 text-dark" id="mat-tab" data-bs-toggle="tab" data-bs-target="#matContent">
                        Bahan & Isi Paket
                    </button>
                </li>
            </ul>

            <div class="tab-content">
                <div class="tab-pane fade show active" id="descContent">
                    <p class="text-muted" style="line-height: 1.8;">
                        <?= nl2br(htmlspecialchars($produk['deskripsi'])) ?>
                    </p>
                </div>
                <div class="tab-pane fade" id="matContent">
                    <div class="p-3 bg-light rounded-3 border">
                        <h6 class="fw-bold text-success mb-2"><i class="bi bi-box-seam me-2"></i>Isi di dalam Kotak:</h6>
                        <ul class="mb-0 text-muted ps-3">
                            <?php 
                            $items = explode(',', $produk['bahan_isi'] ?? '');
                            foreach ($items as $item): 
                                $trimItem = trim($item);
                                if (!empty($trimItem)):
                            ?>
                                <li class="mb-1"><?= htmlspecialchars($trimItem) ?></li>
                            <?php 
                                endif;
                            endforeach; 
                            ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Produk Terkait -->
    <?php if (count($relatedProducts) > 0): ?>
        <div class="mt-5 pt-5 border-top">
            <h3 class="h4 fw-bold text-dark mb-4">Produk DIY Serupa</h3>
            <div class="row g-4">
                <?php foreach ($relatedProducts as $rel): ?>
                    <div class="col-6 col-md-3">
                        <div class="card-product">
                            <div class="card-product-img-wrap" style="height: 180px;">
                                <img src="<?= BASE_URL ?>uploads/produk/<?= htmlspecialchars($rel['gambar']) ?>" alt="<?= htmlspecialchars($rel['nama_produk']) ?>" onerror="this.src='<?= BASE_URL ?>uploads/produk/default-kit.jpg'">
                            </div>
                            <div class="card-product-body p-3">
                                <h4 class="card-product-title fs-6">
                                    <a href="<?= BASE_URL ?>pelanggan/detail_produk.php?id=<?= $rel['id'] ?>">
                                        <?= htmlspecialchars($rel['nama_produk']) ?>
                                    </a>
                                </h4>
                                <div class="card-product-footer pt-2">
                                    <span class="card-product-price fs-6"><?= format_rupiah($rel['harga_jual']) ?></span>
                                    <a href="<?= BASE_URL ?>pelanggan/detail_produk.php?id=<?= $rel['id'] ?>" class="btn btn-crafty-outline btn-sm rounded-pill px-2 py-1" style="font-size: 0.75rem;">
                                        Lihat
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
