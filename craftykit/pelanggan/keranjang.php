<?php
/**
 * CraftyKit - Keranjang Belanja Pelanggan
 * Mengelola item, update quantity, hapus item, dan hitung subtotal & total otomatis
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
$userId = $_SESSION['user_id'];

// Ambil atau buat keranjang user
$stmtCart = $pdo->prepare("SELECT id FROM keranjang WHERE user_id = ?");
$stmtCart->execute([$userId]);
$cartId = $stmtCart->fetchColumn();

if (!$cartId) {
    $stmtCreate = $pdo->prepare("INSERT INTO keranjang (user_id) VALUES (?)");
    $stmtCreate->execute([$userId]);
    $cartId = $pdo->lastInsertId();
}

// Handler POST: Update Quantity atau Hapus Item
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = $_POST['action'] ?? '';
    $detailId = (int)($_POST['detail_id'] ?? 0);

    if ($action === 'update') {
        $newQty = (int)($_POST['jumlah'] ?? 1);
        if ($newQty <= 0) {
            $stmtDel = $pdo->prepare("DELETE FROM detail_keranjang WHERE id = ? AND keranjang_id = ?");
            $stmtDel->execute([$detailId, $cartId]);
            set_flash('info', 'Item dihapus dari keranjang.');
        } else {
            // Cek stok maksimum
            $stmtCheck = $pdo->prepare("SELECT p.stok, p.nama_produk 
                                        FROM detail_keranjang dk 
                                        JOIN produk p ON dk.produk_id = p.id 
                                        WHERE dk.id = ? AND dk.keranjang_id = ?");
            $stmtCheck->execute([$detailId, $cartId]);
            $item = $stmtCheck->fetch();

            if ($item) {
                if ($newQty > $item['stok']) {
                    $newQty = $item['stok'];
                    set_flash('warning', 'Jumlah disesuaikan dengan stok tersedia untuk ' . htmlspecialchars($item['nama_produk']) . ' (Maks: ' . $item['stok'] . ').');
                }
                $stmtUp = $pdo->prepare("UPDATE detail_keranjang SET jumlah = ? WHERE id = ? AND keranjang_id = ?");
                $stmtUp->execute([$newQty, $detailId, $cartId]);
            }
        }
    } elseif ($action === 'remove') {
        $stmtDel = $pdo->prepare("DELETE FROM detail_keranjang WHERE id = ? AND keranjang_id = ?");
        $stmtDel->execute([$detailId, $cartId]);
        set_flash('success', 'Produk berhasil dihapus dari keranjang.');
    }

    redirect('pelanggan/keranjang.php');
}

// Ambil semua item keranjang
$stmtItems = $pdo->prepare("SELECT dk.id as detail_id, dk.jumlah, p.id as produk_id, p.kode_produk, 
                                   p.nama_produk, p.harga_jual, p.stok, p.satuan, p.gambar, k.nama_kategori 
                            FROM detail_keranjang dk 
                            JOIN produk p ON dk.produk_id = p.id 
                            JOIN kategori k ON p.kategori_id = k.id 
                            WHERE dk.keranjang_id = ? 
                            ORDER BY dk.id DESC");
$stmtItems->execute([$cartId]);
$cartItems = $stmtItems->fetchAll();

// Hitung total belanja
$totalBelanja = 0;
foreach ($cartItems as $item) {
    $totalBelanja += ($item['harga_jual'] * $item['jumlah']);
}

$pageTitle = 'Keranjang Belanja - CraftyKit';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="py-4 bg-light border-bottom">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1 small">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php" class="text-success text-decoration-none">Beranda</a></li>
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>pelanggan/katalog.php" class="text-success text-decoration-none">Katalog</a></li>
                <li class="breadcrumb-item active" aria-current="page">Keranjang Belanja</li>
            </ol>
        </nav>
        <h1 class="h3 fw-bold text-dark mb-0">Keranjang Belanja Anda</h1>
    </div>
</div>

<div class="container py-5">
    <?php if (count($cartItems) > 0): ?>
        <div class="row g-4">
            <!-- Daftar Item Keranjang -->
            <div class="col-lg-8">
                <div class="card border rounded-4 shadow-sm overflow-hidden mb-3">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="bg-light text-muted small text-uppercase">
                                <tr>
                                    <th class="ps-4 py-3" style="width: 45%;">Produk DIY</th>
                                    <th class="text-center py-3" style="width: 20%;">Jumlah</th>
                                    <th class="text-end py-3" style="width: 20%;">Subtotal</th>
                                    <th class="text-center pe-4 py-3" style="width: 15%;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cartItems as $item): 
                                    $subtotal = $item['harga_jual'] * $item['jumlah'];
                                ?>
                                    <tr>
                                        <!-- Produk Detail -->
                                        <td class="ps-4 py-3">
                                            <div class="d-flex align-items-center gap-3">
                                                <img src="<?= BASE_URL ?>uploads/produk/<?= htmlspecialchars($item['gambar']) ?>" 
                                                     alt="<?= htmlspecialchars($item['nama_produk']) ?>" 
                                                     class="rounded-3 border" 
                                                     style="width: 64px; height: 64px; object-fit: cover;"
                                                     onerror="this.src='<?= BASE_URL ?>uploads/produk/default-kit.jpg'">
                                                <div>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill mb-1" style="font-size: 0.7rem;">
                                                        <?= htmlspecialchars($item['nama_kategori']) ?>
                                                    </span>
                                                    <h6 class="fw-bold mb-1">
                                                        <a href="<?= BASE_URL ?>pelanggan/detail_produk.php?id=<?= $item['produk_id'] ?>" class="text-dark text-decoration-none">
                                                            <?= htmlspecialchars($item['nama_produk']) ?>
                                                        </a>
                                                    </h6>
                                                    <small class="text-muted d-block"><?= format_rupiah($item['harga_jual']) ?> / <?= htmlspecialchars($item['satuan']) ?></small>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- Update Qty Form -->
                                        <td class="text-center py-3">
                                            <form action="" method="POST" class="d-inline-flex align-items-center justify-content-center">
                                                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                                <input type="hidden" name="action" value="update">
                                                <input type="hidden" name="detail_id" value="<?= $item['detail_id'] ?>">
                                                <div class="input-group input-group-sm" style="width: 110px;">
                                                    <input type="number" name="jumlah" class="form-control text-center fw-bold" 
                                                           value="<?= $item['jumlah'] ?>" min="1" max="<?= $item['stok'] ?>" 
                                                           onchange="this.form.submit()">
                                                </div>
                                            </form>
                                            <small class="d-block text-muted mt-1" style="font-size: 0.7rem;">Stok: <?= $item['stok'] ?></small>
                                        </td>

                                        <!-- Subtotal -->
                                        <td class="text-end py-3 fw-bold text-success font-heading">
                                            <?= format_rupiah($subtotal) ?>
                                        </td>

                                        <!-- Hapus Button -->
                                        <td class="text-center pe-4 py-3">
                                            <form action="" method="POST" onsubmit="return confirm('Hapus produk ini dari keranjang?');">
                                                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                                <input type="hidden" name="action" value="remove">
                                                <input type="hidden" name="detail_id" value="<?= $item['detail_id'] ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm rounded-circle p-2" title="Hapus">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center">
                    <a href="<?= BASE_URL ?>pelanggan/katalog.php" class="btn btn-outline-secondary rounded-pill px-4">
                        <i class="bi bi-arrow-left me-1"></i> Lanjut Belanja
                    </a>
                </div>
            </div>

            <!-- Ringkasan Belanja & Checkout -->
            <div class="col-lg-4">
                <div class="card border rounded-4 shadow-sm p-4 sticky-top" style="top: 100px;">
                    <h5 class="fw-bold text-dark mb-4 pb-2 border-bottom">Ringkasan Pesanan</h5>

                    <div class="d-flex justify-content-between text-muted mb-2">
                        <span>Total Harga Barang (<?= count($cartItems) ?> item)</span>
                        <span class="fw-semibold text-dark"><?= format_rupiah($totalBelanja) ?></span>
                    </div>

                    <div class="d-flex justify-content-between text-muted mb-2">
                        <span>Biaya Pengiriman</span>
                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Gratis Ongkir</span>
                    </div>

                    <div class="d-flex justify-content-between text-muted mb-3">
                        <span>Proteksi Dus & Bubble Wrap</span>
                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Gratis</span>
                    </div>

                    <hr class="my-3">

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <span class="fw-bold text-dark fs-5">Total Pembayaran</span>
                        <span class="fw-bold text-success fs-4 font-heading"><?= format_rupiah($totalBelanja) ?></span>
                    </div>

                    <a href="<?= BASE_URL ?>pelanggan/checkout.php" class="btn btn-crafty-primary w-100 py-3 mb-2">
                        <i class="bi bi-credit-card-2-front-fill me-2"></i> Lanjut ke Checkout
                    </a>

                    <div class="text-center mt-3">
                        <small class="text-muted"><i class="bi bi-shield-lock-fill text-success me-1"></i> Transaksi Aman & Terverifikasi</small>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- Keranjang Kosong -->
        <div class="text-center py-5 bg-white rounded-4 border p-5">
            <div class="brand-icon-box mx-auto mb-3" style="width: 80px; height: 80px; font-size: 2.5rem;">
                <i class="bi bi-cart-x"></i>
            </div>
            <h3 class="h4 fw-bold text-dark">Keranjang Belanja Masih Kosong</h3>
            <p class="text-muted max-w-500 mx-auto mb-4">
                Yuk, temukan paket kreasi DIY favoritmu sekarang dan mulailah membuat karya tangan yang indah!
            </p>
            <a href="<?= BASE_URL ?>pelanggan/katalog.php" class="btn btn-crafty-primary px-4 py-2">
                <i class="bi bi-bag-plus-fill me-2"></i> Mulai Belanja Sekarang
            </a>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
