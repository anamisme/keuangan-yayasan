<?php
require_once 'config.php';
cek_login();

$total_siswa = $conn->query("SELECT COUNT(*) FROM siswa WHERE aktif=1")->fetchColumn();
$total_unit = $conn->query("SELECT COUNT(*) FROM unit_sekolah WHERE aktif=1")->fetchColumn();
$total_jenis = $conn->query("SELECT COUNT(*) FROM jenis_pembayaran WHERE aktif=1")->fetchColumn();

// Total pembayaran tahun ini
$tahun_ini = date('Y');
$total_pembayaran = $conn->query("SELECT COALESCE(SUM(jumlah),0) FROM pembayaran WHERE YEAR(tanggal)='$tahun_ini'")->fetchColumn();

// Pembayaran per bulan (tahun ini)
$pembayaran_bulanan = $conn->query("
    SELECT DATE_FORMAT(tanggal, '%Y-%m') as bulan, SUM(jumlah) as total
    FROM pembayaran
    WHERE YEAR(tanggal) = '$tahun_ini'
    GROUP BY DATE_FORMAT(tanggal, '%Y-%m')
    ORDER BY bulan
")->fetchAll();

// Tunggakan (siswa yang punya tagihan tapi belum lunas)
$tunggakan = $conn->query("
    SELECT COUNT(DISTINCT t.id_siswa) as total
    FROM tagihan t
    LEFT JOIN pembayaran p ON p.id_tagihan = t.id
    WHERE (SELECT COALESCE(SUM(jumlah),0) FROM pembayaran WHERE id_tagihan = t.id) < t.jumlah
")->fetchColumn();

// Pembayaran terbaru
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

include 'header.php';
?>

<div class="row mb-4">
    <div class="col-md-3">
        <div class="card text-bg-primary">
            <div class="card-body">
                <h5 class="card-title"><?= $total_siswa ?></h5>
                <p class="card-text">Total Siswa Aktif</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-bg-success">
            <div class="card-body">
                <h5 class="card-title"><?= $total_unit ?></h5>
                <p class="card-text">Unit Sekolah</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-bg-warning">
            <div class="card-body">
                <h5 class="card-title"><?= rupiah($total_pembayaran) ?></h5>
                <p class="card-text">Total Pembayaran Tahun <?= $tahun_ini ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-bg-danger">
            <div class="card-body">
                <h5 class="card-title"><?= $tunggakan ?></h5>
                <p class="card-text">Siswa dengan Tunggakan</p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Pembayaran per Bulan (<?= $tahun_ini ?>)</h5>
            </div>
            <div class="card-body">
                <canvas id="chartPembayaran" height="250"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Pembayaran Terbaru</h5>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php foreach ($pembayaran_terbaru as $p): ?>
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between">
                            <small>
                                <strong><?= htmlspecialchars($p['nama_siswa']) ?></strong>
                                <br>
                                <span class="text-muted"><?= $p['nis'] ?> - <?= htmlspecialchars($p['unit']) ?></span>
                            </small>
                            <small class="text-end">
                                <span class="badge bg-success"><?= rupiah($p['jumlah']) ?></span>
                                <br>
                                <span class="text-muted"><?= htmlspecialchars($p['jenis']) ?></span>
                            </small>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($pembayaran_terbaru)): ?>
                    <div class="list-group-item text-muted">Belum ada data</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('chartPembayaran').getContext('2d');
const data = <?= json_encode($pembayaran_bulanan) ?>;
const labels = data.map(d => {
    const [y, m] = d.bulan.split('-');
    const months = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    return months[parseInt(m)-1];
});
const values = data.map(d => parseInt(d.total));

new Chart(ctx, {
    type: 'bar',
    data: {
        labels: labels,
        datasets: [{
            label: 'Total Pembayaran',
            data: values,
            backgroundColor: '#0d6efd',
            borderRadius: 6
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(v) { return 'Rp ' + v.toLocaleString('id-ID'); }
                }
            }
        }
    }
});
</script>

<?php include 'footer.php'; ?>
