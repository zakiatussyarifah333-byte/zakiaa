<?php
/**
 * CraftyKit - Fitur Impor Data Excel (.xlsx, .xls, .csv) & Word (.docx)
 * Dilengkapi Pratinjau Data, Validasi Format Kolom, Deteksi Duplikat & Transaksi MySQL
 */
$adminPageTitle = 'Impor Data (Excel & Word) - CraftyKit Admin';
require_once __DIR__ . '/includes/admin_header.php';

use PhpOffice\PhpSpreadsheet\IOFactory as ExcelFactory;
use PhpOffice\PhpWord\IOFactory as WordFactory;

$previewData = $_SESSION['import_preview'] ?? null;
$importSummary = $_SESSION['import_summary'] ?? null;

// Hapus notifikasi summary setelah dibaca
if ($importSummary) {
    unset($_SESSION['import_summary']);
}

// -------------------------------------------------------------
// 1. TAHAP 1: PROSES UNGGAH FILE & PARSING (MEMBUAT PRATINJAU)
// -------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['proses_unggah'])) {
    verify_csrf();

    $jenisData = $_POST['jenis_data'] ?? 'produk'; // 'produk', 'kategori'
    
    if (!isset($_FILES['file_impor']) || $_FILES['file_impor']['error'] !== UPLOAD_ERR_OK) {
        set_flash('danger', 'Silakan pilih file Excel (.xlsx, .xls, .csv) atau Word (.docx) yang valid.');
        redirect('admin/impor.php');
    }

    $file = $_FILES['file_impor'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $tmpPath = $file['tmp_name'];

    // Cek ekstensi file
    if ($ext === 'doc') {
        set_flash('danger', 'Format .doc lama tidak didukung secara langsung demi keamanan. Harap simpan atau konversikan dokumen Anda ke format .docx terlebih dahulu.');
        redirect('admin/impor.php');
    }

    $allowedExts = ['xlsx', 'xls', 'csv', 'docx'];
    if (!in_array($ext, $allowedExts)) {
        set_flash('danger', 'Format file tidak didukung. Harap unggah file .xlsx, .xls, .csv, atau .docx.');
        redirect('admin/impor.php');
    }

    $rawRows = [];

    try {
        // ==========================================
        // PARSING EXCEL & CSV
        // ==========================================
        if (in_array($ext, ['xlsx', 'xls', 'csv'])) {
            $spreadsheet = ExcelFactory::load($tmpPath);
            $sheet = $spreadsheet->getActiveSheet();
            $sheetData = $sheet->toArray(null, true, true, true);

            if (empty($sheetData) || count($sheetData) < 2) {
                throw new Exception('File Excel kosong atau tidak memiliki baris data.');
            }

            // Normalisasi Header (baris 1)
            $headerRow = array_shift($sheetData);
            $headerMap = [];
            foreach ($headerRow as $colKey => $colVal) {
                $cleanCol = strtolower(trim(str_replace([' ', '-', '_'], '', (string)$colVal)));
                $headerMap[$cleanCol] = $colKey;
            }

            foreach ($sheetData as $rowIdx => $row) {
                // Lewati baris kosong
                $allEmpty = true;
                foreach ($row as $cell) {
                    if (!empty(trim((string)$cell))) { $allEmpty = false; break; }
                }
                if ($allEmpty) continue;

                $rawRows[] = [
                    'baris'       => $rowIdx,
                    'kode_produk' => trim((string)($row[$headerMap['kodeproduk'] ?? 'A'] ?? '')),
                    'nama_produk' => trim((string)($row[$headerMap['namaproduk'] ?? 'B'] ?? '')),
                    'kategori'    => trim((string)($row[$headerMap['kategori'] ?? 'C'] ?? '')),
                    'harga'       => trim((string)($row[$headerMap['harga'] ?? 'D'] ?? '')),
                    'stok'        => trim((string)($row[$headerMap['stok'] ?? 'E'] ?? '')),
                    'satuan'      => trim((string)($row[$headerMap['satuan'] ?? 'F'] ?? 'paket')),
                    'deskripsi'   => trim((string)($row[$headerMap['deskripsi'] ?? 'G'] ?? ''))
                ];
            }
        } 
        // ==========================================
        // PARSING WORD (.DOCX) DENGAN TABEL TERSTRUKTUR
        // ==========================================
        elseif ($ext === 'docx') {
            // Kita baca tabel dari berkas docx (struktur zip / word/document.xml)
            $zip = new ZipArchive();
            if ($zip->open($tmpPath) === true) {
                $xmlContent = $zip->getFromName('word/document.xml');
                $zip->close();

                if (!$xmlContent) {
                    throw new Exception('Dokumen Word rusak atau tidak memiliki isi yang valid.');
                }

                $dom = new DOMDocument();
                $dom->loadXML($xmlContent, LIBXML_NOENT | LIBXML_XINCLUDE | LIBXML_NOERROR | LIBXML_NOWARNING);
                $tables = $dom->getElementsByTagName('tbl');

                if ($tables->length === 0) {
                    throw new Exception('Dokumen Word tidak memiliki tabel terstruktur. Harap gunakan template Word yang disediakan.');
                }

                // Ambil tabel pertama
                $table = $tables->item(0);
                $rows = $table->getElementsByTagName('tr');

                if ($rows->length < 2) {
                    throw new Exception('Tabel Word harus memiliki minimal 1 baris header dan 1 baris data.');
                }

                $headerCols = [];
                $firstRow = $rows->item(0);
                $thCells = $firstRow->getElementsByTagName('tc');
                foreach ($thCells as $cell) {
                    $headerCols[] = strtolower(trim(str_replace([' ', '-', '_'], '', $cell->textContent)));
                }

                for ($i = 1; $i < $rows->length; $i++) {
                    $tr = $rows->item($i);
                    $cells = $tr->getElementsByTagName('tc');
                    if ($cells->length === 0) continue;

                    $cellValues = [];
                    foreach ($cells as $c) {
                        $cellValues[] = trim($c->textContent);
                    }

                    $rawRows[] = [
                        'baris'       => $i + 1,
                        'kode_produk' => $cellValues[0] ?? '',
                        'nama_produk' => $cellValues[1] ?? '',
                        'kategori'    => $cellValues[2] ?? '',
                        'harga'       => $cellValues[3] ?? '0',
                        'stok'        => $cellValues[4] ?? '0',
                        'satuan'      => $cellValues[5] ?? 'paket',
                        'deskripsi'   => $cellValues[6] ?? ''
                    ];
                }
            } else {
                throw new Exception('Tidak dapat membuka arsip dokumen Word (.docx).');
            }
        }

        // ==========================================
        // VALIDASI BARIS DEMI BARIS SEBELUM PRATINJAU
        // ==========================================
        $validatedRows = [];
        $seenKodeInFile = [];

        // Ambil semua kode produk yang sudah ada di DB
        $existingCodes = $pdo->query("SELECT kode_produk FROM produk")->fetchAll(PDO::FETCH_COLUMN);

        foreach ($rawRows as $item) {
            $errors = [];
            $kode = $item['kode_produk'];
            $nama = $item['nama_produk'];
            $harga = str_replace(['.', ',', 'Rp', 'rp', ' '], '', $item['harga']);
            $stok = str_replace(['.', ',', ' '], '', $item['stok']);

            // Validasi data wajib
            if (empty($kode)) {
                $errors[] = 'Kode produk wajib diisi.';
            } elseif (in_array($kode, $existingCodes)) {
                $errors[] = "Kode '{$kode}' sudah ada di database (duplikat).";
            } elseif (in_array($kode, $seenKodeInFile)) {
                $errors[] = "Kode '{$kode}' duplikat di dalam file yang diunggah.";
            } else {
                $seenKodeInFile[] = $kode;
            }

            if (empty($nama)) {
                $errors[] = 'Nama produk wajib diisi.';
            }

            if (!is_numeric($harga) || (float)$harga < 0) {
                $errors[] = 'Format harga tidak valid (harus angka positif).';
            }

            if (!is_numeric($stok) || (int)$stok < 0) {
                $errors[] = 'Format stok tidak valid (harus angka positif).';
            }

            $validatedRows[] = [
                'baris'       => $item['baris'],
                'kode_produk' => $kode,
                'nama_produk' => $nama,
                'kategori'    => $item['kategori'],
                'harga'       => (float)$harga,
                'stok'        => (int)$stok,
                'satuan'      => empty($item['satuan']) ? 'paket' : $item['satuan'],
                'deskripsi'   => $item['deskripsi'],
                'is_valid'    => empty($errors),
                'errors'      => $errors
            ];
        }

        $_SESSION['import_preview'] = [
            'nama_file'   => $file['name'],
            'ekstensi'    => $ext,
            'jenis_data'  => $jenisData,
            'rows'        => $validatedRows,
            'total_valid' => count(array_filter($validatedRows, fn($r) => $r['is_valid'])),
            'total_error' => count(array_filter($validatedRows, fn($r) => !$r['is_valid']))
        ];

        set_flash('info', 'File berhasil dibaca. Silakan tinjau pratinjau data di bawah sebelum menyimpan ke database.');
        redirect('admin/impor.php');

    } catch (Exception $e) {
        set_flash('danger', 'Gagal memproses file: ' . $e->getMessage());
        redirect('admin/impor.php');
    }
}

