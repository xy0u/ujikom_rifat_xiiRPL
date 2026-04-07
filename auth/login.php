<?php
session_start();
require_once '../core/database.php';
require_once '../core/helpers.php';

// Sudah login? redirect
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['user_role'] === 'admin') {
        redirect(base_url('admin/dashboard.php'));
    } else {
        redirect(base_url('public/index.php'));
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email && $password) {
        $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);

        if ($user && password_verify($password, $user['password'])) {
            // Set session — KONSISTEN pakai user_name, user_role, user_id
            $_SESSION['user_id']     = $user['id'];
            $_SESSION['user_name']   = $user['name'];
            $_SESSION['user_email']  = $user['email'];
            $_SESSION['user_role']   = $user['role'];
            $_SESSION['user_avatar'] = $user['avatar'] ?? null;

            if ($user['role'] === 'admin') {
                redirect(base_url('admin/dashboard.php'));
            } else {
                redirect(base_url('public/index.php'));
            }
        } else {
            $error = 'Email atau password salah!';
        }
    } else {
        $error = 'Harap isi email dan password!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Kantin Digital</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('public/assets/css/auth.css') ?>">
</head>

<body class="auth-body">
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1 class="auth-logo">KANTIN</h1>
                <p class="auth-subtitle">Masuk ke akun Anda</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert--error"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" class="auth-form">
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="input" placeholder="email@contoh.com"
                        value="<?= e($_POST['email'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="input" placeholder="Masukkan password" required>
                </div>
                <button type="submit" class="btn btn--primary btn--full">Masuk</button>
            </form>

            <div class="auth-footer">
                <p>Belum punya akun? <a href="<?= base_url('auth/register.php') ?>">Daftar di sini</a></p>
            </div>
        </div>
    </div>
</body>

</html>