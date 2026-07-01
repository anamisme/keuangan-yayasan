<?php
require_once 'config.php';
cek_login();

$msg = '';

if (isset($_GET['hapus'])) {
    $stmt = $conn->prepare("DELETE FROM kelas WHERE id = ?");
    $stmt->execute([$_GET['hapus']]);
    $msg = alert('Kelas berhasil dihapus!');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'] ?? '';
    $id_unit = $_POST['id_unit'];
    $nama_kelas = $_POST['nama_kelas'];

    if ($id) {
        $stmt = $conn->prepare("UPDATE kelas SET id_unit=?, nama_kelas=? WHERE id=?");
        $stmt->execute([$id_unit, $nama_kelas, $id]);
        $msg = alert('Kelas berhasil diupdate!');
    } else {
        $stmt = $conn->prepare("INSERT INTO kelas (id_unit, nama_kelas) VALUES (?, ?)");
        $stmt->execute([$id_unit, $nama_kelas]);
        $msg = alert('Kelas berhasil ditambahkan!');
    }
}

$kelas = $conn->query("
    SELECT k.*, u.nama as unit 
    FROM kelas k 
    JOIN unit_sekolah u ON u.id = k.id_unit 
    ORDER BY u.nama, k.nama_kelas
")->fetchAll();

$units = $conn->query("SELECT * FROM unit_sekolah WHERE aktif=1 ORDER BY nama")->fetchAll();

include 'header.php';
?>

<?= $msg ?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Data Kelas</h5>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalKelas">
            <i class="bi bi-plus"></i> Tambah Kelas
        </button>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Unit Sekolah</th>
                        <th>Nama Kelas</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($kelas as $i => $k): ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td><?= htmlspecialchars($k['unit']) ?></td>
                        <td><?= htmlspecialchars($k['nama_kelas']) ?></td>
                        <td>
                            <button class="btn btn-sm btn-warning" onclick="edit(<?= $k['id'] ?>)">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <a href="?hapus=<?= $k['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin hapus?')">
                                <i class="bi bi-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($kelas)): ?>
                    <tr><td colspan="4" class="text-muted text-center">Belum ada data</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalKelas" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Kelas</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="editId">
                <div class="mb-3">
                    <label class="form-label">Unit Sekolah</label>
                    <select name="id_unit" id="editUnit" class="form-select" required>
                        <option value="">-- Pilih --</option>
                        <?php foreach ($units as $u): ?>
                        <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Nama Kelas</label>
                    <input type="text" name="nama_kelas" id="editNama" class="form-control" required>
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
const kelas = <?= json_encode($kelas) ?>;
function edit(id) {
    const k = kelas.find(x => x.id == id);
    document.getElementById('editId').value = k.id;
    document.getElementById('editUnit').value = k.id_unit;
    document.getElementById('editNama').value = k.nama_kelas;
    document.querySelector('#modalKelas .modal-title').textContent = 'Edit Kelas';
    new bootstrap.Modal(document.getElementById('modalKelas')).show();
}
document.getElementById('modalKelas').addEventListener('hidden.bs.modal', function() {
    document.querySelector('#modalKelas .modal-title').textContent = 'Tambah Kelas';
    document.getElementById('editId').value = '';
    document.getElementById('editUnit').value = '';
    document.getElementById('editNama').value = '';
});
</script>

<?php include 'footer.php'; ?>
