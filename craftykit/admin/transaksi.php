<?php
/**
 * CraftyKit - Manajemen Transaksi Penjualan Admin
 * Pemrosesan status pesanan, integrasi konsistensi stok, dan rincian transaksi
 */
$adminPageTitle = 'Data Transaksi Penjualan - CraftyKit Admin';
require_once __DIR__ . '/includes/admin_header.php';

// HANDLER POST: UPDATE STATUS PESANAN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    verify_csrf();

    $transaksiId = (int)($_POST['transaksi_id'] ?? 0);
    $statusPesananBaru = $_POST['status_pesanan'] ?? '';
    $statusPembayaranBaru = $_POST['status_pembayaran'] ?? 'belum_dibayar';

    $validStatuses = ['Menunggu pembayaran', 'Menunggu verifikasi', 'Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'];

    if ($transaksiId > 0 && in_array($statusPesananBaru, $validStatuses)) {
        try {
            $pdo->beginTransaction();

            // Ambil status transaksi saat ini
            $stmtCur = $pdo->prepare("SELECT status_pesanan FROM transaksi WHERE id = ? FOR UPDATE");
            $stmtCur->execute([$transaksiId]);
            $currentStatus = $stmtCur->fetchColumn();

            // Jika status baru adalah 'Dibatalkan' dan sebelumnya bukan 'Dibatalkan', kembalikan stok barang!
            if ($statusPesananBaru === 'Dibatalkan' && $currentStatus !== 'Dibatalkan') {
                $stmtItems = $pdo->prepare("SELECT produk_id, jumlah FROM detail_transaksi WHERE transaksi_id = ?");
                $stmtItems->execute([$transaksiId]);
                $items = $stmtItems->fetchAll();

                $stmtRestore = $pdo->prepare("UPDATE produk SET stok = stok + ? WHERE id = ?");
                foreach ($items as $it) {
                    $stmtRestore->execute([$it['jumlah'], $it['produk_id']]);
                }
            }

            // Jika pesanan selesai, pastikan status pembayaran lunas
            if ($statusPesananBaru === 'Selesai') {
                $statusPembayaranBaru = 'lunas';
            }

            $stmtUp = $pdo->prepare("UPDATE transaksi SET status_pesanan = ?, status_pembayaran = ? WHERE id = ?");
            $stmtUp->execute([$statusPesananBaru, $statusPembayaranBaru, $transaksiId]);

            $pdo->commit();
            set_flash('success', "Status transaksi #{$transaksiId} berhasil diperbarui menjadi '{$statusPesananBaru}'.");
        } catch (Exception $e) {
            $pdo->rollBack();
            set_flash('danger', "Gagal memperbarui status: " . $e->getMessage());
        }
    }

    redirect('admin/transaksi.php');
}

// Filter parameter
$filterStatus = $_GET['status'] ?? '';
$searchTrx = trim($_GET['q'] ?? '');

$sql = "SELECT t.*, u.nama_lengkap, u.email, u.nomor_telepon 
        FROM transaksi t 
        JOIN users u ON t.user_id = u.id 
        WHERE 1=1";
$params = [];

if (!empty($filterStatus)) {
    $sql .= " AND t.status_pesanan = ?";
    $params[] = $filterStatus;
}

if (!empty($searchTrx)) {
    $sql .= " AND (t.nomor_transaksi LIKE ? OR u.nama_lengkap LIKE ?)";
    $params[] = "%{$searchTrx}%";
    $params[] = "%{$searchTrx}%";
}

$sql .= " ORDER BY t.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$transaksiRows = $stmt->fetchAll();
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">Data Transaksi & Pesanan</h4>
        <p class="text-muted small mb-0">Kelola status pemrosesan pesanan pelanggan, pelacakan, dan cetak faktur.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>admin/ekspor.php?tipe=transaksi" class="btn btn-outline-success btn-sm rounded-pill px-3">
            <i class="bi bi-file-earmark-excel me-1"></i> Ekspor ke Excel
        </a>
    </div>
</div>

