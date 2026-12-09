<?php
/**
 * CraftyKit - Manajemen Stok & Inventaris Produk DIY (SIA Persediaan)
 */
$adminPageTitle = 'Manajemen Stok & Persediaan - CraftyKit Admin';
require_once __DIR__ . '/includes/admin_header.php';

// HANDLER POST: UPDATE STOK CEPAT
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $produkId = (int)($_POST['produk_id'] ?? 0);
    $tipeAksi = $_POST['tipe_aksi'] ?? 'tambah'; // 'tambah' atau 'set'
    $jumlah   = (int)($_POST['jumlah'] ?? 0);

    if ($produkId > 0 && $jumlah >= 0) {
        if ($tipeAksi === 'tambah') {
            $stmt = $pdo->prepare("UPDATE produk SET stok = stok + ? WHERE id = ?");
            $stmt->execute([$jumlah, $produkId]);
            set_flash('success', "Stok produk berhasil ditambah sebanyak {$jumlah} unit.");
        } elseif ($tipeAksi === 'set') {
            $stmt = $pdo->prepare("UPDATE produk SET stok = ? WHERE id = ?");
            $stmt->execute([$jumlah, $produkId]);
            set_flash('success', "Stok produk berhasil disesuaikan menjadi {$jumlah} unit.");
        }
    }

    redirect('admin/stok.php');
}

// Ambil semua produk diurutkan berdasarkan stok paling sedikit ke terbanyak
$filterStatus = $_GET['filter_stok'] ?? 'semua';
$sqlStok = "SELECT p.*, k.nama_kategori 
            FROM produk p 
            JOIN kategori k ON p.kategori_id = k.id 
            WHERE 1=1";

if ($filterStatus === 'kritis') {
    $sqlStok .= " AND p.stok <= 10";
} elseif ($filterStatus === 'habis') {
    $sqlStok .= " AND p.stok = 0";
}

$sqlStok .= " ORDER BY p.stok ASC, p.nama_produk ASC";
$produkStok = $pdo->query($sqlStok)->fetchAll();

// Hitung metrik persediaan
$totalNilaiPersediaan = 0;
$totalUnitStok = 0;
$kritisCount = 0;

foreach ($produkStok as $ps) {
    $totalUnitStok += $ps['stok'];
    $totalNilaiPersediaan += ($ps['stok'] * $ps['harga_modal']); // Nilai persediaan dinilai berdasarkan harga modal HPP!
    if ($ps['stok'] <= 10) $kritisCount++;
}
?>

<!-- Header & Metrik Persediaan (SIA) -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">Manajemen Stok & Inventaris Fisik (SIA)</h4>
        <p class="text-muted small mb-0">Pantau perputaran barang, nilai persediaan akhir berbasis HPP, dan restock cepat.</p>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card-stat">
            <div class="stat-title">Total Unit Persediaan</div>
            <div class="stat-value text-dark"><?= number_format($totalUnitStok) ?> <small class="fs-6 text-muted">Item</small></div>
            <span class="stat-hint text-success"><i class="bi bi-box-seam me-1"></i>Total fisik di gudang</span>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card-stat">
            <div class="stat-title">Nilai Buku Persediaan (HPP)</div>
            <div class="stat-value text-success"><?= format_rupiah($totalNilaiPersediaan) ?></div>
            <span class="stat-hint"><i class="bi bi-calculator text-primary me-1"></i>Aset lancar persediaan SIA</span>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card-stat">
            <div class="stat-title">Perlu Restock Segera</div>
            <div class="stat-value text-danger"><?= $kritisCount ?> <small class="fs-6 text-muted">Produk</small></div>
            <span class="stat-hint text-danger"><i class="bi bi-exclamation-triangle-fill me-1"></i>Stok &le; 10 unit</span>
        </div>
    </div>
</div>

