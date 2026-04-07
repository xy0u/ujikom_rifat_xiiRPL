<?php
if (session_status() === PHP_SESSION_NONE) {
     session_start();
}

$cartCount = function_exists('getCartCount') ? getCartCount() : 0;
$currentPath = $_SERVER['REQUEST_URI'];

if (!function_exists('isActive')) {
     function isActive(string $path): string {
          global $currentPath;
          return str_contains($currentPath, $path) ? 'active' : '';
     }
}
?>

<style>
    /* ── Navbar Premium Styles ─────────────────────────────────────── */
    .navbar {
        position: sticky;
        top: 0;
        z-index: 1000;
        background: rgba(13, 15, 20, 0.85);
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        padding: 14px 0;
        transition: all 0.3s ease;
    }

    .nav-container {
        max-width: 1280px;
        margin: 0 auto;
        padding: 0 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    /* Logo */
    .nav-logo {
        font-family: 'Space Grotesk', sans-serif;
        font-weight: 800;
        font-size: 20px;
        color: #fff;
        text-decoration: none;
        letter-spacing: 0.05em;
        display: flex;
        align-items: center;
        gap: 4px;
    }
    .nav-logo-bracket { color: #f97316; }

    /* Nav Links */
    .nav-links {
        display: flex;
        gap: 32px;
        list-style: none;
        margin: 0;
        padding: 0;
    }
    .nav-link {
        color: #9ca3af;
        text-decoration: none;
        font-size: 15px;
        font-weight: 600;
        transition: color 0.2s ease;
    }
    .nav-link:hover, .nav-link.active {
        color: #f97316;
    }

    /* Actions */
    .nav-actions {
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .nav-icon-btn, .nav-cart-btn {
        color: #9ca3af;
        background: rgba(255, 255, 255, 0.05);
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        transition: all 0.2s ease;
        position: relative;
        border: 1px solid transparent;
    }
    .nav-icon-btn:hover, .nav-cart-btn:hover {
        color: #f97316;
        background: rgba(249, 115, 22, 0.1);
        border-color: rgba(249, 115, 22, 0.2);
        transform: translateY(-2px);
    }

    .nav-cart-count {
        position: absolute;
        top: -4px;
        right: -4px;
        background: #ef4444;
        color: #fff;
        font-size: 11px;
        font-weight: 700;
        width: 18px;
        height: 18px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        box-shadow: 0 0 0 2px #0d0f14;
    }

    /* User Menu Dropdown */
    .nav-user-menu {
        position: relative;
    }
    .nav-user-btn {
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid rgba(255,255,255,0.1);
        padding: 4px 12px 4px 4px;
        border-radius: 100px;
        display: flex;
        align-items: center;
        gap: 10px;
        cursor: pointer;
        color: #fff;
        transition: all 0.2s;
    }
    .nav-user-btn:hover {
        background: rgba(255, 255, 255, 0.1);
        border-color: rgba(249, 115, 22, 0.4);
    }
    .nav-avatar {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: linear-gradient(135deg, #f97316, #fb923c);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 14px;
        color: #fff;
        overflow: hidden;
    }

    /* Dropdown Panel */
    .nav-dropdown {
        position: absolute;
        top: calc(100% + 12px);
        right: 0;
        background: #13161e;
        border: 1px solid rgba(255,255,255,0.1);
        border-radius: 16px;
        width: 240px;
        padding: 8px;
        box-shadow: 0 20px 40px rgba(0,0,0,0.5);
        opacity: 0;
        visibility: hidden;
        pointer-events: none; /* FIX: Mencegah klik nyasar saat tertutup */
        transform: translateY(10px);
        transition: all 0.2s ease;
        z-index: 1050; /* FIX: Memastikan selalu di posisi teratas */
    }
    
    .nav-dropdown.show {
        opacity: 1;
        visibility: visible;
        pointer-events: auto; /* FIX: Mengaktifkan klik saat muncul */
        transform: translateY(0);
    }

    .nav-dropdown-header {
        padding: 12px 16px;
        margin-bottom: 8px;
    }
    .nav-dropdown-name {
        display: block;
        font-weight: 700;
        color: #fff;
        font-size: 15px;
    }
    .nav-dropdown-email {
        display: block;
        color: #9ca3af;
        font-size: 12px;
        margin-top: 2px;
    }
    .nav-dropdown-divider {
        height: 1px;
        background: rgba(255,255,255,0.05);
        margin: 4px 0;
    }
    .nav-dropdown-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 16px;
        color: #d1d5db;
        text-decoration: none;
        font-size: 14px;
        font-weight: 500;
        border-radius: 8px;
        transition: all 0.2s;
    }
    .nav-dropdown-item:hover {
        background: rgba(255,255,255,0.05);
        color: #f97316;
    }
    .nav-dropdown-item svg { color: inherit; }
    .nav-dropdown-item--logout:hover {
        background: rgba(239, 68, 68, 0.1);
        color: #ef4444;
    }

    /* Mobile Hamburger */
    .nav-hamburger {
        display: none;
        flex-direction: column;
        justify-content: space-between;
        width: 24px;
        height: 18px;
        background: none;
        border: none;
        cursor: pointer;
        padding: 0;
    }
    .nav-hamburger span {
        width: 100%;
        height: 2px;
        background: #fff;
        border-radius: 2px;
        transition: all 0.3s ease;
    }

    @media (max-width: 768px) {
        .nav-links {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: #13161e;
            flex-direction: column;
            gap: 0;
            padding: 16px 24px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            opacity: 0;
            visibility: hidden;
            pointer-events: none; /* FIX mobile */
            transform: translateY(-10px);
            transition: all 0.3s ease;
            z-index: 1040;
        }
        .nav-links.show {
            opacity: 1;
            visibility: visible;
            pointer-events: auto; /* FIX mobile */
            transform: translateY(0);
        }
        .nav-links li {
            padding: 12px 0;
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        .nav-hamburger {
            display: flex;
            margin-left: 8px;
        }
    }
</style>

<nav class="navbar" id="navbar">
     <div class="nav-container">
          <a href="<?= function_exists('base_url') ? base_url('public/index.php') : '#' ?>" class="nav-logo">
               <span class="nav-logo-bracket">[</span> KD <span class="nav-logo-bracket">]</span>
          </a>

          <ul class="nav-links" id="navLinks">
               <li>
                   <a href="<?= function_exists('base_url') ? base_url('public/index.php') : '#' ?>" class="nav-link <?= isActive('/public/index.php') ?>">Menu</a>
               </li>
               <?php if (function_exists('isLoggedIn') && isLoggedIn()): ?>
               <li>
                   <a href="<?= base_url('public/orders.php') ?>" class="nav-link <?= isActive('/public/orders.php') ?>">Pesanan Saya</a>
               </li>
               <?php endif; ?>
          </ul>

          <div class="nav-actions">
               <a href="<?= function_exists('base_url') ? base_url('public/search.php') : '#' ?>" class="nav-icon-btn" aria-label="Cari produk" title="Cari Produk">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                         <circle cx="11" cy="11" r="8" /><path d="m21 21-4.35-4.35" />
                    </svg>
               </a>

               <?php if (function_exists('isLoggedIn') && isLoggedIn()): ?>
                    <a href="<?= base_url('public/wishlist.php') ?>" class="nav-icon-btn" aria-label="Wishlist" title="Menu Favorit">
                         <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                              <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z" />
                         </svg>
                    </a>
               <?php endif; ?>

               <a href="<?= function_exists('base_url') ? base_url('public/cart/index.php') : '#' ?>" class="nav-cart-btn" aria-label="Keranjang" title="Keranjang Belanja">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                         <circle cx="9" cy="21" r="1" /><circle cx="20" cy="21" r="1" />
                         <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6" />
                    </svg>
                    <?php if ($cartCount > 0): ?>
                         <span class="nav-cart-count"><?= $cartCount ?></span>
                    <?php endif; ?>
               </a>

               <?php if (function_exists('isLoggedIn') && isLoggedIn()): ?>
                    <div class="nav-user-menu" id="userMenu">
                         <button type="button" class="nav-user-btn" id="userMenuBtn" aria-expanded="false">
                              <div class="nav-avatar">
                                   <?php if (!empty($_SESSION['user_avatar'])): ?>
                                        <img src="<?= base_url('public/uploads/avatars/' . htmlspecialchars($_SESSION['user_avatar'], ENT_QUOTES)) ?>" alt="avatar" style="width:100%;height:100%;object-fit:cover;border-radius:50%;">
                                   <?php else: ?>
                                        <?= strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 1)) ?>
                                   <?php endif; ?>
                              </div>
                              <svg class="nav-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                   <polyline points="6 9 12 15 18 9" />
                              </svg>
                         </button>
                         
                         <div class="nav-dropdown" id="userDropdown">
                              <div class="nav-dropdown-header">
                                   <span class="nav-dropdown-name"><?= htmlspecialchars($_SESSION['user_name'] ?? '', ENT_QUOTES) ?></span>
                                   <span class="nav-dropdown-email"><?= htmlspecialchars($_SESSION['user_email'] ?? '', ENT_QUOTES) ?></span>
                              </div>
                              <div class="nav-dropdown-divider"></div>
                              
                              <a href="<?= base_url('public/profile.php') ?>" class="nav-dropdown-item">
                                   <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" /><circle cx="12" cy="7" r="4" />
                                   </svg>
                                   Profil Saya
                              </a>
                              <a href="<?= base_url('public/orders.php') ?>" class="nav-dropdown-item">
                                   <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline>
                                   </svg>
                                   Riwayat Pesanan
                              </a>
                              
                              <?php if (function_exists('isAdmin') && isAdmin()): ?>
                                   <div class="nav-dropdown-divider"></div>
                                   <a href="<?= base_url('admin/dashboard.php') ?>" class="nav-dropdown-item nav-dropdown-item--admin">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                             <rect x="3" y="3" width="7" height="7" /><rect x="14" y="3" width="7" height="7" />
                                             <rect x="14" y="14" width="7" height="7" /><rect x="3" y="14" width="7" height="7" />
                                        </svg>
                                        Admin Panel
                                   </a>
                              <?php endif; ?>
                              
                              <div class="nav-dropdown-divider"></div>
                              <a href="<?= base_url('auth/logout.php') ?>" class="nav-dropdown-item nav-dropdown-item--logout">
                                   <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                                        <polyline points="16 17 21 12 16 7" />
                                        <line x1="21" y1="12" x2="9" y2="12" />
                                   </svg>
                                   Keluar Akun
                              </a>
                         </div>
                    </div>
               <?php else: ?>
                    <a href="<?= function_exists('base_url') ? base_url('auth/login.php') : '#' ?>" class="btn btn--primary btn--sm" style="border-radius: 100px; font-weight: 700;">Login</a>
               <?php endif; ?>

               <button type="button" class="nav-hamburger" id="navToggle" aria-label="Toggle menu">
                    <span></span><span></span><span></span>
               </button>
          </div>
     </div>
</nav>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const userBtn = document.getElementById('userMenuBtn');
        const userDropdown = document.getElementById('userDropdown');
        const navToggle = document.getElementById('navToggle');
        const navLinks = document.getElementById('navLinks');

        // Toggle User Dropdown
        if (userBtn && userDropdown) {
            userBtn.addEventListener('click', function(e) {
                e.preventDefault(); // Mencegah form reload jika ada
                e.stopPropagation();
                userDropdown.classList.toggle('show');
            });
        }

        // Close Dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (userDropdown && userDropdown.classList.contains('show')) {
                if (!e.target.closest('#userMenu')) {
                    userDropdown.classList.remove('show');
                }
            }
        });

        // Toggle Mobile Hamburger Menu
        if (navToggle && navLinks) {
            navToggle.addEventListener('click', function(e) {
                e.preventDefault();
                navLinks.classList.toggle('show');
            });
        }
    });
</script>