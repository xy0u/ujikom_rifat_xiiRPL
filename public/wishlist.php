<?php
session_start();

// FIX 1: Perbaikan path dari ../../ menjadi ../
require '../core/database.php';
require '../core/helpers.php';

// ─── PENANGANAN AJAX UNTUK TOGGLE WISHLIST ──────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
     header('Content-Type: application/json');
     if (!function_exists('isLoggedIn') || !isLoggedIn()) {
          echo json_encode(['success' => false, 'message' => 'Harus login terlebih dahulu']);
          exit;
     }

     $data = json_decode(file_get_contents('php://input'), true);
     $action = $data['action'] ?? '';
     $id = (int) ($data['id'] ?? 0);

     if ($action === 'toggle' && $id) {
          if (!isset($_SESSION['wishlist'])) {
               $_SESSION['wishlist'] = [];
          }
          
          $added = false;
          if (in_array($id, $_SESSION['wishlist'])) {
               // Hapus dari wishlist
               $_SESSION['wishlist'] = array_values(array_diff($_SESSION['wishlist'], [$id]));
          } else {
               // Tambah ke wishlist
               $_SESSION['wishlist'][] = $id;
               $added = true;
          }
          echo json_encode(['success' => true, 'added' => $added]);
          exit;
     }

     echo json_encode(['success' => false, 'message' => 'Aksi tidak valid']);
     exit;
}

// ─── PENANGANAN HALAMAN UTAMA (GET) ─────────────────────────────────────────

// Wajib Login untuk melihat halaman Wishlist
if (!function_exists('requireLogin')) {
    if (!isset($_SESSION['user_id'])) {
        redirect(base_url('auth/login.php?redirect=' . urlencode(base_url('public/wishlist.php'))));
    }
} else {
    requireLogin();
}

$wishlist_ids = $_SESSION['wishlist'] ?? [];
$products = [];

if (!empty($wishlist_ids)) {
     // Pastikan aman dari SQL Injection dengan array_map intval
     $ids_str = implode(',', array_map('intval', $wishlist_ids));
     
     // Sesuaikan kolom dengan index.php agar konsisten (is_coming_soon, status)
     $products_q = mysqli_query(
          $conn,
          "SELECT p.id, p.name, p.price, p.stock, p.image, p.category_id, p.status, p.is_coming_soon, c.name as category_name
           FROM products p 
           LEFT JOIN categories c ON p.category_id = c.id
           WHERE p.id IN ($ids_str)
           ORDER BY p.name ASC"
     );
     
     if ($products_q) {
         while ($row = mysqli_fetch_assoc($products_q)) {
              $products[] = $row;
         }
     }
}

