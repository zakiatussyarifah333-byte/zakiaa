<?php
/**
 * CraftyKit - Ekspor Data ke Excel (.xlsx), CSV (.csv), dan Word (.docx)
 * Mendukung Ekspor Produk, Pelanggan, Transaksi, dan Laporan Penjualan Akuntansi
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory as WordFactory;

$action = $_GET['action'] ?? '';
$tipe   = $_GET['tipe'] ?? 'produk'; // 'produk', 'pelanggan', 'transaksi', 'laporan'
$format = $_GET['format'] ?? 'xlsx'; // 'xlsx', 'csv', 'docx'
$tglMulai = $_GET['tgl_mulai'] ?? date('Y-m-01');
$tglSelesai = $_GET['tgl_selesai'] ?? date('Y-m-d');

// JIKA USER MEMICU PROSES UNDUH FILE EKSPOR
if ($action === 'download') {
    $timestamp = date('Ymd_His');

    // ==========================================
    // 1. DATA PRODUK
    // ==========================================
    if ($tipe === 'produk') {
        $stmt = $pdo->query("SELECT p.kode_produk, p.nama_produk, k.nama_kategori, p.harga_jual, p.harga_modal, 
                                    p.stok, p.satuan, p.tingkat_kesulitan, p.estimasi_pengerjaan, p.status 
                             FROM produk p 
                             JOIN kategori k ON p.kategori_id = k.id 
                             ORDER BY p.id ASC");
        $data = $stmt->fetchAll();

        $headers = ['Kode Produk', 'Nama Produk', 'Kategori', 'Harga Jual', 'HPP Modal', 'Stok', 'Satuan', 'Tingkat Kesulitan', 'Estimasi Waktu', 'Status'];
        $filename = "craftykit_produk_{$timestamp}";

        if ($format === 'xlsx' || $format === 'csv') {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Data Produk');
            $sheet->fromArray([$headers], NULL, 'A1');

            $rowIdx = 2;
            foreach ($data as $d) {
                $sheet->fromArray([[
                    $d['kode_produk'], $d['nama_produk'], $d['nama_kategori'],
                    (float)$d['harga_jual'], (float)$d['harga_modal'], (int)$d['stok'],
                    $d['satuan'], $d['tingkat_kesulitan'], $d['estimasi_pengerjaan'], $d['status']
                ]], NULL, "A{$rowIdx}");
                $rowIdx++;
            }

            if ($format === 'xlsx') {
                $sheet->getStyle('A1:J1')->getFont()->setBold(true);
                $sheet->getStyle('A1:J1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('D1E7CD');
                foreach(range('A','J') as $col) $sheet->getColumnDimension($col)->setAutoSize(true);

                header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                header("Content-Disposition: attachment; filename=\"{$filename}.xlsx\"");
                $writer = new Xlsx($spreadsheet);
                $writer->save('php://output');
                exit;
            } else {
                header('Content-Type: text/csv');
                header("Content-Disposition: attachment; filename=\"{$filename}.csv\"");
                $writer = new Csv($spreadsheet);
                $writer->save('php://output');
                exit;
            }
        } elseif ($format === 'docx') {
            $phpWord = new PhpWord();
            $section = $phpWord->addSection(['orientation' => 'landscape']);
            $section->addTitle('Laporan Inventaris Data Produk DIY - CraftyKit', 1);
            $section->addText('Dicetak pada: ' . date('d F Y H:i:s'));

            $table = $section->addTable(['borderSize' => 6, 'borderColor' => '4A7043', 'cellMargin' => 60]);
            $table->addRow();
            foreach ($headers as $h) {
                $table->addCell(1400, ['bgColor' => 'D1E7CD'])->addText($h, ['bold' => true, 'size' => 9]);
            }

            foreach ($data as $d) {
                $table->addRow();
                $table->addCell(1200)->addText($d['kode_produk'], ['size' => 8]);
                $table->addCell(2200)->addText($d['nama_produk'], ['size' => 8]);
                $table->addCell(1600)->addText($d['nama_kategori'], ['size' => 8]);
                $table->addCell(1200)->addText('Rp ' . number_format($d['harga_jual'], 0, ',', '.'), ['size' => 8]);
                $table->addCell(1200)->addText('Rp ' . number_format($d['harga_modal'], 0, ',', '.'), ['size' => 8]);
                $table->addCell(800)->addText($d['stok'], ['size' => 8]);
                $table->addCell(800)->addText($d['satuan'], ['size' => 8]);
                $table->addCell(1000)->addText($d['tingkat_kesulitan'], ['size' => 8]);
                $table->addCell(1200)->addText($d['estimasi_pengerjaan'], ['size' => 8]);
                $table->addCell(800)->addText($d['status'], ['size' => 8]);
            }

            header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
            header("Content-Disposition: attachment; filename=\"{$filename}.docx\"");
            $writer = WordFactory::createWriter($phpWord, 'Word2007');
            $writer->save('php://output');
            exit;
        }
    }

    // ==========================================
    // 2. DATA PELANGGAN
    // ==========================================
    elseif ($tipe === 'pelanggan') {
        $stmt = $pdo->query("SELECT u.nama_lengkap, u.username, u.email, u.nomor_telepon, u.alamat, u.created_at,
                                    COUNT(t.id) as total_trx,
                                    COALESCE(SUM(t.total_harga), 0) as total_belanja
                             FROM users u
                             LEFT JOIN transaksi t ON u.id = t.user_id AND t.status_pesanan != 'Dibatalkan'
                             WHERE u.role = 'pelanggan'
                             GROUP BY u.id
                             ORDER BY u.id ASC");
        $data = $stmt->fetchAll();

        $headers = ['Nama Lengkap', 'Username', 'Email', 'No Telepon', 'Alamat Pengiriman', 'Total Pesanan', 'Total Belanja', 'Tanggal Bergabung'];
        $filename = "craftykit_pelanggan_{$timestamp}";

        if ($format === 'xlsx' || $format === 'csv') {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Data Pelanggan');
            $sheet->fromArray([$headers], NULL, 'A1');

            $rowIdx = 2;
            foreach ($data as $d) {
                $sheet->fromArray([[
                    $d['nama_lengkap'], $d['username'], $d['email'], $d['nomor_telepon'],
                    $d['alamat'], (int)$d['total_trx'], (float)$d['total_belanja'], $d['created_at']
                ]], NULL, "A{$rowIdx}");
                $rowIdx++;
            }

            if ($format === 'xlsx') {
                $sheet->getStyle('A1:H1')->getFont()->setBold(true);
                $sheet->getStyle('A1:H1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('D1E7CD');
                foreach(range('A','H') as $col) $sheet->getColumnDimension($col)->setAutoSize(true);

                header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                header("Content-Disposition: attachment; filename=\"{$filename}.xlsx\"");
                $writer = new Xlsx($spreadsheet);
                $writer->save('php://output');
                exit;
            } else {
                header('Content-Type: text/csv');
                header("Content-Disposition: attachment; filename=\"{$filename}.csv\"");
                $writer = new Csv($spreadsheet);
                $writer->save('php://output');
                exit;
            }
        } elseif ($format === 'docx') {
            $phpWord = new PhpWord();
            $section = $phpWord->addSection(['orientation' => 'landscape']);
            $section->addTitle('Data Pelanggan Terdaftar - CraftyKit', 1);

            $table = $section->addTable(['borderSize' => 6, 'borderColor' => '4A7043', 'cellMargin' => 60]);
            $table->addRow();
            foreach ($headers as $h) {
                $table->addCell(1600, ['bgColor' => 'D1E7CD'])->addText($h, ['bold' => true, 'size' => 9]);
            }

            foreach ($data as $d) {
                $table->addRow();
                $table->addCell(2000)->addText($d['nama_lengkap'], ['size' => 8]);
                $table->addCell(1400)->addText($d['username'], ['size' => 8]);
                $table->addCell(2000)->addText($d['email'], ['size' => 8]);
                $table->addCell(1400)->addText($d['nomor_telepon'], ['size' => 8]);
                $table->addCell(2600)->addText($d['alamat'], ['size' => 8]);
                $table->addCell(1000)->addText($d['total_trx'], ['size' => 8]);
                $table->addCell(1400)->addText('Rp ' . number_format($d['total_belanja'], 0, ',', '.'), ['size' => 8]);
                $table->addCell(1400)->addText(date('d/m/Y', strtotime($d['created_at'])), ['size' => 8]);
            }

            header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
            header("Content-Disposition: attachment; filename=\"{$filename}.docx\"");
            $writer = WordFactory::createWriter($phpWord, 'Word2007');
            $writer->save('php://output');
            exit;
        }
    }

    // ==========================================
    // 3. DATA TRANSAKSI & LAPORAN PENJUALAN
    // ==========================================
    elseif ($tipe === 'transaksi' || $tipe === 'laporan') {
        $stmt = $pdo->prepare("SELECT t.nomor_transaksi, t.tanggal_transaksi, u.nama_lengkap, u.email,
                                      t.total_harga, t.metode_pembayaran, t.status_pembayaran, t.status_pesanan,
                                      COALESCE(SUM(dt.jumlah * dt.harga_modal), 0) as hpp,
                                      (t.total_harga - COALESCE(SUM(dt.jumlah * dt.harga_modal), 0)) as laba_kotor
                               FROM transaksi t
                               JOIN users u ON t.user_id = u.id
                               LEFT JOIN detail_transaksi dt ON t.id = dt.transaksi_id
                               WHERE DATE(t.tanggal_transaksi) BETWEEN ? AND ?
                               GROUP BY t.id
                               ORDER BY t.id DESC");
        $stmt->execute([$tglMulai, $tglSelesai]);
        $data = $stmt->fetchAll();

        $headers = ['No. Transaksi', 'Tanggal', 'Nama Pelanggan', 'Metode Bayar', 'Status Pesanan', 'Omzet Penjualan', 'HPP Modal', 'Laba Kotor'];
        $filename = "craftykit_laporan_penjualan_{$tglMulai}_{$tglSelesai}";

        if ($format === 'xlsx' || $format === 'csv') {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Laporan Penjualan');
            $sheet->fromArray([$headers], NULL, 'A1');

            $rowIdx = 2;
            foreach ($data as $d) {
                $sheet->fromArray([[
                    $d['nomor_transaksi'], $d['tanggal_transaksi'], $d['nama_lengkap'],
                    $d['metode_pembayaran'], $d['status_pesanan'],
                    (float)$d['total_harga'], (float)$d['hpp'], (float)$d['laba_kotor']
                ]], NULL, "A{$rowIdx}");
                $rowIdx++;
            }

            if ($format === 'xlsx') {
                $sheet->getStyle('A1:H1')->getFont()->setBold(true);
                $sheet->getStyle('A1:H1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('D1E7CD');
                foreach(range('A','H') as $col) $sheet->getColumnDimension($col)->setAutoSize(true);

                header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                header("Content-Disposition: attachment; filename=\"{$filename}.xlsx\"");
                $writer = new Xlsx($spreadsheet);
                $writer->save('php://output');
                exit;
            } else {
                header('Content-Type: text/csv');
                header("Content-Disposition: attachment; filename=\"{$filename}.csv\"");
                $writer = new Csv($spreadsheet);
                $writer->save('php://output');
                exit;
            }
        } elseif ($format === 'docx') {
            $phpWord = new PhpWord();
            $section = $phpWord->addSection(['orientation' => 'landscape']);
            $section->addTitle("Laporan Penjualan & Laba Kotor ({$tglMulai} s/d {$tglSelesai})", 1);
            $section->addText('Sistem Informasi Akuntansi Penjualan CraftyKit');

            $table = $section->addTable(['borderSize' => 6, 'borderColor' => '4A7043', 'cellMargin' => 60]);
            $table->addRow();
            foreach ($headers as $h) {
                $table->addCell(1600, ['bgColor' => 'D1E7CD'])->addText($h, ['bold' => true, 'size' => 9]);
            }

            foreach ($data as $d) {
                $table->addRow();
                $table->addCell(1600)->addText($d['nomor_transaksi'], ['size' => 8]);
                $table->addCell(1400)->addText(date('d/m/Y', strtotime($d['tanggal_transaksi'])), ['size' => 8]);
                $table->addCell(2000)->addText($d['nama_lengkap'], ['size' => 8]);
                $table->addCell(1200)->addText($d['metode_pembayaran'], ['size' => 8]);
                $table->addCell(1400)->addText($d['status_pesanan'], ['size' => 8]);
                $table->addCell(1400)->addText('Rp ' . number_format($d['total_harga'], 0, ',', '.'), ['size' => 8]);
                $table->addCell(1400)->addText('Rp ' . number_format($d['hpp'], 0, ',', '.'), ['size' => 8]);
                $table->addCell(1400)->addText('Rp ' . number_format($d['laba_kotor'], 0, ',', '.'), ['size' => 8]);
            }

            header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
            header("Content-Disposition: attachment; filename=\"{$filename}.docx\"");
            $writer = WordFactory::createWriter($phpWord, 'Word2007');
            $writer->save('php://output');
            exit;
        }
    }
}

$adminPageTitle = 'Ekspor Data - CraftyKit Admin';
require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">Pusat Ekspor Data (Excel, CSV, Word)</h4>
        <p class="text-muted small mb-0">Unduh data master dan transaksi toko DIY dalam format spreadsheet dan dokumen tabel.</p>
    </div>
</div>

<div class="row g-4">
    <!-- 1. Ekspor Produk -->
    <div class="col-md-6">
        <div class="card-admin p-4 h-100">
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="rounded-3 bg-success-subtle p-3 text-success fs-3">
                    <i class="bi bi-box-seam"></i>
                </div>
                <div>
                    <h5 class="fw-bold text-dark mb-0">Ekspor Data Produk DIY</h5>
                    <small class="text-muted">Seluruh katalog, stok, harga jual, dan HPP modal</small>
                </div>
            </div>
            <p class="text-muted small mb-4">
                Mengekspor seluruh daftar produk aktif beserta kategori, deskripsi bahan, satuan, dan tingkat kesulitan kerajinan.
            </p>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= BASE_URL ?>admin/ekspor.php?action=download&tipe=produk&format=xlsx" class="btn btn-sm btn-outline-success rounded-pill px-3">
                    <i class="bi bi-file-earmark-excel me-1"></i> Excel (.xlsx)
                </a>
                <a href="<?= BASE_URL ?>admin/ekspor.php?action=download&tipe=produk&format=csv" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                    <i class="bi bi-file-earmark-spreadsheet me-1"></i> CSV (.csv)
                </a>
                <a href="<?= BASE_URL ?>admin/ekspor.php?action=download&tipe=produk&format=docx" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                    <i class="bi bi-file-earmark-word me-1"></i> Word (.docx)
                </a>
            </div>
        </div>
    </div>

    <!-- 2. Ekspor Pelanggan -->
    <div class="col-md-6">
        <div class="card-admin p-4 h-100">
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="rounded-3 bg-info-subtle p-3 text-info fs-3">
                    <i class="bi bi-people"></i>
                </div>
                <div>
                    <h5 class="fw-bold text-dark mb-0">Ekspor Data Pelanggan</h5>
                    <small class="text-muted">Profil pembeli, kontak telepon, dan total belanja</small>
                </div>
            </div>
            <p class="text-muted small mb-4">
                Mengekspor daftar pelanggan terdaftar, alamat pengiriman default, serta akumulasi nominal belanja masing-masing pembeli.
            </p>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= BASE_URL ?>admin/ekspor.php?action=download&tipe=pelanggan&format=xlsx" class="btn btn-sm btn-outline-success rounded-pill px-3">
                    <i class="bi bi-file-earmark-excel me-1"></i> Excel (.xlsx)
                </a>
                <a href="<?= BASE_URL ?>admin/ekspor.php?action=download&tipe=pelanggan&format=csv" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                    <i class="bi bi-file-earmark-spreadsheet me-1"></i> CSV (.csv)
                </a>
                <a href="<?= BASE_URL ?>admin/ekspor.php?action=download&tipe=pelanggan&format=docx" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                    <i class="bi bi-file-earmark-word me-1"></i> Word (.docx)
                </a>
            </div>
        </div>
    </div>

    <!-- 3. Ekspor Transaksi & Laporan Keuangan SIA dengan Filter Tanggal -->
    <div class="col-12">
        <div class="card-admin p-4">
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="rounded-3 bg-warning-subtle p-3 text-warning fs-3">
                    <i class="bi bi-journal-bookmark"></i>
                </div>
                <div>
                    <h5 class="fw-bold text-dark mb-0">Ekspor Laporan Transaksi & Keuangan SIA</h5>
                    <small class="text-muted">Dilengkapi perhitungan Omzet, Beban Pokok Penjualan (HPP), dan Laba Kotor</small>
                </div>
            </div>

            <form action="" method="GET" class="p-3 bg-light rounded-4 border mb-3">
                <input type="hidden" name="action" value="download">
                <input type="hidden" name="tipe" value="transaksi">

                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small fw-bold text-dark">Tanggal Mulai</label>
                        <input type="date" name="tgl_mulai" class="form-control form-control-crafty" value="<?= htmlspecialchars($tglMulai) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold text-dark">Tanggal Selesai</label>
                        <input type="date" name="tgl_selesai" class="form-control form-control-crafty" value="<?= htmlspecialchars($tglSelesai) ?>">
                    </div>
                    <div class="col-md-4 d-flex gap-2">
                        <button type="submit" name="format" value="xlsx" class="btn btn-success flex-grow-1 py-2">
                            <i class="bi bi-file-earmark-excel me-1"></i> Unduh Excel
                        </button>
                        <button type="submit" name="format" value="docx" class="btn btn-primary flex-grow-1 py-2">
                            <i class="bi bi-file-earmark-word me-1"></i> Unduh Word
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
