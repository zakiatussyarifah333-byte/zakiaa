<?php
/**
 * CraftyKit - Navbar Component
 */
require_once __DIR__ . '/../config/database.php';
$cartCount = get_cart_count();
$currentUser = current_user();
$currentScript = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar navbar-expand-lg navbar-crafty sticky-top">
    <div class="container">
        <!-- Brand Logo -->
        <a class="navbar-brand-crafty" href="<?= BASE_URL ?>index.php">
            <span class="brand-icon-box">
                <i class="bi bi-scissors"></i>
            </span>
            <span>Crafty<span style="color: var(--ck-sage-primary);">Kit</span></span>
        </a>

        <!-- Mobile Toggle Button -->
        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain">
            <i class="bi bi-list fs-2 text-dark"></i>
        </button>

        <!-- Navbar Links -->
        <div class="collapse navbar-collapse" id="navbarMain">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4">
                <li class="nav-item">
                    <a class="nav-link nav-link-crafty <?= ($currentScript == 'index.php') ? 'active' : '' ?>" href="<?= BASE_URL ?>index.php">
                        Beranda
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link nav-link-crafty <?= ($currentScript == 'katalog.php' || $currentScript == 'detail_produk.php') ? 'active' : '' ?>" href="<?= BASE_URL ?>pelanggan/katalog.php">
                        Katalog DIY
                    </a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link nav-link-crafty dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                        Kategori
                    </a>
                    <ul class="dropdown-menu border-0 shadow-sm rounded-4 p-2">
                        <li><a class="dropdown-item rounded-3 py-2" href="<?= BASE_URL ?>pelanggan/katalog.php?kategori=1"><i class="bi bi-gem me-2 text-success"></i>DIY Bracelet Kit</a></li>
                        <li><a class="dropdown-item rounded-3 py-2" href="<?= BASE_URL ?>pelanggan/katalog.php?kategori=2"><i class="bi bi-scissors me-2 text-success"></i>DIY Crochet Kit</a></li>
                        <li><a class="dropdown-item rounded-3 py-2" href="<?= BASE_URL ?>pelanggan/katalog.php?kategori=3"><i class="bi bi-flower1 me-2 text-success"></i>DIY Flower Arrangement</a></li>
                        <li><a class="dropdown-item rounded-3 py-2" href="<?= BASE_URL ?>pelanggan/katalog.php?kategori=4"><i class="bi bi-key me-2 text-success"></i>DIY Keychain Kit</a></li>
                        <li><a class="dropdown-item rounded-3 py-2" href="<?= BASE_URL ?>pelanggan/katalog.php?kategori=5"><i class="bi bi-palette me-2 text-success"></i>DIY Painting Kit</a></li>
                        <li><a class="dropdown-item rounded-3 py-2" href="<?= BASE_URL ?>pelanggan/katalog.php?kategori=6"><i class="bi bi-journal-bookmark me-2 text-success"></i>DIY Scrapbook Kit</a></li>
                        <li><a class="dropdown-item rounded-3 py-2" href="<?= BASE_URL ?>pelanggan/katalog.php?kategori=7"><i class="bi bi-fire me-2 text-success"></i>DIY Candle Making Kit</a></li>
                        <li><a class="dropdown-item rounded-3 py-2" href="<?= BASE_URL ?>pelanggan/katalog.php?kategori=8"><i class="bi bi-house-heart me-2 text-success"></i>DIY Home Decoration</a></li>
                    </ul>
                </li>
                <li class="nav-item">
                    <a class="nav-link nav-link-crafty" href="<?= BASE_URL ?>index.php#tentang-kami">
                        Tentang Kami
                    </a>
                </li>
            </ul>

            <!-- Right Nav (Search icon, Cart, User) -->
            <div class="d-flex align-items-center gap-3">
                <!-- Keranjang -->
                <a href="<?= BASE_URL ?>pelanggan/keranjang.php" class="btn btn-light position-relative rounded-pill px-3 py-2 border">
                    <i class="bi bi-bag-heart text-success fs-5"></i>
                    <?php if ($cartCount > 0): ?>
                        <span class="badge-cart"><?= $cartCount ?></span>
                    <?php endif; ?>
                </a>

                <?php if ($currentUser): ?>
                    <!-- Dropdown User Login -->
                    <div class="dropdown">
                        <button class="btn btn-outline-success dropdown-toggle rounded-pill px-3 py-2 d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle"></i>
                            <span class="d-none d-sm-inline fw-semibold"><?= htmlspecialchars($currentUser['nama_lengkap']) ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg rounded-4 p-2" style="min-width: 220px;">
                            <li class="px-3 py-2 border-bottom mb-1">
                                <small class="text-muted d-block">Masuk sebagai</small>
                                <span class="fw-bold text-dark"><?= htmlspecialchars($currentUser['email']) ?></span>
                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill mt-1">
                                    <?= ucfirst($currentUser['role']) ?>
                                </span>
                            </li>
                            <?php if ($currentUser['role'] === 'admin'): ?>
                                <li>
                                    <a class="dropdown-item rounded-3 py-2 text-success fw-bold" href="<?= BASE_URL ?>admin/dashboard.php">
                                        <i class="bi bi-speedometer2 me-2"></i>Panel Admin
                                    </a>
                                </li>
                            <?php else: ?>
                                <li>
                                    <a class="dropdown-item rounded-3 py-2" href="<?= BASE_URL ?>pelanggan/dashboard.php">
                                        <i class="bi bi-grid me-2"></i>Dashboard Saya
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item rounded-3 py-2" href="<?= BASE_URL ?>pelanggan/riwayat_transaksi.php">
                                        <i class="bi bi-receipt me-2"></i>Riwayat Pesanan
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item rounded-3 py-2" href="<?= BASE_URL ?>pelanggan/profil.php">
                                        <i class="bi bi-person-gear me-2"></i>Profil Saya
                                    </a>
                                </li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item rounded-3 py-2 text-danger" href="<?= BASE_URL ?>logout.php">
                                    <i class="bi bi-box-arrow-right me-2"></i>Keluar
                                </a>
                            </li>
                        </ul>
                    </div>
                <?php else: ?>
                    <!-- Tombol Guest -->
                    <a href="<?= BASE_URL ?>login.php" class="btn btn-crafty-outline btn-crafty-sm">
                        <i class="bi bi-box-arrow-in-right"></i> Masuk
                    </a>
                    <a href="<?= BASE_URL ?>register.php" class="btn btn-crafty-primary btn-crafty-sm">
                        Daftar
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<!-- Flash Message Alert Notification -->
<?php $flash = get_flash(); if ($flash): ?>
    <div class="container mt-3">
        <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> alert-dismissible fade show rounded-4 shadow-sm border" role="alert">
            <div class="d-flex align-items-center gap-2">
                <i class="bi <?= ($flash['type'] === 'success') ? 'bi-check-circle-fill' : (($flash['type'] === 'danger') ? 'bi-exclamation-octagon-fill' : 'bi-info-circle-fill') ?> fs-5"></i>
                <div><?= htmlspecialchars($flash['message']) ?></div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    </div>
<?php endif; ?>
