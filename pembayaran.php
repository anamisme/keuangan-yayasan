<?php
require_once 'config.php';
cek_login();

$msg = '';

// Hapus pembayaran
if (isset($_GET['hapus'])) {
    $stmt = $conn->prepare("DELETE FROM pembayaran WHERE id = ?");
    $stmt->execute([$_GET['hapus']]);
    $msg = alert('Pembayaran berhasil dihapus!');
}

// Simpan pembayaran baru
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan'])) {
    $id_siswa = $_POST['id_siswa'];
    $id_jenis = $_POST['id_jenis'];
    $jumlah = str_replace('.', '', $_POST['jumlah']);
    $tanggal = $_POST['tanggal'];
    $bulan = $_POST['bulan'];
    $keterangan = $_POST['keterangan'] ?? '';

    $stmt = $conn->prepare("INSERT INTO pembayaran (id_siswa, id_jenis, jumlah, tanggal, bulan, keterangan) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$id_siswa, $id_jenis, $jumlah, $tanggal, $bulan, $keterangan]);
    $msg = alert('Pembayaran berhasil dicatat!');
}

// Filter
$filter_unit = $_GET['unit'] ?? '';
$filter_kelas = $_GET['kelas'] ?? '';
$filter_jenis = $_GET['jenis'] ?? '';
$filter_bulan = $_GET['bulan'] ?? date('Y-m');
$filter_status = $_GET['status'] ?? '';

$where = "WHERE 1=1";
$params = [];

if ($filter_unit) {
    $where .= " AND u.id = ?";
    $params[] = $filter_unit;
}
if ($filter_kelas) {
    $where .= " AND s.id_kelas = ?";
    $params[] = $filter_kelas;
}
if ($filter_jenis) {
    $where .= " AND p.id_jenis = ?";
    $params[] = $filter_jenis;
}
if ($filter_bulan) {
    $where .= " AND p.bulan = ?";
    $params[] = $filter_bulan;
}

$pembayaran = $conn->prepare("
    SELECT p.*, s.nis, s.nama as nama_siswa, jp.nama as jenis, k.nama_kelas, u.nama as unit
    FROM pembayaran p
    JOIN siswa s ON s.id = p.id_siswa
    JOIN jenis_pembayaran jp ON jp.id = p.id_jenis
    LEFT JOIN kelas k ON k.id = s.id_kelas
    LEFT JOIN unit_sekolah u ON u.id = k.id_unit
    $where
    ORDER BY p.tanggal DESC
    LIMIT 500
");
$pembayaran->execute($params);
$data = $pembayaran->fetchAll();

// Data untuk form
$units = $conn->query("SELECT * FROM unit_sekolah WHERE aktif=1 ORDER BY nama")->fetchAll();
$jenis_list = $conn->query("SELECT * FROM jenis_pembayaran WHERE aktif=1 ORDER BY nama")->fetchAll();

// Total oleh filter
$total_filter = 0;
foreach ($data as $d) $total_filter += $d['jumlah'];

include 'header.php';
?>

<?= $msg ?>

<div class="card mb-3">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-search"></i> Filter Pembayaran</h5>
    </div>
    <div class="card-body">
        <form method="get" class="row g-2">
            <div class="col-md-3">
                <select name="unit" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua Unit</option>
                    <?php foreach ($units as $u): ?>
                    <option value="<?= $u['id'] ?>" <?= $filter_unit == $u['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($u['nama']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <select name="jenis" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua Jenis</option>
                    <?php foreach ($jenis_list as $j): ?>
                    <option value="<?= $j['id'] ?>" <?= $filter_jenis == $j['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($j['nama']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <input type="month" name="bulan" class="form-control" value="<?= $filter_bulan ?>" onchange="this.form.submit()">
            </div>
            <div class="col-md-3">
                <a href="pembayaran.php" class="btn btn-secondary">Reset</a>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalBayar">
                    <i class="bi bi-plus"></i> Catat Pembayaran
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between">
        <h5 class="mb-0">Riwayat Pembayaran</h5>
        <strong>Total: <?= rupiah($total_filter) ?></strong>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-sm mb-0">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>NIS</th>
                        <th>Siswa</th>
                        <th>Unit/Kelas</th>
                        <th>Jenis</th>
                        <th>Bulan</th>
                        <th>Jumlah</th>
                        <th>Keterangan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($data as $p): ?>
                    <tr>
                        <td><?= tgl_indo($p['tanggal']) ?></td>
                        <td><?= htmlspecialchars($p['nis']) ?></td>
                        <td><?= htmlspecialchars($p['nama_siswa']) ?></td>
                        <td><?= htmlspecialchars($p['unit'] ?? '-') ?>/<?= htmlspecialchars($p['nama_kelas'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($p['jenis']) ?></td>
                        <td><?= bulan_indo(substr($p['bulan'], 5, 2)) . ' ' . substr($p['bulan'], 0, 4) ?></td>
                        <td class="text-end"><?= rupiah($p['jumlah']) ?></td>
                        <td><?= htmlspecialchars($p['keterangan'] ?? '-') ?></td>
                        <td>
                            <a href="?hapus=<?= $p['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin hapus?')">
                                <i class="bi bi-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($data)): ?>
                    <tr><td colspan="9" class="text-muted text-center">Belum ada data pembayaran</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Catat Pembayaran -->
<div class="modal fade" id="modalBayar" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Catat Pembayaran</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label">Siswa <span class="text-danger">*</span></label>
                    <select name="id_siswa" class="form-select" required>
                        <option value="">-- Cari Siswa --</option>
                        <?php
                        $semua_siswa = $conn->query("
                            SELECT s.id, s.nis, s.nama, k.nama_kelas, u.nama as unit
                            FROM siswa s
                            LEFT JOIN kelas k ON k.id = s.id_kelas
                            LEFT JOIN unit_sekolah u ON u.id = k.id_unit
                            WHERE s.aktif = 1
                            ORDER BY u.nama, k.nama_kelas, s.nama
                        ")->fetchAll();
                        foreach ($semua_siswa as $s):
                        ?>
                        <option value="<?= $s['id'] ?>">[<?= $s['nis'] ?>] <?= htmlspecialchars($s['nama']) ?> - <?= htmlspecialchars($s['unit'] ?? '') ?> <?= htmlspecialchars($s['nama_kelas'] ?? '') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label">Jenis Pembayaran <span class="text-danger">*</span></label>
                    <select name="id_jenis" class="form-select" required>
                        <option value="">-- Pilih --</option>
                        <?php foreach ($jenis_list as $j): ?>
                        <option value="<?= $j['id'] ?>"><?= htmlspecialchars($j['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-2">
                        <label class="form-label">Jumlah <span class="text-danger">*</span></label>
                        <input type="text" name="jumlah" class="form-control" id="inputJumlah" required>
                    </div>
                    <div class="col-md-6 mb-2">
                        <label class="form-label">Tanggal Bayar <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label">Pembayaran Untuk Bulan <span class="text-danger">*</span></label>
                    <input type="month" name="bulan" class="form-control" value="<?= date('Y-m') ?>" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Keterangan</label>
                    <input type="text" name="keterangan" class="form-control" placeholder="Opsional">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" name="simpan" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('inputJumlah').addEventListener('keyup', function(e) {
    let v = this.value.replace(/[^0-9]/g, '');
    if (v) this.value = parseInt(v).toLocaleString('id-ID');
});
</script>

<?php include 'footer.php'; ?>
