<?php
/**
 * CraftyKit - Manajemen Data Produk (Admin CRUD)
 */
$adminPageTitle = 'Manajemen Produk DIY - CraftyKit Admin';
require_once __DIR__ . '/includes/admin_header.php';

$action = $_GET['action'] ?? 'list';
$editId = (int)($_GET['id'] ?? 0);

// Ambil Kategori untuk dropdown
$kategoriList = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori ASC")->fetchAll();

// HANDLER POST: SIMPAN / UPDATE / HAPUS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $postAction = $_POST['post_action'] ?? '';

    if ($postAction === 'simpan' || $postAction === 'update') {
        $kodeProduk         = trim($_POST['kode_produk'] ?? '');
        $namaProduk         = trim($_POST['nama_produk'] ?? '');
        $kategoriId         = (int)($_POST['kategori_id'] ?? 0);
        $hargaJual          = (float)($_POST['harga_jual'] ?? 0);
        $hargaModal         = (float)($_POST['harga_modal'] ?? 0);
        $stok               = (int)($_POST['stok'] ?? 0);
        $satuan             = trim($_POST['satuan'] ?? 'paket');
        $tingkatKesulitan   = $_POST['tingkat_kesulitan'] ?? 'Pemula';
        $estimasiPengerjaan = trim($_POST['estimasi_pengerjaan'] ?? '30-60 menit');
        $status             = $_POST['status'] ?? 'aktif';
        $deskripsi          = trim($_POST['deskripsi'] ?? '');
        $bahanIsi           = trim($_POST['bahan_isi'] ?? '');

        // Upload Gambar
        $gambar = $_POST['gambar_lama'] ?? 'default-kit.jpg';
        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['gambar'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            if (in_array($ext, $allowed) && $file['size'] <= 4 * 1024 * 1024) {
                $gambar = 'kit-' . time() . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
                move_uploaded_file($file['tmp_name'], __DIR__ . '/../uploads/produk/' . $gambar);
            }
        }

        if ($postAction === 'simpan') {
            // Cek duplikasi kode_produk
            $stmtCheck = $pdo->prepare("SELECT id FROM produk WHERE kode_produk = ?");
            $stmtCheck->execute([$kodeProduk]);
            if ($stmtCheck->fetch()) {
                set_flash('danger', "Kode produk '{$kodeProduk}' sudah digunakan. Gunakan kode unik lain.");
            } else {
                $stmtIns = $pdo->prepare("INSERT INTO produk (kode_produk, kategori_id, nama_produk, deskripsi, bahan_isi, 
                                                             harga_jual, harga_modal, stok, satuan, gambar, 
                                                             tingkat_kesulitan, estimasi_pengerjaan, status) 
                                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmtIns->execute([
                    $kodeProduk, $kategoriId, $namaProduk, $deskripsi, $bahanIsi,
                    $hargaJual, $hargaModal, $stok, $satuan, $gambar,
                    $tingkatKesulitan, $estimasiPengerjaan, $status
                ]);
                set_flash('success', "Produk baru '{$namaProduk}' berhasil ditambahkan ke katalog!");
                redirect('admin/produk.php');
            }
        } elseif ($postAction === 'update') {
            $id = (int)$_POST['id'];
            $stmtUp = $pdo->prepare("UPDATE produk SET 
                kode_produk = ?, kategori_id = ?, nama_produk = ?, deskripsi = ?, bahan_isi = ?, 
                harga_jual = ?, harga_modal = ?, stok = ?, satuan = ?, gambar = ?, 
                tingkat_kesulitan = ?, estimasi_pengerjaan = ?, status = ? 
                WHERE id = ?");
            $stmtUp->execute([
                $kodeProduk, $kategoriId, $namaProduk, $deskripsi, $bahanIsi,
                $hargaJual, $hargaModal, $stok, $satuan, $gambar,
                $tingkatKesulitan, $estimasiPengerjaan, $status, $id
            ]);
            set_flash('success', "Data produk '{$namaProduk}' berhasil diperbarui.");
            redirect('admin/produk.php');
        }
    } elseif ($postAction === 'hapus') {
        $id = (int)$_POST['id'];
        
        // Cek apakah produk sudah pernah dipesan di detail_transaksi
        $stmtTrxCheck = $pdo->prepare("SELECT COUNT(*) FROM detail_transaksi WHERE produk_id = ?");
        $stmtTrxCheck->execute([$id]);
        $hasTrx = $stmtTrxCheck->fetchColumn();

        if ($hasTrx > 0) {
            // Karena memiliki riwayat akuntansi, ubah status jadi nonaktif agar integritas buku besar terjaga!
            $stmtDeactivate = $pdo->prepare("UPDATE produk SET status = 'nonaktif' WHERE id = ?");
            $stmtDeactivate->execute([$id]);
            set_flash('warning', "Produk tidak dihapus permanen karena memiliki riwayat transaksi akuntansi. Status produk telah diubah menjadi 'nonaktif'.");
        } else {
            $stmtDel = $pdo->prepare("DELETE FROM produk WHERE id = ?");
            $stmtDel->execute([$id]);
            set_flash('success', "Produk berhasil dihapus dari sistem.");
        }
        redirect('admin/produk.php');
    }
}

