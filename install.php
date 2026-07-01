<?php
require_once 'config.php';

// Buat database jika belum ada
try {
    $pdo = new PDO("mysql:host=$db_host", $db_user, $db_pass);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$db_name`");
} catch(PDOException $e) {
    die("Gagal membuat database: " . $e->getMessage());
}

// Jalankan SQL
$sql = file_get_contents('sql/database.sql');
$statements = explode(';', $sql);

foreach ($statements as $stmt) {
    $stmt = trim($stmt);
    if (!empty($stmt)) {
        try {
            $pdo->exec($stmt);
        } catch(PDOException $e) {
            // Skip error jika tabel sudah ada
            if ($e->getCode() != '42S01' && $e->getCode() != '42S21') {
                echo "Error: " . $e->getMessage() . "<br>";
            }
        }
    }
}

// Cek apakah admin sudah ada
$check = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
if ($check == 0) {
    $hash = password_hash('admin123', PASSWORD_DEFAULT);
    $pdo->exec("INSERT INTO users (username, password, nama_lengkap, role) VALUES ('admin', '$hash', 'Administrator', 'superadmin')");
    echo "User admin berhasil dibuat (username: admin, password: admin123)<br>";
}

echo "<h2>Instalasi selesai!</h2>";
echo "<p><a href='login.php'>Silakan login</a></p>";
