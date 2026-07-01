<?php
require_once 'config.php';
cek_login();

$msg = '';

// Hapus
if (isset($_GET['hapus'])) {
    $stmt = $conn->prepare("DELETE FROM unit_sekolah WHERE id = ?");
    $stmt->execute([$_GET['hapus']]);
    $msg = alert('Unit sekolah berhasil dihapus!');
}

// Simpan
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'] ?? '';
    $nama = $_POST['nama'];
    $alamat = $_POST['alamat'];

    if ($id) {
        $stmt = $conn->prepare("UPDATE unit_sekolah SET nama=?, alamat=? WHERE id=?");
        $stmt->execute([$nama, $alamat, $id]);
        $msg = alert('Unit sekolah berhasil diupdate!');
    } else {
        $stmt = $conn->prepare("INSERT INTO unit_sekolah (nama, alamat) VALUES (?, ?)");
        $stmt->execute([$nama, $alamat]);
        $msg = alert('Unit sekolah berhasil ditambahkan!');
    }
}

$units = $conn->query("SELECT * FROM unit_sekolah ORDER BY nama")->fetchAll();
include 'header.php';
?>

<?= $msg ?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Data Unit Sekolah</h5>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalUnit">
            <i class="bi bi-plus"></i> Tambah Unit
        </button>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Unit Sekolah</th>
                        <th>Alamat</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($units as $i => $u): ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td><?= htmlspecialchars($u['nama']) ?></td>
                        <td><?= htmlspecialchars($u['alamat'] ?? '-') ?></td>
                        <td>
                            <?php if ($u['aktif']): ?>
                                <span class="badge bg-success">Aktif</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-warning" onclick="edit(<?= $u['id'] ?>)">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <a href="?hapus=<?= $u['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin hapus?')">
                                <i class="bi bi-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($units)): ?>
                    <tr><td colspan="5" class="text-muted text-center">Belum ada data</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah/Edit -->
<div class="modal fade" id="modalUnit" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Unit Sekolah</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="editId">
                <div class="mb-3">
                    <label class="form-label">Nama Unit Sekolah</label>
                    <input type="text" name="nama" id="editNama" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Alamat</label>
                    <textarea name="alamat" id="editAlamat" class="form-control" rows="3"></textarea>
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
const units = <?= json_encode($units) ?>;
function edit(id) {
    const u = units.find(x => x.id == id);
    document.getElementById('editId').value = u.id;
    document.getElementById('editNama').value = u.nama;
    document.getElementById('editAlamat').value = u.alamat || '';
    document.querySelector('#modalUnit .modal-title').textContent = 'Edit Unit Sekolah';
    new bootstrap.Modal(document.getElementById('modalUnit')).show();
}
// Reset modal title when hidden
document.getElementById('modalUnit').addEventListener('hidden.bs.modal', function() {
    document.querySelector('#modalUnit .modal-title').textContent = 'Tambah Unit Sekolah';
    document.getElementById('editId').value = '';
    document.getElementById('editNama').value = '';
    document.getElementById('editAlamat').value = '';
});
</script>

<?php include 'footer.php'; ?>