// -------------------------------------------------------------
// 2. TAHAP 2: KONFIRMASI SIMPAN PRATINJAU KE DATABASE (TRANSACTION)
// -------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['konfirmasi_simpan'])) {
    verify_csrf();

    if (!$previewData || empty($previewData['rows'])) {
        set_flash('danger', 'Tidak ada data pratinjau untuk disimpan.');
        redirect('admin/impor.php');
    }

    $sukses = 0;
    $gagal = 0;

    // Cache kategori DB (buat kategori baru jika belum ada)
    $katDb = $pdo->query("SELECT id, LOWER(nama_kategori) as nama_kat FROM kategori")->fetchAll();
    $katMap = [];
    foreach ($katDb as $k) {
        $katMap[$k['nama_kat']] = $k['id'];
    }

    try {
        $pdo->beginTransaction();

        $stmtInsProd = $pdo->prepare("INSERT INTO produk (kode_produk, kategori_id, nama_produk, deskripsi, 
                                                          harga_jual, harga_modal, stok, satuan, status, created_at) 
                                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'aktif', NOW())");

        $stmtNewKat = $pdo->prepare("INSERT INTO kategori (nama_kategori, deskripsi) VALUES (?, ?)");

        foreach ($previewData['rows'] as $r) {
            if (!$r['is_valid']) {
                $gagal++;
                continue;
            }

            // Tentukan ID Kategori
            $katName = trim($r['kategori']);
            $katLower = strtolower($katName);
            $katId = 1; // Default fallback

            if (!empty($katName)) {
                if (isset($katMap[$katLower])) {
                    $katId = $katMap[$katLower];
                } else {
                    // Buat kategori baru secara otomatis
                    $stmtNewKat->execute([$katName, 'Kategori diimpor dari file ' . $previewData['nama_file']]);
                    $katId = $pdo->lastInsertId();
                    $katMap[$katLower] = $katId;
                }
            }

            // Estimasi harga modal jika tidak ada di file (asumsi 60% harga jual)
            $hargaModal = round($r['harga'] * 0.60);

            $stmtInsProd->execute([
                $r['kode_produk'],
                $katId,
                $r['nama_produk'],
                $r['deskripsi'],
                $r['harga'],
                $hargaModal,
                $r['stok'],
                $r['satuan']
            ]);

            $sukses++;
        }

        $pdo->commit();
        unset($_SESSION['import_preview']);

        $_SESSION['import_summary'] = [
            'sukses' => $sukses,
            'gagal'  => $gagal
        ];

        set_flash('success', "Proses impor selesai! {$sukses} produk berhasil disimpan ke database.");
    } catch (Exception $e) {
        $pdo->rollBack();
        set_flash('danger', 'Terjadi kesalahan database saat menyimpan: ' . $e->getMessage());
    }

    redirect('admin/impor.php');
}

