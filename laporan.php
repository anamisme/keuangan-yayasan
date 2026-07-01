<?php
require_once 'config.php';
cek_login();

$tahun = $_GET['tahun'] ?? date('Y');
$unit = $_GET['unit'] ?? '';

// Rekap per unit
$where_unit = $unit ? "WHERE u.id = $unit" : "";
$rekap_unit = $conn->query("
    SELECT u.id, u.nama as unit,
        COUNT(DISTINCT s.id) as total_siswa,
        COALESCE(SUM(CASE WHEN YEAR(p.tanggal) = '$tahun' THEN p.jumlah ELSE 0 END), 0) as total_bayar
    FROM unit_sekolah u
    LEFT JOIN kelas k ON k.id_unit = u.id
    LEFT JOIN siswa s ON s.id_kelas = k.id AND s.aktif = 1
    LEFT JOIN pembayaran p ON p.id_siswa = s.id
    $where_unit
    GROUP BY u.id
    ORDER BY u.nama
")->fetchAll();

// Rekap per jenis pembayaran
$rekap_jenis = $conn->query("
    SELECT jp.nama,
        COALESCE(SUM(p.jumlah), 0) as total
    FROM jenis_pembayaran jp
    LEFT JOIN pembayaran p ON p.id_jenis = jp.id AND YEAR(p.tanggal) = '$tahun'
    GROUP BY jp.id
    ORDER BY jp.nama
")->fetchAll();

// Pembayaran per bulan di tahun ini
$bulanan = $conn->query("
    SELECT DATE_FORMAT(tanggal, '%Y-%m') as bulan, SUM(jumlah) as total
    FROM pembayaran
    WHERE YEAR(tanggal) = '$tahun'
    GROUP BY bulan
    ORDER BY bulan
")->fetchAll();

$units = $conn->query("SELECT * FROM unit_sekolah WHERE aktif=1 ORDER BY nama")->fetchAll();

include 'header.php';
?>

<div class="card mb-3">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-funnel"></i> Filter Laporan</h5>
    </div>
    <div class="card-body">
        <form method="get" class="row g-2">
            <div class="col-md-4">
                <select name="tahun" class="form-select">
                    <?php for ($y = date('Y'); $y >= 2024; $y--): ?>
                    <option value="<?= $y ?>" <?= $tahun == $y ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-4">
                <select name="unit" class="form-select">
                    <option value="">Semua Unit</option>
                    <?php foreach ($units as $u): ?>
                    <option value="<?= $u['id'] ?>" <?= $unit == $u['id'] ? 'selected' : '' ?>><?= htmlspecialchars($u['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <button class="btn btn-primary">Tampilkan</button>
                <button class="btn btn-success" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button>
            </div>
        </form>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Rekapitulasi per Unit (<?= $tahun ?>)</h5>
            </div>
            <div class="card-body p-0">
                <table class="table table-bordered mb-0">
                    <thead>
                        <tr>
                            <th>Unit</th>
                            <th>Jumlah Siswa</th>
                            <th>Total Pembayaran</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $grand_total = 0; ?>
                        <?php foreach ($rekap_unit as $r): ?>
                        <tr>
                            <td><?= htmlspecialchars($r['unit']) ?></td>
                            <td><?= $r['total_siswa'] ?></td>
                            <td class="text-end"><?= rupiah($r['total_bayar']) ?></td>
                        </tr>
                        <?php $grand_total += $r['total_bayar']; ?>
                        <?php endforeach; ?>
                        <?php if (empty($rekap_unit)): ?>
                        <tr><td colspan="3" class="text-muted text-center">Belum ada data</td></tr>
                        <?php endif; ?>
                    </tbody>
                    <tfoot>
                        <tr class="table-primary">
                            <th>Total</th>
                            <th><?= array_sum(array_column($rekap_unit, 'total_siswa')) ?></th>
                            <th class="text-end"><?= rupiah($grand_total) ?></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Rekapitulasi per Jenis Pembayaran (<?= $tahun ?>)</h5>
            </div>
            <div class="card-body p-0">
                <table class="table table-bordered mb-0">
                    <thead>
                        <tr>
                            <th>Jenis Pembayaran</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $grand_jenis = 0; ?>
                        <?php foreach ($rekap_jenis as $r): ?>
                        <tr>
                            <td><?= htmlspecialchars($r['nama']) ?></td>
                            <td class="text-end"><?= rupiah($r['total']) ?></td>
                        </tr>
                        <?php $grand_jenis += $r['total']; ?>
                        <?php endforeach; ?>
                        <?php if (empty($rekap_jenis)): ?>
                        <tr><td colspan="2" class="text-muted text-center">Belum ada data</td></tr>
                        <?php endif; ?>
                    </tbody>
                    <tfoot>
                        <tr class="table-primary">
                            <th>Total</th>
                            <th class="text-end"><?= rupiah($grand_jenis) ?></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="card mt-3">
    <div class="card-header">
        <h5 class="mb-0">Grafik Pembayaran per Bulan (<?= $tahun ?>)</h5>
    </div>
    <div class="card-body">
        <canvas id="chartLaporan" height="250"></canvas>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('chartLaporan').getContext('2d');
const data = <?= json_encode($bulanan) ?>;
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
            backgroundColor: '#198754',
            borderRadius: 6
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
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

<style>
@media print {
    .navbar, .card-header .btn, footer, .navbar-nav { display: none !important; }
    .card { border: none !important; box-shadow: none !important; }
}
</style>

<?php include 'footer.php'; ?>
