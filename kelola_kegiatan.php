<?php
require_once __DIR__ . '/config/koneksi.php';
require_login();

$userId = (int) $_SESSION['user_id'];
$role   = $_SESSION['role'] ?? 'mahasiswa';
$nama   = $_SESSION['nama'] ?? 'Pengguna';

if ($role !== 'admin' && $role !== 'pengurus') {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$success = '';

// Tentukan komunitas yang boleh dikelola
$managedKomunitasIds = [];
$komunitasOptions = [];

if ($role === 'admin') {
    $resKom = mysqli_query($conn, 'SELECT id, nama_komunitas FROM komunitas ORDER BY nama_komunitas ASC');
    $komunitasOptions = mysqli_fetch_all($resKom, MYSQLI_ASSOC);
    foreach ($komunitasOptions as $k) {
        $managedKomunitasIds[] = (int) $k['id'];
    }
} else {
    $stmtMgr = mysqli_prepare($conn, 'SELECT k.id, k.nama_komunitas FROM anggota_komunitas a JOIN komunitas k ON a.komunitas_id = k.id WHERE a.user_id = ? AND a.status = "approved" ORDER BY k.nama_komunitas ASC');
    mysqli_stmt_bind_param($stmtMgr, 'i', $userId);
    mysqli_stmt_execute($stmtMgr);
    $komunitasOptions = mysqli_fetch_all(mysqli_stmt_get_result($stmtMgr), MYSQLI_ASSOC);
    mysqli_stmt_close($stmtMgr);
    foreach ($komunitasOptions as $k) {
        $managedKomunitasIds[] = (int) $k['id'];
    }
}

// Proses POST CRUD Kegiatan & Pengumuman
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($managedKomunitasIds)) {
    $entity = $_POST['entity'] ?? '';
    $action = $_POST['action'] ?? '';
    $id     = (int) ($_POST['id'] ?? 0);
    $komId  = (int) ($_POST['komunitas_id'] ?? 0);

    if ($entity === 'kegiatan') {
        if ($action === 'hapus' && $id > 0) {
            if ($role === 'admin') {
                $del = mysqli_prepare($conn, 'DELETE FROM kegiatan WHERE id = ?');
                mysqli_stmt_bind_param($del, 'i', $id);
            } else {
                $placeholders = implode(',', array_fill(0, count($managedKomunitasIds), '?'));
                $types = 'i' . str_repeat('i', count($managedKomunitasIds));
                $del = mysqli_prepare($conn, "DELETE FROM kegiatan WHERE id = ? AND komunitas_id IN ($placeholders)");
                mysqli_stmt_bind_param($del, $types, $id, ...$managedKomunitasIds);
            }
            if (mysqli_stmt_execute($del)) {
                $success = 'Kegiatan berhasil dihapus.';
            } else {
                $error = 'Gagal menghapus kegiatan.';
            }
            mysqli_stmt_close($del);
        } elseif ($action === 'tambah' || $action === 'edit') {
            $judul     = trim($_POST['judul'] ?? '');
            $deskripsi = trim($_POST['deskripsi'] ?? '');
            $tanggal   = trim($_POST['tanggal'] ?? '');

            if (!in_array($komId, $managedKomunitasIds, true)) {
                $error = 'Anda tidak memiliki akses ke komunitas tersebut.';
            } elseif ($judul === '' || $deskripsi === '' || $tanggal === '') {
                $error = 'Semua field kegiatan wajib diisi.';
            } elseif ($action === 'tambah') {
                $ins = mysqli_prepare($conn, 'INSERT INTO kegiatan (komunitas_id, judul, deskripsi, tanggal) VALUES (?, ?, ?, ?)');
                mysqli_stmt_bind_param($ins, 'isss', $komId, $judul, $deskripsi, $tanggal);
                if (mysqli_stmt_execute($ins)) {
                    $success = 'Kegiatan berhasil ditambahkan.';
                } else {
                    $error = 'Gagal menambahkan kegiatan.';
                }
                mysqli_stmt_close($ins);
            } elseif ($action === 'edit' && $id > 0) {
                $upd = mysqli_prepare($conn, 'UPDATE kegiatan SET komunitas_id = ?, judul = ?, deskripsi = ?, tanggal = ? WHERE id = ?');
                mysqli_stmt_bind_param($upd, 'isssi', $komId, $judul, $deskripsi, $tanggal, $id);
                if (mysqli_stmt_execute($upd)) {
                    $success = 'Kegiatan berhasil diperbarui.';
                } else {
                    $error = 'Gagal memperbarui kegiatan.';
                }
                mysqli_stmt_close($upd);
            }
        }
    } elseif ($entity === 'pengumuman') {
        if ($action === 'hapus' && $id > 0) {
            if ($role === 'admin') {
                $del = mysqli_prepare($conn, 'DELETE FROM pengumuman WHERE id = ?');
                mysqli_stmt_bind_param($del, 'i', $id);
            } else {
                $placeholders = implode(',', array_fill(0, count($managedKomunitasIds), '?'));
                $types = 'i' . str_repeat('i', count($managedKomunitasIds));
                $del = mysqli_prepare($conn, "DELETE FROM pengumuman WHERE id = ? AND komunitas_id IN ($placeholders)");
                mysqli_stmt_bind_param($del, $types, $id, ...$managedKomunitasIds);
            }
            if (mysqli_stmt_execute($del)) {
                $success = 'Pengumuman berhasil dihapus.';
            } else {
                $error = 'Gagal menghapus pengumuman.';
            }
            mysqli_stmt_close($del);
        } elseif ($action === 'tambah' || $action === 'edit') {
            $judul = trim($_POST['judul'] ?? '');
            $isi   = trim($_POST['isi'] ?? '');

            if (!in_array($komId, $managedKomunitasIds, true)) {
                $error = 'Anda tidak memiliki akses ke komunitas tersebut.';
            } elseif ($judul === '' || $isi === '') {
                $error = 'Judul dan isi pengumuman wajib diisi.';
            } elseif ($action === 'tambah') {
                $ins = mysqli_prepare($conn, 'INSERT INTO pengumuman (komunitas_id, judul, isi, tanggal_posting) VALUES (?, ?, ?, NOW())');
                mysqli_stmt_bind_param($ins, 'iss', $komId, $judul, $isi);
                if (mysqli_stmt_execute($ins)) {
                    $success = 'Pengumuman berhasil ditambahkan.';
                } else {
                    $error = 'Gagal menambahkan pengumuman.';
                }
                mysqli_stmt_close($ins);
            } elseif ($action === 'edit' && $id > 0) {
                $upd = mysqli_prepare($conn, 'UPDATE pengumuman SET komunitas_id = ?, judul = ?, isi = ? WHERE id = ?');
                mysqli_stmt_bind_param($upd, 'issi', $komId, $judul, $isi, $id);
                if (mysqli_stmt_execute($upd)) {
                    $success = 'Pengumuman berhasil diperbarui.';
                } else {
                    $error = 'Gagal memperbarui pengumuman.';
                }
                mysqli_stmt_close($upd);
            }
        }
    }
}

