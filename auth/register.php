<?php
session_start();
require_once '../core/database.php';
require_once '../core/helpers.php';

// Jika sudah login, tendang ke index
if (isset($_SESSION['user_id'])) {
    redirect(base_url('public/index.php'));
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
     $name     = sanitize($_POST['name'] ?? '');
     $email    = sanitize($_POST['email'] ?? '');
     $password = $_POST['password'] ?? '';
     $confirm  = $_POST['confirm_password'] ?? '';

     // 1. Validasi field kosong
     if (!$name || !$email || !$password || !$confirm) {
          $error = 'Harap isi semua kolom yang wajib!';
     } 
     // 2. Validasi kecocokan password
     elseif ($password !== $confirm) {
          $error = 'Konfirmasi password tidak cocok!';
     } 
     else {
          // 3. Pengecekan Email (MENGGUNAKAN PREPARED STATEMENT AGAR AMAN)
          $checkStmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
          mysqli_stmt_bind_param($checkStmt, 's', $email);
          mysqli_stmt_execute($checkStmt);
          mysqli_stmt_store_result($checkStmt);
          
          if (mysqli_stmt_num_rows($checkStmt) > 0) {
               $error = 'Email sudah terdaftar! Silakan gunakan email lain.';
          } else {
               // 4. Hashing Password & Insert Data
               $hashed = password_hash($password, PASSWORD_DEFAULT);
               
               $insertStmt = mysqli_prepare($conn, "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'customer')");
               mysqli_stmt_bind_param($insertStmt, 'sss', $name, $email, $hashed);
               
               if (mysqli_stmt_execute($insertStmt)) {
                    $success = 'Pendaftaran berhasil! Silakan login.';
                    // Bersihkan form setelah berhasil
                    $_POST = [];
               } else {
                    $error = 'Terjadi kesalahan sistem saat mendaftar.';
               }
               mysqli_stmt_close($insertStmt);
          }
          mysqli_stmt_close($checkStmt);
     }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
     <meta charset="UTF-8">
     <meta name="viewport" content="width=device-width, initial-scale=1.0">
     <title>Daftar — Kantin Digital</title>
     <link rel="preconnect" href="https://fonts.googleapis.com">
     <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600;700&display=swap" rel="stylesheet">
     <link rel="stylesheet" href="<?= base_url('public/assets/css/auth.css') ?>">
</head>

<body class="auth-body">
     <div class="auth-container">
          <div class="auth-card">
               <div class="auth-header">
                   <h1 class="auth-logo">KANTIN</h1>
                   <p class="auth-subtitle">Buat Akun Baru</p>
               </div>

               <?php if ($error): ?>
                    <div class="alert alert--error"><?= e($error) ?></div>
               <?php endif; ?>
               
               <?php if ($success): ?>
                    <div class="alert alert--success"><?= e($success) ?></div>
               <?php endif; ?>

               <form method="POST" class="auth-form">
                    <div class="form-group">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="name" class="input" placeholder="Masukkan nama Anda" value="<?= e($_POST['name'] ?? '') ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="input" placeholder="email@contoh.com" value="<?= e($_POST['email'] ?? '') ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="input" placeholder="Minimal 6 karakter" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Konfirmasi Password</label>
                        <input type="password" name="confirm_password" class="input" placeholder="Ulangi password" required>
                    </div>
                    
                    <button type="submit" class="btn btn--primary btn--full" <?= $success ? 'disabled' : '' ?>>Daftar Sekarang</button>
               </form>

               <div class="auth-footer" style="margin-top: 20px;">
                    <p>Sudah punya akun? <a href="<?= base_url('auth/login.php') ?>">Masuk di sini</a></p>
                    <p style="margin-top: 10px;"><a href="<?= base_url('public/index.php') ?>">← Kembali ke Beranda</a></p>
               </div>
          </div>
     </div>
</body>
</html>