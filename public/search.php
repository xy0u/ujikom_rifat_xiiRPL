<?php
session_start();
require '../core/database.php';
require '../core/helpers.php';

$q = trim($_GET['q'] ?? '');
$safeSearch = htmlspecialchars($q, ENT_QUOTES, 'UTF-8');
$products = [];
$cartCount = function_exists('getCartCount') ? getCartCount() : 0;

// Jadikan wishlist map (O(1) lookup) agar performa pencarian lebih cepat
$wishlistMap = array_flip($_SESSION['wishlist'] ?? []);

if ($q !== '') {
    // MENGGUNAKAN PREPARED STATEMENT AGAR 100% AMAN DARI SQL INJECTION
    $searchTerm = '%' . $q . '%';
    
    // Sesuaikan query dengan struktur pcard di index.php (menambahkan is_coming_soon & status)
    $sql = "
        SELECT p.id, p.name, p.price, p.stock, p.image, p.category_id, p.status, p.is_coming_soon, 
               c.name as category_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.name LIKE ? AND p.status IN ('available', 'soldout')
        ORDER BY p.name ASC
        LIMIT 50
    ";
    
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 's', $searchTerm);
    mysqli_stmt_execute($stmt);
    
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $products[] = $row;
    }
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
     <meta charset="UTF-8">
     <meta name="viewport" content="width=device-width, initial-scale=1.0">
     <title><?= $q ? 'Cari: ' . $safeSearch . ' — ' : 'Cari Produk — ' ?>Kantin Digital</title>
     
     <link rel="preconnect" href="https://fonts.googleapis.com">
     <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600;700&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
     <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('public/assets/css/public.css') : 'public/assets/css/public.css' ?>">

     <style>
        /* ── Design Tokens ─────────────────────────────────────────────── */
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
            --font-display: 'Space Grotesk', sans-serif;
            --font-body: 'DM Sans', sans-serif;
            --trans: 0.3s ease;
        }

        body { background: var(--bg); color: var(--text-1); font-family: var(--font-body); }
        .section { padding: 240px 0 100px; min-height: 80vh; }
        .container { max-width: 1280px; margin: 0 auto; padding: 0 24px; }
        a { text-decoration: none; color: inherit; }
        button { cursor: pointer; border: none; font: inherit; }

        /* ── Search Hero ───────────────────────────────────────────────── */
        .search-hero {
            max-width: 720px;
            margin: 40px auto 64px;
            text-align: center;
        }
        .page-title { font-family: var(--font-display); font-size: clamp(32px, 5vw, 48px); font-weight: 700; margin-bottom: 12px; color: #fff; }
        .page-subtitle { color: var(--text-2); font-size: 16px; margin-bottom: 40px; }
        .text-accent { color: var(--accent); }

        .search-form { display: flex; gap: 16px; align-items: center; justify-content: center; }
        .search-input-wrap { flex: 1; position: relative; display: flex; align-items: center; }
        .search-icon { position: absolute; left: 24px; color: var(--text-3); pointer-events: none; }
        
        .search-input {
            width: 100%;
            padding: 18px 24px 18px 60px;
            background: rgba(0, 0, 0, 0.4);
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 100px;
            color: #fff;
            font-size: 16px;
            font-family: var(--font-body);
            backdrop-filter: blur(12px);
            transition: var(--trans);
            outline: none;
        }
        .search-input:focus { border-color: var(--accent); box-shadow: 0 0 0 4px rgba(249, 115, 22, 0.15); background: #000; }
        
        .search-clear {
            position: absolute; right: 20px;
            width: 28px; height: 28px; border-radius: 50%;
            background: rgba(255,255,255,0.1); color: var(--text-2);
            display: flex; align-items: center; justify-content: center;
            font-size: 18px; line-height: 1; transition: var(--trans);
        }
        .search-clear:hover { background: var(--danger); color: #fff; transform: scale(1.1); }

        .btn { display: inline-flex; align-items: center; justify-content: center; padding: 18px 36px; border-radius: 100px; font-family: var(--font-display); font-weight: 700; font-size: 16px; transition: var(--trans); white-space: nowrap; }
        .btn--primary { background: var(--accent); color: #fff; }
        .btn--primary:hover { background: #ea6a0f; transform: translateY(-2px); box-shadow: 0 8px 20px rgba(249, 115, 22, 0.3); }

        /* ── Product Cards (Sama dengan index.php) ─────────────────────── */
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

        .pcard__wish { position: absolute; top: 12px; right: 12px; width: 36px; height: 36px; border-radius: 50%; background: rgba(10, 12, 16, 0.6); backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: center; color: var(--text-3); transition: var(--trans); z-index: 2; }
        .pcard__wish:hover { border-color: var(--danger); color: var(--danger); transform: scale(1.1); }
        .pcard__wish.active { color: var(--danger); border-color: rgba(239, 68, 68, 0.3); background: rgba(239, 68, 68, 0.1); }
        .pcard__wish.active svg { fill: var(--danger); }

        .pcard__body { padding: 20px; flex: 1; display: flex; flex-direction: column; gap: 8px; }
        .pcard__name { font-family: var(--font-display); font-weight: 700; font-size: 18px; line-height: 1.3; }
        .pcard__name a { transition: var(--trans); }
        .pcard__name a:hover { color: var(--accent-text); }
        .pcard__footer { display: flex; align-items: center; justify-content: space-between; margin-top: auto; padding-top: 16px; border-top: 1px solid rgba(255,255,255,0.05); }
        .pcard__price { font-family: var(--font-display); font-weight: 800; font-size: 20px; color: #fff; }
        .pcard__footer .btn { border-radius: 100px; font-weight: 700; padding: 10px 18px; font-size: 13px;}

        /* ── Empty State ───────────────────────────────────────────────── */
        .empty-state { text-align: center; padding: 80px 24px; color: var(--text-3); background: rgba(255,255,255,0.02); border-radius: 24px; border: 1px dashed rgba(255,255,255,0.1); margin-top: 20px; }
        .empty-state svg { margin: 0 auto 24px; opacity: .4; color: var(--accent); }
        .empty-state h3 { font-family: var(--font-display); font-size: 24px; color: #fff; margin-bottom: 8px; }
        .empty-state p { font-size: 16px; margin-bottom: 32px; }

        /* ── Toast ─────────────────────────────────────────────────────── */
        .toast-container { position: fixed; top: 20px; right: 20px; z-index: 9999; display: flex; flex-direction: column; gap: 8px; }
        .toast { display: flex; align-items: center; gap: 12px; padding: 12px 16px; border-radius: var(--radius-sm); background: var(--bg-card); border: 1px solid var(--border); font-size: 14px; opacity: 0; transform: translateX(20px); transition: var(--trans); }
        .toast.show { opacity: 1; transform: none; }
        .toast-dot { width: 8px; height: 8px; border-radius: 50%; }
        .toast--success .toast-dot { background: var(--success); }
        .toast--error .toast-dot { background: var(--danger); }
        .toast-close { margin-left: auto; color: var(--text-3); font-size: 18px; background: none; border: none; cursor: pointer; padding: 0; }

        @media (max-width: 640px) {
            .search-form { flex-direction: column; }
            .btn { width: 100%; }
        }
     </style>
</head>

<body>
     <?php if (file_exists('../components/navbar.php')) include '../components/navbar.php'; ?>
     <div class="toast-container" id="toastContainer"></div>

     <main class="section">
          <div class="container">
               
               <div class="search-hero">
                    <h1 class="page-title">
                         <?= $q ? 'Hasil untuk <span class="text-accent">"' . e($q) . '"</span>' : 'Mau Makan Apa Hari Ini?' ?>
                    </h1>
                    <p class="page-subtitle">
                         <?= $q ? count($products) . ' menu lezat ditemukan untuk Anda' : 'Ketik nama makanan, minuman, atau camilan favoritmu di bawah ini.' ?>
                    </p>

                    <form method="GET" action="search.php" class="search-form">
                         <div class="search-input-wrap">
                              <svg class="search-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                   <circle cx="11" cy="11" r="8" />
                                   <path d="m21 21-4.35-4.35" />
                              </svg>
                              <input type="text" name="q" class="search-input" placeholder="Cari makanan, minuman..." value="<?= e($q) ?>" autofocus autocomplete="off">
                              <?php if ($q): ?>
                                   <a href="<?= function_exists('base_url') ? base_url('public/search.php') : 'search.php' ?>" class="search-clear" title="Bersihkan Pencarian">×</a>
                              <?php endif; ?>
                         </div>
                         <button type="submit" class="btn btn--primary">Cari Menu</button>
                    </form>
               </div>

               <?php if ($q && empty($products)): ?>
                    <div class="empty-state">
                         <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                              <circle cx="11" cy="11" r="8" />
                              <path d="m21 21-4.35-4.35" />
                              <line x1="8" y1="11" x2="14" y2="11" />
                         </svg>
                         <h3 class="empty-state-title">Waduh, Menu Tidak Ditemukan</h3>
                         <p class="empty-state-desc">Maaf, kami tidak dapat menemukan makanan atau minuman dengan kata kunci "<b><?= e($q) ?></b>".</p>
                         <a href="<?= function_exists('base_url') ? base_url('public/index.php') : '../index.php' ?>" class="btn btn--primary" style="padding: 14px 28px;">Lihat Katalog Lengkap</a>
                    </div>
               
               <?php elseif (!empty($products)): ?>
                    <div class="products-grid">
                         <?php foreach ($products as $p): 
                              $inWishlist = isset($wishlistMap[$p['id']]);
                              $productUrl = function_exists('base_url') ? base_url('public/product.php?id=' . $p['id']) : 'product.php?id=' . $p['id'];
                              $imgSrc = !empty($p['image']) ? (function_exists('base_url') ? base_url('public/uploads/' . rawurlencode($p['image'])) : '../uploads/'.rawurlencode($p['image'])) : '../uploads/default.jpg';
                         ?>
                              <article class="pcard" data-id="<?= (int) $p['id'] ?>">
                                   <div class="pcard__img-wrap">
                                        <a href="<?= $productUrl ?>" tabindex="-1">
                                             <img src="<?= e($imgSrc) ?>" alt="<?= e($p['name']) ?>" class="pcard__img" loading="lazy">
                                        </a>
                                        <div class="pcard__overlay"></div>
                                        <a href="<?= $productUrl ?>" class="pcard__quick-view">Lihat Detail</a>
                                        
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

                                        <?php if (function_exists('isLoggedIn') && isLoggedIn()): ?>
                                             <button class="pcard__wish <?= $inWishlist ? 'active' : '' ?>"
                                                  onclick="toggleWishlist(<?= $p['id'] ?>, this)"
                                                  aria-label="Wishlist">
                                                  <svg width="18" height="18" viewBox="0 0 24 24" fill="<?= $inWishlist ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="2">
                                                       <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z" />
                                                  </svg>
                                             </button>
                                        <?php endif; ?>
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
                                                  <button class="btn btn--primary btn--sm"
                                                       onclick="addToCart(<?= $p['id'] ?>, <?= htmlspecialchars(json_encode($p['name']), ENT_QUOTES, 'UTF-8') ?>, <?= $p['price'] ?>)">
                                                       + Keranjang
                                                  </button>
                                             <?php else: ?>
                                                  <span class="badge badge--danger" style="padding: 8px 12px;">Habis Terjual</span>
                                             <?php endif; ?>
                                        </div>
                                   </div>
                              </article>
                         <?php endforeach; ?>
                    </div>
               <?php endif; ?>
          </div>
     </main>

     <?php if (file_exists('../components/footer.php')) include '../components/footer.php'; ?>
     
     <script>
        const BASE_URL = <?= defined('BASE_URL') ? json_encode(BASE_URL) : '""' ?>;

        async function addToCart(id, name, price) {
            try {
                const res = await fetch(BASE_URL + '/public/cart/action.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'add', id, name, price, qty: 1 }),
                });
                const data = await res.json();
                if (data.success) {
                    showToast(`${name} ditambahkan ke keranjang!`, 'success');
                    updateCartCount(data.cart_count ?? 0);
                } else {
                    showToast(data.message || 'Gagal menambahkan produk.', 'error');
                }
            } catch (err) {
                showToast('Terjadi kesalahan jaringan.', 'error');
            }
        }

        async function toggleWishlist(id, btn) {
            btn.disabled = true;
            try {
                const res = await fetch(BASE_URL + '/public/wishlist.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'toggle', id }),
                });
                const data = await res.json();
                if (data.success) {
                    const added = Boolean(data.added);
                    btn.classList.toggle('active', added);
                    btn.querySelector('path').setAttribute('fill', added ? 'currentColor' : 'none');
                    showToast(added ? 'Ditambahkan ke wishlist ♥' : 'Dihapus dari wishlist', 'success');
                } else {
                    showToast('Gagal memperbarui wishlist.', 'error');
                }
            } catch (err) {
                showToast('Terjadi kesalahan jaringan.', 'error');
            } finally {
                btn.disabled = false;
            }
        }

        function updateCartCount(count) {
            let badge = document.querySelector('.nav-cart-count');
            if (count > 0) {
                if (badge) { badge.textContent = count; } 
                else {
                    const btn = document.querySelector('.nav-cart-btn');
                    if (btn) {
                        badge = document.createElement('span');
                        badge.className = 'nav-cart-count';
                        badge.textContent = count;
                        btn.appendChild(badge);
                    }
                }
            } else if (badge) { badge.remove(); }
        }

        function showToast(message, type = 'info') {
            const container = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            toast.className = `toast toast--${type}`;
            toast.innerHTML = `<span class="toast-dot"></span><span>${message}</span><button class="toast-close" onclick="this.parentElement.remove()">×</button>`;
            container.appendChild(toast);
            requestAnimationFrame(() => requestAnimationFrame(() => toast.classList.add('show')));
            setTimeout(() => { toast.classList.remove('show'); setTimeout(() => toast.remove(), 300); }, 3000);
        }
     </script>
</body>
</html>