// -------------------------------------------------------------
// 3. TAHAP 3: BATALKAN PRATINJAU
// -------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['batalkan_preview'])) {
    verify_csrf();
    unset($_SESSION['import_preview']);
    set_flash('info', 'Pratinjau impor telah dibatalkan.');
    redirect('admin/impor.php');
}
?>

<!-- Header Halaman -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">Impor Data Produk (Excel & Word)</h4>
        <p class="text-muted small mb-0">Unggah berkas spreadsheet atau tabel dokumen Word untuk memasukkan data secara massal ke dalam sistem.</p>
    </div>
</div>

<!-- ==============================================================
     UNDUH TEMPLATE RESMI & PANDUAN KOLOM
     ============================================================== -->
<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card border rounded-4 shadow-sm p-4 h-100 bg-white">
            <h6 class="fw-bold text-dark mb-2 d-flex align-items-center gap-2">
                <i class="bi bi-file-earmark-excel text-success fs-5"></i> Unduh Template Excel (.xlsx / .csv)
            </h6>
            <p class="text-muted small mb-3">Gunakan template resmi dengan nama kolom terstruktur untuk menghindari kesalahan format data.</p>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= BASE_URL ?>templates/excel/template_produk.xlsx" download class="btn btn-sm btn-outline-success rounded-pill px-3">
                    <i class="bi bi-download me-1"></i> Unduh Format .XLSX
                </a>
                <a href="<?= BASE_URL ?>templates/excel/template_produk.csv" download class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                    <i class="bi bi-download me-1"></i> Unduh Format .CSV
                </a>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card border rounded-4 shadow-sm p-4 h-100 bg-white">
            <h6 class="fw-bold text-dark mb-2 d-flex align-items-center gap-2">
                <i class="bi bi-file-earmark-word text-primary fs-5"></i> Unduh Template Word (.docx)
            </h6>
            <p class="text-muted small mb-3">Dokumen Word harus berisi tabel produk terstruktur sesuai kolom template CraftyKit.</p>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= BASE_URL ?>templates/word/template_produk.docx" download class="btn btn-sm btn-outline-primary rounded-pill px-3">
                    <i class="bi bi-download me-1"></i> Unduh Format .DOCX (Tabel)
                </a>
            </div>
        </div>
    </div>