<div class="card-admin">
    <div class="card-admin-header">
        <div class="d-flex align-items-center gap-2">
            <h6 class="card-admin-title">
                <i class="bi bi-boxes text-success"></i> Tabel Persediaan & Restock Produk
            </h6>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>admin/stok.php" class="btn btn-sm <?= ($filterStatus === 'semua') ? 'btn-success' : 'btn-light border' ?>">Semua</a>
            <a href="<?= BASE_URL ?>admin/stok.php?filter_stok=kritis" class="btn btn-sm <?= ($filterStatus === 'kritis') ? 'btn-warning text-dark' : 'btn-light border' ?>">Stok Kritis (&le;10)</a>
            <a href="<?= BASE_URL ?>admin/stok.php?filter_stok=habis" class="btn btn-sm <?= ($filterStatus === 'habis') ? 'btn-danger' : 'btn-light border' ?>">Habis (0)</a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-crafty mb-0">
            <thead>
                <tr>
                    <th>Kode & Nama Produk</th>
                    <th>Kategori</th>
                    <th class="text-end">HPP / Unit</th>
                    <th class="text-center">Sisa Stok</th>
                    <th class="text-center">Status Fisik</th>
                    <th class="text-end">Nilai Persediaan</th>
                    <th class="text-center" style="width: 220px;">Aksi Cepat Restock</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($produkStok as $p): 
                    $nilaiAset = $p['stok'] * $p['harga_modal'];
                ?>
                    <tr>
                        <td>
                            <span class="badge bg-light text-muted border font-monospace"><?= htmlspecialchars($p['kode_produk']) ?></span>
                            <strong class="d-block text-dark mt-1"><?= htmlspecialchars($p['nama_produk']) ?></strong>
                        </td>
                        <td><?= htmlspecialchars($p['nama_kategori']) ?></td>
                        <td class="text-end text-muted small"><?= format_rupiah($p['harga_modal']) ?></td>
                        <td class="text-center fw-bold fs-6">
                            <?= $p['stok'] ?> <small class="text-muted fw-normal"><?= htmlspecialchars($p['satuan']) ?></small>
                        </td>
                        <td class="text-center">
                            <?php if ($p['stok'] == 0): ?>
                                <span class="badge bg-danger rounded-pill px-3 py-1">Habis (0)</span>
                            <?php elseif ($p['stok'] <= 10): ?>
                                <span class="badge bg-warning text-dark rounded-pill px-3 py-1">Kritis (&le;10)</span>
                            <?php else: ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">Aman</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end fw-semibold text-dark"><?= format_rupiah($nilaiAset) ?></td>
                        <td class="text-center">
                            <!-- Form Quick Tambah Stok -->
                            <form action="" method="POST" class="d-inline-flex align-items-center gap-1">
                                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                <input type="hidden" name="produk_id" value="<?= $p['id'] ?>">
                                <input type="hidden" name="tipe_aksi" value="tambah">
                                <input type="number" name="jumlah" class="form-control form-control-sm text-center" style="width: 70px;" placeholder="+Jml" min="1" required>
                                <button type="submit" class="btn btn-sm btn-outline-success" title="Tambah Stok Masuk">
                                    <i class="bi bi-plus-lg"></i>
                                </button>
                            </form>

                            <!-- Tombol Sesuaikan Stok Modal -->
                            <button type="button" class="btn btn-sm btn-light border ms-1" data-bs-toggle="modal" data-bs-target="#modalSetStok<?= $p['id'] ?>" title="Atur Jumlah Stok Manual">
                                <i class="bi bi-pencil-square"></i>
                            </button>
                        </td>
                    </tr>

                    <!-- Modal Atur Stok Manual -->
                    <div class="modal fade" id="modalSetStok<?= $p['id'] ?>" tabindex="-1">
                        <div class="modal-dialog modal-dialog-centered modal-sm">
                            <div class="modal-content rounded-4 border-0 shadow">
                                <div class="modal-header border-bottom">
                                    <h6 class="modal-title fw-bold text-dark">Opname Stok Fisik</h6>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <form action="" method="POST">
                                    <div class="modal-body p-3">
                                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                        <input type="hidden" name="produk_id" value="<?= $p['id'] ?>">
                                        <input type="hidden" name="tipe_aksi" value="set">

                                        <p class="small text-muted mb-2"><?= htmlspecialchars($p['nama_produk']) ?></p>
                                        <label class="form-label small fw-bold text-dark">Jumlah Stok Fisik Sebenarnya:</label>
                                        <input type="number" name="jumlah" class="form-control form-control-crafty text-center fs-5 fw-bold" value="<?= $p['stok'] ?>" min="0" required>
                                    </div>
                                    <div class="modal-footer border-top p-2">
                                        <button type="submit" class="btn btn-crafty-primary btn-sm w-100">Simpan Penyesuaian</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
