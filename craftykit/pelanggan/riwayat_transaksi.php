<?php
/**
 * CraftyKit - Riwayat Transaksi & Status Pesanan Pelanggan
 * Mengelola status pesanan, upload bukti pembayaran, batalkan pesanan, dan cetak invoice
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
$userId = $_SESSION['user_id'];

// Handler Upload Bukti Pembayaran
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_bukti'])) {
    verify_csrf();

    $transaksiId = (int)($_POST['transaksi_id'] ?? 0);

    // Validasi kepemilikan transaksi
    $stmtCheck = $pdo->prepare("SELECT * FROM transaksi WHERE id = ? AND user_id = ?");
    $stmtCheck->execute([$transaksiId, $userId]);
    $trx = $stmtCheck->fetch();

    if (!$trx) {
        set_flash('danger', 'Transaksi tidak ditemukan.');
        redirect('pelanggan/riwayat_transaksi.php');
    }

    if (isset($_FILES['bukti_pembayaran']) && $_FILES['bukti_pembayaran']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['bukti_pembayaran'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];

        // Validasi ekstensi & MIME type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];

        if (!in_array($ext, $allowed) || !in_array($mime, $allowedMimes)) {
            set_flash('danger', 'Format gambar bukti pembayaran harus JPG, PNG, atau WEBP.');
        } elseif ($file['size'] > 3 * 1024 * 1024) {
            set_flash('danger', 'Ukuran file gambar maksimal adalah 3 MB.');
        } else {
            $filename = 'bukti-' . time() . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
            $destination = __DIR__ . '/../uploads/pembayaran/' . $filename;

            if (move_uploaded_file($file['tmp_name'], $destination)) {
                // Simpan ke tabel pembayaran
                $stmtPay = $pdo->prepare("INSERT INTO pembayaran (transaksi_id, jumlah_pembayaran, metode_pembayaran, bukti_pembayaran, status_verifikasi) 
                                          VALUES (?, ?, ?, ?, 'menunggu')");
                $stmtPay->execute([$transaksiId, $trx['total_harga'], $trx['metode_pembayaran'], $filename]);

                // Update status transaksi
                $stmtUp = $pdo->prepare("UPDATE transaksi 
                                         SET status_pembayaran = 'menunggu_verifikasi', status_pesanan = 'Menunggu verifikasi' 
                                         WHERE id = ?");
                $stmtUp->execute([$transaksiId]);

                set_flash('success', 'Bukti pembayaran berhasil diunggah! Admin akan segera memverifikasi pesanan Anda.');
            } else {
                set_flash('danger', 'Gagal menyimpan file bukti pembayaran.');
            }
        }
    } else {
        set_flash('danger', 'Silakan pilih file gambar bukti transfer terlebih dahulu.');
    }

    redirect('pelanggan/riwayat_transaksi.php');
}

// Handler Batalkan Pesanan (Hanya jika status 'Menunggu pembayaran')
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['batalkan_pesanan'])) {
    verify_csrf();
    $transaksiId = (int)($_POST['transaksi_id'] ?? 0);

    try {
        $pdo->beginTransaction();

        $stmtCheck = $pdo->prepare("SELECT * FROM transaksi WHERE id = ? AND user_id = ? FOR UPDATE");
        $stmtCheck->execute([$transaksiId, $userId]);
        $trx = $stmtCheck->fetch();

        if ($trx && $trx['status_pesanan'] === 'Menunggu pembayaran') {
            // Kembalikan stok produk
            $stmtDetails = $pdo->prepare("SELECT produk_id, jumlah FROM detail_transaksi WHERE transaksi_id = ?");
            $stmtDetails->execute([$transaksiId]);
            $items = $stmtDetails->fetchAll();

            $stmtRestoreStock = $pdo->prepare("UPDATE produk SET stok = stok + ? WHERE id = ?");
            foreach ($items as $it) {
                $stmtRestoreStock->execute([$it['jumlah'], $it['produk_id']]);
            }

            // Update status transaksi menjadi Dibatalkan
            $stmtCancel = $pdo->prepare("UPDATE transaksi SET status_pesanan = 'Dibatalkan' WHERE id = ?");
            $stmtCancel->execute([$transaksiId]);

            $pdo->commit();
            set_flash('info', "Pesanan #{$trx['nomor_transaksi']} berhasil dibatalkan dan stok dikembalikan.");
        } else {
            throw new Exception("Pesanan tidak dapat dibatalkan pada status ini.");
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        set_flash('danger', $e->getMessage());
    }

    redirect('pelanggan/riwayat_transaksi.php');
}

// Ambil semua transaksi milik user
$stmtList = $pdo->prepare("SELECT t.*, p.bukti_pembayaran, p.status_verifikasi 
                           FROM transaksi t 
                           LEFT JOIN pembayaran p ON t.id = p.transaksi_id 
                           WHERE t.user_id = ? 
                           ORDER BY t.id DESC");
$stmtList->execute([$userId]);
$transaksiList = $stmtList->fetchAll();

$pageTitle = 'Riwayat Transaksi - CraftyKit';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="py-4 bg-light border-bottom">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1 small">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php" class="text-success text-decoration-none">Beranda</a></li>
                <li class="breadcrumb-item active" aria-current="page">Riwayat Transaksi</li>
            </ol>
        </nav>
        <h1 class="h3 fw-bold text-dark mb-0">Riwayat Pesanan & Status Pengiriman</h1>
    </div>
</div>

<div class="container py-5">
    <?php if (count($transaksiList) > 0): ?>
        <div class="d-flex flex-column gap-4">
            <?php foreach ($transaksiList as $trx): 
                // Ambil detail item produk per transaksi
                $stmtItems = $pdo->prepare("SELECT dt.*, p.nama_produk, p.gambar, p.kode_produk, p.satuan 
                                            FROM detail_transaksi dt 
                                            JOIN produk p ON dt.produk_id = p.id 
                                            WHERE dt.transaksi_id = ?");
                $stmtItems->execute([$trx['id']]);
                $items = $stmtItems->fetchAll();

                $statusClass = 'badge-status-' . strtolower(str_replace(' ', '-', $trx['status_pesanan']));
            ?>
                <div class="card border rounded-4 shadow-sm overflow-hidden">
                    <!-- Header Card Transaksi -->
                    <div class="card-header bg-white border-bottom p-3 p-md-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="d-flex flex-wrap align-items-center gap-3">
                            <span class="fw-bold font-monospace text-dark fs-6"><?= htmlspecialchars($trx['nomor_transaksi']) ?></span>
                            <span class="text-muted small">&bull; <?= date('d M Y, H:i', strtotime($trx['tanggal_transaksi'])) ?> WIB</span>
                            <span class="badge bg-light text-dark border rounded-pill">
                                <i class="bi bi-wallet2 me-1"></i><?= htmlspecialchars($trx['metode_pembayaran']) ?>
                            </span>
                        </div>
                        <div>
                            <span class="badge <?= $statusClass ?> rounded-pill px-3 py-2 fw-semibold">
                                <i class="bi bi-clock-history me-1"></i> <?= $trx['status_pesanan'] ?>
                            </span>
                        </div>
                    </div>

                    <!-- Body Card: Item List -->
                    <div class="card-body p-3 p-md-4">
                        <div class="row g-4 align-items-center">
                            <div class="col-lg-8">
                                <div class="d-flex flex-column gap-3">
                                    <?php foreach ($items as $it): ?>
                                        <div class="d-flex align-items-center gap-3">
                                            <img src="<?= BASE_URL ?>uploads/produk/<?= htmlspecialchars($it['gambar']) ?>" 
                                                 alt="<?= htmlspecialchars($it['nama_produk']) ?>" 
                                                 class="rounded-3 border" 
                                                 style="width: 58px; height: 58px; object-fit: cover;"
                                                 onerror="this.src='<?= BASE_URL ?>uploads/produk/default-kit.jpg'">
                                            <div class="flex-grow-1">
                                                <h6 class="fw-bold mb-1 text-dark"><?= htmlspecialchars($it['nama_produk']) ?></h6>
                                                <small class="text-muted">
                                                    <?= $it['jumlah'] ?> <?= htmlspecialchars($it['satuan']) ?> &times; <?= format_rupiah($it['harga_satuan']) ?>
                                                </small>
                                            </div>
                                            <span class="fw-semibold text-dark"><?= format_rupiah($it['subtotal']) ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <div class="mt-3 pt-3 border-top small text-muted">
                                    <i class="bi bi-geo-alt-fill text-success me-1"></i>
                                    Alamat Pengiriman: <strong><?= htmlspecialchars($trx['alamat_pengiriman']) ?></strong>
                                    (Penerima: <?= htmlspecialchars($trx['nomor_penerima'] ?? '-') ?>)
                                </div>
                            </div>

                            <!-- Total & Aksi -->
                            <div class="col-lg-4 border-start-lg ps-lg-4">
                                <div class="bg-light p-3 rounded-4 mb-3">
                                    <small class="text-muted d-block">Total Tagihan Pesanan</small>
                                    <h4 class="fw-bold text-success font-heading mb-0"><?= format_rupiah($trx['total_harga']) ?></h4>
                                </div>

                                <div class="d-grid gap-2">
                                    <!-- Tombol Invoice -->
                                    <a href="<?= BASE_URL ?>pelanggan/invoice.php?id=<?= $trx['id'] ?>" target="_blank" class="btn btn-outline-success btn-sm rounded-pill">
                                        <i class="bi bi-printer me-1"></i> Cetak / Unduh Invoice
                                    </a>

                                    <!-- Tombol Upload Bukti Transfer -->
                                    <?php if ($trx['status_pesanan'] === 'Menunggu pembayaran'): ?>
                                        <button type="button" class="btn btn-crafty-primary btn-sm rounded-pill" data-bs-toggle="modal" data-bs-target="#modalBayar<?= $trx['id'] ?>">
                                            <i class="bi bi-upload me-1"></i> Unggah Bukti Bayar
                                        </button>

                                        <!-- Tombol Batalkan -->
                                        <form action="" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan pesanan ini?');">
                                            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                            <input type="hidden" name="batalkan_pesanan" value="1">
                                            <input type="hidden" name="transaksi_id" value="<?= $trx['id'] ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill w-100">
                                                <i class="bi bi-x-circle me-1"></i> Batalkan Pesanan
                                            </button>
                                        </form>
                                    <?php elseif ($trx['status_pesanan'] === 'Menunggu verifikasi'): ?>
                                        <div class="alert alert-info py-2 px-3 small rounded-3 mb-0 text-center">
                                            <i class="bi bi-hourglass-split me-1"></i> Bukti sedang ditinjau admin.
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal Upload Bukti Pembayaran -->
                <?php if ($trx['status_pesanan'] === 'Menunggu pembayaran'): ?>
                    <div class="modal fade" id="modalBayar<?= $trx['id'] ?>" tabindex="-1">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content rounded-4 border-0 shadow">
                                <div class="modal-header border-bottom">
                                    <h5 class="modal-title fw-bold text-dark">
                                        <i class="bi bi-upload text-success me-2"></i>Konfirmasi Pembayaran
                                    </h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <form action="" method="POST" enctype="multipart/form-data">
                                    <div class="modal-body p-4">
                                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                        <input type="hidden" name="upload_bukti" value="1">
                                        <input type="hidden" name="transaksi_id" value="<?= $trx['id'] ?>">

                                        <div class="p-3 bg-light rounded-3 mb-3 small">
                                            <div class="d-flex justify-content-between mb-1">
                                                <span>Nomor Pesanan:</span>
                                                <strong class="font-monospace"><?= htmlspecialchars($trx['nomor_transaksi']) ?></strong>
                                            </div>
                                            <div class="d-flex justify-content-between mb-1">
                                                <span>Total Ditransfer:</span>
                                                <strong class="text-success fs-6"><?= format_rupiah($trx['total_harga']) ?></strong>
                                            </div>
                                            <div class="d-flex justify-content-between">
                                                <span>Metode Pembayaran:</span>
                                                <strong><?= htmlspecialchars($trx['metode_pembayaran']) ?></strong>
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label small fw-bold text-dark">Pilih Foto Bukti Transfer / Resi (JPG, PNG, WEBP)</label>
                                            <input type="file" name="bukti_pembayaran" class="form-control form-control-crafty input-preview-image" 
                                                   data-preview-target="previewBukti<?= $trx['id'] ?>" accept="image/*" required>
                                            <small class="text-muted d-block mt-1">Ukuran maksimal file: 3 MB</small>
                                        </div>

                                        <div class="text-center">
                                            <img id="previewBukti<?= $trx['id'] ?>" src="" alt="Pratinjau Bukti" class="img-fluid rounded-3 border d-none" style="max-height: 200px;">
                                        </div>
                                    </div>
                                    <div class="modal-footer border-top">
                                        <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
                                        <button type="submit" class="btn btn-crafty-primary rounded-pill px-4">
                                            <i class="bi bi-cloud-arrow-up-fill me-1"></i> Kirim Bukti
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="text-center py-5 bg-white rounded-4 border p-5">
            <div class="brand-icon-box mx-auto mb-3" style="width: 70px; height: 70px; font-size: 2rem;">
                <i class="bi bi-receipt"></i>
            </div>
            <h3 class="h4 fw-bold text-dark">Belum Ada Riwayat Transaksi</h3>
            <p class="text-muted max-w-500 mx-auto mb-4">
                Anda belum pernah melakukan pemesanan di CraftyKit. Jelajahi katalog dan temukan paket DIY favorit Anda!
            </p>
            <a href="<?= BASE_URL ?>pelanggan/katalog.php" class="btn btn-crafty-primary">
                <i class="bi bi-bag-plus-fill me-1"></i> Belanja Produk DIY
            </a>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
