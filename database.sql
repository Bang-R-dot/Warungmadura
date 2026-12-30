CREATE DATABASE IF NOT EXISTS warung_madura_pos
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE warung_madura_pos;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  nama_lengkap VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin', 'kasir') NOT NULL DEFAULT 'kasir',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS barang (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(30) NOT NULL UNIQUE,
  nama VARCHAR(120) NOT NULL,
  harga INT NOT NULL CHECK (harga >= 0),
  stok INT NOT NULL DEFAULT 0 CHECK (stok >= 0),
  deleted_at DATETIME NULL DEFAULT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS transaksi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  no_nota VARCHAR(40) NOT NULL UNIQUE,
  kasir VARCHAR(100) NOT NULL,
  metode_bayar ENUM('Cash', 'QRIS') NOT NULL DEFAULT 'Cash',
  total INT NOT NULL CHECK (total >= 0),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS detail_transaksi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  transaksi_id INT NOT NULL,
  barang_id INT NOT NULL,
  qty INT NOT NULL CHECK (qty > 0),
  harga_satuan INT NOT NULL CHECK (harga_satuan >= 0),
  subtotal INT NOT NULL CHECK (subtotal >= 0),
  CONSTRAINT fk_detail_transaksi FOREIGN KEY (transaksi_id) REFERENCES transaksi(id) ON DELETE RESTRICT,
  CONSTRAINT fk_detail_barang FOREIGN KEY (barang_id) REFERENCES barang(id) ON DELETE RESTRICT
);

DELIMITER $$
DROP TRIGGER IF EXISTS trg_after_insert_detail_transaksi $$
CREATE TRIGGER trg_after_insert_detail_transaksi
AFTER INSERT ON detail_transaksi
FOR EACH ROW
BEGIN
  UPDATE barang
  SET stok = stok - NEW.qty
  WHERE id = NEW.barang_id;
END $$
DELIMITER ;

-- Seed user (ganti hash dengan hasil password_hash() di PHP saat setup)
INSERT IGNORE INTO users (username, nama_lengkap, password_hash, role) VALUES
('kasir1', 'Kasir Warung', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'kasir');
