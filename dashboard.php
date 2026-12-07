<?php
require_once __DIR__ . '/config/koneksi.php';
require_login();

$nama = $_SESSION['nama'] ?? 'Pengguna';
$role = $_SESSION['role'] ?? 'mahasiswa';

$menusByRole = [
    'mahasiswa' => [
        ['label' => 'Direktori Komunitas', 'desc' => 'Jelajahi dan cari komunitas (ORMAWA, UKM, Networking).', 'href' => 'komunitas.php'],
        ['label' => 'Komunitas Saya', 'desc' => 'Lihat status keanggotaan komunitas yang diikuti.', 'href' => 'komunitas_saya.php'],
        ['label' => 'Kegiatan & Pengumuman', 'desc' => 'Lihat jadwal kegiatan dan pengumuman terbaru.', 'href' => 'kegiatan_pengumuman.php'],
        ['label' => 'Profil Saya', 'desc' => 'Lihat dan perbarui data profil pribadi.', 'href' => 'profil.php'],
    ],
    'pengurus' => [
        ['label' => 'Kelola Anggota Komunitas', 'desc' => 'Terima atau tolak pendaftar serta atur jabatan anggota.', 'href' => 'kelola_komunitas.php'],
        ['label' => 'Kelola Kegiatan (CRUD)', 'desc' => 'Tambah, ubah, dan hapus agenda kegiatan komunitas.', 'href' => 'kelola_kegiatan.php'],
        ['label' => 'Kelola Pengumuman (CRUD)', 'desc' => 'Buat dan kelola pengumuman untuk anggota.', 'href' => 'kelola_kegiatan.php'],
        ['label' => 'Profil Saya', 'desc' => 'Lihat dan perbarui data profil pribadi.', 'href' => 'profil.php'],
    ],
    'admin' => [
        ['label' => 'Direktori Komunitas', 'desc' => 'Lihat seluruh komunitas beserta kegiatan dan pengumuman.', 'href' => 'komunitas.php'],
        ['label' => 'Manajemen Komunitas', 'desc' => 'Kelola daftar komunitas (ORMAWA, UKM, Networking).', 'href' => 'kelola_komunitas.php'],
        ['label' => 'Kelola Kegiatan & Pengumuman', 'desc' => 'Pantau dan kelola seluruh kegiatan serta pengumuman.', 'href' => 'kelola_kegiatan.php'],
        ['label' => 'Profil Saya', 'desc' => 'Lihat dan perbarui data profil pribadi.', 'href' => 'profil.php'],
    ],
];

$menus = $menusByRole[$role] ?? $menusByRole['mahasiswa'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Portal Komunitas Mahasiswa — Universitas Esa Unggul</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">Portal Komunitas Mahasiswa — Universitas Esa Unggul</a>
        <div class="d-flex align-items-center gap-2">
            <span class="text-white small"><?= e($nama) ?> (<?= e(ucfirst($role)) ?>)</span>
            <a href="profil.php" class="btn btn-outline-light btn-sm">Profil</a>
            <a href="logout.php" class="btn btn-light btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container py-4">
    <div class="mb-4">
        <h3>Selamat datang, <?= e($nama) ?>!</h3>
        <p class="text-muted mb-0">Anda login sebagai <span class="badge bg-secondary"><?= e(ucfirst($role)) ?></span>.</p>
    </div>

    <div class="row g-3">
        <?php foreach ($menus as $menu): ?>
            <div class="col-md-6">
                <div class="card h-100 shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title"><?= e($menu['label']) ?></h5>
                        <p class="card-text text-muted"><?= e($menu['desc']) ?></p>
                        <a href="<?= e($menu['href']) ?>" class="btn btn-sm btn-outline-primary">Buka</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
</body>
</html>
