# 🏪 Sistem Informasi & Basis Data Relasional — Toko Harian Bg Yas

![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL%20%2F%20MariaDB-InnoDB-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=flat-square&logo=bootstrap&logoColor=white)

Aplikasi web administrasi berbasis **PHP Native (PDO)** dan **MySQL/MariaDB** yang dirancang sebagai implementasi proyek mata kuliah **Sistem Basis Data**. Proyek ini mengelola operasional penjualan, pembelian (kulakan), dan pemantauan stok sembako pada **Toko Harian Bg Yas** dengan menerapkan normalisasi hingga *Third Normal Form* (3NF), integritas referensial (*Foreign Key*), *Database Triggers*, serta kontrol akses berbasis peran (*Role-Based Access Control*).

---

## 📋 Daftar Isi
- [Fitur Utama](#-fitur-utama)
- [Arsitektur & Skema Database](#-arsitektur--skema-database)
- [Pembagian Hak Akses (Role)](#-pembagian-hak-akses-role)
- [Struktur Folder Proyek](#-struktur-folder-proyek)
- [Cara Instalasi di Lokal](#-cara-instalasi-di-lokal)
- [Akun Demo](#-akun-demo)
- [Tim Penyusun](#-tim-penyusun)

---

## ✨ Fitur Utama

1. **Autentikasi & Otorisasi Berbasis Role (`admin`, `kasir`, `gudang`)**
   - Pembatasan menu dan hak akses halaman sesuai peran pengguna.
   - Pencatatan petugas otomatis pada setiap transaksi penjualan, pembelian, dan penyesuaian stok berdasarkan sesi pengguna yang sedang login.
2. **Dashboard Ringkasan & Peringatan Stok Menipis**
   - Menampilkan statistik jumlah produk, pelanggan terdaftar, total omzet penjualan, dan total pembelian stok.
   - Deteksi otomatis produk yang mencapai batas minimum (`stok <= stok_min`).
3. **Manajemen Master Data (CRUD)**
   - Pengelolaan **Data Barang** (dilengkapi filter kategori & pencarian `LIKE`), **Kategori Barang**, **Pelanggan**, **Pemasok**, dan **Pengguna**.
4. **Transaksi Multi-Item & Database Trigger Otomatis**
   - Input nota **Penjualan** (mendukung pelanggan member maupun pembeli umum/`NULL`, serta metode bayar Tunai, QRIS, Transfer) dan faktur **Pembelian** menggunakan *Database Transaction* (`START TRANSACTION` & `COMMIT`).
   - Stok barang bertambah atau berkurang secara otomatis di level database melalui **5 Trigger MySQL**.
5. **Laporan Relasional Interaktif (`JOIN` & Agregasi)**
   - Menampilkan hasil query relasional (2 hingga 4 tabel) menggunakan `INNER JOIN`, `LEFT JOIN`, dan `GROUP BY` lengkap dengan fitur intip sintaks SQL dan cetak halaman.
6. **Live SQL Query Monitor**
   - Panel diagnostik *real-time* di bagian bawah setiap halaman yang menampilkan seluruh query SQL (`SELECT`, `INSERT`, `UPDATE`, `DELETE`, `TCL`) yang dieksekusi beserta waktu proses dan notifikasi *trigger* aktif.

---

## 🗄️ Arsitektur & Skema Database

Database **`db_toko_bg_yas`** menggunakan *storage engine* **InnoDB** dan terdiri dari **10 tabel relasional** (10 *Primary Key* dan 11 *Foreign Key*):

| Kelompok Tabel | Nama Tabel | Keterangan |
| :--- | :--- | :--- |
| **Master & Referensi** | `kategori_barang`, `barang`, `pemasok`, `pelanggan`, `pengguna` | Menyimpan entitas utama toko dan akun petugas |
| **Transaksi Utama** | `pembelian`, `penjualan` | Menyimpan header faktur kulakan dan nota penjualan |
| **Tabel Detail (M:N)** | `detail_pembelian`, `detail_penjualan` | Memecah relasi *many-to-many* dengan *Composite Primary Key* |
| **Audit Persediaan** | `penyesuaian_stok` | Mencatat selisih stok opname, barang rusak, atau kedaluwarsa |

### Otomatisasi Trigger Database
- `trg_dpembelian_ai` & `trg_dpembelian_ad` — Menambah/mengurangi stok otomatis saat detail pembelian dimasukkan atau dihapus.
- `trg_dpenjualan_ai` & `trg_dpenjualan_ad` — Mengurangi/mengembalikan stok otomatis saat detail penjualan dimasukkan atau dihapus.
- `trg_penyesuaian_ai` — Menyesuaikan stok barang secara otomatis berdasarkan nilai `jumlah_selisih` pada pencatatan stok opname.

---

## 🔐 Pembagian Hak Akses (Role)

| Modul / Halaman | Admin | Kasir | Gudang |
| :--- | :---: | :---: | :---: |
| **Dashboard** | ✅ | ✅ | ✅ |
| **Data Barang** | CRUD Penuh | Lihat & Cari | CRUD Penuh |
| **Kategori Barang** | CRUD Penuh | ❌ | CRUD Penuh |
| **Pelanggan** | CRUD Penuh | CRUD Penuh | ❌ |
| **Pemasok** | CRUD Penuh | ❌ | CRUD Penuh |
| **Pengguna** | CRUD + Password | ❌ | ❌ |
| **Transaksi Penjualan** | ✅ | ✅ | ❌ |
| **Transaksi Pembelian** | ✅ | ❌ | ✅ |
| **Penyesuaian Stok** | ✅ | ❌ | ✅ |
| **Laporan Relasional** | ✅ | ❌ | ❌ |

---

## 📁 Struktur Folder Proyek

```text
toko_bg_yas/
├── config/
│   └── koneksi.php       # Koneksi PDO, helper autentikasi role, & Live SQL Logger
├── layout/
│   ├── header.php        # Template navigasi sidebar dinamis sesuai role
│   └── footer.php        # Template penutup, Bootstrap JS, & panel Live SQL Monitor
├── db_toko_bg_yas.sql    # File dump struktur & data awal database
├── index.php             # Dashboard utama & peringatan stok menipis
├── login.php             # Halaman autentikasi pengguna
├── logout.php            # Proses penghapusan sesi login
├── barang.php            # CRUD & pencarian data barang
├── kategori.php          # CRUD kategori barang
├── pelanggan.php         # CRUD data pelanggan
├── pemasok.php           # CRUD data pemasok
├── pengguna.php          # CRUD pengguna & manajemen password (khusus Admin)
├── penjualan.php         # Transaksi penjualan multi-item
├── pembelian.php         # Transaksi pembelian (kulakan) multi-item
├── penyesuaian.php       # Pencatatan penyesuaian stok / stok opname
└── laporan.php           # Laporan query relasional (JOIN & GROUP BY)
```

---

## 🚀 Cara Instalasi di Lokal

1. **Clone atau unduh repositori ini** ke dalam direktori web server lokal Anda (misalnya `C:\xampp\htdocs\toko_bg_yas`).
2. **Jalankan Apache dan MySQL** melalui XAMPP / Laragon.
3. **Buat database baru** bernama `db_toko_bg_yas` di **phpMyAdmin**, lalu impor file `db_toko_bg_yas.sql`.
4. **Tambahkan kolom password** pada tabel `pengguna` dengan menjalankan perintah SQL berikut di tab **SQL** phpMyAdmin:
   ```sql
   ALTER TABLE `pengguna`
   ADD `password` VARCHAR(255) NOT NULL DEFAULT '123456' AFTER `username`;
   ```
5. **Sesuaikan konfigurasi database** (jika diperlukan) pada file `config/koneksi.php`:
   ```php
   $host = '127.0.0.1';
   $db   = 'db_toko_bg_yas';
   $user = 'root';
   $pass = '';
   ```
6. **Akses aplikasi** melalui browser di alamat:
   ```text
   http://localhost/toko_bg_yas/
   ```

---

## 🔑 Akun Demo

Seluruh akun bawaan menggunakan password default **`123456`** (sistem akan otomatis mengenkripsi password menggunakan `password_hash` saat login pertama kali):

| Role | Username | Nama Petugas |
| :--- | :--- | :--- |
| **Admin** | `raihan` | Raihan |
| **Kasir** | `gunawan`, `ilham`, `eben` | Gunawan, Ilham, Eben |
| **Gudang** | `aji`, `tio` | Aji, Tio |

---

## 👥 Tim Penyusun

Proyek ini disusun oleh **Kelompok 2** — Program Studi **Sistem Informasi**, Fakultas Ilmu Komputer, **Universitas Lancang Kuning** (2026):

- **Gunawan Gazali** (`2557201005`)
- **Raihan Andriyas Prama** (`2557201004`)
- **Muhammad Ilham Ihsyahri** (`2557201006`)
- **Aji Royahya** (`2557201018`)

**Dosen Pembimbing:** Loneli Costaner, M.Kom., MT