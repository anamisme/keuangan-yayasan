<?php
require_once 'config.php';
cek_login();

$msg = '';

if (isset($_GET['hapus'])) {
    $stmt = $conn->prepare("DELETE FROM siswa WHERE id = ?");
    $stmt->execute([$_GET['hapus']]);
    $msg = alert('Siswa berhasil dihapus!');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'] ?? '';
    $nis = $_POST['nis'];
    $nama = $_POST['nama'];
    $id_kelas = $_POST['id_kelas'];
    $alamat = $_POST['alamat'];
    $no_telp = $_POST['no_telp'];

    if ($id) {
        $stmt = $conn->prepare("UPDATE siswa SET nis=?, nama=?, id_kelas=?, alamat=?, no_telp=? WHERE id=?");
        $stmt->execute([$nis, $nama, $id_kelas, $alamat, $no_telp, $id]);
        $msg = alert('Data siswa berhasil diupdate!');
    } else {
        $stmt = $conn->prepare("INSERT INTO siswa (nis, nama, id_kelas, alamat, no_telp) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$nis, $nama, $id_kelas, $alamat, $no_telp]);
        $msg = alert('Siswa berhasil ditambahkan!');
    }
}

$siswa = $conn->query("
    SELECT s.*, k.nama_kelas, u.nama as unit
    FROM siswa s
    LEFT JOIN kelas k ON k.id = s.id_kelas
    LEFT JOIN unit_sekolah u ON u.id = k.id_unit
    WHERE s.aktif = 1
    ORDER BY u.nama, k.nama_kelas, s.nama
")->fetchAll();

$kelas = $conn->query("
    SELECT k.*, u.nama as unit FROM kelas k
    JOIN unit_sekolah u ON u.id = k.id_unit
    ORDER BY u.nama, k.nama_kelas
")->fetchAll();

include 'header.php';
?>

<?= $msg ?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Data Siswa</h5>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalSiswa">
            <i class="bi bi-plus"></i> Tambah Siswa
        </button>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-sm" id="tabelSiswa">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>NIS</th>
                        <th>Nama</th>
                        <th>Unit</th>
                        <th>Kelas</th>
                        <th>No. Telp</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($siswa as $i => $s): ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td><?= htmlspecialchars($s['nis']) ?></td>
                        <td><?= htmlspecialchars($s['nama']) ?></td>
                        <td><?= htmlspecialchars($s['unit'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($s['nama_kelas'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($s['no_telp'] ?? '-') ?></td>
                        <td>
                            <button class="btn btn-sm btn-warning" onclick="edit(<?= $s['id'] ?>)">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <a href="?hapus=<?= $s['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin hapus?')">
                                <i class="bi bi-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($siswa)): ?>
                    <tr><td colspan="7" class="text-muted text-center">Belum ada data</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalSiswa" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Siswa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="editId">
                <div class="mb-2">
                    <label class="form-label">NIS <span class="text-danger">*</span></label>
                    <input type="text" name="nis" id="editNis" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="nama" id="editNama" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Unit / Kelas</label>
                    <select name="id_kelas" id="editKelas" class="form-select">
                        <option value="">-- Pilih --</option>
                        <?php foreach ($kelas as $k): ?>
                        <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['unit']) ?> - <?= htmlspecialchars($k['nama_kelas']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label">Alamat</label>
                    <textarea name="alamat" id="editAlamat" class="form-control" rows="2"></textarea>
                </div>
                <div class="mb-2">
                    <label class="form-label">No. Telp</label>
                    <input type="text" name="no_telp" id="editTelp" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
const siswa = <?= json_encode($siswa) ?>;
function edit(id) {
    const s = siswa.find(x => x.id == id);
    document.getElementById('editId').value = s.id;
    document.getElementById('editNis').value = s.nis;
    document.getElementById('editNama').value = s.nama;
    document.getElementById('editKelas').value = s.id_kelas || '';
    document.getElementById('editAlamat').value = s.alamat || '';
    document.getElementById('editTelp').value = s.no_telp || '';
    document.querySelector('#modalSiswa .modal-title').textContent = 'Edit Siswa';
    new bootstrap.Modal(document.getElementById('modalSiswa')).show();
}
document.getElementById('modalSiswa').addEventListener('hidden.bs.modal', function() {
    document.querySelector('#modalSiswa .modal-title').textContent = 'Tambah Siswa';
    ['editId','editNis','editNama','editKelas','editAlamat','editTelp'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = '';
    });
});
</script>

<?php include 'footer.php'; ?>
