# Warung Madura POS

Aplikasi web kasir (Point of Sale) dan manajemen inventaris untuk operasional Warung Madura. Dibangun dengan PHP Native (PDO), MySQL/MariaDB, serta HTML, CSS, dan JavaScript tanpa framework.

- **Repo:** https://github.com/Bang-R-dot/Warungmadura
- **Demo Live:** http://warungmadura-rafan.infinityfree.me/public/login.php

## Tim Pengembang

- **Rafan Izyan Maaz** (`Bang-R-dot`)
- **Zahid Ahnaful** (`Zahid2203`)
- **Farhan Septian** (`Ebes-parley's`)

## Fitur Utama

- **Autentikasi Pegawai (`public/login.php`):** Login berbasis session dan proteksi halaman internal; pengunjung yang belum login otomatis diarahkan ke halaman login.
- **Kasir / Transaksi (`public/index.php`):** Keranjang belanja berbasis session, pilihan metode bayar **Cash** atau **QRIS**, dan pengalihan otomatis ke halaman cetak struk (`public/struk.php`).
- **Inventaris & CRUD Barang (`public/inventaris.php`):** Tambah barang baru, edit/restok stok barang, dan pemisahan tab **Barang Aktif** / **Barang Nonaktif**.
- **Soft Delete & Restore:** Menghapus barang tidak menghapus baris di database (`is_active = 0`, `deleted_at = NOW()`), sehingga riwayat transaksi lama tetap aman. Barang nonaktif bisa diaktifkan kembali lewat tombol **Restore**.
- **Widget Kurs Publik (`config/widget_api.php`):** Mengambil kurs USD/IDR dari Frankfurter API memakai cURL dengan batas timeout pendek, dibungkus `try/catch`, dan memiliki fallback lokal jika API eksternal sedang lambat atau diblokir hosting.
- **Riwayat Transaksi (`public/riwayat.php`) & Pegawai (`public/pegawai.php`):** Pemantauan transaksi sebelumnya dan pengelolaan data akun pegawai.
- **Keamanan Dasar:** Kredensial database disimpan di `.env` (masuk `.gitignore`), query memakai PDO prepared statement, mutasi data memakai metode `POST` dengan token CSRF dan pola PRG (Post/Redirect/Get), serta output di-escape dengan `htmlspecialchars`.

## Struktur Proyek

```text
tugas-pemweb/
├── assets/
│   ├── app.js
│   ├── jaali-bg.jpg
│   ├── style.css
│   └── warung-madura-logo.png
├── config/
│   ├── config.php          # Koneksi PDO & pembacaan .env
│   └── widget_api.php      # Helper CSRF fallback & widget Frankfurter API
├── controllers/
│   ├── auth.php            # Proses login & logout
│   ├── barang.php          # CREATE, UPDATE, RESTOCK, DELETE (soft delete), RESTORE
│   ├── pegawai.php         # CRUD akun pegawai
│   └── transaksi.php       # Proses checkout & penyimpanan transaksi
├── public/
│   ├── index.php           # Halaman Kasir
│   ├── inventaris.php      # Halaman Inventaris (aktif/nonaktif, restore, widget API)
│   ├── login.php           # Halaman Login pegawai
│   ├── pegawai.php         # Halaman Data Pegawai
│   ├── riwayat.php         # Halaman Riwayat Transaksi
│   └── struk.php           # Halaman Cetak Struk
├── .env.example            # Contoh konfigurasi environment
├── .gitignore              # Mengecualikan .env dan file sensitif lain
├── database.sql            # Skema database MySQL/MariaDB
└── README.md
