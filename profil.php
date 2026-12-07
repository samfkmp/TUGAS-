<?php
require_once __DIR__ . '/config/koneksi.php';
require_login();

$userId = (int) $_SESSION['user_id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = trim($_POST['nama'] ?? '');
    $nim      = trim($_POST['nim'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($nama === '' || $nim === '' || $email === '') {
        $error = 'Nama, NIM, dan Email wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } else {
        $cek = mysqli_prepare($conn, 'SELECT id FROM users WHERE (email = ? OR nim = ?) AND id != ? LIMIT 1');
        mysqli_stmt_bind_param($cek, 'ssi', $email, $nim, $userId);
        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);

        if (mysqli_stmt_num_rows($cek) > 0) {
            $error = 'Email atau NIM sudah digunakan akun lain.';
        } else {
            if ($password !== '') {
                if (strlen($password) < 6) {
                    $error = 'Password baru minimal 6 karakter.';
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $upd = mysqli_prepare($conn, 'UPDATE users SET nama = ?, nim = ?, email = ?, password = ? WHERE id = ?');
                    mysqli_stmt_bind_param($upd, 'ssssi', $nama, $nim, $email, $hash, $userId);
                }
            } else {
                $upd = mysqli_prepare($conn, 'UPDATE users SET nama = ?, nim = ?, email = ? WHERE id = ?');
                mysqli_stmt_bind_param($upd, 'sssi', $nama, $nim, $email, $userId);
            }

            if ($error === '' && isset($upd)) {
                if (mysqli_stmt_execute($upd)) {
                    $_SESSION['nama']  = $nama;
                    $_SESSION['nim']   = $nim;
                    $_SESSION['email'] = $email;
                    $success = 'Profil berhasil diperbarui.';
                } else {
                    $error = 'Gagal memperbarui profil.';
                }
                mysqli_stmt_close($upd);
            }
        }
        mysqli_stmt_close($cek);
    }
}

$stmt = mysqli_prepare($conn, 'SELECT nama, nim, email, role FROM users WHERE id = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - Portal Komunitas Mahasiswa — Universitas Esa Unggul</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">Portal Komunitas Mahasiswa — Universitas Esa Unggul</a>
        <div class="d-flex gap-2">
            <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
            <a href="logout.php" class="btn btn-light btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h4 class="card-title mb-3">Profil Saya</h4>
                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger"><?= e($error) ?></div>
                    <?php endif; ?>
                    <?php if ($success !== ''): ?>
                        <div class="alert alert-success"><?= e($success) ?></div>
                    <?php endif; ?>
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label">Nama Lengkap</label>
                            <input type="text" name="nama" class="form-control" value="<?= e($user['nama'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">NIM</label>
                            <input type="text" name="nim" class="form-control" value="<?= e($user['nim'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" value="<?= e($user['email'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Role</label>
                            <input type="text" class="form-control" value="<?= e(ucfirst($user['role'] ?? '')) ?>" disabled>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password Baru (opsional)</label>
                            <input type="password" name="password" class="form-control" placeholder="Kosongkan jika tidak ingin mengubah">
                        </div>
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