// Ambil data edit jika ada
$editKeg = null;
if (isset($_GET['edit_kegiatan']) && !empty($managedKomunitasIds)) {
    $ekId = (int) $_GET['edit_kegiatan'];
    $stmtEk = mysqli_prepare($conn, 'SELECT * FROM kegiatan WHERE id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmtEk, 'i', $ekId);
    mysqli_stmt_execute($stmtEk);
    $rowEk = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtEk));
    mysqli_stmt_close($stmtEk);
    if ($rowEk && in_array((int) $rowEk['komunitas_id'], $managedKomunitasIds, true)) {
        $editKeg = $rowEk;
    }
}

$editPeng = null;
if (isset($_GET['edit_pengumuman']) && !empty($managedKomunitasIds)) {
    $epId = (int) $_GET['edit_pengumuman'];
    $stmtEp = mysqli_prepare($conn, 'SELECT * FROM pengumuman WHERE id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmtEp, 'i', $epId);
    mysqli_stmt_execute($stmtEp);
    $rowEp = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtEp));
    mysqli_stmt_close($stmtEp);
    if ($rowEp && in_array((int) $rowEp['komunitas_id'], $managedKomunitasIds, true)) {
        $editPeng = $rowEp;
    }
}

// Ambil daftar kegiatan & pengumuman sesuai hak akses
$kegiatanList = [];
$pengumumanList = [];
if (!empty($managedKomunitasIds)) {
    $placeholders = implode(',', array_fill(0, count($managedKomunitasIds), '?'));
    $types = str_repeat('i', count($managedKomunitasIds));

    $stmtKeg = mysqli_prepare($conn, "SELECT kg.*, k.nama_komunitas FROM kegiatan kg JOIN komunitas k ON kg.komunitas_id = k.id WHERE kg.komunitas_id IN ($placeholders) ORDER BY kg.tanggal DESC");
    mysqli_stmt_bind_param($stmtKeg, $types, ...$managedKomunitasIds);
    mysqli_stmt_execute($stmtKeg);
    $kegiatanList = mysqli_fetch_all(mysqli_stmt_get_result($stmtKeg), MYSQLI_ASSOC);
    mysqli_stmt_close($stmtKeg);

    $stmtPeng = mysqli_prepare($conn, "SELECT p.*, k.nama_komunitas FROM pengumuman p JOIN komunitas k ON p.komunitas_id = k.id WHERE p.komunitas_id IN ($placeholders) ORDER BY p.tanggal_posting DESC");
    mysqli_stmt_bind_param($stmtPeng, $types, ...$managedKomunitasIds);
    mysqli_stmt_execute($stmtPeng);
    $pengumumanList = mysqli_fetch_all(mysqli_stmt_get_result($stmtPeng), MYSQLI_ASSOC);
    mysqli_stmt_close($stmtPeng);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kegiatan &amp; Pengumuman - Portal Komunitas Mahasiswa — Universitas Esa Unggul</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">Portal Komunitas Mahasiswa — Universitas Esa Unggul</a>
        <div class="d-flex align-items-center gap-2">
            <span class="text-white small"><?= e($nama) ?> (<?= e(ucfirst($role)) ?>)</span>
            <a href="kegiatan_pengumuman.php" class="btn btn-outline-light btn-sm">Lihat Publikasi</a>
            <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
            <a href="logout.php" class="btn btn-light btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container py-4 flex-grow-1">
    <h3 class="mb-3">Kelola Kegiatan &amp; Pengumuman</h3>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>

    <?php if (empty($managedKomunitasIds)): ?>
        <div class="alert alert-warning">Anda belum terhubung ke komunitas manapun.</div>
    <?php else: ?>
        <div class="row g-4 mb-4">
            <!-- FORM KEGIATAN -->
            <div class="col-md-6">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-white">
                        <strong><?= $editKeg ? 'Edit Kegiatan' : 'Tambah Kegiatan' ?></strong>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="kelola_kegiatan.php">
                            <input type="hidden" name="entity" value="kegiatan">
                            <input type="hidden" name="action" value="<?= $editKeg ? 'edit' : 'tambah' ?>">
                            <?php if ($editKeg): ?>
                                <input type="hidden" name="id" value="<?= (int) $editKeg['id'] ?>">
                            <?php endif; ?>
                            <div class="mb-2">
                                <label class="form-label">Komunitas</label>
                                <select name="komunitas_id" class="form-select" required>
                                    <?php foreach ($komunitasOptions as $kom): ?>
                                        <option value="<?= (int) $kom['id'] ?>" <?= ((int) ($editKeg['komunitas_id'] ?? 0) === (int) $kom['id']) ? 'selected' : '' ?>>
                                            <?= e($kom['nama_komunitas']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Judul Kegiatan</label>
                                <input type="text" name="judul" class="form-control" value="<?= e($editKeg['judul'] ?? '') ?>" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Tanggal</label>
                                <input type="date" name="tanggal" class="form-control" value="<?= e($editKeg['tanggal'] ?? '') ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Deskripsi</label>
                                <textarea name="deskripsi" class="form-control" rows="3" required><?= e($editKeg['deskripsi'] ?? '') ?></textarea>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary btn-sm"><?= $editKeg ? 'Simpan Perubahan' : 'Tambah Kegiatan' ?></button>
                                <?php if ($editKeg): ?>
                                    <a href="kelola_kegiatan.php" class="btn btn-secondary btn-sm">Batal</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- FORM PENGUMUMAN -->
            <div class="col-md-6">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-white">
                        <strong><?= $editPeng ? 'Edit Pengumuman' : 'Tambah Pengumuman' ?></strong>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="kelola_kegiatan.php">
                            <input type="hidden" name="entity" value="pengumuman">
                            <input type="hidden" name="action" value="<?= $editPeng ? 'edit' : 'tambah' ?>">
                            <?php if ($editPeng): ?>
                                <input type="hidden" name="id" value="<?= (int) $editPeng['id'] ?>">
                            <?php endif; ?>
                            <div class="mb-2">
                                <label class="form-label">Komunitas</label>
                                <select name="komunitas_id" class="form-select" required>
                                    <?php foreach ($komunitasOptions as $kom): ?>
                                        <option value="<?= (int) $kom['id'] ?>" <?= ((int) ($editPeng['komunitas_id'] ?? 0) === (int) $kom['id']) ? 'selected' : '' ?>>
                                            <?= e($kom['nama_komunitas']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Judul Pengumuman</label>
                                <input type="text" name="judul" class="form-control" value="<?= e($editPeng['judul'] ?? '') ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Isi Pengumuman</label>
                                <textarea name="isi" class="form-control" rows="5" required><?= e($editPeng['isi'] ?? '') ?></textarea>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary btn-sm"><?= $editPeng ? 'Simpan Perubahan' : 'Tambah Pengumuman' ?></button>
                                <?php if ($editPeng): ?>
                                    <a href="kelola_kegiatan.php" class="btn btn-secondary btn-sm">Batal</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- TABEL KEGIATAN -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white"><strong>Daftar Kegiatan</strong></div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Judul</th>
                            <th>Komunitas</th>
                            <th>Tanggal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($kegiatanList)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">Belum ada kegiatan.</td></tr>
                        <?php else: ?>
                            <?php foreach ($kegiatanList as $keg): ?>
                                <tr>
                                    <td><?= e($keg['judul']) ?></td>
                                    <td><?= e($keg['nama_komunitas']) ?></td>
                                    <td><?= e($keg['tanggal']) ?></td>
                                    <td class="d-flex gap-2">
                                        <a href="kelola_kegiatan.php?edit_kegiatan=<?= (int) $keg['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                                        <form method="POST" action="kelola_kegiatan.php" onsubmit="return confirm('Hapus kegiatan ini?');">
                                            <input type="hidden" name="entity" value="kegiatan">
                                            <input type="hidden" name="action" value="hapus">
                                            <input type="hidden" name="id" value="<?= (int) $keg['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TABEL PENGUMUMAN -->
        <div class="card shadow-sm">
            <div class="card-header bg-white"><strong>Daftar Pengumuman</strong></div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Judul</th>
                            <th>Komunitas</th>
                            <th>Tanggal Posting</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pengumumanList)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">Belum ada pengumuman.</td></tr>
                        <?php else: ?>
                            <?php foreach ($pengumumanList as $peng): ?>
                                <tr>
                                    <td><?= e($peng['judul']) ?></td>
                                    <td><?= e($peng['nama_komunitas']) ?></td>
                                    <td><?= e($peng['tanggal_posting']) ?></td>
                                    <td class="d-flex gap-2">
                                        <a href="kelola_kegiatan.php?edit_pengumuman=<?= (int) $peng['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                                        <form method="POST" action="kelola_kegiatan.php" onsubmit="return confirm('Hapus pengumuman ini?');">
                                            <input type="hidden" name="entity" value="pengumuman">
                                            <input type="hidden" name="action" value="hapus">
                                            <input type="hidden" name="id" value="<?= (int) $peng['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<footer class="bg-white border-top py-3 mt-auto">
    <div class="container text-center text-muted small">
        &copy; <?= date('Y') ?> Portal Komunitas Mahasiswa — Universitas Esa Unggul
    </div>
</footer>
</body>
</html>
