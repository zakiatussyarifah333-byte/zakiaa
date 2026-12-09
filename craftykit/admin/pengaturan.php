<?php
/**
 * CraftyKit - Pengaturan Akun Admin
 */
$adminPageTitle = 'Pengaturan Akun - CraftyKit Admin';
require_once __DIR__ . '/includes/admin_header.php';

$error = '';
$adminId = $_SESSION['user_id'];
$adminUser = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = $_POST['action'] ?? '';

    if ($action === 'profil') {
        $nama   = trim($_POST['nama_lengkap'] ?? '');
        $email  = trim($_POST['email'] ?? '');
        $telepon= trim($_POST['nomor_telepon'] ?? '');

        if (empty($nama) || empty($email)) {
            $error = 'Nama dan Email wajib diisi.';
        } else {
            $stmt = $pdo->prepare("UPDATE users SET nama_lengkap = ?, email = ?, nomor_telepon = ? WHERE id = ?");
            $stmt->execute([$nama, $email, $telepon, $adminId]);
            $_SESSION['user_name'] = $nama;
            $_SESSION['user_email'] = $email;
            set_flash('success', 'Profil Administrator berhasil diperbarui.');
            redirect('admin/pengaturan.php');
        }
    } elseif ($action === 'password') {
        $passLama = $_POST['password_lama'] ?? '';
        $passBaru = $_POST['password_baru'] ?? '';
        $passKonf = $_POST['konfirmasi_baru'] ?? '';

        $stmtPass = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmtPass->execute([$adminId]);
        $currentPass = $stmtPass->fetchColumn();

        if (!password_verify($passLama, $currentPass)) {
            $error = 'Kata sandi saat ini salah.';
        } elseif (strlen($passBaru) < 6) {
            $error = 'Kata sandi baru minimal harus 6 karakter.';
        } elseif ($passBaru !== $passKonf) {
            $error = 'Konfirmasi kata sandi baru tidak sesuai.';
        } else {
            $newHash = password_hash($passBaru, PASSWORD_DEFAULT);
            $stmtUp = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmtUp->execute([$newHash, $adminId]);
            set_flash('success', 'Kata sandi Administrator berhasil diubah!');
            redirect('admin/pengaturan.php');
        }
    }
}
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">Pengaturan Akun Administrator</h4>
        <p class="text-muted small mb-0">Kelola identitas administrator dan keamanan kredensial login.</p>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger rounded-4 p-3 mb-4 d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-triangle-fill fs-4"></i>
        <div><?= htmlspecialchars($error) ?></div>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card-admin p-4 h-100">
            <h6 class="card-admin-title mb-4 pb-2 border-bottom">
                <i class="bi bi-person-gear text-success"></i> Informasi Administrator
            </h6>

            <form action="" method="POST">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <input type="hidden" name="action" value="profil">

                <div class="mb-3">
                    <label class="form-label small fw-bold text-dark">Username</label>
                    <input type="text" class="form-control form-control-crafty bg-light" value="<?= htmlspecialchars($adminUser['username']) ?>" readonly>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold text-dark">Nama Lengkap *</label>
                    <input type="text" name="nama_lengkap" class="form-control form-control-crafty" value="<?= htmlspecialchars($adminUser['nama_lengkap']) ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold text-dark">Email Toko *</label>
                    <input type="email" name="email" class="form-control form-control-crafty" value="<?= htmlspecialchars($adminUser['email']) ?>" required>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-bold text-dark">Nomor Telepon / WhatsApp</label>
                    <input type="tel" name="nomor_telepon" class="form-control form-control-crafty" value="<?= htmlspecialchars($adminUser['nomor_telepon'] ?? '') ?>">
                </div>

                <button type="submit" class="btn btn-crafty-primary px-4 py-2">
                    <i class="bi bi-save me-1"></i> Simpan Perubahan Profil
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card-admin p-4 h-100">
            <h6 class="card-admin-title mb-4 pb-2 border-bottom">
                <i class="bi bi-shield-lock text-success"></i> Ganti Kata Sandi
            </h6>

            <form action="" method="POST">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <input type="hidden" name="action" value="password">

                <div class="mb-3">
                    <label class="form-label small fw-bold text-dark">Kata Sandi Saat Ini *</label>
                    <div class="input-group input-group-password">
                        <input type="password" name="password_lama" class="form-control form-control-crafty pe-5" required>
                        <button type="button" class="btn-toggle-password" title="Lihat password"><i class="bi bi-eye"></i></button>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold text-dark">Kata Sandi Baru *</label>
                    <div class="input-group input-group-password">
                        <input type="password" name="password_baru" class="form-control form-control-crafty pe-5" placeholder="Minimal 6 karakter" required>
                        <button type="button" class="btn-toggle-password" title="Lihat password"><i class="bi bi-eye"></i></button>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-bold text-dark">Ulangi Kata Sandi Baru *</label>
                    <div class="input-group input-group-password">
                        <input type="password" name="konfirmasi_baru" class="form-control form-control-crafty pe-5" required>
                        <button type="button" class="btn-toggle-password" title="Lihat password"><i class="bi bi-eye"></i></button>
                    </div>
                </div>

                <button type="submit" class="btn btn-crafty-outline px-4 py-2">
                    <i class="bi bi-key me-1"></i> Perbarui Kata Sandi Admin
                </button>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
