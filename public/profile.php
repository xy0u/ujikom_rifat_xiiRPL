<?php
session_start();
require '../core/database.php';
require '../core/helpers.php';

// Pastikan fungsi requireLogin() ada atau gunakan fallback
if (!function_exists('requireLogin')) {
    if (!isset($_SESSION['user_id'])) {
        redirect(base_url('auth/login.php?redirect=' . urlencode(base_url('public/profile.php'))));
    }
} else {
    requireLogin();
}

$user_id = (int) $_SESSION['user_id'];

// Ambil data user dari database
$userQuery = mysqli_query($conn, "SELECT * FROM users WHERE id=$user_id");
if (!$userQuery || mysqli_num_rows($userQuery) === 0) {
    // Jika user tidak ditemukan di DB (misal dihapus admin), paksa logout
    redirect(base_url('auth/logout.php'));
}
$user = mysqli_fetch_assoc($userQuery);

// Ambil statistik pesanan
$order_count = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) as c FROM orders WHERE user_id=$user_id")
)['c'] ?? 0;

$total_spent = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COALESCE(SUM(total),0) as s FROM orders WHERE user_id=$user_id AND LOWER(status)='paid'")
)['s'] ?? 0;

$flash = function_exists('getFlash') ? getFlash() : null;

// Fungsi fallback jika belum ada
if (!function_exists('e')) {
    function e($string) { return htmlspecialchars((string)$string, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('formatDate')) {
    function formatDate($date) { return date('d F Y', strtotime($date)); }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya — Kantin Digital</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600;700&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/public.css') : '/assets/css/public.css' ?>">
    
    <style>
        :root {
            --bg-body: #0d0f14;
            --bg-surface: #13161e;
            --border-color: #ffffff15;
            --text-main: #f3f4f6;
            --text-muted: #9ca3af;
            --accent-color: #f97316;
            --danger-color: #ef4444;
        }

        body { background: var(--bg-body); color: var(--text-main); font-family: 'DM Sans', sans-serif; }
        
        .profile-page { max-width: 680px; margin: 0 auto; padding: 40px 24px; min-height: 80vh;}
        
        /* Header Title */
        .page-header { margin-bottom: 32px; text-align: center; }
        .page-title { font-family: 'Space Grotesk', sans-serif; font-size: 32px; font-weight: 700; color: #fff; margin-bottom: 8px; }
        .page-subtitle { color: var(--text-muted); font-size: 15px; }

        /* Card Style */
        .profile-card { 
            background: var(--bg-surface); 
            border: 1px solid var(--border-color); 
            border-radius: 20px; 
            overflow: hidden; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }
        
        /* Profile Header Area */
        .profile-header { 
            padding: 40px 32px; 
            display: flex; 
            gap: 32px; 
            align-items: center; 
            border-bottom: 1px solid var(--border-color); 
            flex-wrap: wrap; 
            background: linear-gradient(180deg, rgba(249, 115, 22, 0.05) 0%, transparent 100%);
        }
        
        .avatar-wrap { position: relative; flex-shrink: 0; }
        
        /* Avatar Inisial Saja (Upload dihapus) */
        .avatar-initial { 
            width: 90px; 
            height: 90px; 
            border-radius: 50%; 
            background: linear-gradient(135deg, var(--accent-color), #fb923c); 
            color: #fff; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-size: 36px; 
            font-weight: 700;
            font-family: 'Space Grotesk', sans-serif;
            box-shadow: 0 0 0 4px rgba(249, 115, 22, 0.2);
        }
        
        .profile-info { flex: 1; min-width: 200px; }
        .profile-name { font-family: 'Space Grotesk', sans-serif; font-size: 24px; font-weight: 700; margin-bottom: 6px; color: #fff; }
        .profile-email { color: var(--text-muted); font-size: 15px; margin-bottom: 12px; }
        
        /* Role Badge */
        .role-badge {
            display: inline-block; padding: 4px 12px; border-radius: 100px; font-size: 11px; font-weight: 700; 
            letter-spacing: .05em; text-transform: uppercase; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2);
        }
        .role-admin { background: rgba(59, 130, 246, 0.2); color: #3b82f6; border-color: rgba(59, 130, 246, 0.3); }
        
        /* Stats */
        .profile-stats { display: flex; gap: 32px; margin-top: 20px; }
        .profile-stat__value { font-family: 'Space Grotesk', sans-serif; font-size: 22px; font-weight: 700; color: #fff; line-height: 1.2;}
        .profile-stat__label { font-size: 12px; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em; margin-top: 4px;}
        
        /* Details List */
        .profile-body { padding: 16px 32px; }
        .info-row { display: flex; justify-content: space-between; align-items: center; padding: 16px 0; border-bottom: 1px dashed var(--border-color); }
        .info-row:last-child { border-bottom: none; }
        .info-label { color: var(--text-muted); font-size: 14px; }
        .info-value { font-weight: 600; font-size: 15px; color: #fff; text-align: right; }
        
        /* Action Buttons */
        .profile-actions { padding: 24px 32px 32px; display: flex; flex-direction: column; gap: 12px; background: rgba(0,0,0,0.2); border-top: 1px solid var(--border-color); }
        
        .btn-block { display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; padding: 14px; border-radius: 12px; font-family: 'Space Grotesk', sans-serif; font-weight: 600; font-size: 15px; text-decoration: none; cursor: pointer; border: none; transition: all 0.2s; }
        
        .btn-primary { background: var(--accent-color); color: #fff; }
        .btn-primary:hover { background: #ea6a0f; transform: translateY(-2px); }
        
        .btn-outline { background: transparent; border: 1px solid var(--border-color); color: #fff; }
        .btn-outline:hover { background: rgba(255,255,255,0.05); }
        
        .btn-danger { background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.3); color: var(--danger-color); }
        .btn-danger:hover { background: var(--danger-color); color: #fff; }

        /* Alerts */
        .alert { padding: 14px 20px; border-radius: 12px; margin-bottom: 24px; font-size: 14px; font-weight: 500; display: flex; align-items: center; gap: 12px; }
        .alert--success { background: rgba(34, 197, 94, 0.15); border: 1px solid rgba(34, 197, 94, 0.3); color: #4ade80; }
        .alert--error { background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.3); color: #f87171; }

        @media (max-width: 640px) {
            .profile-header { flex-direction: column; text-align: center; }
            .profile-stats { justify-content: center; }
            .info-row { flex-direction: column; align-items: flex-start; gap: 8px; }
            .info-value { text-align: left; }
        }
    </style>
</head>
<body>

<?php if(file_exists('../components/navbar.php')) include '../components/navbar.php'; ?>

<main class="section">
    <div class="profile-page">

        <div class="page-header">
            <h1 class="page-title">Profil Akun</h1>
            <p class="page-subtitle">Informasi detail akun Kantin Digital Anda</p>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert--<?= $flash['type'] ?>">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <?= $flash['type'] === 'success' 
                        ? '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>' 
                        : '<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>' ?>
                </svg>
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <div class="profile-card">
            
            <div class="profile-header">
                <div class="avatar-wrap">
                    <div class="avatar-initial" title="<?= e($user['name']) ?>">
                        <?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?>
                    </div>
                </div>

                <div class="profile-info">
                    <div class="profile-name"><?= e($user['name']) ?></div>
                    <div class="profile-email"><?= e($user['email']) ?></div>
                    <span class="role-badge <?= ($user['role'] ?? '') === 'admin' ? 'role-admin' : '' ?>">
                        <?= strtoupper($user['role'] ?? 'Customer') ?>
                    </span>
                    
                    <div class="profile-stats">
                        <div class="profile-stat">
                            <div class="profile-stat__value"><?= number_format($order_count, 0, ',', '.') ?></div>
                            <div class="profile-stat__label">Total Pesanan</div>
                        </div>
                        <div class="profile-stat">
                            <div class="profile-stat__value"><?= function_exists('formatRupiah') ? formatRupiah($total_spent) : 'Rp '.number_format($total_spent,0,',','.') ?></div>
                            <div class="profile-stat__label">Total Belanja</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="profile-body">
                <div class="info-row">
                    <span class="info-label">Nama Lengkap</span>
                    <span class="info-value"><?= e($user['name']) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Alamat Email</span>
                    <span class="info-value"><?= e($user['email']) ?></span>
                </div>
                <?php if (!empty($user['phone'])): ?>
                <div class="info-row">
                    <span class="info-label">Nomor Telepon</span>
                    <span class="info-value"><?= e($user['phone']) ?></span>
                </div>
                <?php endif; ?>
                <div class="info-row">
                    <span class="info-label">Status Akun</span>
                    <span class="info-value" style="color: #4ade80;">Aktif</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Bergabung Sejak</span>
                    <span class="info-value"><?= function_exists('formatDate') ? formatDate($user['created_at']) : date('d M Y', strtotime($user['created_at'])) ?></span>
                </div>
            </div>

            <div class="profile-actions">
                <?php if (($user['role'] ?? '') === 'admin'): ?>
                    <a href="<?= function_exists('base_url') ? base_url('admin/dashboard.php') : '/admin/dashboard.php' ?>" class="btn-block btn-primary">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                        Masuk Dashboard Admin
                    </a>
                <?php endif; ?>

                <a href="<?= function_exists('base_url') ? base_url('public/orders.php') : '/public/orders.php' ?>" class="btn-block btn-outline">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                    Cek Riwayat Pesanan
                </a>
                
                <a href="<?= function_exists('base_url') ? base_url('auth/logout.php') : '/auth/logout.php' ?>" class="btn-block btn-danger" onclick="return confirm('Apakah Anda yakin ingin keluar dari akun ini?')">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                    Keluar Aplikasi
                </a>
            </div>
            
        </div>
    </div>
</main>

<?php if(file_exists('../components/footer.php')) include '../components/footer.php'; ?>

</body>
</html>