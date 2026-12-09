<?php
/**
 * CraftyKit - Cetak Invoice / Resi Transaksi Penjualan
 * Desain bersih, elegan, dan siap cetak untuk dokumentasi SIA
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
$userId = $_SESSION['user_id'];
$userRole = $_SESSION['user_role'];

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    die('ID Transaksi tidak valid.');
}

// Admin dapat melihat semua invoice, pelanggan hanya invoicenya sendiri
if ($userRole === 'admin') {
    $stmt = $pdo->prepare("SELECT t.*, u.nama_lengkap, u.email, u.nomor_telepon as user_telp 
                           FROM transaksi t 
                           JOIN users u ON t.user_id = u.id 
                           WHERE t.id = ?");
    $stmt->execute([$id]);
} else {
    $stmt = $pdo->prepare("SELECT t.*, u.nama_lengkap, u.email, u.nomor_telepon as user_telp 
                           FROM transaksi t 
                           JOIN users u ON t.user_id = u.id 
                           WHERE t.id = ? AND t.user_id = ?");
    $stmt->execute([$id, $userId]);
}

$trx = $stmt->fetch();
if (!$trx) {
    die('Invoice tidak ditemukan atau Anda tidak memiliki akses.');
}

// Ambil detail produk transaksi
$stmtItems = $pdo->prepare("SELECT dt.*, p.nama_produk, p.kode_produk, p.satuan 
                            FROM detail_transaksi dt 
                            JOIN produk p ON dt.produk_id = p.id 
                            WHERE dt.transaksi_id = ?");
$stmtItems->execute([$id]);
$items = $stmtItems->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #<?= htmlspecialchars($trx['nomor_transaksi']) ?> - CraftyKit</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f3f6f3;
            color: #243322;
            padding: 30px 10px;
        }
        .invoice-card {
            max-width: 800px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.06);
            padding: 40px;
            border: 1px solid #e1ebe0;
        }
        .invoice-header {
            border-bottom: 2px dashed #d1e7cd;
            padding-bottom: 24px;
            margin-bottom: 24px;
        }
        .brand-box {
            font-family: 'Outfit', sans-serif;
            font-size: 1.8rem;
            font-weight: 800;
            color: #1F381B;
        }
        .font-mono {
            font-family: 'JetBrains Mono', monospace;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .invoice-card {
                box-shadow: none;
                border: none;
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

<div class="invoice-card">
    <!-- Tombol Cetak (Hanya tampil di layar) -->
    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <a href="<?= ($userRole === 'admin') ? BASE_URL . 'admin/transaksi.php' : BASE_URL . 'pelanggan/riwayat_transaksi.php' ?>" class="btn btn-outline-secondary rounded-pill btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
        <button onclick="window.print()" class="btn btn-success rounded-pill btn-sm px-4">
            <i class="bi bi-printer-fill me-1"></i> Cetak Dokumen Invoice
        </button>
    </div>

    <!-- Header Invoice -->
    <div class="invoice-header d-flex justify-content-between align-items-start">
        <div>
            <div class="brand-box">Crafty<span style="color: #4A7043;">Kit</span></div>
            <p class="text-muted small mb-0">Platform Perlengkapan Kerajinan & Paket DIY</p>
            <p class="text-muted small mb-0">Jl. Kreatif Mandiri No. 12, Jakarta Barat | Telp: +62 812-3456-7890</p>
        </div>
        <div class="text-end">
            <h4 class="fw-bold text-dark mb-1">INVOICE PENJUALAN</h4>
            <div class="font-mono fw-bold text-success fs-6"><?= htmlspecialchars($trx['nomor_transaksi']) ?></div>
            <div class="small text-muted">Tanggal: <?= date('d/m/Y H:i', strtotime($trx['tanggal_transaksi'])) ?></div>
            <div class="badge bg-light text-dark border mt-1">Status: <?= htmlspecialchars($trx['status_pesanan']) ?></div>
        </div>
    </div>

    <!-- Informasi Penerima & Pengiriman -->
    <div class="row g-4 mb-4">
        <div class="col-6">
            <small class="text-muted text-uppercase fw-bold d-block mb-1">Diterbitkan Untuk:</small>
            <h6 class="fw-bold mb-1 text-dark"><?= htmlspecialchars($trx['nama_lengkap']) ?></h6>
            <div class="small text-muted"><?= htmlspecialchars($trx['email']) ?></div>
            <div class="small text-muted">Telp: <?= htmlspecialchars($trx['nomor_penerima'] ?: $trx['user_telp']) ?></div>
        </div>
        <div class="col-6 text-end">
            <small class="text-muted text-uppercase fw-bold d-block mb-1">Alamat Pengiriman:</small>
            <div class="small text-muted"><?= nl2br(htmlspecialchars($trx['alamat_pengiriman'])) ?></div>
            <div class="small mt-1"><strong>Metode Pembayaran:</strong> <?= htmlspecialchars($trx['metode_pembayaran']) ?></div>
        </div>
    </div>

    <!-- Tabel Rincian Produk -->
    <div class="table-responsive mb-4">
        <table class="table table-bordered">
            <thead class="bg-light small text-uppercase">
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 15%;">Kode</th>
                    <th style="width: 45%;">Nama Produk Paket DIY</th>
                    <th class="text-center" style="width: 10%;">Jumlah</th>
                    <th class="text-end" style="width: 12%;">Harga</th>
                    <th class="text-end" style="width: 13%;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; foreach ($items as $it): ?>
                    <tr>
                        <td class="text-center"><?= $no++ ?></td>
                        <td class="font-mono small"><?= htmlspecialchars($it['kode_produk']) ?></td>
                        <td>
                            <strong class="text-dark"><?= htmlspecialchars($it['nama_produk']) ?></strong>
                            <small class="text-muted d-block">Satuan: <?= htmlspecialchars($it['satuan']) ?></small>
                        </td>
                        <td class="text-center"><?= $it['jumlah'] ?></td>
                        <td class="text-end"><?= format_rupiah($it['harga_satuan']) ?></td>
                        <td class="text-end fw-bold"><?= format_rupiah($it['subtotal']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="5" class="text-end fw-bold">Total Nilai Barang:</td>
                    <td class="text-end fw-bold"><?= format_rupiah($trx['total_harga']) ?></td>
                </tr>
                <tr>
                    <td colspan="5" class="text-end">Biaya Pengiriman & Packing:</td>
                    <td class="text-end text-success fw-bold">Rp 0 (Gratis)</td>
                </tr>
                <tr class="table-success">
                    <td colspan="5" class="text-end fs-6 fw-bold">TOTAL DIBAYAR:</td>
                    <td class="text-end fs-5 fw-bold text-success font-mono"><?= format_rupiah($trx['total_harga']) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- Catatan & Tanda Pengesahan SIA -->
    <div class="row align-items-end pt-3">
        <div class="col-7">
            <div class="p-3 bg-light rounded-3 small">
                <strong>Catatan Pembeli:</strong>
                <p class="mb-0 text-muted"><?= htmlspecialchars($trx['catatan'] ?: 'Tidak ada catatan khusus.') ?></p>
            </div>
            <div class="mt-3 small text-muted">
                <em>* Bukti transaksi ini sah dan dikeluarkan secara otomatis oleh Sistem Informasi Akuntansi CraftyKit.</em>
            </div>
        </div>
        <div class="col-5 text-center">
            <small class="text-muted d-block mb-4">Pengelola Toko CraftyKit,</small>
            <div class="fw-bold text-dark pt-3 border-top border-dark d-inline-block px-4">
                Bagian Keuangan & Penjualan
            </div>
        </div>
    </div>
</div>

</body>
</html>
