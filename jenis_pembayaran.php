<?php
require_once 'config.php';
cek_login();

$msg = '';

if (isset($_GET['hapus'])) {
    $stmt = $conn->prepare("DELETE FROM jenis_pembayaran WHERE id = ?");
    $stmt->execute([$_GET['hapus']]);
    $msg = alert('Jenis pembayaran berhasil dihapus!');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'] ?? '';
    $nama = $_POST['nama'];
    $deskripsi = $_POST['deskripsi'];

    if ($id) {
        $stmt = $conn->prepare("UPDATE jenis_pembayaran SET nama=?, deskripsi=? WHERE id=?");
        $stmt->execute([$nama, $deskripsi, $id]);
        $msg = alert('Jenis pembayaran berhasil diupdate!');
    } else {
        $stmt = $conn->prepare("INSERT INTO jenis_pembayaran (nama, deskripsi) VALUES (?, ?)");
        $stmt->execute([$nama, $deskripsi]);
        $msg = alert('Jenis pembayaran berhasil ditambahkan!');
    }
}

$jenis = $conn->query("SELECT * FROM jenis_pembayaran ORDER BY nama")->fetchAll();

include 'header.php';
?>

<?= $msg ?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Jenis Pembayaran</h5>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalJenis">
            <i class="bi bi-plus"></i> Tambah Jenis
        </button>
    </div>
    <div class="card-body">
        <p class="text-muted">
            <i class="bi bi-info-circle"></i> 
            Tambahkan jenis pembayaran yang ingin dimonitor. Contoh: SPP, Infaq, Uang Pangkal, Biaya Tes, Seragam, Kegiatan, dll.
        </p>
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Pembayaran</th>
                        <th>Deskripsi</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($jenis as $i => $j): ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td><strong><?= htmlspecialchars($j['nama']) ?></strong></td>
                        <td><?= htmlspecialchars($j['deskripsi'] ?? '-') ?></td>
                        <td>
                            <?php if ($j['aktif']): ?>
                                <span class="badge bg-success">Aktif</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-warning" onclick="edit(<?= $j['id'] ?>)">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <a href="?hapus=<?= $j['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin hapus?')">
                                <i class="bi bi-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($jenis)): ?>
                    <tr><td colspan="5" class="text-muted text-center">Belum ada data</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalJenis" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Jenis Pembayaran</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="editId">
                <div class="mb-3">
                    <label class="form-label">Nama Pembayaran <span class="text-danger">*</span></label>
                    <input type="text" name="nama" id="editNama" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="deskripsi" id="editDeskripsi" class="form-control" rows="2" placeholder="Contoh: Pembayaran SPP bulanan"></textarea>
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
const jenis = <?= json_encode($jenis) ?>;
function edit(id) {
    const j = jenis.find(x => x.id == id);
    document.getElementById('editId').value = j.id;
    document.getElementById('editNama').value = j.nama;
    document.getElementById('editDeskripsi').value = j.deskripsi || '';
    document.querySelector('#modalJenis .modal-title').textContent = 'Edit Jenis Pembayaran';
    new bootstrap.Modal(document.getElementById('modalJenis')).show();
}
document.getElementById('modalJenis').addEventListener('hidden.bs.modal', function() {
    document.querySelector('#modalJenis .modal-title').textContent = 'Tambah Jenis Pembayaran';
    document.getElementById('editId').value = '';
    document.getElementById('editNama').value = '';
    document.getElementById('editDeskripsi').value = '';
});
</script>

<?php include 'footer.php'; ?>
