<?php
require_once 'config.php';
cek_login();

include 'header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0">Dashboard Keuangan</h5>
    <small class="text-muted" id="lastUpdate">Terakhir update: <span id="updateTime">-</span></small>
</div>

<div class="row mb-4">
    <div class="col-md-3">
        <div class="card text-bg-primary">
            <div class="card-body">
                <h5 class="card-title" id="totalSiswa">0</h5>
                <p class="card-text">Total Siswa Aktif</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-bg-success">
            <div class="card-body">
                <h5 class="card-title" id="totalUnit">0</h5>
                <p class="card-text">Unit Sekolah</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-bg-warning">
            <div class="card-body">
                <h5 class="card-title" id="totalBayar">Rp 0</h5>
                <p class="card-text">Total Pembayaran <span id="tahunLabel"></span></p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-bg-danger">
            <div class="card-body">
                <h5 class="card-title" id="totalTunggakan">0</h5>
                <p class="card-text">Siswa dengan Tunggakan</p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between">
                <h5 class="mb-0">Pembayaran per Bulan <span id="tahunGrafik"></span></h5>
                <span class="badge bg-success" id="liveBadge">LIVE</span>
            </div>
            <div class="card-body">
                <canvas id="chartPembayaran" height="250"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Pembayaran Terbaru</h5>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush" id="listTerbaru"></div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
let chart = null;

function rupiah(v) {
    return 'Rp ' + parseInt(v).toLocaleString('id-ID');
}

function updateTime() {
    const now = new Date();
    document.getElementById('updateTime').textContent =
        now.toLocaleTimeString('id-ID');
}

function renderTerbaru(data) {
    const el = document.getElementById('listTerbaru');
    if (!data || data.length === 0) {
        el.innerHTML = '<div class="list-group-item text-muted">Belum ada data</div>';
        return;
    }
    el.innerHTML = data.map(p => `
        <div class="list-group-item">
            <div class="d-flex justify-content-between">
                <small>
                    <strong>${p.nama_siswa}</strong><br>
                    <span class="text-muted">${p.nis} - ${p.unit || ''}</span>
                </small>
                <small class="text-end">
                    <span class="badge bg-success">${rupiah(p.jumlah)}</span><br>
                    <span class="text-muted">${p.jenis}</span>
                </small>
            </div>
        </div>
    `).join('');
}

function updateChart(bulanan) {
    const labels = bulanan.map(d => {
        const [y, m] = d.bulan.split('-');
        return ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'][parseInt(m)-1];
    });
    const values = bulanan.map(d => parseInt(d.total));

    if (chart) {
        chart.data.labels = labels;
        chart.data.datasets[0].data = values;
        chart.update('none');
    } else {
        const ctx = document.getElementById('chartPembayaran').getContext('2d');
        chart = new Chart(ctx, {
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
                animation: { duration: 300 },
                plugins: { legend: { display: false } },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: v => 'Rp ' + v.toLocaleString('id-ID')
                        }
                    }
                }
            }
        });
    }
}

async function fetchData() {
    try {
        const res = await fetch('api/dashboard.php');
        if (!res.ok) return;
        const d = await res.json();

        document.getElementById('totalSiswa').textContent = d.total_siswa;
        document.getElementById('totalUnit').textContent = d.total_unit;
        document.getElementById('totalBayar').textContent = rupiah(d.total_pembayaran);
        document.getElementById('totalTunggakan').textContent = d.tunggakan;
        document.getElementById('tahunLabel').textContent = d.tahun;
        document.getElementById('tahunGrafik').textContent = d.tahun;

        renderTerbaru(d.terbaru);
        updateChart(d.bulanan);
        updateTime();
    } catch (e) {
        console.error('Gagal fetch data:', e);
    }
}

fetchData();
setInterval(fetchData, 15000);
</script>

<?php include 'footer.php'; ?>
