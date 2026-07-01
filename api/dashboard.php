<?php
require_once '../config.php';
header('Content-Type: application/json');

if (!is_login()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$tahun_ini = date('Y');

$total_siswa = $conn->query("SELECT COUNT(*) FROM siswa WHERE aktif=1")->fetchColumn();
$total_unit = $conn->query("SELECT COUNT(*) FROM unit_sekolah WHERE aktif=1")->fetchColumn();
$total_pembayaran = $conn->query("SELECT COALESCE(SUM(jumlah),0) FROM pembayaran WHERE YEAR(tanggal)='$tahun_ini'")->fetchColumn();

$tunggakan = $conn->query("
    SELECT COUNT(DISTINCT t.id_siswa) as total
    FROM tagihan t
    LEFT JOIN pembayaran p ON p.id_tagihan = t.id
    WHERE (SELECT COALESCE(SUM(jumlah),0) FROM pembayaran WHERE id_tagihan = t.id) < t.jumlah
")->fetchColumn();

$pembayaran_bulanan = $conn->query("
    SELECT DATE_FORMAT(tanggal, '%Y-%m') as bulan, SUM(jumlah) as total
    FROM pembayaran
    WHERE YEAR(tanggal) = '$tahun_ini'
    GROUP BY bulan
    ORDER BY bulan
")->fetchAll();

$pembayaran_terbaru = $conn->query("
    SELECT p.*, s.nama as nama_siswa, s.nis, jp.nama as jenis, u.nama as unit
    FROM pembayaran p
    JOIN siswa s ON s.id = p.id_siswa
    JOIN jenis_pembayaran jp ON jp.id = p.id_jenis
    LEFT JOIN kelas k ON k.id = s.id_kelas
    LEFT JOIN unit_sekolah u ON u.id = k.id_unit
    ORDER BY p.created_at DESC
    LIMIT 10
")->fetchAll();

echo json_encode([
    'total_siswa' => (int)$total_siswa,
    'total_unit' => (int)$total_unit,
    'total_pembayaran' => (int)$total_pembayaran,
    'tunggakan' => (int)$tunggakan,
    'bulanan' => $pembayaran_bulanan,
    'terbaru' => $pembayaran_terbaru,
    'tahun' => $tahun_ini,
]);
