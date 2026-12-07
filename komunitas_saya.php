<?php
require_once __DIR__ . '/config/koneksi.php';
require_login();

$userId = (int) $_SESSION['user_id'];
$role   = $_SESSION['role'] ?? 'mahasiswa';
$nama   = $_SESSION['nama'] ?? 'Pengguna';

$stmt = mysqli_prepare($conn, 'SELECT k.id, k.nama_komunitas, k.kategori, a.jabatan, a.status FROM anggota_komunitas a JOIN komunitas k ON a.komunitas_id = k.id WHERE a.user_id = ? ORDER BY k.nama_komunitas ASC');
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$myList = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Komunitas Saya - Portal Komunitas Mahasiswa — Universitas Esa Unggul</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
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

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">Komunitas Saya</h3>
        <a href="komunitas.php" class="btn btn-primary btn-sm">Cari Komunitas</a>
    </div>

    <?php if (empty($myList)): ?>
        <div class="alert alert-info">
            Anda belum bergabung dengan komunitas manapun. <a href="komunitas.php">Jelajahi direktori komunitas</a>.
        </div>
    <?php else: ?>
        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Nama Komunitas</th>
                            <th>Kategori</th>
                            <th>Jabatan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($myList as $item): ?>
                            <?php
                            $badgeClass = match ($item['status']) {
                                'approved' => 'bg-success',
                                'rejected' => 'bg-danger',
                                default    => 'bg-warning text-dark',
                            };
                            ?>
                            <tr>
                                <td><?= e($item['nama_komunitas']) ?></td>
                                <td><span class="badge bg-info text-dark"><?= e($item['kategori']) ?></span></td>
                                <td><?= e($item['jabatan']) ?></td>
                                <td><span class="badge <?= $badgeClass ?>"><?= e(ucfirst($item['status'])) ?></span></td>
                                <td>
                                    <a href="detail_komunitas.php?id=<?= (int) $item['id'] ?>" class="btn btn-sm btn-outline-primary">Detail</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
