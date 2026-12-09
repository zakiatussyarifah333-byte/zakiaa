<?php
/**
 * CraftyKit - Verifikasi Pembayaran Transaksi Pelanggan
 */
$adminPageTitle = 'Verifikasi Pembayaran - CraftyKit Admin';
require_once __DIR__ . '/includes/admin_header.php';

// HANDLER POST: VERIFIKASI / TOLAK PEMBAYARAN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['proses_verifikasi'])) {
    verify_csrf();

    $pembayaranId = (int)($_POST['pembayaran_id'] ?? 0);
    $statusVerif  = $_POST['status_verifikasi'] ?? 'diverifikasi';
    $catatan      = trim($_POST['catatan_verifikasi'] ?? '');

    if ($pembayaranId > 0 && in_array($statusVerif, ['diverifikasi', 'ditolak'])) {
        try {
            $pdo->beginTransaction();

            $stmtPay = $pdo->prepare("SELECT * FROM pembayaran WHERE id = ? FOR UPDATE");
            $stmtPay->execute([$pembayaranId]);
            $pay = $stmtPay->fetch();

            if ($pay) {
                // Update tabel pembayaran
                $stmtUpPay = $pdo->prepare("UPDATE pembayaran SET status_verifikasi = ?, catatan_verifikasi = ? WHERE id = ?");
                $stmtUpPay->execute([$statusVerif, $catatan, $pembayaranId]);

                // Update status transaksi
                if ($statusVerif === 'diverifikasi') {
                    $stmtTrx = $pdo->prepare("UPDATE transaksi SET status_pembayaran = 'lunas', status_pesanan = 'Diproses' WHERE id = ?");
                    $stmtTrx->execute([$pay['transaksi_id']]);
                    set_flash('success', 'Pembayaran berhasil diverifikasi! Status pesanan otomatis diubah menjadi "Diproses".');
                } else {
                    $stmtTrx = $pdo->prepare("UPDATE transaksi SET status_pembayaran = 'ditolak' WHERE id = ?");
                    $stmtTrx->execute([$pay['transaksi_id']]);
                    set_flash('warning', 'Pembayaran ditolak. Pelanggan dapat mengunggah bukti ulang.');
                }
            }

            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            set_flash('danger', 'Gagal memproses verifikasi: ' . $e->getMessage());
        }
    }

    redirect('admin/pembayaran.php');
}

