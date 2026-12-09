<?php
/**
 * CraftyKit - Halaman Registrasi Pelanggan
 */
require_once __DIR__ . '/config/database.php';

if (!empty($_SESSION['user_id'])) {
    redirect('index.php');
}

$error = '';
$namaLengkap = '';
$username = '';
$email = '';
$nomorTelepon = '';
$alamat = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $namaLengkap   = trim($_POST['nama_lengkap'] ?? '');
    $username      = trim($_POST['username'] ?? '');
    $email         = trim($_POST['email'] ?? '');
    $nomorTelepon  = trim($_POST['nomor_telepon'] ?? '');
    $alamat        = trim($_POST['alamat'] ?? '');
    $password      = $_POST['password'] ?? '';
    $konfirmasi    = $_POST['konfirmasi_password'] ?? '';

    // Validasi
    if (empty($namaLengkap) || empty($username) || empty($email) || empty($password)) {
        $error = 'Mohon lengkapi semua kolom yang bertanda wajib (*).';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format alamat email tidak valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Kata sandi minimal harus 6 karakter.';
    } elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi kata sandi tidak cocok dengan kata sandi yang dimasukkan.';
    } else {
        // Cek duplikasi username atau email
        $stmtCheck = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
        $stmtCheck->execute([$username, $email]);
        if ($stmtCheck->fetch()) {
            $error = 'Username atau Email sudah terdaftar dalam sistem. Silakan gunakan yang lain.';
        } else {
            // Hash Password secara aman menggunakan algoritma BCRYPT modern
            $hash = password_hash($password, PASSWORD_DEFAULT);

            try {
                $pdo->beginTransaction();

                $stmtInsert = $pdo->prepare("INSERT INTO users (nama_lengkap, username, email, nomor_telepon, alamat, password, role) 
                                             VALUES (?, ?, ?, ?, ?, ?, 'pelanggan')");
                $stmtInsert->execute([$namaLengkap, $username, $email, $nomorTelepon, $alamat, $hash]);
                $newUserId = $pdo->lastInsertId();

                // Buat keranjang untuk user baru
                $stmtCart = $pdo->prepare("INSERT INTO keranjang (user_id) VALUES (?)");
                $stmtCart->execute([$newUserId]);

                $pdo->commit();

                // Auto Login
                $_SESSION['user_id'] = $newUserId;
                $_SESSION['user_name'] = $namaLengkap;
                $_SESSION['user_role'] = 'pelanggan';
                $_SESSION['user_email'] = $email;

                set_flash('success', 'Akun berhasil dibuat! Selamat datang di CraftyKit.');
                redirect('pelanggan/katalog.php');
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Terjadi kesalahan saat mendaftar: ' . $e->getMessage();
            }
        }
    }
}

$pageTitle = 'Pendaftaran Akun Pelanggan - CraftyKit';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="auth-wrapper py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-9 col-lg-7">
                <div class="auth-card">
                    <div class="text-center mb-4">
                        <div class="brand-icon-box mx-auto mb-3" style="width: 52px; height: 52px; font-size: 1.5rem;">
                            <i class="bi bi-person-plus"></i>
                        </div>
                        <h2 class="h3 fw-bold text-dark">Daftar Akun Baru</h2>
                        <p class="text-muted small">Bergabunglah dengan ribuan pecinta kerajinan tangan DIY di Indonesia.</p>
                    </div>

                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger rounded-3 py-2 px-3 small d-flex align-items-center gap-2 mb-4">
                            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                            <div><?= htmlspecialchars($error) ?></div>
                        </div>
                    <?php endif; ?>

                    <form action="" method="POST" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="nama_lengkap" class="form-label small fw-bold text-dark">Nama Lengkap *</label>
                                <input type="text" name="nama_lengkap" id="nama_lengkap" 
                                       class="form-control form-control-crafty" 
                                       placeholder="contoh: Sarah Amalia" 
                                       value="<?= htmlspecialchars($namaLengkap) ?>" required>
                            </div>

                            <div class="col-md-6">
                                <label for="username" class="form-label small fw-bold text-dark">Username *</label>
                                <input type="text" name="username" id="username" 
                                       class="form-control form-control-crafty" 
                                       placeholder="contoh: sarahamalia" 
                                       value="<?= htmlspecialchars($username) ?>" required>
                            </div>

                            <div class="col-md-6">
                                <label for="email" class="form-label small fw-bold text-dark">Email *</label>
                                <input type="email" name="email" id="email" 
                                       class="form-control form-control-crafty" 
                                       placeholder="email@anda.com" 
                                       value="<?= htmlspecialchars($email) ?>" required>
                            </div>

                            <div class="col-md-6">
                                <label for="nomor_telepon" class="form-label small fw-bold text-dark">Nomor Telepon / WhatsApp</label>
                                <input type="tel" name="nomor_telepon" id="nomor_telepon" 
                                       class="form-control form-control-crafty" 
                                       placeholder="08xxxxxxxxxx" 
                                       value="<?= htmlspecialchars($nomorTelepon) ?>">
                            </div>

                            <div class="col-12">
                                <label for="alamat" class="form-label small fw-bold text-dark">Alamat Pengiriman Lengkap</label>
                                <textarea name="alamat" id="alamat" rows="2" 
                                          class="form-control form-control-crafty" 
                                          placeholder="Jl. Nama Jalan No. XX, RT/RW, Kelurahan, Kecamatan, Kota/Kabupaten, Kode Pos"><?= htmlspecialchars($alamat) ?></textarea>
                            </div>

                            <div class="col-md-6">
                                <label for="password" class="form-label small fw-bold text-dark">Kata Sandi *</label>
                                <div class="input-group input-group-password">
                                    <input type="password" name="password" id="password" 
                                           class="form-control form-control-crafty pe-5" 
                                           placeholder="Minimal 6 karakter" required>
                                    <button type="button" class="btn-toggle-password" title="Lihat password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="konfirmasi_password" class="form-label small fw-bold text-dark">Konfirmasi Kata Sandi *</label>
                                <div class="input-group input-group-password">
                                    <input type="password" name="konfirmasi_password" id="konfirmasi_password" 
                                           class="form-control form-control-crafty pe-5" 
                                           placeholder="Ulangi kata sandi" required>
                                    <button type="button" class="btn-toggle-password" title="Lihat password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="form-check mt-3 mb-4">
                            <input class="form-check-input" type="checkbox" id="termsCheck" required checked>
                            <label class="form-check-label small text-muted" for="termsCheck">
                                Saya menyetujui Ketentuan Layanan & Kebijakan Privasi CraftyKit.
                            </label>
                        </div>

                        <button type="submit" class="btn btn-crafty-primary w-100 py-3 mb-3">
                            <i class="bi bi-check2-circle"></i> Selesaikan Pendaftaran
                        </button>
                    </form>

                    <div class="text-center small text-muted">
                        Sudah memiliki akun? 
                        <a href="<?= BASE_URL ?>login.php" class="text-success fw-bold text-decoration-none">Masuk di sini</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