</div>

<?php if (!$previewData): ?>
    <!-- ==============================================================
         FORMULIR UNGGAH BERKAS
         ============================================================== -->
    <div class="card-admin mb-4">
        <div class="card-admin-header">
            <h6 class="card-admin-title">
                <i class="bi bi-cloud-arrow-up text-success"></i> Formulir Unggah Berkas Impor
            </h6>
        </div>
        <div class="p-4">
            <form action="" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <input type="hidden" name="proses_unggah" value="1">

                <div class="row g-4">
                    <div class="col-md-4">
                        <label class="form-label small fw-bold text-dark">Pilih Jenis Data yang Diimpor</label>
                        <select name="jenis_data" class="form-select form-control-crafty">
                            <option value="produk">Data Produk DIY</option>
                        </select>
                        <small class="text-muted">Aplikasi akan memetakan kolom ke tabel MySQL terkait.</small>
                    </div>

                    <div class="col-md-8">
                        <label class="form-label small fw-bold text-dark">Pilih Berkas (.xlsx, .xls, .csv, atau .docx) *</label>
                        <input type="file" name="file_impor" class="form-control form-control-crafty" 
                               accept=".xlsx, .xls, .csv, .docx" required>
                        <small class="text-muted d-block mt-1">
                            Ukuran maksimal 5 MB. Pastikan baris pertama berisi nama kolom seperti pada template.
                        </small>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-top d-flex justify-content-end">
                    <button type="submit" class="btn btn-crafty-primary px-4 py-2">
                        <i class="bi bi-eye me-1"></i> Unggah & Buka Pratinjau
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php else: ?>
    <!-- ==============================================================
         PRATINJAU DATA SEBELUM DISIMPAN (LIVE PREVIEW & VALIDATION)
         ============================================================== -->
    <div class="card-admin mb-4 border-success">
        <div class="card-admin-header bg-success-subtle">
            <div>
                <h6 class="card-admin-title text-success">
                    <i class="bi bi-search me-1"></i> Pratinjau Berkas: <?= htmlspecialchars($previewData['nama_file']) ?>
                </h6>
                <small class="text-muted">
                    Total: <?= count($previewData['rows']) ?> baris &bull; 
                    <span class="text-success fw-bold"><?= $previewData['total_valid'] ?> Valid</span> &bull; 
                    <span class="text-danger fw-bold"><?= $previewData['total_error'] ?> Ada Kesalahan</span>
                </small>
            </div>
            <div class="d-flex gap-2">
                <form action="" method="POST" class="d-inline">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    <input type="hidden" name="batalkan_preview" value="1">
                    <button type="submit" class="btn btn-sm btn-light border rounded-pill px-3">
                        <i class="bi bi-x-circle me-1"></i> Batal / Unggah Ulang
                    </button>
                </form>

                <form action="" method="POST" class="d-inline">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    <input type="hidden" name="konfirmasi_simpan" value="1">
                    <button type="submit" class="btn btn-sm btn-crafty-primary rounded-pill px-4" <?= ($previewData['total_valid'] == 0) ? 'disabled' : '' ?> onclick="return confirm('Apakah Anda yakin ingin menyimpan <?= $previewData['total_valid'] ?> data valid ini ke database?');">
                        <i class="bi bi-check2-all me-1"></i> Konfirmasi & Simpan (<?= $previewData['total_valid'] ?> Data)
                    </button>
                </form>
            </div>
        </div>

        <div class="table-responsive" style="max-height: 480px; overflow-y: auto;">
            <table class="table table-crafty mb-0">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 60px;">Baris</th>
                        <th style="width: 100px;">Status</th>
                        <th>Kode</th>
                        <th>Nama Produk DIY</th>
                        <th>Kategori</th>
                        <th class="text-end">Harga</th>
                        <th class="text-center">Stok</th>
                        <th>Keterangan / Validasi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($previewData['rows'] as $r): ?>
                        <tr class="<?= $r['is_valid'] ? '' : 'table-danger' ?>">
                            <td class="text-center small text-muted font-monospace"><?= $r['baris'] ?></td>
                            <td class="text-center">
                                <?php if ($r['is_valid']): ?>
                                    <span class="badge bg-success rounded-pill px-2 py-1"><i class="bi bi-check-lg me-1"></i>OK</span>
                                <?php else: ?>
                                    <span class="badge bg-danger rounded-pill px-2 py-1"><i class="bi bi-x-lg me-1"></i>Error</span>
                                <?php endif; ?>
                            </td>
                            <td class="font-monospace small fw-bold"><?= htmlspecialchars($r['kode_produk']) ?></td>
                            <td class="fw-semibold text-dark"><?= htmlspecialchars($r['nama_produk']) ?></td>
                            <td><?= htmlspecialchars($r['kategori'] ?: 'Default') ?></td>
                            <td class="text-end fw-bold text-success"><?= format_rupiah($r['harga']) ?></td>
                            <td class="text-center"><?= $r['stok'] ?> <?= htmlspecialchars($r['satuan']) ?></td>
                            <td>
                                <?php if ($r['is_valid']): ?>
                                    <span class="text-success small"><i class="bi bi-check2-circle me-1"></i>Format data lengkap & siap diimpor</span>
                                <?php else: ?>
                                    <ul class="text-danger small mb-0 ps-3">
                                        <?php foreach ($r['errors'] as $err): ?>
                                            <li><?= htmlspecialchars($err) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- ==============================================================
     PETUNJUK FORMAT KOLOM (SOP IMPOR)
     ============================================================== -->
