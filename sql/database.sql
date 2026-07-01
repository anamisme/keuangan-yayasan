CREATE DATABASE IF NOT EXISTS keuangan_yayasan;
USE keuangan_yayasan;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100),
    role ENUM('admin','superadmin') DEFAULT 'admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE unit_sekolah (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    alamat TEXT,
    aktif TINYINT(1) DEFAULT 1
);

CREATE TABLE kelas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_unit INT NOT NULL,
    nama_kelas VARCHAR(50) NOT NULL,
    FOREIGN KEY (id_unit) REFERENCES unit_sekolah(id) ON DELETE CASCADE
);

CREATE TABLE siswa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nis VARCHAR(20) UNIQUE NOT NULL,
    nama VARCHAR(100) NOT NULL,
    id_kelas INT,
    alamat TEXT,
    no_telp VARCHAR(20),
    aktif TINYINT(1) DEFAULT 1,
    FOREIGN KEY (id_kelas) REFERENCES kelas(id) ON DELETE SET NULL
);

CREATE TABLE jenis_pembayaran (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    aktif TINYINT(1) DEFAULT 1
);

CREATE TABLE tagihan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_siswa INT NOT NULL,
    id_jenis INT NOT NULL,
    bulan VARCHAR(7) NOT NULL,
    jumlah INT NOT NULL DEFAULT 0,
    FOREIGN KEY (id_siswa) REFERENCES siswa(id) ON DELETE CASCADE,
    FOREIGN KEY (id_jenis) REFERENCES jenis_pembayaran(id) ON DELETE CASCADE,
    UNIQUE KEY unique_tagihan (id_siswa, id_jenis, bulan)
);

CREATE TABLE pembayaran (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_siswa INT NOT NULL,
    id_jenis INT NOT NULL,
    id_tagihan INT,
    jumlah INT NOT NULL,
    tanggal DATE NOT NULL,
    bulan VARCHAR(7) NOT NULL,
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_siswa) REFERENCES siswa(id) ON DELETE CASCADE,
    FOREIGN KEY (id_jenis) REFERENCES jenis_pembayaran(id) ON DELETE CASCADE,
    FOREIGN KEY (id_tagihan) REFERENCES tagihan(id) ON DELETE SET NULL
);
