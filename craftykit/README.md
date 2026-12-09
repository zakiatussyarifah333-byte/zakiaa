# CraftyKit - Platform E-Commerce Perlengkapan Kerajinan & Paket DIY (Do It Yourself)

> **Proyek Sistem Informasi Akuntansi (SIA) & E-Commerce Penjualan**
> Dikembangkan dengan PHP Native, MySQL, CSS3 Modern (Sage Green & Pastel Gradient), Bootstrap 5, dan JavaScript murni.

---

## 🎨 Identitas Visual & Desain
- **Tema Warna:** Hijau Sage (`#4A7043`, `#2F4D2A`), Pastel Mint (`#D1E7CD`, `#EEF6ED`), dan Gradasi Lembut ke Putih (`#FFFFFF`).
- **Aksen:** Coral lembut untuk badge keranjang belanja, Forest Green untuk tombol utama.
- **Kartu Produk:** Sudut membulat (`border-radius: 18px`), bayangan lembut (*diffuse shadow*), animasi hover mengangkat (*micro-interaction*).
- **Tipografi:** Google Fonts *Outfit* (Judul & Heading) dan *Plus Jakarta Sans* (Body text).

---

## 📁 Struktur Direktori Aplikasi

```text
craftykit/
├── index.php                      # Beranda (Hero, Kategori, Best Seller, New Arrivals, Testimoni, Keunggulan)
├── login.php                      # Autentikasi masuk pengguna & admin
├── register.php                   # Pendaftaran akun pelanggan baru
├── logout.php                     # Sesi keluar yang aman
├── config/
│   └── database.php               # Koneksi PDO MySQL, CSRF helper, Flash message, Format Rupiah
├── includes/
│   ├── header.php                 # Tag head, font Google, CDN Bootstrap 5 & Icons
│   ├── navbar.php                 # Navigasi responsif dengan badge keranjang & menu profil
│   ├── footer.php                 # Footer lengkap informasi toko & hak cipta
│   └── auth.php                   # Middleware pembatasan akses (Admin vs Pelanggan)
├── pelanggan/
│   ├── dashboard.php              # Dashboard ringkasan akun pelanggan
│   ├── katalog.php                # Katalog produk DIY (Pencarian, Filter Kategori, Filter Harga, Urutan)
│   ├── detail_produk.php          # Detail produk, rincian bahan/isi, tingkat kesulitan, selektor jumlah
│   ├── keranjang.php              # Manajemen keranjang belanja (Ubah qty, Hapus, Subtotal)
│   ├── checkout.php               # Konfirmasi alamat, metode bayar (BCA, Mandiri, QRIS, COD), transaksi ACID
│   ├── riwayat_transaksi.php      # Riwayat pesanan, status tracking, upload bukti transfer, pembatalan
│   ├── invoice.php                # Faktur / resi penjualan siap cetak (SIA)
│   └── profil.php                 # Pengaturan data pribadi & ubah kata sandi
├── admin/
│   ├── dashboard.php              # Dashboard SIA (Omzet, HPP, Laba Kotor, Stok Rendah, Grafik Chart.js)
│   ├── produk.php                 # CRUD Produk DIY, upload foto, harga modal HPP, tingkat kesulitan
│   ├── kategori.php               # CRUD Kategori produk & ikon kerajinan
│   ├── pelanggan.php              # Data pembeli terdaftar & akumulasi belanja
│   ├── transaksi.php              # Manajemen pesanan, ubah status, kembalikan stok jika dibatalkan
│   ├── pembayaran.php             # Verifikasi bukti transfer foto / QRIS (Setujui / Tolak)
│   ├── stok.php                   # Manajemen persediaan, opname fisik, peringatan stok menipis
│   ├── impor.php                  # Impor massal Excel (.xlsx, .xls, .csv) & Word (.docx) dengan pratinjau data
│   ├── ekspor.php                 # Ekspor data ke Excel (.xlsx), CSV (.csv), dan Word (.docx tabel)
│   ├── laporan.php                # Laporan penjualan Akuntansi (Harian, Mingguan, Bulanan, Rentang Tanggal)
│   ├── pengaturan.php             # Pengaturan profil Administrator & kata sandi
│   └── includes/
│       ├── admin_header.php       # Header panel admin
│       ├── admin_sidebar.php      # Sidebar panel admin bertema hijau sage
│       └── admin_footer.php       # Footer panel admin & script Chart.js
├── assets/
│   ├── css/
│   │   ├── style.css              # Desain antarmuka publik & token CSS CraftyKit
│   │   └── admin.css              # Desain modern panel admin
│   ├── js/
│   │   ├── script.js              # Interaksi frontend, toggle password, live subtotal
│   │   └── admin.js               # Interaksi sidebar responsif & konfirmasi hapus
│   └── images/
│       └── hero-banner.jpg        # Foto flatlay asli kerajinan DIY CraftyKit
├── uploads/
│   ├── produk/                    # Direktori penyimpanan foto produk DIY
│   └── pembayaran/                # Direktori penyimpanan foto bukti transfer pelanggan
├── templates/
│   ├── excel/
│   │   ├── template_produk.xlsx   # Template Excel impor produk siap pakai
│   │   └── template_produk.csv    # Template CSV impor produk
│   └── word/
│       └── template_produk.docx   # Template Word (.docx) dengan tabel terstruktur
└── database/
    └── craftykit_db.sql           # Skema MySQL lengkap, relasi FK, dan data uji coba (seeder)
```

