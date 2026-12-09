<?php
/**
 * CraftyKit - Konfigurasi Database & Helper Global
 * Dirancang untuk PHP Native, XAMPP / Laragon / Built-in Server
 */

// Aktifkan error reporting untuk pengembangan yang aman
error_reporting(E_ALL);
ini_set('display_errors', 0); // Di production/tampilan jangan bocorkan error mentah
ini_set('log_errors', 1);

// Mulai sesi jika belum dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Konfigurasi Database MySQL
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'craftykit_db');

try {
    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // Tampilkan pesan ramah jika database belum disiapkan
    die('<div style="font-family:Segoe UI, sans-serif; padding:40px; text-align:center; max-width:600px; margin:50px auto; background:#FFF4F4; border:1px solid #FFCDCD; border-radius:12px; color:#A80000;">
        <h2>Koneksi Database Gagal</h2>
        <p>Pastikan MySQL di XAMPP / Laragon sudah aktif dan database <strong>craftykit_db</strong> sudah dibuat.</p>
        <p style="font-size:12px; color:#666;">Error detail: ' . htmlspecialchars($e->getMessage()) . '</p>
    </div>');
}

// Deteksi otomatis BASE_URL agar fleksibel di localhost XAMPP, Laragon, maupun php -S
function get_base_url() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    
    // Dapatkan path relatif direktori root craftykit
    $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $appRoot = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    
    $relative = str_replace($docRoot, '', $appRoot);
    $relative = trim($relative, '/');
    
    if (!empty($relative)) {
        return $protocol . $host . '/' . $relative . '/';
    } else {
        return $protocol . $host . '/';
    }
}

if (!defined('BASE_URL')) {
    define('BASE_URL', get_base_url());
}

// Muat vendor composer jika tersedia (PhpSpreadsheet & PhpWord)
$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
}

// -------------------------------------------------------------
// HELPER FUNCTIONS
// -------------------------------------------------------------

/**
 * Format angka ke format mata uang Rupiah
 */
function format_rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

/**
 * Pembersih input teks dari XSS
 */
function clean($data) {
    if (is_array($data)) {
        return array_map('clean', $data);
    }
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect dengan URL yang aman
 */
function redirect($path) {
    $url = (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0) 
        ? $path 
        : BASE_URL . ltrim($path, '/');
    header("Location: " . $url);
    exit;
}

/**
 * Set flash message
 */
function set_flash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type, // 'success', 'danger', 'warning', 'info'
        'message' => $message
    ];
}

/**
 * Ambil dan hapus flash message
 */
function get_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Cek apakah ada flash message
 */
function has_flash() {
    return isset($_SESSION['flash']);
}

/**
 * Generate CSRF Token
 */
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verifikasi CSRF Token
 */
function verify_csrf() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (empty($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            set_flash('danger', 'Sesi tidak valid atau permintaan kedaluwarsa. Silakan coba lagi.');
            redirect($_SERVER['HTTP_REFERER'] ?? 'index.php');
            exit;
        }
    }
}

/**
 * Ambil data user yang sedang login
 */
function current_user() {
    global $pdo;
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $user = null;
    if ($user === null) {
        $stmt = $pdo->prepare("SELECT id, nama_lengkap, username, email, nomor_telepon, alamat, role, foto, created_at FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
    }
    return $user;
}

/**
 * Hitung jumlah item di keranjang belanja user
 */
function get_cart_count() {
    global $pdo;
    if (empty($_SESSION['user_id'])) {
        return 0;
    }
    $stmt = $pdo->prepare("SELECT SUM(dk.jumlah) as total 
                           FROM keranjang k 
                           JOIN detail_keranjang dk ON k.id = dk.keranjang_id 
                           WHERE k.user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $res = $stmt->fetch();
    return (int)($res['total'] ?? 0);
}

/**
 * Generate nomor transaksi unik otomatis (Format: CK-YYYYMMDD-XXXX)
 */
function generate_nomor_transaksi() {
    global $pdo;
    $date = date('Ymd');
    $prefix = "CK-{$date}-";
    $stmt = $pdo->prepare("SELECT nomor_transaksi FROM transaksi WHERE nomor_transaksi LIKE ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$prefix . '%']);
    $last = $stmt->fetchColumn();
    
    if ($last) {
        $num = (int)substr($last, -4);
        $next = str_pad($num + 1, 4, '0', STR_PAD_LEFT);
    } else {
        $next = '0001';
    }
    return $prefix . $next;
}
