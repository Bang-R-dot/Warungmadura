# Warung Madura POS

Aplikasi Point of Sale (POS) berbasis PHP native dan MariaDB untuk mengelola inventaris barang, transaksi kasir (keranjang & checkout), serta riwayat transaksi Warung Madura.

## Fitur Utama

- **Kasir (`public/index.php`)**: Pemilihan barang, manajemen keranjang berbasis session, pilihan metode pembayaran (`Cash`, dll.), proses checkout, dan cetak struk.
- **Inventaris (`public/inventaris.php`)**: Tambah barang baru, daftar barang aktif, update harga & restok (`PUT`), serta hapus/arsip barang (`DELETE`).
- **Riwayat Transaksi (`public/riwayat.php`)**: Rekap nomor nota, kasir, metode pembayaran, total bayar, dan rincian item transaksi.
- **Keamanan Dasar**: Proteksi CSRF token, validasi input, dan query terparameter menggunakan PDO.

## Struktur Folder

```text
tugas-pemweb/
├── assets/
│   └── style.css
├── config/
│   └── config.php
├── controllers/
│   ├── auth.php
│   ├── barang.php
│   └── transaksi.php
├── public/
│   ├── index.php
│   ├── inventaris.php
│   └── riwayat.php
└── README.md
```

## Skema Database (MariaDB)

Database utama: `warung_madura_pos`

- `barang`: `id`, `kode_barang` (unique), `nama_barang`, `harga`, `stok`, `created_at`
- `transaksi`: `id`, `no_nota`, `nama_kasir`, `metode_pembayaran`, `total_bayar`, `created_at`

## Menjalankan di Lokal (XAMPP / LAMPP Linux)

1. Clone repository:
   ```bash
   git clone [https://github.com/Zahid2203/tugas-pemweb.git](https://github.com/Zahid2203/tugas-pemweb.git)
   cd tugas-pemweb
   ```
2. Pastikan service Apache & MariaDB pada XAMPP/LAMPP aktif, lalu buat database `warung_madura_pos` beserta tabel `barang` dan `transaksi`.
3. Sesuaikan konfigurasi koneksi database di `config/config.php` (hindari meng-commit kredensial sensitif ke Git).
4. Salin project ke document root LAMPP:
   ```bash
   sudo cp -r . /opt/lampp/htdocs/warung_madura/
   ```
5. Akses di browser:
   - Kasir: `http://localhost/warung_madura/public/index.php`
   - Inventaris: `http://localhost/warung_madura/public/inventaris.php`
   - Riwayat: `http://localhost/warung_madura/public/riwayat.php`

## Catatan Pengembangan

- Setelah mengubah kode di folder kerja Git, sinkronkan ulang ke `/opt/lampp/htdocs/warung_madura/` sebelum pengujian.
- Cek sintaks PHP dengan `/opt/lampp/bin/php -l <file.php>`.
