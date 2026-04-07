<?php
session_start();
require '../../core/database.php';
require '../../core/helpers.php';

// Pastikan user sudah login
if (!function_exists('requireLogin')) {
    // Fallback jika helper requireLogin belum sempurna
    if (!isset($_SESSION['user_id'])) {
        redirect(base_url('auth/login.php?redirect=' . urlencode(base_url('public/checkout/index.php'))));
    }
} else {
    requireLogin();
}

$cart = $_SESSION['cart'] ?? [];
if (empty($cart)) {
     redirect(base_url('public/cart/index.php'));
}

$total = function_exists('getCartTotal') ? getCartTotal() : 0;
$cartCount = function_exists('getCartCount') ? getCartCount() : 0;
$flash = function_exists('getFlash') ? getFlash() : null;

// Ambil data user
$userId = (int) $_SESSION['user_id'];
$userQuery = mysqli_query($conn, "SELECT * FROM users WHERE id = $userId");
$user = mysqli_fetch_assoc($userQuery);

// Pre-fill notes from session (saved from cart page)
$savedNote = $_SESSION['cart_note'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
     <meta charset="UTF-8">
     <meta name="viewport" content="width=device-width, initial-scale=1.0">
     <title>Checkout — Kantin Digital</title>
     
     <link rel="preconnect" href="https://fonts.googleapis.com">
     <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600;700&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
     <link rel="stylesheet" href="<?= base_url('public/assets/css/public.css') ?>">

     <style>
        /* ── Design Tokens ─────────────────────────────────────────────── */
        :root {
            --bg-body: #0a0c10;
            --bg-surface: #13161e;
            --border-color: #ffffff15;
            --text-main: #f3f4f6;
            --text-muted: #9ca3af;
            --accent-color: #f97316;
            --success-color: #22c55e;
            --radius-lg: 16px;
        }

        body { background: var(--bg-body); color: var(--text-main); font-family: 'DM Sans', sans-serif; line-height: 1.6; }
        .font-mono { font-variant-numeric: tabular-nums; letter-spacing: -0.02em; }
        .text-muted { color: var(--text-muted); }

        /* Typography */
        .page-header { margin-bottom: 32px; text-align: center; }
        .page-title { font-family: 'Space Grotesk', sans-serif; font-size: 32px; font-weight: 700; margin-bottom: 8px; color: #fff; }
        .page-subtitle { color: var(--text-muted); font-size: 15px; }

        /* Steps Indicator */
        .checkout-steps { display: flex; align-items: center; justify-content: center; max-width: 500px; margin: 0 auto 40px; position: relative; gap: 10px;}
        .checkout-steps::before { content: ''; position: absolute; top: 16px; left: 15%; right: 15%; height: 2px; background: var(--border-color); z-index: 0; }
        .checkout-step { position: relative; z-index: 1; display: flex; flex-direction: column; align-items: center; gap: 8px; flex: 1; }
        .checkout-step__num { width: 34px; height: 34px; border-radius: 50%; background: var(--bg-surface); border: 2px solid var(--border-color); display: flex; align-items: center; justify-content: center; font-family: 'Space Grotesk', sans-serif; font-weight: 700; font-size: 14px; color: var(--text-muted); transition: all 0.3s; }
        .checkout-step span { font-size: 13px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em; }
        
        .checkout-step--done .checkout-step__num { background: var(--success-color); border-color: var(--success-color); color: #000; }
        .checkout-step--done span { color: var(--success-color); }
        .checkout-step--active .checkout-step__num { background: var(--accent-color); border-color: var(--accent-color); color: #fff; box-shadow: 0 0 16px rgba(249, 115, 22, 0.4); }
        .checkout-step--active span { color: var(--text-main); }

        /* Layout */
        .checkout-layout { display: grid; grid-template-columns: 1fr 380px; gap: 32px; align-items: start; }
        .checkout-main { display: flex; flex-direction: column; gap: 24px; }

        /* Cards */
        .checkout-section { background: var(--bg-surface); border: 1px solid var(--border-color); border-radius: var(--radius-lg); padding: 28px; }
        .checkout-section-title { font-family: 'Space Grotesk', sans-serif; font-size: 18px; font-weight: 700; color: #fff; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        .checkout-section-title svg { color: var(--accent-color); }

        /* Customer Info Grid */
        .checkout-info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; }
        .checkout-info-item { background: #00000040; padding: 16px; border-radius: 12px; border: 1px solid var(--border-color); }
        .checkout-info-label { display: block; font-size: 12px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); margin-bottom: 4px; font-weight: 600; }
        .checkout-info-value { display: block; font-size: 15px; font-weight: 500; color: #fff; }

        /* Order Items List */
        .checkout-items { display: flex; flex-direction: column; gap: 12px; }
        .checkout-item { display: flex; justify-content: space-between; align-items: center; padding: 16px; background: #00000040; border: 1px solid var(--border-color); border-radius: 12px; }
        .checkout-item__name { font-weight: 600; color: #fff; font-size: 15px; margin-bottom: 4px; }
        .checkout-item__detail { font-size: 13px; color: var(--text-muted); }
        .checkout-item__subtotal { font-weight: 700; color: var(--accent-color); font-size: 16px; }

        /* Textarea Notes */
        .textarea-custom { width: 100%; background: #00000040; border: 1px solid var(--border-color); border-radius: 12px; padding: 16px; color: var(--text-main); font-family: inherit; font-size: 14px; resize: vertical; outline: none; transition: border-color 0.2s; }
        .textarea-custom:focus { border-color: var(--accent-color); background: #000; }

        /* Sidebar Summary */
        .checkout-sidebar { position: sticky; top: 24px; }
        .cart-summary { background: var(--bg-surface); border: 1px solid var(--border-color); border-radius: var(--radius-lg); padding: 28px; }
        .cart-summary__title { font-family: 'Space Grotesk', sans-serif; font-size: 20px; font-weight: 700; margin-bottom: 24px; padding-bottom: 16px; border-bottom: 1px dashed var(--border-color); }
        .cart-summary__row { display: flex; justify-content: space-between; margin-bottom: 14px; font-size: 14px; color: var(--text-muted); }
        .cart-summary__row--sm { font-size: 13px; }
        .cart-summary__row--sm span:last-child { color: var(--text-main); }
        .cart-summary__total { display: flex; justify-content: space-between; margin-top: 24px; padding-top: 20px; border-top: 1px dashed var(--border-color); font-size: 18px; font-weight: 700; color: var(--accent-color); }

        /* Button Loader */
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; border-radius: 8px; font-family: 'Space Grotesk', sans-serif; font-weight: 600; font-size: 15px; transition: all 0.2s; white-space: nowrap; outline: none; border: none; cursor: pointer; }
        .btn--full { width: 100%; }
        .btn--lg { padding: 16px 24px; }
        .btn--primary { background: var(--accent-color); color: #fff; }
        .btn--primary:hover:not(:disabled) { background: #ea6a0f; transform: translateY(-1px); }
        .btn--primary:disabled { opacity: 0.7; cursor: not-allowed; }
        .btn--ghost { background: transparent; color: var(--text-main); border: 1px solid var(--border-color); padding: 14px 24px; }
        .btn--ghost:hover { background: #ffffff10; }
        
        .spin { animation: spin 1s linear infinite; }
        @keyframes spin { 100% { transform: rotate(360deg); } }

        /* Responsive */
        @media (max-width: 992px) {
            .checkout-layout { grid-template-columns: 1fr; }
            .checkout-sidebar { position: static; }
            .checkout-steps::before { left: 10%; right: 10%; }
        }
     </style>
</head>

<body>
     <?php if(file_exists('../../components/navbar.php')) include '../../components/navbar.php'; ?>

     <main class="section">
          <div class="container container--narrow">
               
               <div class="page-header">
                    <h1 class="page-title">Checkout Pesanan</h1>
                    <p class="page-subtitle">Periksa kembali detail pesanan Anda sebelum membayar</p>
               </div>

               <?php if ($flash): ?>
                    <div class="alert alert--<?= $flash['type'] ?>" style="margin-bottom: 24px;"><?= e($flash['message']) ?></div>
               <?php endif; ?>

               <div class="checkout-steps">
                    <div class="checkout-step checkout-step--done">
                         <div class="checkout-step__num">
                              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                         </div>
                         <span>Keranjang</span>
                    </div>
                    <div class="checkout-step checkout-step--active">
                         <div class="checkout-step__num">2</div>
                         <span>Checkout</span>
                    </div>
                    <div class="checkout-step">
                         <div class="checkout-step__num">3</div>
                         <span>Bayar</span>
                    </div>
               </div>

               <form method="POST" action="<?= base_url('public/checkout/process.php') ?>" class="checkout-layout" id="checkoutForm">
                    <?= function_exists('csrfField') ? csrfField() : '' ?>

                    <div class="checkout-main">
                         
                         <div class="checkout-section">
                              <h3 class="checkout-section-title">
                                   <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                   Informasi Pelanggan
                              </h3>
                              <div class="checkout-info-grid">
                                   <div class="checkout-info-item">
                                        <span class="checkout-info-label">Nama Lengkap</span>
                                        <span class="checkout-info-value"><?= e($user['name'] ?? 'Pelanggan') ?></span>
                                   </div>
                                   <div class="checkout-info-item">
                                        <span class="checkout-info-label">Email Pemesan</span>
                                        <span class="checkout-info-value"><?= e($user['email'] ?? '-') ?></span>
                                   </div>
                                   <?php if (!empty($user['phone'])): ?>
                                        <div class="checkout-info-item">
                                             <span class="checkout-info-label">No. WhatsApp/Telepon</span>
                                             <span class="checkout-info-value"><?= e($user['phone']) ?></span>
                                        </div>
                                   <?php endif; ?>
                              </div>
                         </div>

                         <div class="checkout-section">
                              <h3 class="checkout-section-title">
                                   <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                                   Daftar Pesanan
                              </h3>
                              <div class="checkout-items">
                                   <?php foreach ($cart as $id => $item): ?>
                                        <div class="checkout-item">
                                             <div>
                                                  <div class="checkout-item__name"><?= e($item['name']) ?></div>
                                                  <div class="checkout-item__detail">
                                                       <?= function_exists('formatRupiah') ? formatRupiah($item['price']) : 'Rp '.number_format($item['price'],0,',','.') ?> × <?= $item['qty'] ?> porsi
                                                  </div>
                                             </div>
                                             <div class="checkout-item__subtotal font-mono">
                                                  <?= function_exists('formatRupiah') ? formatRupiah($item['price'] * $item['qty']) : 'Rp '.number_format($item['price']*$item['qty'],0,',','.') ?>
                                             </div>
                                        </div>
                                   <?php endforeach; ?>
                              </div>
                         </div>

                         <div class="checkout-section">
                              <h3 class="checkout-section-title">
                                   <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                   Catatan untuk Penjual
                              </h3>
                              <textarea name="notes" class="textarea-custom" rows="3"
                                   placeholder="Contoh: Sambal dipisah, bungkus rapi, dll..."><?= e($savedNote) ?></textarea>
                         </div>
                    </div>

                    <aside class="checkout-sidebar">
                         <div class="cart-summary">
                              <h3 class="cart-summary__title">Total Tagihan</h3>

                              <div class="cart-summary__rows">
                                   <?php foreach ($cart as $item): ?>
                                        <div class="cart-summary__row cart-summary__row--sm">
                                             <span><?= e($item['name']) ?> <span class="text-muted">(x<?= $item['qty'] ?>)</span></span>
                                             <span class="font-mono"><?= function_exists('formatRupiah') ? formatRupiah($item['price'] * $item['qty']) : 'Rp '.number_format($item['price']*$item['qty'],0,',','.') ?></span>
                                        </div>
                                   <?php endforeach; ?>
                                   <div class="cart-summary__row" style="margin-top: 16px;">
                                        <span>Biaya Layanan Sistem</span>
                                        <span class="text-muted font-mono">Gratis</span>
                                   </div>
                              </div>

                              <div class="cart-summary__total">
                                   <span>Total Akhir</span>
                                   <span class="font-mono"><?= function_exists('formatRupiah') ? formatRupiah($total) : 'Rp '.number_format($total,0,',','.') ?></span>
                              </div>

                              <button type="submit" class="btn btn--primary btn--full btn--lg" id="submitBtn" style="margin-top: 24px;">
                                   <span class="btn-text">Bayar Sekarang</span>
                                   <span class="btn-loader" hidden>
                                        <svg class="spin" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                             <path d="M21 12a9 9 0 1 1-6.219-8.56" />
                                        </svg>
                                   </span>
                              </button>

                              <a href="<?= base_url('public/cart/index.php') ?>" class="btn btn--ghost btn--full" style="margin-top:12px">
                                   ← Kembali ke Keranjang
                              </a>
                         </div>
                    </aside>
               </form>
          </div>
     </main>

     <?php if(file_exists('../../components/footer.php')) include '../../components/footer.php'; ?>
     
     <script>
          // Efek Loading saat tombol submit ditekan agar tidak di-klik 2x (mencegah double order)
          document.getElementById('checkoutForm')?.addEventListener('submit', function (e) {
               const btn = document.getElementById('submitBtn');
               // Cegah submit berulang
               if (btn.disabled) {
                   e.preventDefault();
                   return;
               }
               btn.disabled = true;
               btn.style.opacity = '0.8';
               btn.querySelector('.btn-text').hidden = true;
               btn.querySelector('.btn-loader').hidden = false;
          });
     </script>
</body>
</html>