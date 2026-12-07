<?php
require_once __DIR__ . '/config/koneksi.php';
require_login();

$q        = trim($_GET['q'] ?? '');
$kategori = trim($_GET['kategori'] ?? 'Semua');
$allowedKategori = ['Semua', 'ORMAWA', 'UKM', 'Networking'];
if (!in_array($kategori, $allowedKategori, true)) {
    $kategori = 'Semua';
}

$sql = 'SELECT id, nama_komunitas, kategori, deskripsi FROM komunitas WHERE 1=1';
$params = [];
$types  = '';

if ($q !== '') {
    $sql .= ' AND nama_komunitas LIKE ?';
    $params[] = '%' . $q . '%';
    $types .= 's';
}
if ($kategori !== 'Semua') {
    $sql .= ' AND kategori = ?';
    $params[] = $kategori;
    $types .= 's';
}
$sql .= ' ORDER BY nama_komunitas ASC';

$stmt = mysqli_prepare($conn, $sql);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$komunitasList = mysqli_fetch_all($result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

$nama = $_SESSION['nama'] ?? 'Pengguna';
$role = $_SESSION['role'] ?? 'mahasiswa';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Direktori Komunitas - Portal Komunitas Mahasiswa — Universitas Esa Unggul</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">Portal Komunitas Mahasiswa — Universitas Esa Unggul</a>
        <div class="d-flex align-items-center gap-2">
            <span class="text-white small"><?= e($nama) ?> (<?= e(ucfirst($role)) ?>)</span>
            <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
            <a href="profil.php" class="btn btn-outline-light btn-sm">Profil</a>
            <a href="logout.php" class="btn btn-light btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h3 class="mb-0">Direktori Komunitas</h3>
    </div>

    <form method="GET" action="" class="row g-2 mb-4">
        <div class="col-md-6">
            <input type="text" name="q" class="form-control" placeholder="Cari nama komunitas..." value="<?= e($q) ?>">
        </div>
        <div class="col-md-4">
            <select name="kategori" class="form-select">
                <?php foreach ($allowedKategori as $kat): ?>
                    <option value="<?= e($kat) ?>" <?= $kategori === $kat ? 'selected' : '' ?>><?= e($kat) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-grid">
            <button type="submit" class="btn btn-primary">Cari</button>
        </div>
    </form>

    <?php if (empty($komunitasList)): ?>
        <div class="alert alert-info">Tidak ada komunitas yang ditemukan.</div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($komunitasList as $item): ?>
                <div class="col-md-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body d-flex flex-column">
                            <div class="mb-2">
                                <span class="badge bg-info text-dark"><?= e($item['kategori']) ?></span>
                            </div>
                            <h5 class="card-title"><?= e($item['nama_komunitas']) ?></h5>
                            <p class="card-text text-muted flex-grow-1">
                                <?= e(mb_strimwidth($item['deskripsi'], 0, 120, '...')) ?>
                            </p>
                            <a href="detail_komunitas.php?id=<?= (int) $item['id'] ?>" class="btn btn-outline-primary btn-sm mt-2">
                                Lihat Detail
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
