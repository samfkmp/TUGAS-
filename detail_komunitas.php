<?php
require_once __DIR__ . '/config/koneksi.php';
require_login();

$komunitasId = (int) ($_GET['id'] ?? 0);
if ($komunitasId <= 0) {
    header('Location: komunitas.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$role   = $_SESSION['role'] ?? 'mahasiswa';
$nama   = $_SESSION['nama'] ?? 'Pengguna';

$error = '';
$success = '';

// Proses Gabung Komunitas (khusus mahasiswa)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['gabung']) && $role === 'mahasiswa') {
    $cek = mysqli_prepare($conn, 'SELECT id FROM anggota_komunitas WHERE user_id = ? AND komunitas_id = ? LIMIT 1');
    mysqli_stmt_bind_param($cek, 'ii', $userId, $komunitasId);
    mysqli_stmt_execute($cek);
    mysqli_stmt_store_result($cek);

    if (mysqli_stmt_num_rows($cek) === 0) {
        $jabatan = 'Anggota';
        $status  = 'pending';
        $ins = mysqli_prepare($conn, 'INSERT INTO anggota_komunitas (user_id, komunitas_id, jabatan, status) VALUES (?, ?, ?, ?)');
        mysqli_stmt_bind_param($ins, 'iiss', $userId, $komunitasId, $jabatan, $status);
        if (mysqli_stmt_execute($ins)) {
            $success = 'Pendaftaran berhasil dikirim! Status Anda saat ini: pending.';
        } else {
            $error = 'Gagal mendaftar ke komunitas.';
        }
        mysqli_stmt_close($ins);
    }
    mysqli_stmt_close($cek);
}

// Ambil detail komunitas
$stmt = mysqli_prepare($conn, 'SELECT * FROM komunitas WHERE id = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 'i', $komunitasId);
mysqli_stmt_execute($stmt);
$komunitas = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$komunitas) {
    header('Location: komunitas.php');
    exit;
}

// Cek status pendaftaran user saat ini
$myMembership = null;
$stmtMem = mysqli_prepare($conn, 'SELECT jabatan, status FROM anggota_komunitas WHERE user_id = ? AND komunitas_id = ? LIMIT 1');
mysqli_stmt_bind_param($stmtMem, 'ii', $userId, $komunitasId);
mysqli_stmt_execute($stmtMem);
$myMembership = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtMem));
mysqli_stmt_close($stmtMem);

// Daftar anggota aktif (approved)
$stmtAnggota = mysqli_prepare($conn, 'SELECT u.nama, u.nim, a.jabatan FROM anggota_komunitas a JOIN users u ON a.user_id = u.id WHERE a.komunitas_id = ? AND a.status = "approved" ORDER BY u.nama ASC');
mysqli_stmt_bind_param($stmtAnggota, 'i', $komunitasId);
mysqli_stmt_execute($stmtAnggota);
$anggotaAktif = mysqli_fetch_all(mysqli_stmt_get_result($stmtAnggota), MYSQLI_ASSOC);
mysqli_stmt_close($stmtAnggota);

// Daftar kegiatan
$stmtKeg = mysqli_prepare($conn, 'SELECT judul, deskripsi, tanggal FROM kegiatan WHERE komunitas_id = ? ORDER BY tanggal DESC');
mysqli_stmt_bind_param($stmtKeg, 'i', $komunitasId);
mysqli_stmt_execute($stmtKeg);
$kegiatanList = mysqli_fetch_all(mysqli_stmt_get_result($stmtKeg), MYSQLI_ASSOC);
mysqli_stmt_close($stmtKeg);

// Daftar pengumuman
$stmtPeng = mysqli_prepare($conn, 'SELECT judul, isi, tanggal_posting FROM pengumuman WHERE komunitas_id = ? ORDER BY tanggal_posting DESC');
mysqli_stmt_bind_param($stmtPeng, 'i', $komunitasId);
mysqli_stmt_execute($stmtPeng);
$pengumumanList = mysqli_fetch_all(mysqli_stmt_get_result($stmtPeng), MYSQLI_ASSOC);
mysqli_stmt_close($stmtPeng);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($komunitas['nama_komunitas']) ?> - Portal Komunitas Mahasiswa — Universitas Esa Unggul</title>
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
    <?php if ($error !== ''): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                <div>
                    <span class="badge bg-info text-dark mb-2"><?= e($komunitas['kategori']) ?></span>
                    <h2 class="mb-1"><?= e($komunitas['nama_komunitas']) ?></h2>
                </div>
                <?php if ($role === 'mahasiswa'): ?>
                    <div>
                        <?php if (!$myMembership): ?>
                            <form method="POST" action="">
                                <button type="submit" name="gabung" class="btn btn-primary">Gabung Komunitas</button>
                            </form>
                        <?php else: ?>
                            <?php
                            $badgeClass = match ($myMembership['status']) {
                                'approved' => 'bg-success',
                                'rejected' => 'bg-danger',
                                default    => 'bg-warning text-dark',
                            };
                            ?>
                            <span class="badge <?= $badgeClass ?> fs-6">
                                Status: <?= e(ucfirst($myMembership['status'])) ?> (<?= e($myMembership['jabatan']) ?>)
                            </span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <hr>
            <h5>Deskripsi</h5>
            <p><?= nl2br(e($komunitas['deskripsi'])) ?></p>

            <h5>Visi &amp; Misi</h5>
            <p><?= nl2br(e($komunitas['visi_misi'])) ?></p>

            <h5>Struktur Pengurus</h5>
            <p class="mb-0"><?= nl2br(e($komunitas['struktur_pengurus'])) ?></p>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white"><strong>Anggota Aktif (<?= count($anggotaAktif) ?>)</strong></div>
                <div class="card-body">
                    <?php if (empty($anggotaAktif)): ?>
                        <p class="text-muted mb-0">Belum ada anggota aktif.</p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($anggotaAktif as $ag): ?>
                                <li class="list-group-item px-0">
                                    <strong><?= e($ag['nama']) ?></strong><br>
                                    <small class="text-muted"><?= e($ag['nim']) ?> &bull; <?= e($ag['jabatan']) ?></small>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white"><strong>Kegiatan Komunitas</strong></div>
                <div class="card-body">
                    <?php if (empty($kegiatanList)): ?>
                        <p class="text-muted mb-0">Belum ada kegiatan.</p>
                    <?php else: ?>
                        <?php foreach ($kegiatanList as $keg): ?>
                            <div class="mb-3 pb-2 border-bottom">
                                <h6 class="mb-1"><?= e($keg['judul']) ?></h6>
                                <small class="text-muted d-block mb-1"><?= e($keg['tanggal']) ?></small>
                                <p class="mb-0 small"><?= nl2br(e($keg['deskripsi'])) ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white"><strong>Pengumuman</strong></div>
                <div class="card-body">
                    <?php if (empty($pengumumanList)): ?>
                        <p class="text-muted mb-0">Belum ada pengumuman.</p>
                    <?php else: ?>
                        <?php foreach ($pengumumanList as $peng): ?>
                            <div class="mb-3 pb-2 border-bottom">
                                <h6 class="mb-1"><?= e($peng['judul']) ?></h6>
                                <small class="text-muted d-block mb-1"><?= e($peng['tanggal_posting']) ?></small>
                                <p class="mb-0 small"><?= nl2br(e($peng['isi'])) ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