<div class="card-admin">
    <div class="card-admin-header">
        <h6 class="card-admin-title">
            <i class="bi bi-receipt text-success"></i> Daftar Semua Transaksi (<?= count($transaksiRows) ?>)
        </h6>

        <!-- Filter & Search -->
        <form action="" method="GET" class="d-flex flex-wrap gap-2">
            <select name="status" class="form-select form-select-sm" style="width: 180px;" onchange="this.form.submit()">
                <option value="">Semua Status Pesanan</option>
                <option value="Menunggu pembayaran" <?= ($filterStatus === 'Menunggu pembayaran') ? 'selected' : '' ?>>Menunggu pembayaran</option>
                <option value="Menunggu verifikasi" <?= ($filterStatus === 'Menunggu verifikasi') ? 'selected' : '' ?>>Menunggu verifikasi</option>
                <option value="Diproses" <?= ($filterStatus === 'Diproses') ? 'selected' : '' ?>>Diproses</option>
                <option value="Dikirim" <?= ($filterStatus === 'Dikirim') ? 'selected' : '' ?>>Dikirim</option>
                <option value="Selesai" <?= ($filterStatus === 'Selesai') ? 'selected' : '' ?>>Selesai</option>
                <option value="Dibatalkan" <?= ($filterStatus === 'Dibatalkan') ? 'selected' : '' ?>>Dibatalkan</option>
            </select>
            <input type="text" name="q" class="form-control form-control-sm" placeholder="No Trx / Nama..." value="<?= htmlspecialchars($searchTrx) ?>" style="width: 160px;">
            <button type="submit" class="btn btn-sm btn-outline-success"><i class="bi bi-search"></i></button>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-crafty mb-0">
            <thead>
                <tr>
                    <th>No. Transaksi</th>
                    <th>Pelanggan</th>
                    <th>Tanggal</th>
                    <th>Metode Pembayaran</th>
                    <th class="text-end">Total Belanja</th>
                    <th class="text-center">Status Pembayaran</th>
                    <th class="text-center">Status Pesanan</th>
                    <th class="text-center" style="width: 120px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($transaksiRows) > 0): ?>
                    <?php foreach ($transaksiRows as $t): 
                        $stClass = 'badge-status-' . strtolower(str_replace(' ', '-', $t['status_pesanan']));

                        // Ambil item pesanan
                        $stmtItems = $pdo->prepare("SELECT dt.*, p.nama_produk, p.kode_produk, p.satuan 
                                                    FROM detail_transaksi dt 
                                                    JOIN produk p ON dt.produk_id = p.id 
                                                    WHERE dt.transaksi_id = ?");
                        $stmtItems->execute([$t['id']]);
                        $items = $stmtItems->fetchAll();
                    ?>
                        <tr>
                            <td class="font-monospace fw-bold text-dark small">
                                <?= htmlspecialchars($t['nomor_transaksi']) ?>
                            </td>
                            <td>
                                <strong class="d-block text-dark"><?= htmlspecialchars($t['nama_lengkap']) ?></strong>
                                <small class="text-muted"><?= htmlspecialchars($t['email']) ?></small>
                            </td>
                            <td class="text-muted small">
                                <?= date('d/m/Y H:i', strtotime($t['tanggal_transaksi'])) ?>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border"><?= htmlspecialchars($t['metode_pembayaran']) ?></span>
                            </td>
                            <td class="text-end fw-bold text-success font-heading">
                                <?= format_rupiah($t['total_harga']) ?>
                            </td>
                            <td class="text-center">
                                <span class="badge <?= ($t['status_pembayaran'] === 'lunas') ? 'bg-success' : (($t['status_pembayaran'] === 'menunggu_verifikasi') ? 'bg-info text-dark' : 'bg-warning text-dark') ?> rounded-pill">
                                    <?= ucfirst(str_replace('_', ' ', $t['status_pembayaran'])) ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="badge <?= $stClass ?> rounded-pill px-3 py-1">
                                    <?= htmlspecialchars($t['status_pesanan']) ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm">
                                    <!-- Tombol Modal Detail / Ubah Status -->
                                    <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalTrx<?= $t['id'] ?>" title="Detail & Proses">
                                        <i class="bi bi-gear"></i>
                                    </button>
                                    <!-- Tombol Invoice -->
                                    <a href="<?= BASE_URL ?>pelanggan/invoice.php?id=<?= $t['id'] ?>" target="_blank" class="btn btn-outline-secondary" title="Cetak Invoice">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>

                        <!-- Modal Detail & Update Status Transaksi -->
                        <div class="modal fade" id="modalTrx<?= $t['id'] ?>" tabindex="-1">
                            <div class="modal-dialog modal-dialog-centered modal-lg">
                                <div class="modal-content rounded-4 border-0 shadow">
                                    <div class="modal-header border-bottom">
                                        <h5 class="modal-title fw-bold text-dark">
                                            Rincian Pesanan #<?= htmlspecialchars($t['nomor_transaksi']) ?>
                                        </h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form action="" method="POST">
                                        <div class="modal-body p-4">
                                            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                            <input type="hidden" name="update_status" value="1">
                                            <input type="hidden" name="transaksi_id" value="<?= $t['id'] ?>">

                                            <!-- Data Pelanggan & Pengiriman -->
                                            <div class="row g-3 mb-3 p-3 bg-light rounded-3 small">
                                                <div class="col-md-6">
                                                    <strong>Pelanggan:</strong> <?= htmlspecialchars($t['nama_lengkap']) ?><br>
                                                    <strong>Telepon:</strong> <?= htmlspecialchars($t['nomor_penerima'] ?: $t['nomor_telepon']) ?><br>
                                                    <strong>Metode:</strong> <?= htmlspecialchars($t['metode_pembayaran']) ?>
                                                </div>
                                                <div class="col-md-6">
                                                    <strong>Alamat Pengiriman:</strong><br>
                                                    <?= nl2br(htmlspecialchars($t['alamat_pengiriman'])) ?>
                                                    <?php if (!empty($t['catatan'])): ?>
                                                        <br><strong>Catatan:</strong> <em><?= htmlspecialchars($t['catatan']) ?></em>
                                                    <?php endif; ?>
                                                </div>
                                            </div>

                                            <!-- Item Barang -->
                                            <h6 class="fw-bold text-dark mb-2">Item Produk DIY:</h6>
                                            <div class="table-responsive mb-4">
                                                <table class="table table-bordered table-sm">
                                                    <thead class="bg-light small">
                                                        <tr>
                                                            <th>Kode</th>
                                                            <th>Nama Produk</th>
                                                            <th class="text-center">Qty</th>
                                                            <th class="text-end">Harga</th>
                                                            <th class="text-end">Subtotal</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($items as $it): ?>
                                                            <tr>
                                                                <td class="font-monospace small"><?= htmlspecialchars($it['kode_produk']) ?></td>
                                                                <td><?= htmlspecialchars($it['nama_produk']) ?></td>
                                                                <td class="text-center"><?= $it['jumlah'] ?> <?= htmlspecialchars($it['satuan']) ?></td>
                                                                <td class="text-end"><?= format_rupiah($it['harga_satuan']) ?></td>
                                                                <td class="text-end fw-bold"><?= format_rupiah($it['subtotal']) ?></td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                    <tfoot>
                                                        <tr class="table-success fw-bold">
                                                            <td colspan="4" class="text-end">Total Pembayaran:</td>
                                                            <td class="text-end"><?= format_rupiah($t['total_harga']) ?></td>
                                                        </tr>
                                                    </tfoot>
                                                </table>
                                            </div>

                                            <!-- Form Ubah Status -->
                                            <h6 class="fw-bold text-dark mb-2">Perbarui Status Transaksi:</h6>
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-bold text-dark">Status Pesanan</label>
                                                    <select name="status_pesanan" class="form-select form-control-crafty">
                                                        <option value="Menunggu pembayaran" <?= ($t['status_pesanan'] === 'Menunggu pembayaran') ? 'selected' : '' ?>>Menunggu pembayaran</option>
                                                        <option value="Menunggu verifikasi" <?= ($t['status_pesanan'] === 'Menunggu verifikasi') ? 'selected' : '' ?>>Menunggu verifikasi</option>
                                                        <option value="Diproses" <?= ($t['status_pesanan'] === 'Diproses') ? 'selected' : '' ?>>Diproses</option>
                                                        <option value="Dikirim" <?= ($t['status_pesanan'] === 'Dikirim') ? 'selected' : '' ?>>Dikirim</option>
                                                        <option value="Selesai" <?= ($t['status_pesanan'] === 'Selesai') ? 'selected' : '' ?>>Selesai (Pesanan Tuntas)</option>
                                                        <option value="Dibatalkan" <?= ($t['status_pesanan'] === 'Dibatalkan') ? 'selected' : '' ?>>Dibatalkan (Kembalikan Stok)</option>
                                                    </select>
                                                </div>

                                                <div class="col-md-6">
                                                    <label class="form-label small fw-bold text-dark">Status Pembayaran</label>
                                                    <select name="status_pembayaran" class="form-select form-control-crafty">
                                                        <option value="belum_dibayar" <?= ($t['status_pembayaran'] === 'belum_dibayar') ? 'selected' : '' ?>>Belum Dibayar</option>
                                                        <option value="menunggu_verifikasi" <?= ($t['status_pembayaran'] === 'menunggu_verifikasi') ? 'selected' : '' ?>>Menunggu Verifikasi</option>
                                                        <option value="lunas" <?= ($t['status_pembayaran'] === 'lunas') ? 'selected' : '' ?>>Lunas (Dana Diterima)</option>
                                                        <option value="ditolak" <?= ($t['status_pembayaran'] === 'ditolak') ? 'selected' : '' ?>>Ditolak</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-top">
                                            <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
                                            <button type="submit" class="btn btn-crafty-primary rounded-pill px-4">
                                                <i class="bi bi-check2-circle me-1"></i> Simpan Status Baru
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="8" class="text-center py-5 text-muted">Tidak ada transaksi ditemukan.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
