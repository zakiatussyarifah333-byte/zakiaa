<?php
/**
 * CraftyKit - Halaman Login
 */
require_once __DIR__ . '/config/database.php';

// Jika sudah login, redirect sesuai role
if (!empty($_SESSION['user_id'])) {
    if ($_SESSION['user_role'] === 'admin') {
        redirect('admin/dashboard.php');
    } else {
        redirect('index.php');
    }
}

$error = '';
$usernameOrEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $usernameOrEmail = trim($_POST['username_email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($usernameOrEmail) || empty($password)) {
        $error = 'Silakan isi username/email dan kata sandi Anda.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1");
        $stmt->execute([$usernameOrEmail, $usernameOrEmail]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Set Session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['nama_lengkap'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_email'] = $user['email'];

            set_flash('success', 'Selamat datang kembali, ' . htmlspecialchars($user['nama_lengkap']) . '!');

            if ($user['role'] === 'admin') {
                redirect('admin/dashboard.php');
            } else {
                // Buat keranjang jika belum ada
                $stmtCart = $pdo->prepare("INSERT IGNORE INTO keranjang (user_id) VALUES (?)");
                $stmtCart->execute([$user['id']]);

                redirect('index.php');
            }
        } else {
            $error = 'Username/email atau kata sandi yang Anda masukkan salah.';
        }
    }
}

$pageTitle = 'Masuk Akun - CraftyKit';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="auth-wrapper">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-5">
                <div class="auth-card">
                    <div class="text-center mb-4">
                        <div class="brand-icon-box mx-auto mb-3" style="width: 52px; height: 52px; font-size: 1.5rem;">
                            <i class="bi bi-person-lock"></i>
                        </div>
                        <h2 class="h3 fw-bold text-dark">Masuk ke CraftyKit</h2>
                        <p class="text-muted small">Kelola toko DIY Anda atau lanjutkan belanja perlengkapan kreatif.</p>
                    </div>

                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger rounded-3 py-2 px-3 small d-flex align-items-center gap-2 mb-3">
                            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                            <div><?= htmlspecialchars($error) ?></div>
                        </div>
                    <?php endif; ?>

                    <form action="" method="POST" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

                        <div class="mb-3">
                            <label for="username_email" class="form-label small fw-bold text-dark">Username atau Email</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0 text-muted rounded-start-3">
                                    <i class="bi bi-person"></i>
                                </span>
                                <input type="text" name="username_email" id="username_email" 
                                       class="form-control form-control-crafty border-start-0 rounded-end-3" 
                                       placeholder="contoh: admin atau email@anda.com" 
                                       value="<?= htmlspecialchars($usernameOrEmail) ?>" required autofocus>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="password" class="form-label small fw-bold text-dark mb-0">Kata Sandi</label>
                            </div>
                            <div class="input-group input-group-password">
                                <span class="input-group-text bg-white border-end-0 text-muted rounded-start-3">
                                    <i class="bi bi-shield-lock"></i>
                                </span>
                                <input type="password" name="password" id="password" 
                                       class="form-control form-control-crafty border-start-0 rounded-end-3 pe-5" 
                                       placeholder="Masukkan kata sandi" required>
                                <button type="button" class="btn-toggle-password" title="Tampilkan/Sembunyikan Password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-crafty-primary w-100 py-3 mb-3">
                            <i class="bi bi-box-arrow-in-right"></i> Masuk Sekarang
                        </button>
                    </form>

                    <!-- Demo Credentials Helper -->
                    <div class="p-3 bg-light rounded-3 border small mb-3">
                        <span class="fw-bold d-block text-success mb-1"><i class="bi bi-info-circle-fill me-1"></i> Akun Demo Siap Pakai:</span>
                        <div class="d-flex justify-content-between text-muted mt-1">
                            <span><strong>Admin:</strong> admin / admin123</span>
                            <button type="button" class="btn btn-xs btn-outline-success py-0 px-2" style="font-size: 0.72rem;" onclick="fillDemo('admin', 'admin123')">Gunakan</button>
                        </div>
                        <div class="d-flex justify-content-between text-muted mt-1">
                            <span><strong>Pelanggan:</strong> sarah / pelanggan123</span>
                            <button type="button" class="btn btn-xs btn-outline-success py-0 px-2" style="font-size: 0.72rem;" onclick="fillDemo('sarah', 'pelanggan123')">Gunakan</button>
                        </div>
                    </div>

                    <div class="text-center small text-muted">
                        Belum memiliki akun CraftyKit? 
                        <a href="<?= BASE_URL ?>register.php" class="text-success fw-bold text-decoration-none">Daftar Sekarang</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function fillDemo(user, pass) {
    document.getElementById('username_email').value = user;
    document.getElementById('password').value = pass;
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
