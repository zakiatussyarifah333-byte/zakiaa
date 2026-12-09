<?php
/**
 * CraftyKit - Admin Sidebar Component
 */
$currentFile = basename($_SERVER['PHP_SELF']);
?>
<aside class="admin-sidebar">
    <a href="<?= BASE_URL ?>admin/dashboard.php" class="admin-brand">
        <i class="bi bi-scissors text-success-emphasis"></i>
        <span>CraftyKit</span>
        <span class="brand-badge ms-auto">ADMIN</span>
    </a>

    <div class="sidebar-nav-heading">Utama</div>
    <ul class="sidebar-menu">
        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>admin/dashboard.php" class="sidebar-link <?= ($currentFile === 'dashboard.php') ? 'active' : '' ?>">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>
        </li>
    </ul>

    <div class="sidebar-nav-heading">Manajemen Produk & Stok</div>
    <ul class="sidebar-menu">
        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>admin/produk.php" class="sidebar-link <?= ($currentFile === 'produk.php') ? 'active' : '' ?>">
                <i class="bi bi-box-seam"></i>
                <span>Data Produk</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>admin/kategori.php" class="sidebar-link <?= ($currentFile === 'kategori.php') ? 'active' : '' ?>">
                <i class="bi bi-tags"></i>
                <span>Kategori Produk</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>admin/stok.php" class="sidebar-link <?= ($currentFile === 'stok.php') ? 'active' : '' ?>">
                <i class="bi bi-boxes"></i>
                <span>Data Stok</span>
            </a>
        </li>
    </ul>

    <div class="sidebar-nav-heading">Penjualan & Pelanggan</div>
    <ul class="sidebar-menu">
        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>admin/transaksi.php" class="sidebar-link <?= ($currentFile === 'transaksi.php') ? 'active' : '' ?>">
                <i class="bi bi-receipt"></i>
                <span>Data Transaksi</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>admin/pembayaran.php" class="sidebar-link <?= ($currentFile === 'pembayaran.php') ? 'active' : '' ?>">
                <i class="bi bi-credit-card-2-back"></i>
                <span>Data Pembayaran</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>admin/pelanggan.php" class="sidebar-link <?= ($currentFile === 'pelanggan.php') ? 'active' : '' ?>">
                <i class="bi bi-people"></i>
                <span>Data Pelanggan</span>
            </a>
        </li>
    </ul>

    <div class="sidebar-nav-heading">Integrasi Data & Laporan</div>
    <ul class="sidebar-menu">
        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>admin/impor.php" class="sidebar-link <?= ($currentFile === 'impor.php') ? 'active' : '' ?>">
                <i class="bi bi-file-earmark-arrow-up"></i>
                <span>Impor Data (Excel/Word)</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>admin/ekspor.php" class="sidebar-link <?= ($currentFile === 'ekspor.php') ? 'active' : '' ?>">
                <i class="bi bi-file-earmark-arrow-down"></i>
                <span>Ekspor Data</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>admin/laporan.php" class="sidebar-link <?= ($currentFile === 'laporan.php') ? 'active' : '' ?>">
                <i class="bi bi-graph-up-arrow"></i>
                <span>Laporan Penjualan (SIA)</span>
            </a>
        </li>
    </ul>

    <div class="sidebar-nav-heading">Sistem</div>
    <ul class="sidebar-menu mb-4">
        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>admin/pengaturan.php" class="sidebar-link <?= ($currentFile === 'pengaturan.php') ? 'active' : '' ?>">
                <i class="bi bi-gear"></i>
                <span>Pengaturan Akun</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>logout.php" class="sidebar-link text-danger-emphasis">
                <i class="bi bi-box-arrow-right"></i>
                <span>Keluar (Logout)</span>
            </a>
        </li>
    </ul>
</aside>