<div class="card-admin p-4">
    <h6 class="card-admin-title mb-3">
        <i class="bi bi-info-circle text-success"></i> Ketentuan & Format Kolom Data
    </h6>
    <div class="table-responsive">
        <table class="table table-bordered table-sm small">
            <thead class="bg-light">
                <tr>
                    <th>Nama Kolom</th>
                    <th>Tipe Data</th>
                    <th>Wajib?</th>
                    <th>Contoh Isi</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="font-monospace fw-bold">kode_produk</td>
                    <td>Teks</td>
                    <td><span class="badge bg-danger">Wajib</span></td>
                    <td>DIY001</td>
                    <td>Harus unik dan belum pernah digunakan di database.</td>
                </tr>
                <tr>
                    <td class="font-monospace fw-bold">nama_produk</td>
                    <td>Teks</td>
                    <td><span class="badge bg-danger">Wajib</span></td>
                    <td>Pastel Beads Bracelet Kit</td>
                    <td>Nama lengkap paket kerajinan tangan.</td>
                </tr>
                <tr>
                    <td class="font-monospace fw-bold">kategori</td>
                    <td>Teks</td>
                    <td>Opsional</td>
                    <td>DIY Bracelet Kit</td>
                    <td>Jika kategori belum ada, sistem akan otomatis membuatnya.</td>
                </tr>
                <tr>
                    <td class="font-monospace fw-bold">harga</td>
                    <td>Angka</td>
                    <td><span class="badge bg-danger">Wajib</span></td>
                    <td>35000</td>
                    <td>Harga jual dalam Rupiah tanpa simbol Rp/titik.</td>
                </tr>
                <tr>
                    <td class="font-monospace fw-bold">stok</td>
                    <td>Angka Bulat</td>
                    <td><span class="badge bg-danger">Wajib</span></td>
                    <td>25</td>
                    <td>Jumlah fisik paket DIY yang tersedia di gudang.</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
