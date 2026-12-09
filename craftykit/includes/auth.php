<?php
/**
 * CraftyKit - Middleware & Access Control Guard
 */

require_once __DIR__ . '/../config/database.php';

function is_logged_in() {
    return !empty($_SESSION['user_id']);
}

function is_admin() {
    return is_logged_in() && !empty($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function is_pelanggan() {
    return is_logged_in() && !empty($_SESSION['user_role']) && $_SESSION['user_role'] === 'pelanggan';
}

function require_login() {
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan masuk ke akun Anda terlebih dahulu.');
        redirect('login.php');
    }
}

function require_admin() {
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan masuk sebagai Administrator terlebih dahulu.');
        redirect('login.php');
    }
    if (!is_admin()) {
        set_flash('danger', 'Akses ditolak! Anda tidak memiliki izin untuk membuka halaman Administrator.');
        redirect('index.php');
    }
}

function require_pelanggan() {
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan masuk untuk melanjutkan transaksi.');
        redirect('login.php');
    }
    // Jika admin mengakses, biarkan dengan pengawasan atau redirect jika diinginkan
}