---

## 🔑 Kredensial Akun Bawaan (Demo)

| Tipe Akun | Username | Password | Email | Peran (Role) |
|---|---|---|---|---|
| **Administrator** | `admin` | `admin123` | `admin@craftykit.com` | Mengelola semua fitur toko & laporan SIA |
| **Pelanggan 1** | `sarah` | `pelanggan123` | `sarah@gmail.com` | Membeli produk, checkout, unggah bukti bayar |
| **Pelanggan 2** | `budi` | `pelanggan123` | `budi.pratama@gmail.com` | Akun pelanggan alternatif |

*(Tersedia tombol auto-fill cepat di halaman `login.php` untuk mempermudah pengujian).*

---

## 🛠️ Panduan Instalasi & Menjalankan Aplikasi

### 1. Prasyarat Lingkungan
- **Server:** XAMPP atau Laragon (Apache + MySQL aktif).
- **PHP Version:** PHP 7.4, 8.0, 8.1, atau 8.2+.
- **Ekstensi PHP:** `pdo_mysql`, `gd`, `zip`, `xml`, `mbstring` (secara default sudah aktif di XAMPP).

### 2. Penempatan Folder di XAMPP
Salin atau letakkan folder `craftykit` ke dalam direktori dokumen web server:
- Untuk **XAMPP:** `C:\xampp\htdocs\craftykit\`
- Untuk **Laragon:** `C:\laragon\www\craftykit\`

### 3. Pembuatan & Impor Database MySQL
1. Buka browser dan buka **phpMyAdmin** (`http://localhost/phpmyadmin`).
2. Buat database baru bernama:
   ```sql
   craftykit_db
   ```
3. Klik tab **Import** (Impor).
4. Pilih file SQL:
   `craftykit/database/craftykit_db.sql`
5. Klik **Import** di bagian bawah. Seluruh 8 tabel relasional dan data sampel akan otomatis terbuat.

### 4. Konfigurasi Koneksi Database
Buka file `config/database.php` jika port atau password MySQL Anda berbeda:
```php
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_USER', 'root');
define('DB_PASS', ''); // Kosongkan untuk XAMPP default
define('DB_NAME', 'craftykit_db');
```
*Catatan: Fungsi `get_base_url()` mendeteksi otomatis URL aplikasi baik dibuka via `http://localhost/craftykit/` maupun `http://127.0.0.1:8000/`.*

### 5. Menjalankan Aplikasi
- Buka browser dan kunjungi:
  ```text
  http://localhost/craftykit/
  ```
- Atau jika menggunakan built-in PHP server via Terminal / VS Code:
  ```powershell
  php -S 127.0.0.1:8000 -t .
  ```
  Lalu buka `http://127.0.0.1:8000/` di browser.

---

## 📊 Integrasi Sistem Informasi Akuntansi (SIA)
Aplikasi ini dilengkapi logika pembukuan berbasis transaksi:
1. **Pencatatan HPP (Harga Pokok Penjualan):** Setiap item produk memiliki nilai `harga_modal`. Ketika pesanan dibuat, snapshot harga modal disimpan ke `detail_transaksi.harga_modal`.
2. **Kalkulasi Laba Kotor:**
   $$\text{Laba Kotor} = \text{Total Omzet (Penjualan)} - \text{Total HPP (Beban Pokok Penjualan)}$$
3. **Penilaian Nilai Persediaan:** Di halaman `admin/stok.php`, nilai buku persediaan dinilai berdasarkan modal perolehan barang (bukan harga jual).
4. **Konsistensi Stok Transaksional (ACID):** Pengurangan stok barang dilakukan di dalam transaksi MySQL (`$pdo->beginTransaction()`). Jika pesanan dibatalkan oleh admin atau pelanggan, stok barang dikembalikan secara otomatis.
5. **Cetak Invoice / Bukti Transaksi:** Tersedia format faktur siap cetak (`@media print`) untuk dokumentasi lampiran laporan keuangan SIA.

---

## 📥 Panduan Fitur Impor Excel & Word
Halaman `admin/impor.php`:
1. **Unduh Template:** Klik tombol unduh template (.xlsx, .csv, atau .docx).
2. **Unggah File:** Pilih file Excel atau dokumen Word yang berisi tabel produk.
3. **Pratinjau Data (Live Preview):** Sistem akan memeriksa kesalahan format data, tipe angka harga/stok, serta mendeteksi kode produk duplikat sebelum dimasukkan ke database.
4. **Konfirmasi Simpan:** Klik tombol "Konfirmasi & Simpan" untuk memasukkan data yang valid ke MySQL secara atomik.

---

## 📤 Panduan Fitur Ekspor Data
Halaman `admin/ekspor.php`:
1. Pilih modul yang ingin diekspor: **Data Produk**, **Data Pelanggan**, atau **Laporan Transaksi**.
2. Pilih format dokumen: **Excel (.xlsx)**, **CSV (.csv)**, atau **Word (.docx)**.
3. Gunakan filter rentang tanggal untuk laporan berkala.
