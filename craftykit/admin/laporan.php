<?php
/**
 * CraftyKit - Laporan Penjualan & Laba Rugi Akuntansi (SIA)
 * Fitur: Filter Harian, Mingguan, Bulanan, Custom Rentang Tanggal, Omzet vs HPP vs Laba, Ekspor Excel & Word
 */
$adminPageTitle = 'Laporan Penjualan (SIA) - CraftyKit Admin';
require_once __DIR__ . '/includes/admin_header.php';

// Tentukan Periode Filter
$periode = $_GET['periode'] ?? 'bulan_ini';
$tglMulai = $_GET['tgl_mulai'] ?? date('Y-m-01');
$tglSelesai = $_GET['tgl_selesai'] ?? date('Y-m-d');

if ($periode === 'hari_ini') {
    $tglMulai = date('Y-m-d');
    $tglSelesai = date('Y-m-d');
} elseif ($periode === 'minggu_ini') {
    $tglMulai = date('Y-m-d', strtotime('monday this week'));
    $tglSelesai = date('Y-m-d', strtotime('sunday this week'));
} elseif ($periode === 'bulan_ini') {
    $tglMulai = date('Y-m-01');
    $tglSelesai = date('Y-m-t');
}

// 1. Ambil Rincian Transaksi dalam Periode
$stmtTrx = $pdo->prepare("SELECT t.*, u.nama_lengkap, u.email,
                                 COALESCE(SUM(dt.jumlah * dt.harga_modal), 0) as total_hpp,
                                 (t.total_harga - COALESCE(SUM(dt.jumlah * dt.harga_modal), 0)) as laba_kotor,
                                 SUM(dt.jumlah) as total_unit
                          FROM transaksi t
                          JOIN users u ON t.user_id = u.id
                          LEFT JOIN detail_transaksi dt ON t.id = dt.transaksi_id
                          WHERE DATE(t.tanggal_transaksi) BETWEEN ? AND ? 
                            AND t.status_pesanan != 'Dibatalkan'
                          GROUP BY t.id
                          ORDER BY t.tanggal_transaksi DESC");
$stmtTrx->execute([$tglMulai, $tglSelesai]);
$transaksiList = $stmtTrx->fetchAll();

// 2. Hitung Agregat Keuangan SIA
$totalTransaksi = count($transaksiList);
$totalOmzet = 0;
$totalHpp = 0;
$totalLaba = 0;
$totalUnitTerjual = 0;

foreach ($transaksiList as $row) {
    $totalOmzet += $row['total_harga'];
    $totalHpp   += $row['total_hpp'];
    $totalLaba  += $row['laba_kotor'];
    $totalUnitTerjual += $row['total_unit'];
}

$profitMargin = ($totalOmzet > 0) ? round(($totalLaba / $totalOmzet) * 100, 1) : 0;

// 3. Produk Terlaris dalam Periode Terpilih
$stmtTop = $pdo->prepare("SELECT p.nama_produk, p.kode_produk, k.nama_kategori,
                                 SUM(dt.jumlah) as terjual_qty,
                                 SUM(dt.subtotal) as total_omzet,
                                 SUM(dt.subtotal - (dt.jumlah * dt.harga_modal)) as laba_produk
                          FROM detail_transaksi dt
                          JOIN produk p ON dt.produk_id = p.id
                          JOIN kategori k ON p.kategori_id = k.id
                          JOIN transaksi t ON dt.transaksi_id = t.id
                          WHERE DATE(t.tanggal_transaksi) BETWEEN ? AND ? 
                            AND t.status_pesanan != 'Dibatalkan'
                          GROUP BY p.id
                          ORDER BY terjual_qty DESC
                          LIMIT 5");
$stmtTop->execute([$tglMulai, $tglSelesai]);
$topProdukList = $stmtTop->fetchAll();
?>

<!-- Header & Filter Periode -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">Laporan Penjualan & Laba Kotor (SIA)</h4>
        <p class="text-muted small mb-0">Analisis kinerja omzet, Harga Pokok Penjualan (HPP), dan margin laba bersih toko DIY.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= BASE_URL ?>admin/ekspor.php?action=download&tipe=laporan&format=xlsx&tgl_mulai=<?= $tglMulai ?>&tgl_selesai=<?= $tglSelesai ?>" class="btn btn-outline-success btn-sm rounded-pill px-3">
            <i class="bi bi-file-earmark-excel me-1"></i> Ekspor Excel
        </a>
        <a href="<?= BASE_URL ?>admin/ekspor.php?action=download&tipe=laporan&format=docx&tgl_mulai=<?= $tglMulai ?>&tgl_selesai=<?= $tglSelesai ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3">
            <i class="bi bi-file-earmark-word me-1"></i> Ekspor Word
        </a>
        <button onclick="window.print()" class="btn btn-light border btn-sm rounded-pill px-3">
            <i class="bi bi-printer me-1"></i> Cetak Dokumen
        </button>
    </div>
</div>

<!-- ==============================================================
     FILTER PERIODE LAPORAN
     ============================================================== -->
<div class="card-admin p-4 mb-4">
    <form action="" method="GET" class="row g-3 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-bold text-dark">Pilihan Periode Cepat</label>
            <select name="periode" class="form-select form-control-crafty" onchange="this.form.submit()">
                <option value="hari_ini" <?= ($periode === 'hari_ini') ? 'selected' : '' ?>>Hari Ini</option>
                <option value="minggu_ini" <?= ($periode === 'minggu_ini') ? 'selected' : '' ?>>Minggu Ini</option>
                <option value="bulan_ini" <?= ($periode === 'bulan_ini') ? 'selected' : '' ?>>Bulan Ini (Default)</option>
                <option value="custom" <?= ($periode === 'custom') ? 'selected' : '' ?>>Kustom Rentang Tanggal</option>
            </select>
        </div>

        <div class="col-md-3">
            <label class="form-label small fw-bold text-dark">Dari Tanggal</label>
            <input type="date" name="tgl_mulai" class="form-control form-control-crafty" value="<?= htmlspecialchars($tglMulai) ?>">
        </div>

        <div class="col-md-3">
            <label class="form-label small fw-bold text-dark">Sampai Tanggal</label>
            <input type="date" name="tgl_selesai" class="form-control form-control-crafty" value="<?= htmlspecialchars($tglSelesai) ?>">
        </div>

        <div class="col-md-3">
            <button type="submit" class="btn btn-crafty-primary w-100 py-2">
                <i class="bi bi-filter me-1"></i> Tampilkan Laporan
            </button>
        </div>
    </form>
</div>

<!-- ==============================================================
     RINGKASAN METRIK AKUNTANSI SIA
     ============================================================== -->
<div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card-stat">
            <div class="stat-title">Total Omzet Penjualan</div>
            <div class="stat-value text-success"><?= format_rupiah($totalOmzet) ?></div>
            <span class="stat-hint"><i class="bi bi-cash-stack text-success me-1"></i>Pendapatan kotor periode ini</span>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card-stat">
            <div class="stat-title">Beban Pokok Penjualan (HPP)</div>
            <div class="stat-value text-secondary"><?= format_rupiah($totalHpp) ?></div>
            <span class="stat-hint text-muted"><i class="bi bi-box me-1"></i>Total modal produk terjual</span>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card-stat">
            <div class="stat-title">Laba Kotor (Gross Profit)</div>
            <div class="stat-value text-primary"><?= format_rupiah($totalLaba) ?></div>
            <span class="stat-hint text-primary fw-bold"><i class="bi bi-percent me-1"></i>Margin Laba: <?= $profitMargin ?>%</span>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card-stat">
            <div class="stat-title">Volume Penjualan</div>
            <div class="stat-value text-dark"><?= $totalTransaksi ?> <small class="fs-6 text-muted">Trx</small></div>
            <span class="stat-hint text-dark"><i class="bi bi-bag-check me-1"></i><?= $totalUnitTerjual ?> Paket DIY Terjual</span>
        </div>
    </div>
</div>

<!-- ==============================================================
     TABEL RINCIAN TRANSAKSI PENJUALAN
     ============================================================== -->
<div class="card-admin mb-4">
    <div class="card-admin-header">
        <h6 class="card-admin-title">
            <i class="bi bi-table text-success"></i> Buku Rincian Penjualan (<?= date('d/m/Y', strtotime($tglMulai)) ?> - <?= date('d/m/Y', strtotime($tglSelesai)) ?>)
        </h6>
    </div>

    <div class="table-responsive">
        <table class="table table-crafty mb-0">
            <thead>
                <tr>
                    <th>No. Transaksi</th>
                    <th>Tanggal</th>
                    <th>Nama Pelanggan</th>
                    <th>Metode Pembayaran</th>
                    <th class="text-end">Omzet (Penjualan)</th>
                    <th class="text-end">HPP (Modal)</th>
                    <th class="text-end">Laba Kotor</th>
                    <th class="text-center">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($transaksiList) > 0): ?>
                    <?php foreach ($transaksiList as $t): 
                        $stClass = 'badge-status-' . strtolower(str_replace(' ', '-', $t['status_pesanan']));
                    ?>
                        <tr>
                            <td class="font-monospace fw-bold text-dark small"><?= htmlspecialchars($t['nomor_transaksi']) ?></td>
                            <td class="text-muted small"><?= date('d/m/Y H:i', strtotime($t['tanggal_transaksi'])) ?></td>
                            <td><?= htmlspecialchars($t['nama_lengkap']) ?></td>
                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($t['metode_pembayaran']) ?></span></td>
                            <td class="text-end fw-bold text-success font-heading"><?= format_rupiah($t['total_harga']) ?></td>
                            <td class="text-end text-muted small"><?= format_rupiah($t['total_hpp']) ?></td>
                            <td class="text-end fw-bold text-primary font-heading"><?= format_rupiah($t['laba_kotor']) ?></td>
                            <td class="text-center">
                                <span class="badge <?= $stClass ?> rounded-pill px-3 py-1" style="font-size: 0.72rem;">
                                    <?= htmlspecialchars($t['status_pesanan']) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="8" class="text-center py-5 text-muted">Tidak ada transaksi penjualan pada rentang periode yang dipilih.</td></tr>
                <?php endif; ?>
            </tbody>
            <?php if (count($transaksiList) > 0): ?>
                <tfoot class="table-success fw-bold">
                    <tr>
                        <td colspan="4" class="text-end fs-6">TOTAL KESELURUHAN:</td>
                        <td class="text-end fs-6 text-success"><?= format_rupiah($totalOmzet) ?></td>
                        <td class="text-end fs-6 text-dark"><?= format_rupiah($totalHpp) ?></td>
                        <td class="text-end fs-6 text-primary"><?= format_rupiah($totalLaba) ?></td>
                        <td></td>
                    </tr>
                </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>

<!-- ==============================================================
     PRODUK TERLARIS DALAM PERIODE
     ============================================================== -->
<div class="card-admin">
    <div class="card-admin-header">
        <h6 class="card-admin-title">
            <i class="bi bi-trophy text-warning"></i> Kontribusi Produk Terlaris Periode Ini
        </h6>
    </div>
    <div class="table-responsive">
        <table class="table table-crafty mb-0">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Produk Paket DIY</th>
                    <th>Kategori</th>
                    <th class="text-center">Unit Terjual</th>
                    <th class="text-end">Kontribusi Omzet</th>
                    <th class="text-end">Kontribusi Laba Kotor</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($topProdukList) > 0): ?>
                    <?php foreach ($topProdukList as $tp): ?>
                        <tr>
                            <td class="font-monospace small fw-bold"><?= htmlspecialchars($tp['kode_produk']) ?></td>
                            <td class="fw-semibold text-dark"><?= htmlspecialchars($tp['nama_produk']) ?></td>
                            <td><?= htmlspecialchars($tp['nama_kategori']) ?></td>
                            <td class="text-center"><span class="badge bg-light text-dark border rounded-pill px-3 py-1"><?= $tp['terjual_qty'] ?> Unit</span></td>
                            <td class="text-end fw-bold text-success"><?= format_rupiah($tp['total_omzet']) ?></td>
                            <td class="text-end fw-bold text-primary"><?= format_rupiah($tp['laba_produk']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="text-center py-4 text-muted">Belum ada data produk terjual pada periode ini.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
