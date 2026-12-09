<?php
/**
 * CraftyKit - Admin Header Component
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';

require_admin();
$adminUser = current_user();
$adminPageTitle = $adminPageTitle ?? 'Dashboard Administrator - CraftyKit';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($adminPageTitle) ?></title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Admin CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/admin.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">

    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="admin-body">

<div class="admin-layout">
    <?php require_once __DIR__ . '/admin_sidebar.php'; ?>

    <main class="admin-main">
        <!-- Topbar Admin -->
        <header class="admin-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light d-lg-none border rounded-3 p-2" id="sidebarToggle" type="button">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h5 class="fw-bold mb-0 text-dark d-none d-sm-block">
                    <?= htmlspecialchars($adminPageTitle) ?>
                </h5>
            </div>

            <div class="d-flex align-items-center gap-3">
                <a href="<?= BASE_URL ?>index.php" target="_blank" class="btn btn-sm btn-outline-success rounded-pill px-3">
                    <i class="bi bi-shop me-1"></i> Lihat Toko Depan
                </a>

                <div class="dropdown">
                    <button class="btn btn-light border rounded-pill px-3 py-1 d-flex align-items-center gap-2" data-bs-toggle="dropdown">
                        <i class="bi bi-person-fill text-success fs-5"></i>
                        <span class="small fw-bold text-dark"><?= htmlspecialchars($adminUser['nama_lengkap']) ?></span>
                        <i class="bi bi-chevron-down small text-muted"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end border shadow-sm rounded-3 p-2">
                        <li><a class="dropdown-item rounded-2 py-2" href="<?= BASE_URL ?>admin/pengaturan.php"><i class="bi bi-gear me-2"></i>Pengaturan Akun</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item rounded-2 py-2 text-danger" href="<?= BASE_URL ?>logout.php"><i class="bi bi-box-arrow-right me-2"></i>Keluar</a></li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Flash Message Container for Admin -->
        <?php $flash = get_flash(); if ($flash): ?>
            <div class="px-4 pt-3">
                <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> alert-dismissible fade show rounded-4 border shadow-sm mb-0" role="alert">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi <?= ($flash['type'] === 'success') ? 'bi-check-circle-fill' : 'bi-info-circle-fill' ?> fs-5"></i>
                        <div><?= htmlspecialchars($flash['message']) ?></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
        <?php endif; ?>

        <div class="admin-content">
