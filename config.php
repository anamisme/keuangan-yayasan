<?php
session_start();

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'keuangan_yayasan';

try {
    $conn = new PDO("mysql:host=$db_host;dbname=$db_name", $db_user, $db_pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

function is_login() {
    return isset($_SESSION['user_id']);
}

function cek_login() {
    if (!is_login()) {
        header('Location: login.php');
        exit;
    }
}

function rupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function bulan_indo($bulan) {
    $nama = [
        '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
        '04' => 'April', '05' => 'Mei', '06' => 'Juni',
        '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
        '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
    ];
    return $nama[$bulan] ?? $bulan;
}

function tgl_indo($tgl) {
    if (!$tgl || $tgl == '0000-00-00') return '-';
    $d = date('d', strtotime($tgl));
    $m = bulan_indo(date('m', strtotime($tgl)));
    $y = date('Y', strtotime($tgl));
    return $d . ' ' . $m . ' ' . $y;
}

function alert($pesan, $tipe = 'success') {
    return "<div class='alert alert-{$tipe} alert-dismissible fade show' role='alert'>
        {$pesan}
        <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
    </div>";
}
