<?php
/**
 * CraftyKit - Profil Pelanggan & Ganti Kata Sandi
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
$userId = $_SESSION['user_id'];
$user = current_user();

$error = '';
$success = '';

// Handler Update Data Diri
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profil'])) {
    verify_csrf();

    $namaLengkap  = trim($_POST['nama_lengkap'] ?? '');
    $nomorTelepon = trim($_POST['nomor_telepon'] ?? '');
    $alamat       = trim($_POST['alamat'] ?? '');

    if (empty($namaLengkap)) {
        $error = 'Nama lengkap tidak boleh kosong.';
    } else {
        $stmt = $pdo->prepare("UPDATE users SET nama_lengkap = ?, nomor_telepon = ?, alamat = ? WHERE id = ?");
        $stmt->execute([$namaLengkap, $nomorTelepon, $alamat, $userId]);
        $_SESSION['user_name'] = $namaLengkap;
        set_flash('success', 'Data profil Anda berhasil diperbarui.');
        redirect('pelanggan/profil.php');
    }
}

// Handler Ganti Kata Sandi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ganti_password'])) {
    verify_csrf();

    $passLama = $_POST['password_lama'] ?? '';
    $passBaru = $_POST['password_baru'] ?? '';
    $passKonf = $_POST['konfirmasi_baru'] ?? '';

    // Ambil hash password lama
    $stmtCheck = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmtCheck->execute([$userId]);
    $currentHash = $stmtCheck->fetchColumn();

    if (!password_verify($passLama, $currentHash)) {
        $error = 'Kata sandi saat ini yang Anda masukkan salah.';
    } elseif (strlen($passBaru) < 6) {
        $error = 'Kata sandi baru minimal harus 6 karakter.';
    } elseif ($passBaru !== $passKonf) {
        $error = 'Konfirmasi kata sandi baru tidak cocok.';
    } else {
        $newHash = password_hash($passBaru, PASSWORD_DEFAULT);
        $stmtUp = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmtUp->execute([$newHash, $userId]);
        set_flash('success', 'Kata sandi Anda berhasil diubah!');
        redirect('pelanggan/profil.php');
    }
}

$pageTitle = 'Profil Saya - CraftyKit';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="py-4 bg-light border-bottom">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1 small">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php" class="text-success text-decoration-none">Beranda</a></li>
                <li class="breadcrumb-item active" aria-current="page">Profil Saya</li>
            </ol>
        </nav>
        <h1 class="h3 fw-bold text-dark mb-0">Pengaturan Akun & Profil</h1>
    </div>
</div>

<div class="container py-5">
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger rounded-4 p-3 mb-4 d-flex align-items-center gap-2">
            <i class="bi bi-exclamation-triangle-fill fs-4"></i>
            <div><?= htmlspecialchars($error) ?></div>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Form Update Data Diri -->
        <div class="col-lg-6">
            <div class="card border rounded-4 shadow-sm p-4 h-100">
                <h5 class="fw-bold text-dark mb-3 pb-2 border-bottom">
                    <i class="bi bi-person-lines-fill text-success me-2"></i>Informasi Pribadi
                </h5>

                <form action="" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    <input type="hidden" name="update_profil" value="1">

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Username</label>
                        <input type="text" class="form-control form-control-crafty bg-light" value="<?= htmlspecialchars($user['username']) ?>" readonly>
                        <small class="text-muted">Username tidak dapat diubah.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Alamat Email</label>
                        <input type="email" class="form-control form-control-crafty bg-light" value="<?= htmlspecialchars($user['email']) ?>" readonly>
                        <small class="text-muted">Email akun terdaftar.</small>
                    </div>

                    <div class="mb-3">
                        <label for="nama_lengkap" class="form-label small fw-bold text-dark">Nama Lengkap *</label>
                        <input type="text" name="nama_lengkap" id="nama_lengkap" class="form-control form-control-crafty" 
                               value="<?= htmlspecialchars($user['nama_lengkap']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="nomor_telepon" class="form-label small fw-bold text-dark">Nomor Telepon / WhatsApp</label>
                        <input type="tel" name="nomor_telepon" id="nomor_telepon" class="form-control form-control-crafty" 
                               value="<?= htmlspecialchars($user['nomor_telepon']) ?>" placeholder="08xxxxxxxxxx">
                    </div>

                    <div class="mb-4">
                        <label for="alamat" class="form-label small fw-bold text-dark">Alamat Pengiriman Default</label>
                        <textarea name="alamat" id="alamat" rows="3" class="form-control form-control-crafty" 
                                  placeholder="Nama jalan, nomor rumah, RT/RW, kota, kode pos"><?= htmlspecialchars($user['alamat']) ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-crafty-primary px-4 py-2">
                        <i class="bi bi-save me-1"></i> Simpan Perubahan Profil
                    </button>
                </form>
            </div>
        </div>

        <!-- Form Ganti Kata Sandi -->
        <div class="col-lg-6">
            <div class="card border rounded-4 shadow-sm p-4 h-100">
                <h5 class="fw-bold text-dark mb-3 pb-2 border-bottom">
                    <i class="bi bi-shield-lock-fill text-success me-2"></i>Keamanan Akun & Kata Sandi
                </h5>

                <form action="" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    <input type="hidden" name="ganti_password" value="1">

                    <div class="mb-3">
                        <label for="password_lama" class="form-label small fw-bold text-dark">Kata Sandi Saat Ini *</label>
                        <div class="input-group input-group-password">
                            <input type="password" name="password_lama" id="password_lama" class="form-control form-control-crafty pe-5" required>
                            <button type="button" class="btn-toggle-password" title="Lihat password"><i class="bi bi-eye"></i></button>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="password_baru" class="form-label small fw-bold text-dark">Kata Sandi Baru *</label>
                        <div class="input-group input-group-password">
                            <input type="password" name="password_baru" id="password_baru" class="form-control form-control-crafty pe-5" placeholder="Minimal 6 karakter" required>
                            <button type="button" class="btn-toggle-password" title="Lihat password"><i class="bi bi-eye"></i></button>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="konfirmasi_baru" class="form-label small fw-bold text-dark">Ulangi Kata Sandi Baru *</label>
                        <div class="input-group input-group-password">
                            <input type="password" name="konfirmasi_baru" id="konfirmasi_baru" class="form-control form-control-crafty pe-5" required>
                            <button type="button" class="btn-toggle-password" title="Lihat password"><i class="bi bi-eye"></i></button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-crafty-outline px-4 py-2">
                        <i class="bi bi-key me-1"></i> Perbarui Kata Sandi
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
