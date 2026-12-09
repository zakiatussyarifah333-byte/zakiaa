<?php
/**
 * CraftyKit - Dashboard Pelanggan
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
$userId = $_SESSION['user_id'];
$user = current_user();

// Statistik Pesanan Pelanggan
$stmtStats = $pdo->prepare("SELECT 
    COUNT(*) as total_pesanan,
    SUM(CASE WHEN status_pesanan IN ('Menunggu pembayaran', 'Menunggu verifikasi', 'Diproses', 'Dikirim') THEN 1 ELSE 0 END) as pesanan_aktif,
    SUM(CASE WHEN status_pesanan = 'Selesai' THEN 1 ELSE 0 END) as pesanan_selesai,
    COALESCE(SUM(CASE WHEN status_pesanan = 'Selesai' THEN total_harga ELSE 0 END), 0) as total_belanja
FROM transaksi WHERE user_id = ?");
$stmtStats->execute([$userId]);
$stats = $stmtStats->fetch();

// 3 Pesanan Terbaru
$stmtRecent = $pdo->prepare("SELECT * FROM transaksi WHERE user_id = ? ORDER BY id DESC LIMIT 3");
$stmtRecent->execute([$userId]);
$recentOrders = $stmtRecent->fetchAll();

$pageTitle = 'Dashboard Pelanggan - CraftyKit';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="py-4 bg-light border-bottom">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1 small">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php" class="text-success text-decoration-none">Beranda</a></li>
                <li class="breadcrumb-item active" aria-current="page">Dashboard Saya</li>
            </ol>
        </nav>
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
            <div>
                <h1 class="h3 fw-bold text-dark mb-0">Halo, <?= htmlspecialchars($user['nama_lengkap']) ?>!</h1>
                <p class="text-muted small mb-0">Selamat datang di akun CraftyKit Anda. Pantau pesanan dan belanja kit DIY.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= BASE_URL ?>pelanggan/katalog.php" class="btn btn-crafty-primary btn-sm rounded-pill px-3">
                    <i class="bi bi-bag-plus me-1"></i> Belanja Lagi
                </a>
                <a href="<?= BASE_URL ?>pelanggan/profil.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                    <i class="bi bi-person-gear me-1"></i> Edit Profil
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container py-5">
    <!-- Stat Cards -->
    <div class="row g-4 mb-5">
        <div class="col-md-3">
            <div class="card border rounded-4 shadow-sm p-4 h-100">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-primary-subtle p-3 text-primary fs-3">
                        <i class="bi bi-bag-check"></i>
                    </div>
                    <div>
                        <small class="text-muted d-block fw-bold text-uppercase" style="font-size: 0.72rem;">Total Pesanan</small>
                        <h3 class="fw-bold text-dark mb-0 font-heading"><?= $stats['total_pesanan'] ?></h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border rounded-4 shadow-sm p-4 h-100">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-warning-subtle p-3 text-warning fs-3">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <div>
                        <small class="text-muted d-block fw-bold text-uppercase" style="font-size: 0.72rem;">Pesanan Berjalan</small>
                        <h3 class="fw-bold text-dark mb-0 font-heading"><?= $stats['pesanan_aktif'] ?></h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border rounded-4 shadow-sm p-4 h-100">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-success-subtle p-3 text-success fs-3">
                        <i class="bi bi-check2-all"></i>
                    </div>
                    <div>
                        <small class="text-muted d-block fw-bold text-uppercase" style="font-size: 0.72rem;">Pesanan Selesai</small>
                        <h3 class="fw-bold text-dark mb-0 font-heading"><?= $stats['pesanan_selesai'] ?></h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border rounded-4 shadow-sm p-4 h-100">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-info-subtle p-3 text-info fs-3">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                    <div>
                        <small class="text-muted d-block fw-bold text-uppercase" style="font-size: 0.72rem;">Total Belanja</small>
                        <h4 class="fw-bold text-dark mb-0 font-heading"><?= format_rupiah($stats['total_belanja']) ?></h4>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Pesanan Terbaru -->
    <div class="card border rounded-4 shadow-sm overflow-hidden">
        <div class="card-header bg-white p-4 border-bottom d-flex justify-content-between align-items-center">
            <h5 class="fw-bold text-dark mb-0">Pesanan Terbaru Anda</h5>
            <a href="<?= BASE_URL ?>pelanggan/riwayat_transaksi.php" class="text-success text-decoration-none small fw-semibold">
                Lihat Semua Riwayat <i class="bi bi-arrow-right"></i>
            </a>
        </div>
        <div class="card-body p-0">
            <?php if (count($recentOrders) > 0): ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="bg-light small text-uppercase text-muted">
                            <tr>
                                <th class="ps-4 py-3">No. Transaksi</th>
                                <th class="py-3">Tanggal</th>
                                <th class="py-3">Total Tagihan</th>
                                <th class="py-3">Metode</th>
                                <th class="py-3">Status Pesanan</th>
                                <th class="pe-4 py-3 text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentOrders as $ro): 
                                $statusClass = 'badge-status-' . strtolower(str_replace(' ', '-', $ro['status_pesanan']));
                            ?>
                                <tr>
                                    <td class="ps-4 py-3 font-monospace fw-bold text-dark"><?= htmlspecialchars($ro['nomor_transaksi']) ?></td>
                                    <td class="py-3 text-muted small"><?= date('d M Y, H:i', strtotime($ro['tanggal_transaksi'])) ?></td>
                                    <td class="py-3 fw-bold text-success"><?= format_rupiah($ro['total_harga']) ?></td>
                                    <td class="py-3"><span class="badge bg-light text-dark border"><?= htmlspecialchars($ro['metode_pembayaran']) ?></span></td>
                                    <td class="py-3">
                                        <span class="badge <?= $statusClass ?> rounded-pill px-3 py-1">
                                            <?= htmlspecialchars($ro['status_pesanan']) ?>
                                        </span>
                                    </td>
                                    <td class="pe-4 py-3 text-end">
                                        <a href="<?= BASE_URL ?>pelanggan/invoice.php?id=<?= $ro['id'] ?>" target="_blank" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                                            <i class="bi bi-receipt"></i> Invoice
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-4 text-muted">
                    <p class="mb-0">Belum ada transaksi.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
