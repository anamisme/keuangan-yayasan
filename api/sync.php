<?php
require_once '../config.php';
header('Content-Type: application/json');

// API Key sederhana (ganti terserah Anda)
$api_key = 'YAYASAN2026';

// Cek API Key
$headers = getallheaders();
$key = $headers['X-API-Key'] ?? $_GET['key'] ?? '';
if ($key !== $api_key) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'pesan' => 'API Key salah']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['aksi'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'pesan' => 'Format data salah']);
    exit;
}

$aksi = $input['aksi'];
$data = $input['data'] ?? [];

try {
    $conn->beginTransaction();

    if ($aksi === 'siswa') {
        // Data: [{nis, nama, unit, kelas}]
        $sukses = 0;
        foreach ($data as $d) {
            $nis = trim($d['nis'] ?? '');
            $nama = trim($d['nama'] ?? '');
            if (!$nis || !$nama) continue;

            // Cari unit
            $unit = trim($d['unit'] ?? '');
            $kelas = trim($d['kelas'] ?? '');

            $stmt = $conn->prepare("SELECT id FROM unit_sekolah WHERE nama LIKE ?");
            $stmt->execute(["%$unit%"]);
            $id_unit = $stmt->fetchColumn();

            $id_kelas = null;
            if ($id_unit && $kelas) {
                $stmt = $conn->prepare("SELECT id FROM kelas WHERE nama_kelas LIKE ? AND id_unit = ?");
                $stmt->execute(["%$kelas%", $id_unit]);
                $id_kelas = $stmt->fetchColumn();
            }

            $stmt = $conn->prepare("INSERT INTO siswa (nis, nama, id_kelas) VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE nama = VALUES(nama), id_kelas = VALUES(id_kelas)");
            $stmt->execute([$nis, $nama, $id_kelas]);
            $sukses++;
        }
        $conn->commit();
        echo json_encode(['status' => 'ok', 'pesan' => "$sukses siswa tersimpan"]);

    } elseif ($aksi === 'pembayaran') {
        // Data: [{nis, jenis_bayar, jumlah, tanggal, bulan, keterangan}]
        $sukses = 0;
        foreach ($data as $d) {
            $nis = trim($d['nis'] ?? '');
            $jenis = trim($d['jenis_bayar'] ?? '');
            $jumlah = (int) str_replace(['.', ','], '', $d['jumlah'] ?? 0);
            $tanggal = $d['tanggal'] ?? date('Y-m-d');
            $bulan = $d['bulan'] ?? date('Y-m');

            if (!$nis || !$jenis || $jumlah <= 0) continue;

            $stmt = $conn->prepare("SELECT id FROM siswa WHERE nis = ? AND aktif = 1");
            $stmt->execute([$nis]);
            $id_siswa = $stmt->fetchColumn();

            $stmt = $conn->prepare("SELECT id FROM jenis_pembayaran WHERE nama LIKE ? AND aktif = 1");
            $stmt->execute(["%$jenis%"]);
            $id_jenis = $stmt->fetchColumn();

            if ($id_siswa && $id_jenis) {
                $stmt = $conn->prepare("INSERT INTO pembayaran (id_siswa, id_jenis, jumlah, tanggal, bulan, keterangan) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$id_siswa, $id_jenis, $jumlah, $tanggal, $bulan, $d['keterangan'] ?? '']);
                $sukses++;
            }
        }
        $conn->commit();
        echo json_encode(['status' => 'ok', 'pesan' => "$sukses pembayaran tersimpan"]);

    } elseif ($aksi === 'cek') {
        echo json_encode(['status' => 'ok', 'pesan' => 'Koneksi API berhasil']);

    } else {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'pesan' => 'Aksi tidak dikenal']);
    }
} catch (Exception $e) {
    $conn->rollBack();
    http_response_code(500);
    echo json_encode(['status' => 'error', 'pesan' => $e->getMessage()]);
}
