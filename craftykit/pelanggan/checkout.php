<?php
/**
 * CraftyKit - Checkout Pesanan Pelanggan
 * Menggunakan transaksi MySQL untuk konsistensi data pesanan dan pengurangan stok
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
$userId = $_SESSION['user_id'];
$user = current_user();

// Ambil item keranjang
$stmtItems = $pdo->prepare("SELECT dk.id as detail_id, dk.jumlah, p.id as produk_id, p.kode_produk, 
                                   p.nama_produk, p.harga_jual, p.harga_modal, p.stok, p.satuan, p.gambar, kat.nama_kategori 
                            FROM keranjang k 
                            JOIN detail_keranjang dk ON k.id = dk.keranjang_id 
                            JOIN produk p ON dk.produk_id = p.id 
                            JOIN kategori kat ON p.kategori_id = kat.id 
                            WHERE k.user_id = ? 
                            ORDER BY dk.id DESC");
$stmtItems->execute([$userId]);
$cartItems = $stmtItems->fetchAll();

if (empty($cartItems)) {
    set_flash('warning', 'Keranjang Anda kosong. Silakan pilih produk terlebih dahulu.');
    redirect('pelanggan/katalog.php');
}

// Hitung total belanja
$totalBelanja = 0;
foreach ($cartItems as $item) {
    $totalBelanja += ($item['harga_jual'] * $item['jumlah']);
}

$error = '';
$alamatPengiriman = $user['alamat'] ?? '';
$nomorPenerima    = $user['nomor_telepon'] ?? '';
$catatan          = '';
$metodePembayaran = 'Transfer BCA';

// Proses Pemesanan (Checkout Submit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $alamatPengiriman = trim($_POST['alamat_pengiriman'] ?? '');
    $nomorPenerima    = trim($_POST['nomor_penerima'] ?? '');
    $catatan          = trim($_POST['catatan'] ?? '');
    $metodePembayaran = trim($_POST['metode_pembayaran'] ?? 'Transfer BCA');

    if (empty($alamatPengiriman)) {
        $error = 'Alamat pengiriman wajib diisi.';
    } elseif (empty($nomorPenerima)) {
        $error = 'Nomor telepon penerima wajib diisi.';
    } else {
        try {
            // Memulai Transaksi MySQL (ACID)
            $pdo->beginTransaction();

            // 1. Validasi ulang stok setiap produk (pessimistic check with FOR UPDATE)
            foreach ($cartItems as $ci) {
                $stmtLock = $pdo->prepare("SELECT stok, nama_produk FROM produk WHERE id = ? FOR UPDATE");
                $stmtLock->execute([$ci['produk_id']]);
                $currentProd = $stmtLock->fetch();

                if (!$currentProd || $currentProd['stok'] < $ci['jumlah']) {
                    throw new Exception("Maaf, stok untuk produk '{$currentProd['nama_produk']}' tidak mencukupi (tersedia: " . ($currentProd['stok'] ?? 0) . ").");
                }
            }

            // 2. Generate Nomor Transaksi Unik
            $nomorTransaksi = generate_nomor_transaksi();

            // Status awal transaksi
            $statusPesanan = ($metodePembayaran === 'COD') ? 'Diproses' : 'Menunggu pembayaran';
            $statusPembayaran = ($metodePembayaran === 'COD') ? 'belum_dibayar' : 'belum_dibayar';

            // 3. Simpan ke tabel transaksi
            $stmtTrx = $pdo->prepare("INSERT INTO transaksi (nomor_transaksi, user_id, tanggal_transaksi, 
                                                             alamat_pengiriman, nomor_penerima, catatan, 
                                                             total_harga, metode_pembayaran, status_pembayaran, status_pesanan) 
                                      VALUES (?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?)");
            $stmtTrx->execute([
                $nomorTransaksi,
                $userId,
                $alamatPengiriman,
                $nomorPenerima,
                $catatan,
                $totalBelanja,
                $metodePembayaran,
                $statusPembayaran,
                $statusPesanan
            ]);
            $transaksiId = $pdo->lastInsertId();

            // 4. Simpan ke detail_transaksi & kurangi stok produk secara konsisten
            $stmtDetailTrx = $pdo->prepare("INSERT INTO detail_transaksi (transaksi_id, produk_id, jumlah, harga_satuan, harga_modal, subtotal) 
                                            VALUES (?, ?, ?, ?, ?, ?)");
            $stmtDecStock = $pdo->prepare("UPDATE produk SET stok = stok - ? WHERE id = ?");

            foreach ($cartItems as $item) {
                $subtotal = $item['harga_jual'] * $item['jumlah'];
                $stmtDetailTrx->execute([
                    $transaksiId,
                    $item['produk_id'],
                    $item['jumlah'],
                    $item['harga_jual'],
                    $item['harga_modal'], // Penting untuk perhitungan HPP & Laba SIA!
                    $subtotal
                ]);

                // Kurangi stok barang
                $stmtDecStock->execute([$item['jumlah'], $item['produk_id']]);
            }

            // 5. Kosongkan keranjang belanja pelanggan
            $stmtClearCart = $pdo->prepare("DELETE dk FROM detail_keranjang dk 
                                            JOIN keranjang k ON dk.keranjang_id = k.id 
                                            WHERE k.user_id = ?");
            $stmtClearCart->execute([$userId]);

            // Commit Transaksi ke MySQL
            $pdo->commit();

            set_flash('success', "Pesanan #{$nomorTransaksi} berhasil dibuat! Silakan selesaikan pembayaran.");
            redirect('pelanggan/riwayat_transaksi.php');
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = $e->getMessage();
        }
    }
}

$pageTitle = 'Checkout Pesanan - CraftyKit';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="py-4 bg-light border-bottom">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1 small">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php" class="text-success text-decoration-none">Beranda</a></li>
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>pelanggan/keranjang.php" class="text-success text-decoration-none">Keranjang</a></li>
                <li class="breadcrumb-item active" aria-current="page">Checkout</li>
            </ol>
        </nav>
        <h1 class="h3 fw-bold text-dark mb-0">Konfirmasi Pemesanan & Pembayaran</h1>
    </div>
</div>

<div class="container py-5">
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger rounded-4 p-3 mb-4 d-flex align-items-center gap-2">
            <i class="bi bi-exclamation-triangle-fill fs-4"></i>
            <div><?= htmlspecialchars($error) ?></div>
        </div>
    <?php endif; ?>

    <form action="" method="POST">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

        <div class="row g-4">
            <!-- Informasi Pengiriman & Metode Pembayaran -->
            <div class="col-lg-7">
                <!-- 1. Alamat Pengiriman -->
                <div class="card border rounded-4 shadow-sm p-4 mb-4">
                    <h5 class="fw-bold text-dark mb-3 d-flex align-items-center gap-2">
                        <span class="rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px; font-size: 0.9rem;">1</span>
                        Alamat Pengiriman & Kontak Penerima
                    </h5>

                    <div class="mb-3">
                        <label for="nama_penerima" class="form-label small fw-bold text-dark">Nama Penerima</label>
                        <input type="text" id="nama_penerima" class="form-control form-control-crafty bg-light" value="<?= htmlspecialchars($user['nama_lengkap']) ?>" readonly>
                    </div>

                    <div class="mb-3">
                        <label for="nomor_penerima" class="form-label small fw-bold text-dark">Nomor Telepon / WhatsApp Penerima *</label>
                        <input type="tel" name="nomor_penerima" id="nomor_penerima" class="form-control form-control-crafty" 
                               value="<?= htmlspecialchars($nomorPenerima) ?>" placeholder="08xxxxxxxxxx" required>
                    </div>

                    <div class="mb-3">
                        <label for="alamat_pengiriman" class="form-label small fw-bold text-dark">Alamat Lengkap Pengiriman *</label>
                        <textarea name="alamat_pengiriman" id="alamat_pengiriman" rows="3" class="form-control form-control-crafty" 
                                  placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan, kota/kabupaten, kode pos" required><?= htmlspecialchars($alamatPengiriman) ?></textarea>
                    </div>

                    <div class="mb-0">
                        <label for="catatan" class="form-label small fw-bold text-dark">Catatan untuk Penjual (Opsional)</label>
                        <input type="text" name="catatan" id="catatan" class="form-control form-control-crafty" 
                               placeholder="Contoh: Titip ke satpam, atau tolong selipkan kartu ucapan." value="<?= htmlspecialchars($catatan) ?>">
                    </div>
                </div>

                <!-- 2. Pilihan Metode Pembayaran -->
                <div class="card border rounded-4 shadow-sm p-4 mb-4">
                    <h5 class="fw-bold text-dark mb-3 d-flex align-items-center gap-2">
                        <span class="rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px; font-size: 0.9rem;">2</span>
                        Pilih Metode Pembayaran
                    </h5>

                    <div class="row g-3">
                        <!-- Transfer BCA -->
                        <div class="col-md-6">
                            <label class="card p-3 border rounded-3 h-100 cursor-pointer d-flex flex-row align-items-center gap-3">
                                <input class="form-check-input mt-0" type="radio" name="metode_pembayaran" value="Transfer BCA" <?= ($metodePembayaran === 'Transfer BCA') ? 'checked' : '' ?>>
                                <div>
                                    <span class="fw-bold d-block text-dark">Transfer Bank BCA</span>
                                    <small class="text-muted">Verifikasi manual dengan bukti transfer</small>
                                </div>
                            </label>
                        </div>

                        <!-- Transfer Mandiri -->
                        <div class="col-md-6">
                            <label class="card p-3 border rounded-3 h-100 cursor-pointer d-flex flex-row align-items-center gap-3">
                                <input class="form-check-input mt-0" type="radio" name="metode_pembayaran" value="Transfer Mandiri" <?= ($metodePembayaran === 'Transfer Mandiri') ? 'checked' : '' ?>>
                                <div>
                                    <span class="fw-bold d-block text-dark">Transfer Bank Mandiri</span>
                                    <small class="text-muted">Rekening resmi CraftyKit Mandiri</small>
                                </div>
                            </label>
                        </div>

                        <!-- QRIS -->
                        <div class="col-md-6">
                            <label class="card p-3 border rounded-3 h-100 cursor-pointer d-flex flex-row align-items-center gap-3">
                                <input class="form-check-input mt-0" type="radio" name="metode_pembayaran" value="QRIS" <?= ($metodePembayaran === 'QRIS') ? 'checked' : '' ?>>
                                <div>
                                    <span class="fw-bold d-block text-dark">QRIS (Semua E-Wallet)</span>
                                    <small class="text-muted">Scan via GoPay, OVO, Dana, ShopeePay</small>
                                </div>
                            </label>
                        </div>

                        <!-- COD -->
                        <div class="col-md-6">
                            <label class="card p-3 border rounded-3 h-100 cursor-pointer d-flex flex-row align-items-center gap-3">
                                <input class="form-check-input mt-0" type="radio" name="metode_pembayaran" value="COD" <?= ($metodePembayaran === 'COD') ? 'checked' : '' ?>>
                                <div>
                                    <span class="fw-bold d-block text-dark">COD (Bayar di Tempat)</span>
                                    <small class="text-muted">Bayar tunai saat kurir tiba</small>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Informasi Rekening Pembayaran Dinamis -->
                    <div class="mt-4 p-3 rounded-3 bg-light border">
                        <div id="info-transfer-bca" class="payment-info-box">
                            <h6 class="fw-bold text-success mb-1"><i class="bi bi-bank me-2"></i>Instruksi Bank BCA:</h6>
                            <p class="small text-muted mb-1">Nomor Rekening: <strong class="text-dark font-monospace fs-6">8800-1234-5678</strong></p>
                            <p class="small text-muted mb-0">Atas Nama: <strong>PT CRAFTYKIT KREASI NUSANTARA</strong></p>
                        </div>
                        <div id="info-transfer-mandiri" class="payment-info-box d-none">
                            <h6 class="fw-bold text-success mb-1"><i class="bi bi-bank me-2"></i>Instruksi Bank Mandiri:</h6>
                            <p class="small text-muted mb-1">Nomor Rekening: <strong class="text-dark font-monospace fs-6">137-00-9876543-2</strong></p>
                            <p class="small text-muted mb-0">Atas Nama: <strong>PT CRAFTYKIT KREASI NUSANTARA</strong></p>
                        </div>
                        <div id="info-qris" class="payment-info-box d-none">
                            <h6 class="fw-bold text-success mb-1"><i class="bi bi-qr-code-scan me-2"></i>Instruksi QRIS:</h6>
                            <p class="small text-muted mb-0">Kode QRIS akan ditampilkan pada riwayat pesanan setelah konfirmasi checkout dibuat.</p>
                        </div>
                        <div id="info-cod" class="payment-info-box d-none">
                            <h6 class="fw-bold text-success mb-1"><i class="bi bi-cash-coin me-2"></i>Instruksi COD:</h6>
                            <p class="small text-muted mb-0">Siapkan uang pas sesuai total tagihan saat kurir mengantarkan paket pesanan ke alamat Anda.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Ringkasan Produk & Tombol Konfirmasi -->
            <div class="col-lg-5">
                <div class="card border rounded-4 shadow-sm p-4 sticky-top" style="top: 100px;">
                    <h5 class="fw-bold text-dark mb-3 pb-2 border-bottom">Produk yang Dipesan</h5>

                    <div class="mb-4" style="max-height: 280px; overflow-y: auto;">
                        <?php foreach ($cartItems as $item): ?>
                            <div class="d-flex align-items-center gap-3 py-2 border-bottom">
                                <img src="<?= BASE_URL ?>uploads/produk/<?= htmlspecialchars($item['gambar']) ?>" 
                                     alt="<?= htmlspecialchars($item['nama_produk']) ?>" 
                                     class="rounded-3 border" 
                                     style="width: 50px; height: 50px; object-fit: cover;"
                                     onerror="this.src='<?= BASE_URL ?>uploads/produk/default-kit.jpg'">
                                <div class="flex-grow-1">
                                    <h6 class="fw-bold mb-0 text-dark small"><?= htmlspecialchars($item['nama_produk']) ?></h6>
                                    <small class="text-muted"><?= $item['jumlah'] ?> &times; <?= format_rupiah($item['harga_jual']) ?></small>
                                </div>
                                <span class="fw-bold text-dark small"><?= format_rupiah($item['harga_jual'] * $item['jumlah']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="d-flex justify-content-between text-muted mb-2">
                        <span>Subtotal Produk</span>
                        <span class="text-dark fw-semibold"><?= format_rupiah($totalBelanja) ?></span>
                    </div>

                    <div class="d-flex justify-content-between text-muted mb-2">
                        <span>Ongkos Kirim</span>
                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Gratis</span>
                    </div>

                    <hr class="my-3">

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <span class="fw-bold text-dark fs-5">Total Bayar:</span>
                        <span class="fw-bold text-success fs-3 font-heading"><?= format_rupiah($totalBelanja) ?></span>
                    </div>

                    <button type="submit" class="btn btn-crafty-primary w-100 py-3 fs-6">
                        <i class="bi bi-bag-check-fill me-2"></i> Konfirmasi & Buat Pesanan
                    </button>

                    <a href="<?= BASE_URL ?>pelanggan/keranjang.php" class="btn btn-link text-muted w-100 text-decoration-none mt-2 small">
                        <i class="bi bi-arrow-left"></i> Kembali ke Keranjang
                    </a>
                </div>
            </div>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