// Data Produk untuk Mode Edit
$editData = null;
if ($action === 'edit' && $editId > 0) {
    $stmtEdit = $pdo->prepare("SELECT * FROM produk WHERE id = ?");
    $stmtEdit->execute([$editId]);
    $editData = $stmtEdit->fetch();
}

// Data List Produk
$filterKat = (int)($_GET['kategori_filter'] ?? 0);
$searchQ = trim($_GET['q'] ?? '');

$queryList = "SELECT p.*, k.nama_kategori 
              FROM produk p 
              JOIN kategori k ON p.kategori_id = k.id 
              WHERE 1=1";
$paramsList = [];

if ($filterKat > 0) {
    $queryList .= " AND p.kategori_id = ?";
    $paramsList[] = $filterKat;
}

if (!empty($searchQ)) {
    $queryList .= " AND (p.nama_produk LIKE ? OR p.kode_produk LIKE ?)";
    $paramsList[] = "%{$searchQ}%";
    $paramsList[] = "%{$searchQ}%";
}

$queryList .= " ORDER BY p.id DESC";
$stmtList = $pdo->prepare($queryList);
$stmtList->execute($paramsList);
$produkRows = $stmtList->fetchAll();
?>

<!-- Header Halaman & Tombol Aksi -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">Manajemen Produk DIY</h4>
        <p class="text-muted small mb-0">Kelola inventaris kit, harga jual, harga modal (HPP), dan deskripsi bahan paket.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>admin/produk.php?action=tambah" class="btn btn-crafty-primary btn-sm rounded-pill px-3">
            <i class="bi bi-plus-circle me-1"></i> Tambah Produk Baru
        </a>
        <a href="<?= BASE_URL ?>admin/impor.php" class="btn btn-outline-primary btn-sm rounded-pill px-3">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Impor Excel/Word
        </a>
    </div>
</div>

