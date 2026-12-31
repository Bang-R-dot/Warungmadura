# Warung Madura

Aplikasi web kasir dan manajemen inventaris berbasis PHP Native (PDO) dan MySQL/MariaDB untuk operasional Warung Madura.

## Fitur Utama

- **Kasir (`public/index.php`)**: Kelola keranjang berbasis session, pilihan metode bayar **Cash** atau **QRIS** (radio button), proses checkout atomik (`BEGIN` / `COMMIT` / `ROLLBACK`), serta pembukaan otomatis halaman struk setelah transaksi berhasil.
- **Shortcut Keyboard Kasir**: Tekan **Spasi** untuk menambah barang ke keranjang dan **Enter** untuk menyelesaikan pembayaran.
- **Inventaris (`public/inventaris.php`)**:
  - Tambah barang dengan validasi kode tepat 3 angka (`001`–`999`) dan penolakan kode duplikat.
  - **Update** data barang (kode 3 angka, nama, harga format Rupiah, dan stok langsung untuk naik/turun).
  - **Restock** penambahan stok terpisah (`+stok`).
  - Proteksi foreign key agar barang yang sudah tercatat di `detail_transaksi` tidak dihapus permanen.
- **Pegawai (`public/pegawai.php`)**: Login multi-akun serta tambah, ubah, dan hapus akun kasir/admin (kredensial awal contoh: `Sugeng` / `1234`).
- **Riwayat & Struk (`public/riwayat.php`, `public/struk.php`)**: Rekap nota transaksi, tampilan struk bersih tanpa auto-trigger `Ctrl+P`, tombol **Cetak Ulang**, dan tombol merah **Kembali ke Kasir** untuk memuat ulang halaman kasir.
- **UI & Keamanan Dasar**: Tema merah-hitam-putih dengan watermark logo, notifikasi sukses hijau berlogo centang (`✓`), proteksi CSRF token, dan query terparameter PDO.

## Struktur Folder

```text
tugas-pemweb/
├── assets/
│   ├── app.js
│   ├── style.css
│   └── warung-madura-logo.png
├── config/
│   ├── config.php
│   └── config.php.bak
├── controllers/
│   ├── auth.php
│   ├── barang.php
│   ├── pegawai.php
│   └── transaksi.php
├── public/
│   ├── index.php
│   ├── inventaris.php
│   ├── login.php
│   ├── pegawai.php
│   ├── riwayat.php
│   └── struk.php
├── .env.example
├── .gitignore
├── database.sql
└── README.md
