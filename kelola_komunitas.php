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
$allowedKategori = ['ORMAWA', 'UKM', 'Networking'];

// ==========================================
// LOGIKA ADMIN: CRUD KOMUNITAS
// ==========================================
if ($role === 'admin') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';

        if ($action === 'tambah' || $action === 'edit') {
            $id        = (int) ($_POST['id'] ?? 0);
            $namaKom   = trim($_POST['nama_komunitas'] ?? '');
            $kategori  = trim($_POST['kategori'] ?? '');
            $deskripsi = trim($_POST['deskripsi'] ?? '');
            $visiMisi  = trim($_POST['visi_misi'] ?? '');
            $struktur  = trim($_POST['struktur_pengurus'] ?? '');

            if ($namaKom === '' || !in_array($kategori, $allowedKategori, true) || $deskripsi === '' || $visiMisi === '' || $struktur === '') {
                $error = 'Semua field komunitas wajib diisi dengan benar.';
            } elseif ($action === 'tambah') {
                $stmt = mysqli_prepare($conn, 'INSERT INTO komunitas (nama_komunitas, kategori, deskripsi, visi_misi, struktur_pengurus) VALUES (?, ?, ?, ?, ?)');
                mysqli_stmt_bind_param($stmt, 'sssss', $namaKom, $kategori, $deskripsi, $visiMisi, $struktur);
                if (mysqli_stmt_execute($stmt)) {
                    $success = 'Komunitas berhasil ditambahkan.';
                } else {
                    $error = 'Gagal menambahkan komunitas.';
                }
                mysqli_stmt_close($stmt);
            } elseif ($action === 'edit' && $id > 0) {
                $stmt = mysqli_prepare($conn, 'UPDATE komunitas SET nama_komunitas = ?, kategori = ?, deskripsi = ?, visi_misi = ?, struktur_pengurus = ? WHERE id = ?');
                mysqli_stmt_bind_param($stmt, 'sssssi', $namaKom, $kategori, $deskripsi, $visiMisi, $struktur, $id);
                if (mysqli_stmt_execute($stmt)) {
                    $success = 'Komunitas berhasil diperbarui.';
                } else {
                    $error = 'Gagal memperbarui komunitas.';
                }
                mysqli_stmt_close($stmt);
            }
        } elseif ($action === 'hapus') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id > 0) {
                $stmt = mysqli_prepare($conn, 'DELETE FROM komunitas WHERE id = ?');
                mysqli_stmt_bind_param($stmt, 'i', $id);
                if (mysqli_stmt_execute($stmt)) {
                    $success = 'Komunitas berhasil dihapus.';
                } else {
                    $error = 'Gagal menghapus komunitas.';
                }
                mysqli_stmt_close($stmt);
            }
        }
    }

    $editData = null;
    if (isset($_GET['edit'])) {
        $editId = (int) $_GET['edit'];
        $stmtEdit = mysqli_prepare($conn, 'SELECT * FROM komunitas WHERE id = ? LIMIT 1');
        mysqli_stmt_bind_param($stmtEdit, 'i', $editId);
        mysqli_stmt_execute($stmtEdit);
        $editData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtEdit));
        mysqli_stmt_close($stmtEdit);
    }

    $resAll = mysqli_query($conn, 'SELECT * FROM komunitas ORDER BY id DESC');
    $komunitasList = mysqli_fetch_all($resAll, MYSQLI_ASSOC);
}

