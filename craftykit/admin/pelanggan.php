<?php
/**
 * CraftyKit - Manajemen Data Pelanggan
 */
$adminPageTitle = 'Data Pelanggan - CraftyKit Admin';
require_once __DIR__ . '/includes/admin_header.php';

$search = trim($_GET['q'] ?? '');
$sql = "SELECT u.*, 
        COUNT(t.id) as total_pesanan,
        COALESCE(SUM(CASE WHEN t.status_pesanan != 'Dibatalkan' THEN t.total_harga ELSE 0 END), 0) as total_belanja
        FROM users u 
        LEFT JOIN transaksi t ON u.id = t.user_id 
        WHERE u.role = 'pelanggan'";
$params = [];

if (!empty($search)) {
    $sql .= " AND (u.nama_lengkap LIKE ? OR u.email LIKE ? OR u.username LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

$sql .= " GROUP BY u.id ORDER BY u.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$pelangganRows = $stmt->fetchAll();
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">Data Pelanggan Terdaftar</h4>
        <p class="text-muted small mb-0">Daftar akun pembeli, kontak pengiriman, dan riwayat belanja mereka di CraftyKit.</p>
    </div>
</div>

<div class="card-admin">
    <div class="card-admin-header">
        <h6 class="card-admin-title">
            <i class="bi bi-people text-success"></i> Semua Pelanggan (<?= count($pelangganRows) ?>)
        </h6>

        <form action="" method="GET" class="d-flex gap-2">
            <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari nama / email..." value="<?= htmlspecialchars($search) ?>" style="width: 200px;">
            <button type="submit" class="btn btn-sm btn-outline-success"><i class="bi bi-search"></i></button>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-crafty mb-0">
            <thead>
                <tr>
                    <th>Pelanggan</th>
                    <th>Kontak & Alamat</th>
                    <th class="text-center">Total Pesanan</th>
                    <th class="text-end">Total Pembelian</th>
                    <th>Terdaftar Sejak</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($pelangganRows) > 0): ?>
                    <?php foreach ($pelangganRows as $u): ?>
                        <tr>
                            <td>
                                <strong class="d-block text-dark"><?= htmlspecialchars($u['nama_lengkap']) ?></strong>
                                <small class="text-muted">@<?= htmlspecialchars($u['username']) ?></small>
                            </td>
                            <td>
                                <div class="small text-dark"><i class="bi bi-envelope me-1 text-success"></i><?= htmlspecialchars($u['email']) ?></div>
                                <div class="small text-muted"><i class="bi bi-telephone me-1 text-success"></i><?= htmlspecialchars($u['nomor_telepon'] ?: '-') ?></div>
                                <small class="text-muted d-block text-truncate" style="max-width: 280px;" title="<?= htmlspecialchars($u['alamat'] ?? '') ?>">
                                    <i class="bi bi-geo-alt me-1 text-success"></i><?= htmlspecialchars($u['alamat'] ?: 'Belum diatur') ?>
                                </small>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-light text-dark border rounded-pill px-3 py-1">
                                    <?= $u['total_pesanan'] ?> Pesanan
                                </span>
                            </td>
                            <td class="text-end fw-bold text-success font-heading">
                                <?= format_rupiah($u['total_belanja']) ?>
                            </td>
                            <td class="text-muted small">
                                <?= date('d M Y', strtotime($u['created_at'])) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="text-center py-5 text-muted">Tidak ada data pelanggan ditemukan.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
