<?php
/**
 * CraftyKit - Footer Component
 */
if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../config/database.php';
}
?>
<footer class="footer-crafty">
    <div class="container">
        <div class="row g-4 mb-5">
            <!-- Brand Column -->
            <div class="col-lg-4 col-md-6">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <span class="brand-icon-box">
                        <i class="bi bi-scissors"></i>
                    </span>
                    <span class="font-heading fs-4 fw-bold text-dark">Crafty<span style="color: var(--ck-sage-primary);">Kit</span></span>
                </div>
                <p class="text-muted mb-4 pe-lg-4">
                    Platform perlengkapan kerajinan tangan dan paket DIY terbaik untuk mengasah kreativitasmu. Didesain ramah pemula dengan tutorial lengkap dan bahan berkualitas premium.
                </p>
                <div class="d-flex gap-2">
                    <a href="#" class="social-btn" title="Instagram"><i class="bi bi-instagram"></i></a>
                    <a href="#" class="social-btn" title="TikTok"><i class="bi bi-tiktok"></i></a>
                    <a href="#" class="social-btn" title="YouTube"><i class="bi bi-youtube"></i></a>
                    <a href="#" class="social-btn" title="WhatsApp"><i class="bi bi-whatsapp"></i></a>
                </div>
            </div>

            <!-- Kategori Populer -->
            <div class="col-lg-3 col-md-6">
                <h5 class="fw-bold mb-3 text-dark">Kategori Populer</h5>
                <ul class="list-unstyled">
                    <li><a href="<?= BASE_URL ?>pelanggan/katalog.php?kategori=1" class="footer-link">DIY Bracelet Kit</a></li>
                    <li><a href="<?= BASE_URL ?>pelanggan/katalog.php?kategori=2" class="footer-link">DIY Crochet Kit</a></li>
                    <li><a href="<?= BASE_URL ?>pelanggan/katalog.php?kategori=3" class="footer-link">DIY Flower Arrangement</a></li>
                    <li><a href="<?= BASE_URL ?>pelanggan/katalog.php?kategori=5" class="footer-link">DIY Painting Kit</a></li>
                    <li><a href="<?= BASE_URL ?>pelanggan/katalog.php?kategori=7" class="footer-link">DIY Candle Making Kit</a></li>
                </ul>
            </div>

            <!-- Tautan Navigasi -->
            <div class="col-lg-2 col-md-6">
                <h5 class="fw-bold mb-3 text-dark">Navigasi</h5>
                <ul class="list-unstyled">
                    <li><a href="<?= BASE_URL ?>index.php" class="footer-link">Beranda</a></li>
                    <li><a href="<?= BASE_URL ?>pelanggan/katalog.php" class="footer-link">Katalog Produk</a></li>
                    <li><a href="<?= BASE_URL ?>login.php" class="footer-link">Masuk Akun</a></li>
                    <li><a href="<?= BASE_URL ?>register.php" class="footer-link">Pendaftaran</a></li>
                    <li><a href="<?= BASE_URL ?>admin/dashboard.php" class="footer-link">Portal Admin</a></li>
                </ul>
            </div>

            <!-- Kontak & Info SIA -->
            <div class="col-lg-3 col-md-6">
                <h5 class="fw-bold mb-3 text-dark">Kontak & Lokasi</h5>
                <p class="text-muted small mb-2">
                    <i class="bi bi-geo-alt-fill text-success me-2"></i>Jl. Kreatif Mandiri No. 12, Jakarta Barat
                </p>
                <p class="text-muted small mb-2">
                    <i class="bi bi-telephone-fill text-success me-2"></i>+62 812-3456-7890
                </p>
                <p class="text-muted small mb-3">
                    <i class="bi bi-envelope-fill text-success me-2"></i>halo@craftykit.com
                </p>
                <div class="p-3 bg-white rounded-3 border border-success-subtle shadow-sm">
                    <small class="d-block text-success fw-bold"><i class="bi bi-mortarboard-fill me-1"></i> Proyek SIA</small>
                    <small class="text-muted">Sistem Informasi Akuntansi Penjualan, Persediaan, & Perhitungan Laba Bersih.</small>
                </div>
            </div>
        </div>

        <div class="pt-4 border-top border-success-subtle d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
            <p class="text-muted small mb-0">
                &copy; <?= date('Y') ?> <strong>CraftyKit</strong>. All Rights Reserved. Crafted with <i class="bi bi-heart-fill text-danger"></i> for DIY Lovers.
            </p>
            <div class="d-flex gap-3 text-muted small">
                <span>Keamanan Data</span> &bull; 
                <span>Syarat & Ketentuan</span> &bull; 
                <span>Kebijakan Privasi</span>
            </div>
        </div>
    </div>
</footer>

<!-- Bootstrap 5 Bundle JS with Popper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- Custom CraftyKit JS -->
<script src="<?= BASE_URL ?>assets/js/script.js"></script>
</body>
</html>
