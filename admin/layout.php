<?php
// ==============================================================
// layout.php — Admin Sidebar (sidebar-only component)
// Included INSIDE <body> by each admin page.
// Auth check is done by requireAdmin() in each page before HTML.
// ==============================================================

$current_page = basename($_SERVER['PHP_SELF']);
$pending_count = 0;
if (isset($conn)) {
    $res = mysqli_query($conn, "SELECT COUNT(*) as c FROM orders WHERE LOWER(status)='pending'");
    if ($res) $pending_count = (int) mysqli_fetch_assoc($res)['c'];
}
?>
<div class="admin-wrapper">
    <aside class="admin-sidebar" id="adminSidebar">

        <!-- Brand -->
        <div class="sidebar-brand">
            <div class="brand-logo">KANTIN</div>
            <div class="brand-sub">Admin Panel</div>
            <div class="brand-indicator">
                <div class="brand-dot"></div>
                <span class="brand-status">System Online</span>
            </div>
        </div>

        <!-- User Info -->
        <div class="sidebar-user">
            <div class="user-avatar">
                <?= strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 1)) ?>
            </div>
            <div class="user-info">
                <p class="user-name"><?= htmlspecialchars($_SESSION['user_name'] ?? 'Admin') ?></p>
                <p class="user-role">Administrator</p>
            </div>
        </div>

        <!-- Navigation -->
        <nav class="sidebar-nav">
            <div class="nav-section-label">Menu Utama</div>

            <a href="<?= base_url('admin/dashboard.php') ?>"
                class="nav-item <?= $current_page === 'dashboard.php' ? 'active' : '' ?>">
                <span class="nav-icon">📊</span>
                <span class="nav-text">Dashboard</span>
            </a>

            <a href="<?= base_url('admin/products.php') ?>"
                class="nav-item <?= $current_page === 'products.php' ? 'active' : '' ?>">
                <span class="nav-icon">📦</span>
                <span class="nav-text">Produk</span>
            </a>

            <a href="<?= base_url('admin/categories.php') ?>"
                class="nav-item <?= $current_page === 'categories.php' ? 'active' : '' ?>">
                <span class="nav-icon">📁</span>
                <span class="nav-text">Kategori</span>
            </a>

            <a href="<?= base_url('admin/orders.php') ?>"
                class="nav-item <?= $current_page === 'orders.php' ? 'active' : '' ?>">
                <span class="nav-icon">🛒</span>
                <span class="nav-text">Pesanan</span>
                <?php if ($pending_count > 0): ?>
                    <span class="nav-badge"><?= $pending_count ?></span>
                <?php endif; ?>
            </a>

            <div class="nav-section-label">Sistem</div>

            <a href="<?= base_url('public/index.php') ?>" class="nav-item" target="_blank">
                <span class="nav-icon">🌐</span>
                <span class="nav-text">Lihat Website</span>
            </a>

            <a href="<?= base_url('auth/logout.php') ?>" class="nav-item logout">
                <span class="nav-icon">🚪</span>
                <span class="nav-text">Logout</span>
            </a>
        </nav>

        <!-- Sidebar Footer -->
        <div class="sidebar-footer">
            <a href="<?= base_url('public/index.php') ?>" class="sidebar-footer-link">
                <span>↗</span> <span>Buka Toko</span>
            </a>
        </div>
    </aside>
    <!-- /.admin-sidebar -->
    <!-- admin-wrapper stays open — closed by layout-footer.php -->