<?php if ($action === 'tambah' || $action === 'edit'): ?>
    <!-- ==============================================================
         FORM TAMBAH / EDIT PRODUK
         ============================================================== -->
    <div class="card-admin mb-4">
        <div class="card-admin-header">
            <h6 class="card-admin-title">
                <i class="bi <?= ($action === 'edit') ? 'bi-pencil-square' : 'bi-plus-circle' ?> text-success"></i>
                <?= ($action === 'edit') ? 'Edit Data Produk DIY: ' . htmlspecialchars($editData['nama_produk']) : 'Formulir Tambah Produk DIY Baru' ?>
            </h6>
            <a href="<?= BASE_URL ?>admin/produk.php" class="btn btn-light btn-sm rounded-pill px-3 border">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
            </a>
        </div>
        <div class="p-4">
            <form action="" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <input type="hidden" name="post_action" value="<?= ($action === 'edit') ? 'update' : 'simpan' ?>">
                <?php if ($action === 'edit'): ?>
                    <input type="hidden" name="id" value="<?= $editData['id'] ?>">
                    <input type="hidden" name="gambar_lama" value="<?= htmlspecialchars($editData['gambar']) ?>">
                <?php endif; ?>

                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-bold text-dark">Kode Produk *</label>
                        <input type="text" name="kode_produk" class="form-control form-control-crafty font-monospace" 
                               value="<?= htmlspecialchars($editData['kode_produk'] ?? 'DIY' . rand(100, 999)) ?>" required>
                    </div>

                    <div class="col-md-5">
                        <label class="form-label small fw-bold text-dark">Nama Produk DIY *</label>
                        <input type="text" name="nama_produk" class="form-control form-control-crafty" 
                               placeholder="contoh: Pastel Beads Friendship Bracelet Kit" 
                               value="<?= htmlspecialchars($editData['nama_produk'] ?? '') ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-bold text-dark">Kategori *</label>
                        <select name="kategori_id" class="form-select form-control-crafty" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($kategoriList as $k): ?>
                                <option value="<?= $k['id'] ?>" <?= (($editData['kategori_id'] ?? 0) == $k['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($k['nama_kategori']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Harga Jual & Harga Modal (HPP untuk SIA) -->
                    <div class="col-md-3">
                        <label class="form-label small fw-bold text-dark">Harga Jual (Rp) *</label>
                        <input type="number" name="harga_jual" class="form-control form-control-crafty" 
                               placeholder="35000" value="<?= $editData['harga_jual'] ?? '' ?>" required step="1000">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-bold text-dark">Harga Modal / HPP (Rp) *</label>
                        <input type="number" name="harga_modal" class="form-control form-control-crafty" 
                               placeholder="20000" value="<?= $editData['harga_modal'] ?? '' ?>" required step="1000">
                        <small class="text-muted" style="font-size: 0.72rem;">Digunakan untuk kalkulasi Laba SIA</small>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-bold text-dark">Stok Awal / Tersedia *</label>
                        <input type="number" name="stok" class="form-control form-control-crafty" 
                               value="<?= $editData['stok'] ?? 20 ?>" required min="0">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-bold text-dark">Satuan Barang</label>
                        <input type="text" name="satuan" class="form-control form-control-crafty" 
                               placeholder="paket, set, box" value="<?= htmlspecialchars($editData['satuan'] ?? 'paket') ?>">
                    </div>

                    <!-- Meta DIY -->
                    <div class="col-md-4">
                        <label class="form-label small fw-bold text-dark">Tingkat Kesulitan</label>
                        <select name="tingkat_kesulitan" class="form-select form-control-crafty">
                            <option value="Pemula" <?= (($editData['tingkat_kesulitan'] ?? '') === 'Pemula') ? 'selected' : '' ?>>Pemula (Mudah)</option>
                            <option value="Menengah" <?= (($editData['tingkat_kesulitan'] ?? '') === 'Menengah') ? 'selected' : '' ?>>Menengah (Sedang)</option>
                            <option value="Mahir" <?= (($editData['tingkat_kesulitan'] ?? '') === 'Mahir') ? 'selected' : '' ?>>Mahir (Tantangan)</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-bold text-dark">Estimasi Waktu Pengerjaan</label>
                        <input type="text" name="estimasi_pengerjaan" class="form-control form-control-crafty" 
                               placeholder="contoh: 30-45 menit, 1-2 jam" value="<?= htmlspecialchars($editData['estimasi_pengerjaan'] ?? '30-60 menit') ?>">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-bold text-dark">Status Produk</label>
                        <select name="status" class="form-select form-control-crafty">
                            <option value="aktif" <?= (($editData['status'] ?? '') === 'aktif') ? 'selected' : '' ?>>Aktif (Tampil di Katalog)</option>
                            <option value="nonaktif" <?= (($editData['status'] ?? '') === 'nonaktif') ? 'selected' : '' ?>>Nonaktif (Disembunyikan)</option>
                        </select>
                    </div>

                    <!-- Bahan Isi & Deskripsi -->
                    <div class="col-12">
                        <label class="form-label small fw-bold text-dark">Bahan atau Isi Paket (Pisahkan dengan koma)</label>
                        <input type="text" name="bahan_isi" class="form-control form-control-crafty" 
                               placeholder="300 butir manik pastel, senar elastis 2m, gunting mini, petunjuk desain" 
                               value="<?= htmlspecialchars($editData['bahan_isi'] ?? '') ?>">
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-bold text-dark">Deskripsi Lengkap Produk</label>
                        <textarea name="deskripsi" rows="3" class="form-control form-control-crafty" 
                                  placeholder="Jelaskan keistimewaan kit DIY ini..."><?= htmlspecialchars($editData['deskripsi'] ?? '') ?></textarea>
                    </div>

                    <!-- Unggah Foto Produk -->
                    <div class="col-md-6">
                        <label class="form-label small fw-bold text-dark">Foto Produk (JPG, PNG, WEBP)</label>
                        <input type="file" name="gambar" id="produkGambarInput" class="form-control form-control-crafty" accept="image/*">
                        <small class="text-muted">Biarkan kosong jika ingin mempertahankan foto saat ini.</small>
                    </div>

                    <div class="col-md-6 d-flex align-items-center">
                        <div class="p-2 border rounded-3 bg-light">
                            <small class="text-muted d-block mb-1">Pratinjau Foto Saat Ini:</small>
                            <img id="produkGambarPreview" 
                                 src="<?= BASE_URL ?>uploads/produk/<?= htmlspecialchars($editData['gambar'] ?? 'default-kit.jpg') ?>" 
                                 alt="Preview" class="rounded-3 border" style="width: 70px; height: 70px; object-fit: cover;"
                                 onerror="this.src='<?= BASE_URL ?>uploads/produk/default-kit.jpg'">
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                    <a href="<?= BASE_URL ?>admin/produk.php" class="btn btn-light rounded-pill px-4 border">Batal</a>
                    <button type="submit" class="btn btn-crafty-primary rounded-pill px-5">
                        <i class="bi bi-save me-1"></i> Simpan Data Produk
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<!-- ==============================================================
     TABEL DAFTAR PRODUK
     ============================================================== -->
<div class="card-admin">
    <div class="card-admin-header">
        <h6 class="card-admin-title">
            <i class="bi bi-boxes text-success"></i> Daftar Semua Produk DIY (<?= count($produkRows) ?>)
        </h6>
        <!-- Filter Form & Search -->
        <form action="" method="GET" class="d-flex flex-wrap gap-2">
            <select name="kategori_filter" class="form-select form-select-sm" style="width: 170px;" onchange="this.form.submit()">
                <option value="0">Semua Kategori</option>
                <?php foreach ($kategoriList as $k): ?>
                    <option value="<?= $k['id'] ?>" <?= ($filterKat == $k['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($k['nama_kategori']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari nama/kode..." value="<?= htmlspecialchars($searchQ) ?>" style="width: 160px;">
            <button type="submit" class="btn btn-sm btn-outline-success"><i class="bi bi-search"></i></button>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-crafty mb-0">
            <thead>
                <tr>
                    <th style="width: 70px;">Foto</th>
                    <th>Kode & Nama Produk</th>
                    <th>Kategori</th>
                    <th class="text-end">Harga Jual</th>
                    <th class="text-end">HPP (Modal)</th>
                    <th class="text-center">Stok</th>
                    <th class="text-center">Status</th>
                    <th class="text-center" style="width: 110px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($produkRows) > 0): ?>
                    <?php foreach ($produkRows as $p): ?>
                        <tr>
                            <td>
                                <img src="<?= BASE_URL ?>uploads/produk/<?= htmlspecialchars($p['gambar']) ?>" 
                                     alt="<?= htmlspecialchars($p['nama_produk']) ?>" 
                                     class="rounded-3 border" 
                                     style="width: 48px; height: 48px; object-fit: cover;"
                                     onerror="this.src='<?= BASE_URL ?>uploads/produk/default-kit.jpg'">
                            </td>
                            <td>
                                <span class="badge bg-light text-muted border font-monospace" style="font-size: 0.72rem;"><?= htmlspecialchars($p['kode_produk']) ?></span>
                                <strong class="d-block text-dark mt-1"><?= htmlspecialchars($p['nama_produk']) ?></strong>
                                <small class="text-muted"><i class="bi bi-bar-chart-fill me-1"></i><?= $p['tingkat_kesulitan'] ?> &bull; <?= htmlspecialchars($p['estimasi_pengerjaan']) ?></small>
                            </td>
                            <td>
                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">
                                    <?= htmlspecialchars($p['nama_kategori']) ?>
                                </span>
                            </td>
                            <td class="text-end fw-bold text-success"><?= format_rupiah($p['harga_jual']) ?></td>
                            <td class="text-end text-muted small"><?= format_rupiah($p['harga_modal']) ?></td>
                            <td class="text-center">
                                <?php if ($p['stok'] <= 5): ?>
                                    <span class="badge bg-danger rounded-pill px-2 py-1"><?= $p['stok'] ?> <?= htmlspecialchars($p['satuan']) ?></span>
                                <?php else: ?>
                                    <span class="badge bg-light text-dark border rounded-pill px-2 py-1"><?= $p['stok'] ?> <?= htmlspecialchars($p['satuan']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <span class="badge <?= ($p['status'] === 'aktif') ? 'bg-success' : 'bg-secondary' ?> rounded-pill">
                                    <?= ucfirst($p['status']) ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= BASE_URL ?>admin/produk.php?action=edit&id=<?= $p['id'] ?>" class="btn btn-outline-primary" title="Edit Produk">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus produk ini?');">
                                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                        <input type="hidden" name="post_action" value="hapus">
                                        <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger" title="Hapus Produk">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="8" class="text-center py-5 text-muted">Tidak ada data produk ditemukan.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
