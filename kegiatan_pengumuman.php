<?php
require_once __DIR__ . '/config/koneksi.php';
require_login();

$nama = $_SESSION['nama'] ?? 'Pengguna';
$role = $_SESSION['role'] ?? 'mahasiswa';

$komunitasId = (int) ($_GET['komunitas_id'] ?? 0);
$kategori    = trim($_GET['kategori'] ?? 'Semua');
$allowedKategori = ['Semua', 'ORMAWA', 'UKM', 'Networking'];
if (!in_array($kategori, $allowedKategori, true)) {
    $kategori = 'Semua';
}

// Daftar komunitas untuk dropdown filter
$resKom = mysqli_query($conn, 'SELECT id, nama_komunitas, kategori FROM komunitas ORDER BY nama_komunitas ASC');
$allKomunitas = mysqli_fetch_all($resKom, MYSQLI_ASSOC);

// Build filter WHERE
$where = 'WHERE 1=1';
$params = [];
$types  = '';

if ($komunitasId > 0) {
    $where .= ' AND k.id = ?';
    $params[] = $komunitasId;
    $types .= 'i';
}
if ($kategori !== 'Semua') {
    $where .= ' AND k.kategori = ?';
    $params[] = $kategori;
    $types .= 's';
}

// Query Kegiatan
$sqlKeg = "SELECT kg.id, kg.komunitas_id, kg.judul, kg.deskripsi, kg.tanggal, k.nama_komunitas, k.kategori
           FROM kegiatan kg
           JOIN komunitas k ON kg.komunitas_id = k.id
           $where
           ORDER BY kg.tanggal DESC";
$stmtKeg = mysqli_prepare($conn, $sqlKeg);
if ($types !== '') {
    mysqli_stmt_bind_param($stmtKeg, $types, ...$params);
}
mysqli_stmt_execute($stmtKeg);
$kegiatanList = mysqli_fetch_all(mysqli_stmt_get_result($stmtKeg), MYSQLI_ASSOC);
mysqli_stmt_close($stmtKeg);

// Query Pengumuman
$sqlPeng = "SELECT p.id, p.komunitas_id, p.judul, p.isi, p.tanggal_posting, k.nama_komunitas, k.kategori
            FROM pengumuman p
            JOIN komunitas k ON p.komunitas_id = k.id
            $where
            ORDER BY p.tanggal_posting DESC";
$stmtPeng = mysqli_prepare($conn, $sqlPeng);
if ($types !== '') {
    mysqli_stmt_bind_param($stmtPeng, $types, ...$params);
}
mysqli_stmt_execute($stmtPeng);
$pengumumanList = mysqli_fetch_all(mysqli_stmt_get_result($stmtPeng), MYSQLI_ASSOC);
mysqli_stmt_close($stmtPeng);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kegiatan &amp; Pengumuman - Portal Komunitas Mahasiswa — Universitas Esa Unggul</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">Portal Komunitas Mahasiswa — Universitas Esa Unggul</a>
        <div class="d-flex align-items-center gap-2">
            <span class="text-white small"><?= e($nama) ?> (<?= e(ucfirst($role)) ?>)</span>
            <a href="komunitas.php" class="btn btn-outline-light btn-sm">Direktori</a>
            <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
            <a href="logout.php" class="btn btn-light btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container py-4 flex-grow-1">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h3 class="mb-0">Kegiatan &amp; Pengumuman</h3>
        <?php if ($role === 'admin' || $role === 'pengurus'): ?>
            <a href="kelola_kegiatan.php" class="btn btn-primary btn-sm">Kelola Kegiatan &amp; Pengumuman</a>
        <?php endif; ?>
    </div>

    <form method="GET" action="" class="row g-2 mb-4">
        <div class="col-md-5">
            <select name="komunitas_id" class="form-select">
                <option value="0">Semua Komunitas</option>
                <?php foreach ($allKomunitas as $kom): ?>
                    <option value="<?= (int) $kom['id'] ?>" <?= $komunitasId === (int) $kom['id'] ? 'selected' : '' ?>>
                        <?= e($kom['nama_komunitas']) ?> (<?= e($kom['kategori']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <select name="kategori" class="form-select">
                <?php foreach ($allowedKategori as $kat): ?>
                    <option value="<?= e($kat) ?>" <?= $kategori === $kat ? 'selected' : '' ?>>Kategori: <?= e($kat) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1">Filter</button>
            <a href="kegiatan_pengumuman.php" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>

    <div class="row g-4">
        <div class="col-md-6">
            <h5 class="mb-3">Jadwal Kegiatan</h5>
            <?php if (empty($kegiatanList)): ?>
                <div class="alert alert-info">Belum ada kegiatan yang sesuai filter.</div>
            <?php else: ?>
                <?php foreach ($kegiatanList as $keg): ?>
                    <div class="card shadow-sm mb-3">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <span class="badge bg-info text-dark"><?= e($keg['kategori']) ?></span>
                                <small class="text-muted"><?= e($keg['tanggal']) ?></small>
                            </div>
                            <h6 class="card-title mb-1"><?= e($keg['judul']) ?></h6>
                            <small class="text-primary d-block mb-2">
                                Penyelenggara: <a href="detail_komunitas.php?id=<?= (int) $keg['komunitas_id'] ?>"><?= e($keg['nama_komunitas']) ?></a>
                            </small>
                            <p class="card-text small mb-0"><?= nl2br(e($keg['deskripsi'])) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="col-md-6">
            <h5 class="mb-3">Pengumuman Terbaru</h5>
            <?php if (empty($pengumumanList)): ?>
                <div class="alert alert-info">Belum ada pengumuman yang sesuai filter.</div>
            <?php else: ?>
                <?php foreach ($pengumumanList as $peng): ?>
                    <div class="card shadow-sm mb-3">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <span class="badge bg-secondary"><?= e($peng['kategori']) ?></span>
                                <small class="text-muted"><?= e($peng['tanggal_posting']) ?></small>
                            </div>
                            <h6 class="card-title mb-1"><?= e($peng['judul']) ?></h6>
                            <small class="text-primary d-block mb-2">
                                Dari: <a href="detail_komunitas.php?id=<?= (int) $peng['komunitas_id'] ?>"><?= e($peng['nama_komunitas']) ?></a>
                            </small>
                            <p class="card-text small mb-0"><?= nl2br(e($peng['isi'])) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<footer class="bg-white border-top py-3 mt-auto">
    <div class="container text-center text-muted small">
        &copy; <?= date('Y') ?> Portal Komunitas Mahasiswa — Universitas Esa Unggul
    </div>
</footer>
</body>
</html>