// Helper e() untuk output aman
if (!function_exists('e')) {
    function e($string) { return htmlspecialchars((string)$string, ENT_QUOTES, 'UTF-8'); }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
     <meta charset="UTF-8">
     <meta name="viewport" content="width=device-width, initial-scale=1.0">
     <title>Wishlist Favorit — Kantin Digital</title>
     
     <link rel="preconnect" href="https://fonts.googleapis.com">
     <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600;700&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
     <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('public/assets/css/public.css') : 'public/assets/css/public.css' ?>">

     <style>
        /* ── Design Tokens (Sesuai dengan index.php) ────────────────────── */
        :root {
            --bg: #0d0f14;
            --bg-card: #13161e;
            --border: #ffffff0f;
            --accent: #f97316;
            --accent-text: #fb923c;
            --text-1: #f0f0f0;
            --text-2: #9ca3af;
            --text-3: #6b7280;
            --success: #22c55e;
            --danger: #ef4444;
            --warn: #eab308;
            --info: #3b82f6;
            --radius: 12px;
            --radius-sm: 6px;
            --font-display: 'Space Grotesk', sans-serif;
            --font-body: 'DM Sans', sans-serif;
            --trans: 0.3s ease;
        }

        body { background: var(--bg); color: var(--text-1); font-family: var(--font-body); line-height: 1.6; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        a { text-decoration: none; color: inherit; }
        button { cursor: pointer; border: none; font: inherit; }
        
        .section { padding: 60px 0 100px; min-height: 80vh; }
        .container { max-width: 1280px; margin: 0 auto; padding: 0 24px; }
        
        /* ── Header ────────────────────────────────────────────────────── */
        .page-header { margin-bottom: 48px; border-bottom: 1px solid var(--border); padding-bottom: 24px; }
        .page-title { font-family: var(--font-display); font-size: clamp(28px, 4vw, 40px); font-weight: 700; margin-bottom: 8px; color: #fff; display: flex; align-items: center; gap: 12px; }
        .page-title svg { color: var(--danger); fill: var(--danger); }
        .page-subtitle { color: var(--text-2); font-size: 16px; }

        /* ── Product Cards ─────────────────────────────────────────────── */
        .products-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 24px; }
        .pcard { background: linear-gradient(180deg, var(--bg-card) 0%, rgba(19, 22, 30, 0.6) 100%); border: 1px solid var(--border); border-radius: 20px; overflow: hidden; transition: var(--trans); position: relative; display: flex; flex-direction: column; }
        .pcard:hover { border-color: rgba(249, 115, 22, 0.4); transform: translateY(-6px); box-shadow: 0 20px 40px rgba(0, 0, 0, 0.5), 0 0 20px rgba(249, 115, 22, 0.1); }
        .pcard__img-wrap { position: relative; overflow: hidden; aspect-ratio: 4/3; background: #0a0c10; }
        .pcard__img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.6s ease; }
        .pcard:hover .pcard__img { transform: scale(1.08); }
        .pcard__overlay { position: absolute; inset: 0; background: linear-gradient(to top, rgba(10, 12, 16, 0.9) 0%, transparent 60%); opacity: 0.6; transition: opacity 0.3s ease; }
        .pcard:hover .pcard__overlay { opacity: 1; }
        
        .pcard__quick-view { position: absolute; bottom: 16px; left: 50%; transform: translateX(-50%) translateY(16px); background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,0.2); color: #fff; padding: 8px 20px; border-radius: 100px; font-size: 13px; font-weight: 600; white-space: nowrap; opacity: 0; transition: var(--trans); }
        .pcard__quick-view:hover { background: var(--accent); border-color: var(--accent); }
        .pcard:hover .pcard__quick-view { opacity: 1; transform: translateX(-50%) translateY(0); }
        
        .pcard__badges { position: absolute; top: 12px; left: 12px; display: flex; flex-direction: column; gap: 6px; }
        .badge { display: inline-block; padding: 4px 12px; border-radius: 100px; font-size: 11px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; backdrop-filter: blur(4px); }
        .badge--warn { background: rgba(234, 179, 8, 0.2); color: var(--warn); border: 1px solid rgba(234, 179, 8, 0.3); }
        .badge--cat { background: rgba(255, 255, 255, 0.15); color: #fff; border: 1px solid rgba(255, 255, 255, 0.2); }
        .badge--info { background: rgba(59, 130, 246, 0.2); color: var(--info); border: 1px solid rgba(59, 130, 246, 0.3); }
        .badge--danger { background: rgba(239, 68, 68, 0.2); color: var(--danger); border: 1px solid rgba(239, 68, 68, 0.3); }

        /* Tombol Hapus Wishlist di dalam Card */
        .pcard__wish { position: absolute; top: 12px; right: 12px; width: 36px; height: 36px; border-radius: 50%; background: rgba(239, 68, 68, 0.15); backdrop-filter: blur(8px); border: 1px solid rgba(239, 68, 68, 0.3); display: flex; align-items: center; justify-content: center; color: var(--danger); transition: var(--trans); z-index: 2; }
        .pcard__wish svg { fill: var(--danger); }
        .pcard__wish:hover { border-color: var(--danger); background: var(--danger); color: #fff; transform: scale(1.1); }
        .pcard__wish:hover svg { fill: #fff; }

        .pcard__body { padding: 20px; flex: 1; display: flex; flex-direction: column; gap: 8px; }
        .pcard__name { font-family: var(--font-display); font-weight: 700; font-size: 18px; line-height: 1.3; }
        .pcard__name a { transition: var(--trans); }
        .pcard__name a:hover { color: var(--accent-text); }
        .pcard__footer { display: flex; align-items: center; justify-content: space-between; margin-top: auto; padding-top: 16px; border-top: 1px solid rgba(255,255,255,0.05); }
        .pcard__price { font-family: var(--font-display); font-weight: 800; font-size: 20px; color: #fff; }
        
        .btn { display: inline-flex; align-items: center; justify-content: center; padding: 10px 20px; border-radius: 100px; font-family: var(--font-display); font-weight: 700; font-size: 14px; transition: var(--trans); white-space: nowrap; }
        .btn--primary { background: var(--accent); color: #fff; }
        .btn--primary:hover { background: #ea6a0f; transform: translateY(-2px); box-shadow: 0 8px 20px rgba(249, 115, 22, 0.3); }
        .btn--sm { padding: 8px 16px; font-size: 13px; }

        /* ── Empty State ───────────────────────────────────────────────── */
        .empty-state { text-align: center; padding: 80px 24px; color: var(--text-3); background: rgba(255,255,255,0.02); border-radius: 24px; border: 1px dashed rgba(255,255,255,0.1); margin-top: 20px; }
        .empty-state svg { margin: 0 auto 24px; opacity: .8; color: var(--danger); fill: rgba(239, 68, 68, 0.2); }
        .empty-state h3 { font-family: var(--font-display); font-size: 24px; color: #fff; margin-bottom: 8px; }
        .empty-state p { font-size: 16px; margin-bottom: 32px; }

        /* ── Toast ─────────────────────────────────────────────────────── */
        .toast-container { position: fixed; top: 20px; right: 20px; z-index: 9999; display: flex; flex-direction: column; gap: 8px; }
        .toast { display: flex; align-items: center; gap: 12px; padding: 12px 16px; border-radius: var(--radius-sm); background: var(--bg-card); border: 1px solid var(--border); font-size: 14px; opacity: 0; transform: translateX(20px); transition: var(--trans); }
        .toast.show { opacity: 1; transform: none; }
        .toast-dot { width: 8px; height: 8px; border-radius: 50%; }
        .toast--success .toast-dot { background: var(--success); }
        .toast--error .toast-dot { background: var(--danger); }
        .toast-close { margin-left: auto; color: var(--text-3); font-size: 18px; background: none; border: none; cursor: pointer; padding: 0; transition: color 0.2s;}
        .toast-close:hover { color: #fff; }
     </style>
</head>

<body>
     <?php if(file_exists('../components/navbar.php')) include '../components/navbar.php'; ?>
     
     <div class="toast-container" id="toastContainer"></div>

     <main class="section">
          <div class="container">
               <div class="page-header">
                    <h1 class="page-title">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z" />
                        </svg>
                        Menu Favorit Anda
                    </h1>
                    <p class="page-subtitle">Terdapat <b><?= count($products) ?> produk</b> yang Anda simpan.</p>
               </div>

               <?php if (empty($products)): ?>
                    <div class="empty-state">
                         <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                              <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z" />
                         </svg>
                         <h3 class="empty-state-title">Wishlist Anda Kosong</h3>
                         <p class="empty-state-desc">Kumpulkan makanan dan minuman favorit Anda agar mudah dipesan kembali.</p>
                         <a href="<?= function_exists('base_url') ? base_url('public/index.php') : '../index.php' ?>" class="btn btn--primary" style="padding: 16px 32px;">Jelajahi Katalog Menu</a>
                    </div>
               <?php else: ?>
                    <div class="products-grid">
                         <?php foreach ($products as $p): 
                              $productUrl = function_exists('base_url') ? base_url('public/product.php?id=' . $p['id']) : 'product.php?id=' . $p['id'];
                              
                              // Perbaikan path gambar agar sinkron dengan index.php
                              $imgSrc = !empty($p['image']) 
                                  ? (function_exists('base_url') ? base_url('public/uploads/' . rawurlencode($p['image'])) : '../uploads/'.rawurlencode($p['image'])) 
                                  : (function_exists('base_url') ? base_url('public/uploads/default.jpg') : '../uploads/default.jpg');
                         ?>
                              <article class="pcard" id="wishlist-item-<?= $p['id'] ?>">
                                   <div class="pcard__img-wrap">
                                        <a href="<?= $productUrl ?>" tabindex="-1">
                                             <img src="<?= e($imgSrc) ?>" alt="<?= e($p['name']) ?>" class="pcard__img" loading="lazy">
                                        </a>
                                        <div class="pcard__overlay"></div>
                                        <a href="<?= $productUrl ?>" class="pcard__quick-view">Lihat Detail</a>
                                        
                                        <button class="pcard__wish" onclick="removeFromWishlist(<?= $p['id'] ?>)" aria-label="Hapus dari wishlist" title="Hapus dari favorit">
                                             <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                 <line x1="18" y1="6" x2="6" y2="18"></line>
                                                 <line x1="6" y1="6" x2="18" y2="18"></line>
                                             </svg>
                                        </button>

                                        <div class="pcard__badges">
                                            <?php if (isset($p['is_coming_soon']) && $p['is_coming_soon'] == 1): ?>
                                                <span class="badge badge--info">Segera Hadir</span>
                                            <?php elseif ($p['stock'] <= 5 && $p['stock'] > 0): ?>
                                                <span class="badge badge--warn">Sisa <?= (int) $p['stock'] ?></span>
                                            <?php endif; ?>
                                            
                                            <?php if (!empty($p['category_name'])): ?>
                                                <span class="badge badge--cat"><?= e($p['category_name']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                   </div>

                                   <div class="pcard__body">
                                        <h3 class="pcard__name">
                                             <a href="<?= $productUrl ?>"><?= e($p['name']) ?></a>
                                        </h3>
                                        <div class="pcard__footer">
                                             <div class="pcard__price"><?= function_exists('formatRupiah') ? formatRupiah((float)$p['price']) : 'Rp '.number_format($p['price'],0,',','.') ?></div>
                                             
                                             <?php if (isset($p['is_coming_soon']) && $p['is_coming_soon'] == 1): ?>
                                                  <span class="badge badge--info" style="padding: 8px 12px;">Belum Rilis</span>
                                             <?php elseif ($p['stock'] > 0): ?>
                                                  <button class="btn btn--primary btn--sm" onclick="addToCart(<?= $p['id'] ?>, <?= htmlspecialchars(json_encode($p['name']), ENT_QUOTES, 'UTF-8') ?>, <?= $p['price'] ?>)" title="Tambah ke keranjang">
                                                       + Keranjang
                                                  </button>
                                             <?php else: ?>
                                                  <span class="badge badge--danger" style="padding: 8px 12px;">Habis</span>
                                             <?php endif; ?>
                                        </div>
                                   </div>
                              </article>
                         <?php endforeach; ?>
                    </div>
               <?php endif; ?>
          </div>
     </main>

     <?php if(file_exists('../components/footer.php')) include '../components/footer.php'; ?>
     
     <script>
          const BASE_URL = <?= defined('BASE_URL') ? json_encode(BASE_URL) : '""' ?>;

          async function removeFromWishlist(id) {
               try {
                   const res = await fetch(BASE_URL + '/public/wishlist.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'toggle', id })
                   });
                   const data = await res.json();
                   
                   if (data.success && !data.added) {
                        const card = document.getElementById('wishlist-item-' + id);
                        if (card) {
                            // Animasi menghilang (Fade out & shrink)
                            card.style.transform = 'scale(0.9)';
                            card.style.opacity = '0';
                            
                            setTimeout(() => {
                                card.remove();
                                // Reload jika wishlist jadi kosong agar empty state muncul
                                const grid = document.querySelector('.products-grid');
                                if (grid && grid.children.length === 0) {
                                    location.reload();
                                } else {
                                    // Update counter subtitle
                                    const subtitle = document.querySelector('.page-subtitle b');
                                    if(subtitle) subtitle.textContent = (parseInt(subtitle.textContent) - 1) + ' produk';
                                }
                            }, 300);
                        }
                        showToast('Berhasil dihapus dari favorit', 'success');
                   }
               } catch (err) {
                   showToast('Gagal menghapus produk.', 'error');
               }
          }

          async function addToCart(id, name, price) {
               try {
                   const res = await fetch(BASE_URL + '/public/cart/action.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'add', id, name, price, qty: 1 })
                   });
                   const data = await res.json();
                   if (data.success) {
                       showToast(`${name} ditambahkan ke keranjang!`, 'success');
                       
                       // Update badge nav cart jika ada
                       let badge = document.querySelector('.nav-cart-count');
                       if(data.cart_count > 0) {
                           if (badge) { badge.textContent = data.cart_count; } 
                           else {
                               const btn = document.querySelector('.nav-cart-btn');
                               if (btn) {
                                   badge = document.createElement('span');
                                   badge.className = 'nav-cart-count';
                                   badge.textContent = data.cart_count;
                                   btn.appendChild(badge);
                               }
                           }
                       }
                   } else {
                       showToast(data.message || 'Gagal menambahkan.', 'error');
                   }
               } catch (err) {
                   showToast('Terjadi kesalahan jaringan.', 'error');
               }
          }

          function showToast(msg, type = 'info') {
               const c = document.getElementById('toastContainer');
               if(!c) return;
               
               const t = document.createElement('div');
               t.className = `toast toast--${type}`;
               t.innerHTML = `<span class="toast-dot"></span><span>${msg}</span><button class="toast-close" onclick="this.parentElement.remove()">&times;</button>`;
               c.appendChild(t);
               
               requestAnimationFrame(() => requestAnimationFrame(() => t.classList.add('show')));
               setTimeout(() => { t.classList.remove('show'); setTimeout(() => t.remove(), 300); }, 3000);
          }
     </script>
</body>
</html>