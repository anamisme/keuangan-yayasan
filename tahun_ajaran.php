<?php
require_once 'config.php';
cek_login();

$msg = '';

// Naikkan kelas (per kelas)
if (isset($_POST['naik_kelas']) && isset($_POST['id_kelas_asal']) && isset($_POST['id_kelas_tujuan'])) {
    $asal = $_POST['id_kelas_asal'];
    $tujuan = $_POST['id_kelas_tujuan'];

    $stmt = $conn->prepare("UPDATE siswa SET id_kelas = ? WHERE id_kelas = ? AND aktif = 1");
    $stmt->execute([$tujuan, $asal]);
    $jml = $stmt->rowCount();
    $msg = alert("Berhasil menaikkan $jml siswa!");
}

// Naikkan semua otomatis
if (isset($_POST['naik_semua'])) {
    $kelas_list = $conn->query("SELECT * FROM kelas ORDER BY id_unit, nama_kelas")->fetchAll();
    $naik = 0;
    $lulus = 0;

    foreach ($kelas_list as $k) {
        $next = cari_tingkat_berikutnya($k['nama_kelas']);
        if ($next === 'LULUS') {
            // Nonaktifkan siswa di kelas terakhir
            $stmt = $conn->prepare("UPDATE siswa SET aktif = 0 WHERE id_kelas = ?");
            $stmt->execute([$k['id']]);
            $lulus += $stmt->rowCount();
        } elseif ($next) {
            // Cari kelas tujuan
            $cari = $conn->prepare("SELECT id FROM kelas WHERE nama_kelas = ? AND id_unit = ?");
            $cari->execute([$next, $k['id_unit']]);
            $id_tujuan = $cari->fetchColumn();

            if ($id_tujuan) {
                $stmt = $conn->prepare("UPDATE siswa SET id_kelas = ? WHERE id_kelas = ? AND aktif = 1");
                $stmt->execute([$id_tujuan, $k['id']]);
                $naik += $stmt->rowCount();
            }
        }
    }

    $msg = alert("Selesai! $naik siswa naik kelas, $lulus siswa lulus (dinonaktifkan).");
}

if (isset($_GET['aktifkan_siswa'])) {
    $conn->exec("UPDATE siswa SET aktif = 1 WHERE aktif = 0");
    $msg = alert("Semua siswa diaktifkan kembali!");
}

$kelas = $conn->query("
    SELECT k.*, u.nama as unit,
        (SELECT COUNT(*) FROM siswa WHERE id_kelas = k.id AND aktif = 1) as jml_siswa
    FROM kelas k
    JOIN unit_sekolah u ON u.id = k.id_unit
    ORDER BY u.nama, k.nama_kelas
")->fetchAll();

$siswa_lulus = $conn->query("
    SELECT s.*, k.nama_kelas, u.nama as unit
    FROM siswa s
    LEFT JOIN kelas k ON k.id = s.id_kelas
    LEFT JOIN unit_sekolah u ON u.id = k.id_unit
    WHERE s.aktif = 0
    ORDER BY u.nama, k.nama_kelas, s.nama
")->fetchAll();

function cari_tingkat_berikutnya($nama_kelas) {
    $map = [
        'VII' => 'VIII', 'VIII' => 'IX', 'IX' => 'LULUS',
        'I' => 'II', 'II' => 'III', 'III' => 'IV',
        'IV' => 'V', 'V' => 'VI', 'VI' => 'LULUS',
        '1' => '2', '2' => '3', '3' => '4',
        '4' => '5', '5' => '6', '6' => 'LULUS',
        'A' => 'B', 'B' => 'LULUS',
    ];
    return $map[$nama_kelas] ?? null;
}

include 'header.php';
?>

<?= $msg ?>

<div class="row mb-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-arrow-up-circle"></i> Naik Kelas Manual</h5>
            </div>
            <div class="card-body">
                <form method="post" class="row g-2">
                    <div class="col-md-5">
                        <label class="form-label">Dari Kelas</label>
                        <select name="id_kelas_asal" class="form-select" required>
                            <option value="">-- Pilih --</option>
                            <?php foreach ($kelas as $k): ?>
                            <option value="<?= $k['id'] ?>">
                                <?= htmlspecialchars($k['unit']) ?> - <?= htmlspecialchars($k['nama_kelas']) ?> (<?= $k['jml_siswa'] ?> siswa)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">Ke Kelas</label>
                        <select name="id_kelas_tujuan" class="form-select" required>
                            <option value="">-- Pilih --</option>
                            <?php foreach ($kelas as $k): ?>
                            <option value="<?= $k['id'] ?>">
                                <?= htmlspecialchars($k['unit']) ?> - <?= htmlspecialchars($k['nama_kelas']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" name="naik_kelas" class="btn btn-primary w-100">Naikkan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-lightning"></i> Naik Kelas Otomatis</h5>
            </div>
            <div class="card-body">
                <p class="text-muted">
                    Semua siswa naik ke tingkat berikutnya otomatis berdasarkan nama kelas.
                    Contoh: VII → VIII, VIII → IX, IX → lulus (nonaktif).
                </p>
                <form method="post">
                    <button type="submit" name="naik_semua" class="btn btn-warning"
                        onclick="return confirm('Naikkan semua siswa? Kelas akhir akan dinonaktifkan.')">
                        <i class="bi bi-rocket"></i> Naikkan Semua Kelas
                    </button>
                    <a href="?aktifkan_siswa=1" class="btn btn-outline-success btn-sm"
                        onclick="return confirm('Aktifkan kembali semua siswa nonaktif?')">
                        <i class="bi bi-arrow-counterclockwise"></i> Aktifkan Semua
                    </a>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Daftar Kelas & Jumlah Siswa</h5>
            </div>
            <div class="card-body p-0">
                <table class="table table-bordered mb-0">
                    <thead>
                        <tr>
                            <th>Unit</th>
                            <th>Kelas</th>
                            <th>Jumlah Siswa</th>
                            <th>Tingkat Berikutnya</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($kelas as $k): ?>
                        <tr>
                            <td><?= htmlspecialchars($k['unit']) ?></td>
                            <td><?= htmlspecialchars($k['nama_kelas']) ?></td>
                            <td><?= $k['jml_siswa'] ?></td>
                            <td>
                                <?php $next = cari_tingkat_berikutnya($k['nama_kelas']); ?>
                                <?php if ($next === 'LULUS'): ?>
                                    <span class="badge bg-danger">Lulus</span>
                                <?php elseif ($next): ?>
                                    <span class="badge bg-info">→ <?= $next ?></span>
                                <?php else: ?>
                                    <span class="text-muted">? (manual)</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Siswa Nonaktif (Lulus)</h5>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php if (empty($siswa_lulus)): ?>
                        <div class="list-group-item text-muted">Belum ada siswa nonaktif</div>
                    <?php else: ?>
                        <?php foreach ($siswa_lulus as $s): ?>
                        <div class="list-group-item">
                            <?= htmlspecialchars($s['nama']) ?>
                            <small class="text-muted">(<?= $s['nis'] ?>)</small>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header">
                <h5 class="mb-0">Tahun Ajaran Baru</h5>
            </div>
            <div class="card-body">
                <p class="text-muted small mb-2">Setelah naik kelas, jangan lupa:</p>
                <ol class="small mb-0">
                    <li>Tambah siswa baru di menu <strong>Siswa</strong></li>
                    <li>Atau import Excel data siswa baru</li>
                    <li>Catat pembayaran mulai bulan baru</li>
                    <li>Cek <strong>Jenis Pembayaran</strong>, tambah jika ada</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
