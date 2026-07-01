<?php
require_once 'config.php';
cek_login();

$msg = '';

// Cek apakah PhpSpreadsheet tersedia
$phpspreadsheet = false;
if (file_exists('vendor/autoload.php')) {
    require 'vendor/autoload.php';
    $phpspreadsheet = true;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['file'])) {
    $file = $_FILES['file'];
    $tipe = $file['type'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $msg = alert('Gagal upload file!', 'danger');
    } else {
        // CSV
        if (pathinfo($file['name'], PATHINFO_EXTENSION) == 'csv') {
            $handle = fopen($file['tmp_name'], 'r');
            $header = fgetcsv($handle);
            $sukses = 0;
            $gagal = 0;

            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) < 3) continue;
                $nis = trim($row[0] ?? '');
                $nama = trim($row[1] ?? '');
                $id_kelas = trim($row[2] ?? '');

                if ($nis && $nama) {
                    try {
                        $stmt = $conn->prepare("INSERT IGNORE INTO siswa (nis, nama, id_kelas) VALUES (?, ?, ?)");
                        $stmt->execute([$nis, $nama, $id_kelas ?: null]);
                        if ($stmt->rowCount()) $sukses++;
                        else $gagal++;
                    } catch (Exception $e) {
                        $gagal++;
                    }
                }
            }
            fclose($handle);
            $msg = alert("Import selesai! $sukses berhasil, $gagal gagal (duplikat).");
        }
        // Excel
        elseif (in_array(pathinfo($file['name'], PATHINFO_EXTENSION), ['xlsx', 'xls'])) {
            if (!$phpspreadsheet) {
                $msg = alert('Library PhpSpreadsheet belum terinstall. Baca panduan install di bawah.', 'warning');
            } else {
                try {
                    $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($file['tmp_name']);
                    $spreadsheet = $reader->load($file['tmp_name']);
                    $worksheet = $spreadsheet->getActiveSheet();
                    $rows = $worksheet->toArray();

                    $sukses_siswa = 0;
                    $sukses_bayar = 0;

                    foreach ($rows as $i => $row) {
                        if ($i == 0) continue; // skip header
                        $nis = trim($row[0] ?? '');
                        $nama = trim($row[1] ?? '');
                        $unit = trim($row[2] ?? '');
                        $kelas = trim($row[3] ?? '');
                        $jenis = trim($row[4] ?? '');
                        $jumlah = trim($row[5] ?? '');
                        $bulan = trim($row[6] ?? '');
                        $tanggal = trim($row[7] ?? '');

                        if (!$nis || !$nama) continue;

                        // Cari unit
                        $u = $conn->prepare("SELECT id FROM unit_sekolah WHERE nama LIKE ?");
                        $u->execute(["%$unit%"]);
                        $id_unit = $u->fetchColumn();

                        // Cari kelas
                        $k = $conn->prepare("SELECT id FROM kelas WHERE nama_kelas LIKE ? AND id_unit = ?");
                        $k->execute(["%$kelas%", $id_unit]);
                        $id_kelas = $k->fetchColumn();

                        // Insert siswa
                        $stmt = $conn->prepare("INSERT IGNORE INTO siswa (nis, nama, id_kelas) VALUES (?, ?, ?)");
                        $stmt->execute([$nis, $nama, $id_kelas]);
                        if ($stmt->rowCount()) $sukses_siswa++;

                        // Cari jenis pembayaran
                        $jp = $conn->prepare("SELECT id FROM jenis_pembayaran WHERE nama LIKE ?");
                        $jp->execute(["%$jenis%"]);
                        $id_jenis = $jp->fetchColumn();

                        if ($id_jenis && $jumlah && $tanggal) {
                            // Dapatkan id_siswa
                            $ss = $conn->prepare("SELECT id FROM siswa WHERE nis = ?");
                            $ss->execute([$nis]);
                            $id_siswa = $ss->fetchColumn();

                            if ($id_siswa) {
                                $bln = $bulan ?: date('Y-m');
                                $tgl = $tanggal ?: date('Y-m-d');
                                $jml = (int) str_replace(['.', ','], '', $jumlah);

                                $stmt = $conn->prepare("INSERT INTO pembayaran (id_siswa, id_jenis, jumlah, tanggal, bulan) VALUES (?, ?, ?, ?, ?)");
                                $stmt->execute([$id_siswa, $id_jenis, $jml, $tgl, $bln]);
                                $sukses_bayar++;
                            }
                        }
                    }

                    $msg = alert("Import selesai! Siswa: $sukses_siswa baru, Pembayaran: $sukses_bayar dicatat.");
                } catch (Exception $e) {
                    $msg = alert('Error baca file: ' . $e->getMessage(), 'danger');
                }
            }
        } else {
            $msg = alert('Format file harus CSV atau Excel (.xlsx/.xls)!', 'danger');
        }
    }
}

include 'header.php';
?>

<?= $msg ?>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-upload"></i> Import Data</h5>
            </div>
            <div class="card-body">
                <form method="post" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Pilih File (CSV atau Excel)</label>
                        <input type="file" name="file" class="form-control" accept=".csv,.xlsx,.xls" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Import</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-info-circle"></i> Panduan Format File</h5>
            </div>
            <div class="card-body">
                <h6>Format CSV (untuk data siswa):</h6>
                <pre class="bg-light p-2 rounded"><code>nis,nama,id_kelas
2024001,Andi,1
2024002,Budi,2</code></pre>

                <h6>Format Excel (untuk siswa + pembayaran):</h6>
                <pre class="bg-light p-2 rounded"><code>NIS | Nama | Unit | Kelas | Jenis Bayar | Jumlah | Bulan | Tanggal
2024001 | Andi | MTS | VII | SPP | 300000 | 2026-07 | 2026-07-15</code></pre>

                <hr>
                <h6>Install PhpSpreadsheet (untuk Excel):</h6>
                <p class="mb-0">Jalankan di terminal:</p>
                <pre class="bg-light p-2 rounded"><code>composer require phpoffice/phpspreadsheet</code></pre>
                <p class="text-muted small mt-1">Atau upload folder <code>vendor</code> via FTP setelah menjalankan Composer.</p>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
