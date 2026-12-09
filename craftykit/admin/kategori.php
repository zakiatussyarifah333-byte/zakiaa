<?php
/**
 * CraftyKit - Manajemen Kategori Produk (Admin CRUD)
 */
$adminPageTitle = 'Kategori Produk DIY - CraftyKit Admin';
require_once __DIR__ . '/includes/admin_header.php';

// HANDLER POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = $_POST['action'] ?? '';

    if ($action === 'simpan') {
        $namaKategori = trim($_POST['nama_kategori'] ?? '');
        $deskripsi    = trim($_POST['deskripsi'] ?? '');
        $ikon         = trim($_POST['ikon'] ?? 'bi-box-seam');

        if (!empty($namaKategori)) {
            $stmt = $pdo->prepare("INSERT INTO kategori (nama_kategori, deskripsi, ikon) VALUES (?, ?, ?)");
            $stmt->execute([$namaKategori, $deskripsi, $ikon]);
            set_flash('success', "Kategori '{$namaKategori}' berhasil ditambahkan.");
        } else {
            set_flash('danger', 'Nama kategori wajib diisi.');
        }
    } elseif ($action === 'update') {
        $id           = (int)($_POST['id'] ?? 0);
        $namaKategori = trim($_POST['nama_kategori'] ?? '');
        $deskripsi    = trim($_POST['deskripsi'] ?? '');
        $ikon         = trim($_POST['ikon'] ?? 'bi-box-seam');

        if (!empty($namaKategori) && $id > 0) {
            $stmt = $pdo->prepare("UPDATE kategori SET nama_kategori = ?, deskripsi = ?, ikon = ? WHERE id = ?");
            $stmt->execute([$namaKategori, $deskripsi, $ikon, $id]);
            set_flash('success', "Kategori '{$namaKategori}' berhasil diperbarui.");
        }
    } elseif ($action === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        // Cek apakah ada produk terhubung
        $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM produk WHERE kategori_id = ?");
        $stmtCount->execute([$id]);
        $count = $stmtCount->fetchColumn();

        if ($count > 0) {
            set_flash('danger', "Kategori tidak dapat dihapus karena masih memiliki {$count} produk terkait.");
        } else {
            $stmtDel = $pdo->prepare("DELETE FROM kategori WHERE id = ?");
            $stmtDel->execute([$id]);
            set_flash('success', 'Kategori berhasil dihapus.');
        }
    }

    redirect('admin/kategori.php');
}

// Ambil semua kategori beserta jumlah produk
$stmtList = $pdo->query("SELECT k.*, COUNT(p.id) as total_produk 
                         FROM kategori k 
                         LEFT JOIN produk p ON k.id = p.kategori_id 
                         GROUP BY k.id 
                         ORDER BY k.id ASC");
$kategoriRows = $stmtList->fetchAll();
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">Kategori Produk DIY</h4>
        <p class="text-muted small mb-0">Kelola kelompok produk, ikon kerajinan tangan, dan deskripsi kategori.</p>
    </div>
    <button type="button" class="btn btn-crafty-primary btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalTambahKategori">
        <i class="bi bi-plus-circle me-1"></i> Tambah Kategori Baru
    </button>
</div>

<div class="card-admin">
    <div class="card-admin-header">
        <h6 class="card-admin-title">
            <i class="bi bi-tags text-success"></i> Semua Kategori Produk (<?= count($kategoriRows) ?>)
        </h6>
    </div>

    <div class="table-responsive">
        <table class="table table-crafty mb-0">
            <thead>
                <tr>
                    <th style="width: 60px;">Ikon</th>
                    <th>Nama Kategori</th>
                    <th>Deskripsi</th>
                    <th class="text-center">Jumlah Produk</th>
                    <th class="text-center" style="width: 120px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($kategoriRows as $k): ?>
                    <tr>
                        <td class="text-center">
                            <div class="rounded-3 bg-light border p-2 text-success d-inline-flex">
                                <i class="bi <?= htmlspecialchars($k['ikon']) ?> fs-5"></i>
                            </div>
                        </td>
                        <td>
                            <strong class="text-dark d-block"><?= htmlspecialchars($k['nama_kategori']) ?></strong>
                            <small class="text-muted font-monospace">Ikon: <?= htmlspecialchars($k['ikon']) ?></small>
                        </td>
                        <td class="text-muted small"><?= htmlspecialchars($k['deskripsi'] ?: '-') ?></td>
                        <td class="text-center">
                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">
                                <?= $k['total_produk'] ?> Produk
                            </span>
                        </td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalEdit<?= $k['id'] ?>" title="Edit Kategori">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form action="" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus kategori ini?');">
                                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                    <input type="hidden" name="action" value="hapus">
                                    <input type="hidden" name="id" value="<?= $k['id'] ?>">
                                    <button type="submit" class="btn btn-outline-danger" title="Hapus Kategori" <?= ($k['total_produk'] > 0) ? 'disabled' : '' ?>>
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>

                    <!-- Modal Edit Kategori -->
                    <div class="modal fade" id="modalEdit<?= $k['id'] ?>" tabindex="-1">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content rounded-4 border-0 shadow">
                                <div class="modal-header border-bottom">
                                    <h5 class="modal-title fw-bold text-dark">Edit Kategori</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <form action="" method="POST">
                                    <div class="modal-body p-4">
                                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="id" value="<?= $k['id'] ?>">

                                        <div class="mb-3">
                                            <label class="form-label small fw-bold text-dark">Nama Kategori *</label>
                                            <input type="text" name="nama_kategori" class="form-control form-control-crafty" value="<?= htmlspecialchars($k['nama_kategori']) ?>" required>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label small fw-bold text-dark">Class Ikon Bootstrap (bi-*)</label>
                                            <input type="text" name="ikon" class="form-control form-control-crafty font-monospace" value="<?= htmlspecialchars($k['ikon']) ?>" placeholder="bi-scissors, bi-gem, bi-palette">
                                        </div>

                                        <div class="mb-0">
                                            <label class="form-label small fw-bold text-dark">Deskripsi</label>
                                            <textarea name="deskripsi" rows="3" class="form-control form-control-crafty"><?= htmlspecialchars($k['deskripsi'] ?? '') ?></textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer border-top">
                                        <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" class="btn btn-crafty-primary rounded-pill px-4">Simpan Perubahan</button>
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

<!-- Modal Tambah Kategori -->
<div class="modal fade" id="modalTambahKategori" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold text-dark">Tambah Kategori Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="" method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    <input type="hidden" name="action" value="simpan">

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Nama Kategori *</label>
                        <input type="text" name="nama_kategori" class="form-control form-control-crafty" placeholder="contoh: DIY Embroidery Kit" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Class Ikon Bootstrap (bi-*)</label>
                        <input type="text" name="ikon" class="form-control form-control-crafty font-monospace" placeholder="bi-scissors, bi-brush, bi-gem" value="bi-box-seam">
                    </div>

                    <div class="mb-0">
                        <label class="form-label small fw-bold text-dark">Deskripsi</label>
                        <textarea name="deskripsi" rows="3" class="form-control form-control-crafty" placeholder="Deskripsi singkat jenis paket DIY ini..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-crafty-primary rounded-pill px-4">Simpan Kategori</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
