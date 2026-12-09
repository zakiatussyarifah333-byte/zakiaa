<?php
/**
 * CraftyKit - Admin Dashboard Utama
 * Menampilkan metrik SIA: Total Penjualan, HPP, Laba Bersih, Produk Stok Rendah & Grafik
 */
$adminPageTitle = 'Dashboard Utama - CraftyKit Admin';
require_once __DIR__ . '/includes/admin_header.php';

// 1. Total Produk
$totalProduk = $pdo->query("SELECT COUNT(*) FROM produk")->fetchColumn();

// 2. Total Pelanggan
$totalPelanggan = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'pelanggan'")->fetchColumn();

// 3. Total Transaksi
$totalTransaksi = $pdo->query("SELECT COUNT(*) FROM transaksi")->fetchColumn();

// 4. Total Pendapatan & Laba Kotor SIA (Omzet vs Beban Pokok Penjualan HPP)
$stmtFinance = $pdo->query("SELECT 
    COALESCE(SUM(dt.subtotal), 0) as omzet,
    COALESCE(SUM(dt.jumlah * dt.harga_modal), 0) as hpp
FROM transaksi t
JOIN detail_transaksi dt ON t.id = dt.transaksi_id
WHERE t.status_pesanan IN ('Diproses', 'Dikirim', 'Selesai')");
$finance = $stmtFinance->fetch();

$totalOmzet = (float)$finance['omzet'];
$totalHpp = (float)$finance['hpp'];
$totalLaba = $totalOmzet - $totalHpp;

// 5. Produk dengan Stok Menipis (< 10)
$stmtLowStock = $pdo->query("SELECT COUNT(*) FROM produk WHERE stok <= 10");
$totalStokRendah = $stmtLowStock->fetchColumn();

// 6. Transaksi Terbaru (5 transaksi terakhir)
$stmtRecentTrx = $pdo->query("SELECT t.*, u.nama_lengkap 
                              FROM transaksi t 
                              JOIN users u ON t.user_id = u.id 
                              ORDER BY t.id DESC LIMIT 5");
$recentTrx = $stmtRecentTrx->fetchAll();

// 7. Produk Terlaris (Top 5)
$stmtTopProd = $pdo->query("SELECT p.nama_produk, p.gambar, k.nama_kategori, p.harga_jual, p.stok,
                                   COALESCE(SUM(dt.jumlah), 0) as total_terjual,
                                   COALESCE(SUM(dt.subtotal), 0) as total_omzet
                            FROM produk p
                            JOIN kategori k ON p.kategori_id = k.id
                            LEFT JOIN detail_transaksi dt ON p.id = dt.produk_id
                            GROUP BY p.id
                            ORDER BY total_terjual DESC
                            LIMIT 5");
$topProducts = $stmtTopProd->fetchAll();

// 8. Data Grafik Penjualan 7 Hari Terakhir
$chartLabels = [];
$chartOmzetData = [];
$chartLabaData = [];

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $chartLabels[] = date('d M', strtotime($date));

    $stmtDay = $pdo->prepare("SELECT 
        COALESCE(SUM(dt.subtotal), 0) as daily_omzet,
        COALESCE(SUM(dt.jumlah * dt.harga_modal), 0) as daily_hpp
    FROM transaksi t
    JOIN detail_transaksi dt ON t.id = dt.transaksi_id
    WHERE DATE(t.tanggal_transaksi) = ? AND t.status_pesanan != 'Dibatalkan'");
    $stmtDay->execute([$date]);
    $dayData = $stmtDay->fetch();

    $dOmzet = (float)$dayData['daily_omzet'];
    $dLaba = $dOmzet - (float)$dayData['daily_hpp'];

    $chartOmzetData[] = $dOmzet;
    $chartLabaData[] = $dLaba;
}
?>

<!-- ==============================================================
     STAT CARDS (METRIK KEUANGAN & OPERASIONAL SIA)
     ============================================================== -->
<div class="row g-4 mb-4">
    <!-- Total Pendapatan / Omzet -->
    <div class="col-sm-6 col-xl-3">
        <div class="card-stat">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-title">Total Pendapatan (Omzet)</div>
                    <div class="stat-value text-success"><?= format_rupiah($totalOmzet) ?></div>
                    <span class="stat-hint"><i class="bi bi-graph-up text-success me-1"></i>Dari pesanan valid</span>
                </div>
                <div class="card-stat-icon stat-icon-revenue">
                    <i class="bi bi-cash-coin"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Laba Kotor (SIA) -->
    <div class="col-sm-6 col-xl-3">
        <div class="card-stat">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-title">Laba Kotor (Gross Profit)</div>
                    <div class="stat-value text-primary"><?= format_rupiah($totalLaba) ?></div>
                    <span class="stat-hint"><i class="bi bi-pie-chart text-primary me-1"></i>Omzet dikurangi HPP</span>
                </div>
                <div class="card-stat-icon stat-icon-profit">
                    <i class="bi bi-wallet2"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Total Transaksi -->
    <div class="col-sm-6 col-xl-3">
        <div class="card-stat">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-title">Total Transaksi</div>
                    <div class="stat-value text-dark"><?= $totalTransaksi ?></div>
                    <span class="stat-hint"><i class="bi bi-people text-info me-1"></i><?= $totalPelanggan ?> Pelanggan Terdaftar</span>
                </div>
                <div class="card-stat-icon stat-icon-orders">
                    <i class="bi bi-receipt"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Peringatan Stok Menipis -->
    <div class="col-sm-6 col-xl-3">
        <div class="card-stat">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-title">Stok Rendah (&le;10)</div>
                    <div class="stat-value text-danger"><?= $totalStokRendah ?> <small class="fs-6 text-muted">Produk</small></div>
                    <span class="stat-hint">
                        <a href="<?= BASE_URL ?>admin/stok.php" class="text-danger fw-semibold text-decoration-none">
                            Lihat & Restock <i class="bi bi-arrow-right"></i>
                        </a>
                    </span>
                </div>
                <div class="card-stat-icon stat-icon-warning">
                    <i class="bi bi-exclamation-triangle"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ==============================================================
     GRAFIK PENJUALAN & LABA (CHART.JS)
     ============================================================== -->
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card-admin h-100">
            <div class="card-admin-header">
                <h6 class="card-admin-title">
                    <i class="bi bi-graph-up-arrow text-success"></i> Tren Penjualan & Laba Kotor 7 Hari Terakhir
                </h6>
                <span class="badge bg-success-subtle text-success border border-success-subtle">Harian Real-Time</span>
            </div>
            <div class="p-4">
                <div style="height: 320px; position: relative;">
                    <canvas id="salesChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Action SIA -->
    <div class="col-lg-4">
        <div class="card-admin h-100">
            <div class="card-admin-header">
                <h6 class="card-admin-title">
                    <i class="bi bi-lightning-charge text-warning"></i> Menu Cepat SIA
                </h6>
            </div>
            <div class="p-4 d-flex flex-column gap-3">
                <a href="<?= BASE_URL ?>admin/produk.php?action=tambah" class="btn btn-outline-success p-3 rounded-4 text-start d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-success-subtle p-2 text-success fs-4">
                        <i class="bi bi-plus-circle"></i>
                    </div>
                    <div>
                        <strong class="d-block text-dark">Tambah Produk Baru</strong>
                        <small class="text-muted">Masukkan kit DIY baru ke katalog</small>
                    </div>
                </a>

                <a href="<?= BASE_URL ?>admin/impor.php" class="btn btn-outline-primary p-3 rounded-4 text-start d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-primary-subtle p-2 text-primary fs-4">
                        <i class="bi bi-file-earmark-spreadsheet"></i>
                    </div>
                    <div>
                        <strong class="d-block text-dark">Impor Data Excel & Word</strong>
                        <small class="text-muted">Unggah massal produk / transaksi</small>
                    </div>
                </a>

                <a href="<?= BASE_URL ?>admin/laporan.php" class="btn btn-outline-dark p-3 rounded-4 text-start d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-dark-subtle p-2 text-dark fs-4">
                        <i class="bi bi-journal-text"></i>
                    </div>
                    <div>
                        <strong class="d-block text-dark">Laporan Akuntansi Penjualan</strong>
                        <small class="text-muted">Ekspor ke Excel & Word format tabel</small>
                    </div>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- ==============================================================
     TABEL TRANSAKSI TERBARU & PRODUK TERLARIS
     ============================================================== -->
<div class="row g-4">
    <!-- Transaksi Terbaru -->
    <div class="col-lg-7">
        <div class="card-admin">
            <div class="card-admin-header">
                <h6 class="card-admin-title">
                    <i class="bi bi-receipt text-success"></i> Transaksi Terbaru
                </h6>
                <a href="<?= BASE_URL ?>admin/transaksi.php" class="text-success small fw-bold text-decoration-none">
                    Lihat Semua (<?= $totalTransaksi ?>) <i class="bi bi-arrow-right"></i>
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-crafty mb-0">
                    <thead>
                        <tr>
                            <th>No. Trx</th>
                            <th>Pelanggan</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($recentTrx) > 0): ?>
                            <?php foreach ($recentTrx as $rt): 
                                $stClass = 'badge-status-' . strtolower(str_replace(' ', '-', $rt['status_pesanan']));
                            ?>
                                <tr>
                                    <td class="font-monospace fw-bold text-dark small"><?= htmlspecialchars($rt['nomor_transaksi']) ?></td>
                                    <td>
                                        <span class="fw-semibold text-dark d-block"><?= htmlspecialchars($rt['nama_lengkap']) ?></span>
                                        <small class="text-muted"><?= date('d/m H:i', strtotime($rt['tanggal_transaksi'])) ?></small>
                                    </td>
                                    <td class="fw-bold text-success"><?= format_rupiah($rt['total_harga']) ?></td>
                                    <td>
                                        <span class="badge <?= $stClass ?> rounded-pill px-2 py-1" style="font-size: 0.72rem;">
                                            <?= $rt['status_pesanan'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="<?= BASE_URL ?>admin/transaksi.php?detail=<?= $rt['id'] ?>" class="btn btn-sm btn-light border rounded-pill px-2 py-1">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada transaksi.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Produk Terlaris -->
    <div class="col-lg-5">
        <div class="card-admin">
            <div class="card-admin-header">
                <h6 class="card-admin-title">
                    <i class="bi bi-trophy text-warning"></i> 5 Produk Terlaris
                </h6>
                <a href="<?= BASE_URL ?>admin/produk.php" class="text-success small fw-bold text-decoration-none">
                    Kelola Produk <i class="bi bi-arrow-right"></i>
                </a>
            </div>
            <div class="p-3">
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($topProducts as $idx => $tp): ?>
                        <div class="d-flex align-items-center gap-3 p-2 rounded-3 bg-light border">
                            <span class="fw-bold text-muted ps-2 fs-6">#<?= $idx + 1 ?></span>
                            <img src="<?= BASE_URL ?>uploads/produk/<?= htmlspecialchars($tp['gambar']) ?>" 
                                 alt="<?= htmlspecialchars($tp['nama_produk']) ?>" 
                                 class="rounded-3 border" 
                                 style="width: 44px; height: 44px; object-fit: cover;"
                                 onerror="this.src='<?= BASE_URL ?>uploads/produk/default-kit.jpg'">
                            <div class="flex-grow-1 overflow-hidden">
                                <h6 class="fw-bold mb-0 text-dark small text-truncate"><?= htmlspecialchars($tp['nama_produk']) ?></h6>
                                <small class="text-muted"><?= htmlspecialchars($tp['nama_kategori']) ?> &bull; Stok: <?= $tp['stok'] ?></small>
                            </div>
                            <div class="text-end pe-2">
                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">
                                    <?= $tp['total_terjual'] ?> Terjual
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Inisialisasi Chart.js -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('salesChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [
                {
                    label: 'Pendapatan (Omzet)',
                    data: <?= json_encode($chartOmzetData) ?>,
                    borderColor: '#2E7D32',
                    backgroundColor: 'rgba(46, 125, 50, 0.08)',
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.35,
                    pointRadius: 4,
                    pointBackgroundColor: '#2E7D32'
                },
                {
                    label: 'Laba Kotor',
                    data: <?= json_encode($chartLabaData) ?>,
                    borderColor: '#00796B',
                    backgroundColor: 'rgba(0, 121, 107, 0.05)',
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.35,
                    pointRadius: 4,
                    pointBackgroundColor: '#00796B'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        usePointStyle: true,
                        font: { family: 'Plus Jakarta Sans', size: 12 }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.dataset.label + ': Rp ' + context.parsed.y.toLocaleString('id-ID');
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return 'Rp ' + (value / 1000).toLocaleString('id-ID') + 'k';
                        }
                    },
                    grid: { color: '#EBF3EA' }
                },
                x: {
                    grid: { display: false }
                }
            }
        }
    });
});
</script>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
