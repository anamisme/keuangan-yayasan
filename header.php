<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keuangan Yayasan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container-fluid">
        <a class="navbar-brand" href="index.php">
            <i class="bi bi-cash-stack"></i> Keuangan Yayasan
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link" href="index.php"><i class="bi bi-grid-fill"></i> Dashboard</a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-database"></i> Master Data
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="unit.php">Unit Sekolah</a></li>
                        <li><a class="dropdown-item" href="kelas.php">Kelas</a></li>
                        <li><a class="dropdown-item" href="siswa.php">Siswa</a></li>
                        <li><a class="dropdown-item" href="jenis_pembayaran.php">Jenis Pembayaran</a></li>
                    </ul>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="pembayaran.php"><i class="bi bi-cash"></i> Pembayaran</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="tahun_ajaran.php"><i class="bi bi-calendar-up"></i> Tahun Ajaran</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="import.php"><i class="bi bi-upload"></i> Import Excel</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="laporan.php"><i class="bi bi-file-text"></i> Laporan</a>
                </li>
            </ul>
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link" href="logout.php">
                        <i class="bi bi-box-arrow-right"></i> Logout
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="container-fluid mt-3">