// ==========================================
// LOGIKA PENGURUS: EDIT KOMUNITAS & KELOLA ANGGOTA
// ==========================================
$managedKomunitas = null;
$anggotaList = [];
if ($role === 'pengurus') {
    $stmtMgr = mysqli_prepare($conn, 'SELECT k.* FROM anggota_komunitas a JOIN komunitas k ON a.komunitas_id = k.id WHERE a.user_id = ? AND a.status = "approved" LIMIT 1');
    mysqli_stmt_bind_param($stmtMgr, 'i', $userId);
    mysqli_stmt_execute($stmtMgr);
    $managedKomunitas = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtMgr));
    mysqli_stmt_close($stmtMgr);

    if ($managedKomunitas) {
        $komId = (int) $managedKomunitas['id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';

            if ($action === 'edit_komunitas') {
                $namaKom   = trim($_POST['nama_komunitas'] ?? '');
                $kategori  = trim($_POST['kategori'] ?? '');
                $deskripsi = trim($_POST['deskripsi'] ?? '');
                $visiMisi  = trim($_POST['visi_misi'] ?? '');
                $struktur  = trim($_POST['struktur_pengurus'] ?? '');

                if ($namaKom === '' || !in_array($kategori, $allowedKategori, true) || $deskripsi === '' || $visiMisi === '' || $struktur === '') {
                    $error = 'Semua field komunitas wajib diisi.';
                } else {
                    $upd = mysqli_prepare($conn, 'UPDATE komunitas SET nama_komunitas = ?, kategori = ?, deskripsi = ?, visi_misi = ?, struktur_pengurus = ? WHERE id = ?');
                    mysqli_stmt_bind_param($upd, 'sssssi', $namaKom, $kategori, $deskripsi, $visiMisi, $struktur, $komId);
                    if (mysqli_stmt_execute($upd)) {
                        $success = 'Informasi komunitas berhasil diperbarui.';
                        $managedKomunitas['nama_komunitas'] = $namaKom;
                        $managedKomunitas['kategori'] = $kategori;
                        $managedKomunitas['deskripsi'] = $deskripsi;
                        $managedKomunitas['visi_misi'] = $visiMisi;
                        $managedKomunitas['struktur_pengurus'] = $struktur;
                    } else {
                        $error = 'Gagal memperbarui informasi komunitas.';
                    }
                    mysqli_stmt_close($upd);
                }
            } elseif ($action === 'update_anggota') {
                $anggotaId = (int) ($_POST['anggota_id'] ?? 0);
                $status    = $_POST['status'] ?? 'pending';
                $jabatan   = trim($_POST['jabatan'] ?? 'Anggota');
                $allowedStatus = ['pending', 'approved', 'rejected'];

                if ($anggotaId > 0 && in_array($status, $allowedStatus, true) && $jabatan !== '') {
                    $updAng = mysqli_prepare($conn, 'UPDATE anggota_komunitas SET status = ?, jabatan = ? WHERE id = ? AND komunitas_id = ?');
                    mysqli_stmt_bind_param($updAng, 'ssii', $status, $jabatan, $anggotaId, $komId);
                    if (mysqli_stmt_execute($updAng)) {
                        $success = 'Data anggota berhasil diperbarui.';
                    } else {
                        $error = 'Gagal memperbarui data anggota.';
                    }
                    mysqli_stmt_close($updAng);
                }
            } elseif ($action === 'hapus_anggota') {
                $anggotaId = (int) ($_POST['anggota_id'] ?? 0);
                if ($anggotaId > 0) {
                    $delAng = mysqli_prepare($conn, 'DELETE FROM anggota_komunitas WHERE id = ? AND komunitas_id = ? AND user_id != ?');
                    mysqli_stmt_bind_param($delAng, 'iii', $anggotaId, $komId, $userId);
                    if (mysqli_stmt_execute($delAng)) {
                        $success = 'Anggota berhasil dikeluarkan dari komunitas.';
                    } else {
                        $error = 'Gagal mengeluarkan anggota.';
                    }
                    mysqli_stmt_close($delAng);
                }
            }
        }

        $stmtAng = mysqli_prepare($conn, 'SELECT a.id, a.user_id, a.jabatan, a.status, u.nama, u.nim, u.email FROM anggota_komunitas a JOIN users u ON a.user_id = u.id WHERE a.komunitas_id = ? ORDER BY FIELD(a.status, "pending", "approved", "rejected"), u.nama ASC');
        mysqli_stmt_bind_param($stmtAng, 'i', $komId);
        mysqli_stmt_execute($stmtAng);
        $anggotaList = mysqli_fetch_all(mysqli_stmt_get_result($stmtAng), MYSQLI_ASSOC);
        mysqli_stmt_close($stmtAng);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Komunitas - Portal Komunitas Mahasiswa — Universitas Esa Unggul</title>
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
    <h3 class="mb-3">Kelola Komunitas</h3>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>

    <?php if ($role === 'admin'): ?>
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <strong><?= $editData ? 'Edit Komunitas' : 'Tambah Komunitas Baru' ?></strong>
            </div>
            <div class="card-body">
                <form method="POST" action="kelola_komunitas.php">
                    <input type="hidden" name="action" value="<?= $editData ? 'edit' : 'tambah' ?>">
                    <?php if ($editData): ?>
                        <input type="hidden" name="id" value="<?= (int) $editData['id'] ?>">
                    <?php endif; ?>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Nama Komunitas</label>
                            <input type="text" name="nama_komunitas" class="form-control" value="<?= e($editData['nama_komunitas'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Kategori</label>
                            <select name="kategori" class="form-select" required>
                                <?php foreach ($allowedKategori as $kat): ?>
                                    <option value="<?= e($kat) ?>" <?= ($editData['kategori'] ?? '') === $kat ? 'selected' : '' ?>><?= e($kat) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Deskripsi</label>
                            <textarea name="deskripsi" class="form-control" rows="2" required><?= e($editData['deskripsi'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Visi &amp; Misi</label>
                            <textarea name="visi_misi" class="form-control" rows="3" required><?= e($editData['visi_misi'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Struktur Pengurus</label>
                            <textarea name="struktur_pengurus" class="form-control" rows="3" required><?= e($editData['struktur_pengurus'] ?? '') ?></textarea>
                        </div>
                        <div class="col-12 d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><?= $editData ? 'Simpan Perubahan' : 'Tambah Komunitas' ?></button>
                            <?php if ($editData): ?>
                                <a href="kelola_komunitas.php" class="btn btn-secondary">Batal</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white"><strong>Daftar Komunitas</strong></div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Nama Komunitas</th>
                            <th>Kategori</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($komunitasList as $kom): ?>
                            <tr>
                                <td><?= e($kom['nama_komunitas']) ?></td>
                                <td><span class="badge bg-info text-dark"><?= e($kom['kategori']) ?></span></td>
                                <td class="d-flex gap-2">
                                    <a href="detail_komunitas.php?id=<?= (int) $kom['id'] ?>" class="btn btn-sm btn-outline-secondary">Detail</a>
                                    <a href="kelola_komunitas.php?edit=<?= (int) $kom['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                                    <form method="POST" action="kelola_komunitas.php" onsubmit="return confirm('Hapus komunitas ini?');">
                                        <input type="hidden" name="action" value="hapus">
                                        <input type="hidden" name="id" value="<?= (int) $kom['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif ($role === 'pengurus'): ?>
        <?php if (!$managedKomunitas): ?>
            <div class="alert alert-warning">Akun pengurus Anda belum terhubung ke komunitas manapun.</div>
        <?php else: ?>
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white"><strong>Edit Informasi Komunitas: <?= e($managedKomunitas['nama_komunitas']) ?></strong></div>
                <div class="card-body">
                    <form method="POST" action="kelola_komunitas.php">
                        <input type="hidden" name="action" value="edit_komunitas">
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label">Nama Komunitas</label>
                                <input type="text" name="nama_komunitas" class="form-control" value="<?= e($managedKomunitas['nama_komunitas']) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Kategori</label>
                                <select name="kategori" class="form-select" required>
                                    <?php foreach ($allowedKategori as $kat): ?>
                                        <option value="<?= e($kat) ?>" <?= $managedKomunitas['kategori'] === $kat ? 'selected' : '' ?>><?= e($kat) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Deskripsi</label>
                                <textarea name="deskripsi" class="form-control" rows="2" required><?= e($managedKomunitas['deskripsi']) ?></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Visi &amp; Misi</label>
                                <textarea name="visi_misi" class="form-control" rows="3" required><?= e($managedKomunitas['visi_misi']) ?></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Struktur Pengurus</label>
                                <textarea name="struktur_pengurus" class="form-control" rows="3" required><?= e($managedKomunitas['struktur_pengurus']) ?></textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">Simpan Perubahan Komunitas</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header bg-white"><strong>Kelola Anggota Komunitas</strong></div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Nama</th>
                                <th>NIM</th>
                                <th>Jabatan</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($anggotaList)): ?>
                                <tr><td colspan="5" class="text-center text-muted py-3">Belum ada anggota atau pendaftar.</td></tr>
                            <?php else: ?>
                                <?php foreach ($anggotaList as $ag): ?>
                                    <tr>
                                        <td><?= e($ag['nama']) ?></td>
                                        <td><?= e($ag['nim']) ?></td>
                                        <td>
                                            <form method="POST" action="kelola_komunitas.php" class="d-flex gap-2 align-items-center">
                                                <input type="hidden" name="action" value="update_anggota">
                                                <input type="hidden" name="anggota_id" value="<?= (int) $ag['id'] ?>">
                                                <input type="text" name="jabatan" class="form-control form-control-sm" value="<?= e($ag['jabatan']) ?>" required>
                                        </td>
                                        <td>
                                                <select name="status" class="form-select form-select-sm">
                                                    <option value="pending" <?= $ag['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                                    <option value="approved" <?= $ag['status'] === 'approved' ? 'selected' : '' ?>>Approved</option>
                                                    <option value="rejected" <?= $ag['status'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                                                </select>
                                        </td>
                                        <td class="d-flex gap-1">
                                                <button type="submit" class="btn btn-sm btn-primary">Simpan</button>
                                            </form>
                                            <?php if ((int) $ag['user_id'] !== $userId): ?>
                                                <form method="POST" action="kelola_komunitas.php" onsubmit="return confirm('Keluarkan anggota ini?');">
                                                    <input type="hidden" name="action" value="hapus_anggota">
                                                    <input type="hidden" name="anggota_id" value="<?= (int) $ag['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger">Keluarkan</button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
</body>
</html>