// Ambil data pembayaran beserta informasi transaksi dan user
$stmtList = $pdo->query("SELECT p.*, t.nomor_transaksi, t.total_harga, t.tanggal_transaksi, u.nama_lengkap, u.email 
                         FROM pembayaran p 
                         JOIN transaksi t ON p.transaksi_id = t.id 
                         JOIN users u ON t.user_id = u.id 
                         ORDER BY p.id DESC");
$pembayaranRows = $stmtList->fetchAll();
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">Verifikasi Pembayaran & Bukti Transfer</h4>
        <p class="text-muted small mb-0">Periksa keabsahan transfer bank / bukti QRIS dan setujui transaksi pelanggan.</p>
    </div>
</div>

<div class="card-admin">
    <div class="card-admin-header">
        <h6 class="card-admin-title">
            <i class="bi bi-credit-card-2-back text-success"></i> Riwayat Pembayaran Masuk (<?= count($pembayaranRows) ?>)
        </h6>
    </div>

    <div class="table-responsive">
        <table class="table table-crafty mb-0">
            <thead>
                <tr>
                    <th style="width: 80px;">Bukti</th>
                    <th>No. Transaksi</th>
                    <th>Pelanggan</th>
                    <th>Tanggal Bayar</th>
                    <th>Metode</th>
                    <th class="text-end">Jumlah</th>
                    <th class="text-center">Status Verifikasi</th>
                    <th class="text-center" style="width: 140px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($pembayaranRows) > 0): ?>
                    <?php foreach ($pembayaranRows as $p): ?>
                        <tr>
                            <td>
                                <?php if (!empty($p['bukti_pembayaran'])): ?>
                                    <a href="<?= BASE_URL ?>uploads/pembayaran/<?= htmlspecialchars($p['bukti_pembayaran']) ?>" target="_blank">
                                        <img src="<?= BASE_URL ?>uploads/pembayaran/<?= htmlspecialchars($p['bukti_pembayaran']) ?>" 
                                             alt="Bukti Transfer" class="rounded-3 border" style="width: 50px; height: 50px; object-fit: cover;"
                                             onerror="this.src='<?= BASE_URL ?>uploads/produk/default-kit.jpg'">
                                    </a>
                                <?php else: ?>
                                    <span class="badge bg-light text-muted border">Tanpa Foto</span>
                                <?php endif; ?>
                            </td>
                            <td class="font-monospace fw-bold text-dark small">
                                <?= htmlspecialchars($p['nomor_transaksi']) ?>
                            </td>
                            <td>
                                <strong class="d-block text-dark"><?= htmlspecialchars($p['nama_lengkap']) ?></strong>
                                <small class="text-muted"><?= htmlspecialchars($p['email']) ?></small>
                            </td>
                            <td class="text-muted small">
                                <?= date('d/m/Y H:i', strtotime($p['tanggal_pembayaran'])) ?>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border"><?= htmlspecialchars($p['metode_pembayaran']) ?></span>
                            </td>
                            <td class="text-end fw-bold text-success font-heading">
                                <?= format_rupiah($p['jumlah_pembayaran']) ?>
                            </td>
                            <td class="text-center">
                                <?php if ($p['status_verifikasi'] === 'diverifikasi'): ?>
                                    <span class="badge bg-success rounded-pill px-3 py-1"><i class="bi bi-check-circle me-1"></i>Diverifikasi</span>
                                <?php elseif ($p['status_verifikasi'] === 'ditolak'): ?>
                                    <span class="badge bg-danger rounded-pill px-3 py-1"><i class="bi bi-x-circle me-1"></i>Ditolak</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark rounded-pill px-3 py-1"><i class="bi bi-clock me-1"></i>Menunggu</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalVerif<?= $p['id'] ?>">
                                    <i class="bi bi-check2-circle"></i> Periksa
                                </button>
                            </td>
                        </tr>

                        <!-- Modal Detail Bukti & Form Verifikasi -->
                        <div class="modal fade" id="modalVerif<?= $p['id'] ?>" tabindex="-1">
                            <div class="modal-dialog modal-dialog-centered modal-lg">
                                <div class="modal-content rounded-4 border-0 shadow">
                                    <div class="modal-header border-bottom">
                                        <h5 class="modal-title fw-bold text-dark">
                                            Verifikasi Pembayaran #<?= htmlspecialchars($p['nomor_transaksi']) ?>
                                        </h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form action="" method="POST">
                                        <div class="modal-body p-4">
                                            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                            <input type="hidden" name="proses_verifikasi" value="1">
                                            <input type="hidden" name="pembayaran_id" value="<?= $p['id'] ?>">

                                            <div class="row g-4">
                                                <!-- Foto Bukti -->
                                                <div class="col-md-6 text-center">
                                                    <label class="form-label small fw-bold text-dark d-block text-start">Gambar Bukti Transfer:</label>
                                                    <?php if (!empty($p['bukti_pembayaran'])): ?>
                                                        <img src="<?= BASE_URL ?>uploads/pembayaran/<?= htmlspecialchars($p['bukti_pembayaran']) ?>" 
                                                             alt="Bukti" class="img-fluid rounded-3 border shadow-sm" style="max-height: 350px;">
                                                    <?php else: ?>
                                                        <div class="p-5 bg-light rounded-3 text-muted">Tidak ada lampiran gambar bukti.</div>
                                                    <?php endif; ?>
                                                </div>

                                                <!-- Form Persetujuan -->
                                                <div class="col-md-6">
                                                    <div class="p-3 bg-light rounded-3 mb-3 small">
                                                        <div class="d-flex justify-content-between mb-1">
                                                            <span>Pelanggan:</span>
                                                            <strong><?= htmlspecialchars($p['nama_lengkap']) ?></strong>
                                                        </div>
                                                        <div class="d-flex justify-content-between mb-1">
                                                            <span>Total Tagihan:</span>
                                                            <strong class="text-success fs-6"><?= format_rupiah($p['jumlah_pembayaran']) ?></strong>
                                                        </div>
                                                        <div class="d-flex justify-content-between">
                                                            <span>Metode:</span>
                                                            <strong><?= htmlspecialchars($p['metode_pembayaran']) ?></strong>
                                                        </div>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label small fw-bold text-dark">Tindakan Verifikasi *</label>
                                                        <div class="d-flex gap-3">
                                                            <div class="form-check">
                                                                <input class="form-check-input" type="radio" name="status_verifikasi" id="v_acc_<?= $p['id'] ?>" value="diverifikasi" <?= ($p['status_verifikasi'] !== 'ditolak') ? 'checked' : '' ?>>
                                                                <label class="form-check-label text-success fw-bold small" for="v_acc_<?= $p['id'] ?>">
                                                                    Setujui Pembayaran (Lunas)
                                                                </label>
                                                            </div>
                                                            <div class="form-check">
                                                                <input class="form-check-input" type="radio" name="status_verifikasi" id="v_rej_<?= $p['id'] ?>" value="ditolak" <?= ($p['status_verifikasi'] === 'ditolak') ? 'checked' : '' ?>>
                                                                <label class="form-check-label text-danger fw-bold small" for="v_rej_<?= $p['id'] ?>">
                                                                    Tolak Bukti
                                                                </label>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="mb-0">
                                                        <label class="form-label small fw-bold text-dark">Catatan Verifikasi</label>
                                                        <textarea name="catatan_verifikasi" rows="3" class="form-control form-control-crafty" 
                                                                  placeholder="Contoh: Dana Rp 83.000 telah masuk ke rek BCA a.n CraftyKit"><?= htmlspecialchars($p['catatan_verifikasi'] ?? '') ?></textarea>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-top">
                                            <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
                                            <button type="submit" class="btn btn-crafty-primary rounded-pill px-4">
                                                Simpan Keputusan Verifikasi
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="8" class="text-center py-5 text-muted">Belum ada data konfirmasi pembayaran.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
