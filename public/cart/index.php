<?php
session_start();
require '../../core/database.php';
require '../../core/helpers.php';

// Simpan catatan ke session dan redirect ke checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['go_checkout'])) {
    $_SESSION['cart_note'] = sanitize($_POST['cart_note'] ?? '');
    redirect(base_url('public/checkout/index.php'));
}

$flash     = function_exists('getFlash') ? getFlash() : null;
$cart      = $_SESSION['cart'] ?? [];
$cartTotal = function_exists('getCartTotal') ? getCartTotal() : 0;
$cartCount = function_exists('getCartCount') ? getCartCount() : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja — Kantin Digital</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600;700&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('public/assets/css/public.css') ?>">

    <style>
        /* ── Penyempurnaan UI Keranjang ──────────────────────────── */
        :root {
            --bg-body: #0a0c10;
            --bg-surface: #13161e;
            --border-color: #ffffff15;
            --text-main: #f3f4f6;
            --text-muted: #9ca3af;
            --accent-color: #f97316;
            --danger-color: #ef4444;
        }

        body { background: var(--bg-body); color: var(--text-main); font-family: 'DM Sans', sans-serif; }
        
        .page-header { margin-bottom: 32px; border-bottom: 1px solid var(--border-color); padding-bottom: 24px; }
        .page-title { font-family: 'Space Grotesk', sans-serif; font-size: 32px; font-weight: 700; margin-bottom: 8px; }
        .page-subtitle { color: var(--text-muted); font-size: 15px; }

        /* Layout Grid */
        .cart-layout { display: grid; grid-template-columns: 1fr 380px; gap: 32px; align-items: start; }
        
        /* Item List */
        .cart-items { display: flex; flex-direction: column; gap: 16px; }
        .cart-item { 
            display: flex; gap: 20px; padding: 20px; 
            background: var(--bg-surface); border: 1px solid var(--border-color); 
            border-radius: 16px; align-items: center; transition: all 0.2s; 
        }
        .cart-item:hover { border-color: #ffffff30; }
        
        .cart-item__img-wrap { width: 88px; height: 88px; border-radius: 12px; overflow: hidden; background: #1a1d26; flex-shrink: 0; }
        .cart-item__img { width: 100%; height: 100%; object-fit: cover; }
        .cart-item__img-placeholder { width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; color: var(--text-muted); }
        
        .cart-item__info { flex: 1; }
        .cart-item__name { font-family: 'Space Grotesk', sans-serif; font-weight: 600; font-size: 17px; margin-bottom: 6px; color: #fff; }
        .cart-item__variant { font-size: 13px; color: var(--text-muted); margin-bottom: 8px; display: inline-block; background: #ffffff10; padding: 2px 8px; border-radius: 4px; }
        .cart-item__price { color: var(--accent-color); font-weight: 600; font-size: 15px; }
        
        /* Qty Control */
        .qty-control { display: flex; align-items: center; background: #00000040; border: 1px solid var(--border-color); border-radius: 100px; overflow: hidden; height: 38px; }
        .qty-btn { width: 36px; height: 100%; display: flex; align-items: center; justify-content: center; color: var(--text-main); font-size: 18px; transition: 0.2s; }
        .qty-btn:hover { background: #ffffff10; color: var(--accent-color); }
        .qty-value { width: 40px; text-align: center; font-size: 14px; font-weight: 600; }
        
        .cart-item__subtotal { font-weight: 700; font-size: 16px; width: 120px; text-align: right; }
        
        .cart-item__remove { 
            color: var(--text-muted); padding: 10px; border-radius: 50%; transition: 0.2s; 
            display: flex; align-items: center; justify-content: center; margin-left: 10px;
        }
        .cart-item__remove:hover { color: var(--danger-color); background: #ef444415; }

        /* Summary Card */
        .cart-summary { background: var(--bg-surface); border: 1px solid var(--border-color); border-radius: 16px; padding: 28px; position: sticky; top: 24px; }
        .cart-summary__title { font-family: 'Space Grotesk', sans-serif; font-size: 20px; font-weight: 700; margin-bottom: 24px; padding-bottom: 16px; border-bottom: 1px dashed var(--border-color); }
        .cart-summary__row { display: flex; justify-content: space-between; margin-bottom: 16px; font-size: 14px; color: var(--text-muted); }
        .cart-summary__total { display: flex; justify-content: space-between; margin-top: 24px; padding-top: 20px; border-top: 1px dashed var(--border-color); font-size: 18px; font-weight: 700; color: #fff; }
        
        .note-input {
            width: 100%; background: #00000040; border: 1px solid var(--border-color); border-radius: 12px; 
            padding: 12px 16px; color: var(--text-main); font-family: inherit; font-size: 14px; 
            resize: vertical; outline: none; transition: 0.2s; margin-top: 8px;
        }
        .note-input:focus { border-color: var(--accent-color); background: #000; }

        /* Utilities */
        .font-mono { font-variant-numeric: tabular-nums; letter-spacing: -0.02em; }
        .text-muted { color: var(--text-muted); }
        .btn-action-group { display: flex; flex-direction: column; gap: 12px; margin-top: 28px; }

        /* Responsive */
        @media (max-width: 992px) {
            .cart-layout { grid-template-columns: 1fr; }
            .cart-item { flex-wrap: wrap; }
            .cart-item__subtotal { width: auto; flex: 1; text-align: left; order: 4; }
            .qty-control { order: 3; }
        }
    </style>
</head>
<body>

<?php if(file_exists('../../components/navbar.php')) include '../../components/navbar.php'; ?>
<div class="toast-container" id="toastContainer"></div>

<main class="section">
    <div class="container container--narrow">
        
        <div class="page-header">
            <h1 class="page-title">Keranjang Belanja</h1>
            <p class="page-subtitle">Anda memiliki <b><?= $cartCount ?> item</b> dalam keranjang.</p>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert--<?= $flash['type'] ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <?php if (empty($cart)): ?>
        <div class="empty-state">
            <div class="empty-state-icon" style="margin: 0 auto 24px; width: 80px; height: 80px; background: #13161e; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 1px solid #ffffff15;">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="var(--text-muted)" stroke-width="2">
                    <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                </svg>
            </div>
            <h3 class="empty-state-title" style="font-family:'Space Grotesk',sans-serif; font-size:24px; margin-bottom:8px;">Keranjang Masih Kosong</h3>
            <p class="empty-state-desc" style="color:var(--text-muted); margin-bottom:24px;">Sepertinya Anda belum menambahkan makanan atau minuman.</p>
            <a href="<?= base_url('public/index.php') ?>" class="btn btn--primary">Lihat Menu Kantin</a>
        </div>
        
        <?php else: ?>

        <div class="cart-layout">
            <div class="cart-items" id="cartItems">
                <?php foreach ($cart as $id => $item): ?>
                <div class="cart-item" id="cart-item-<?= $id ?>">
                    
                    <div class="cart-item__img-wrap">
                        <?php if (!empty($item['image'])): ?>
                            <img src="<?= base_url('public/uploads/' . e($item['image'])) ?>" alt="<?= e($item['name']) ?>" class="cart-item__img">
                        <?php else: ?>
                            <div class="cart-item__img-placeholder">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="3" width="18" height="18" rx="2"/>
                                    <circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/>
                                </svg>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="cart-item__info">
                        <div class="cart-item__name"><?= e($item['name']) ?></div>
                        <?php if (!empty($item['variant_name'])): ?>
                            <div class="cart-item__variant"><?= e($item['variant_name']) ?></div>
                        <?php endif; ?>
                        <div class="cart-item__price"><?= function_exists('formatRupiah') ? formatRupiah($item['price']) : 'Rp '.number_format($item['price'],0,',','.') ?></div>
                    </div>

                    <div class="qty-control">
                        <button type="button" class="qty-btn" onclick="updateQty(<?= $id ?>, -1)" aria-label="Kurangi">−</button>
                        <span class="qty-value font-mono" id="qty-<?= $id ?>"><?= $item['qty'] ?></span>
                        <button type="button" class="qty-btn" onclick="updateQty(<?= $id ?>, 1)" aria-label="Tambah">+</button>
                    </div>

                    <div class="cart-item__subtotal font-mono" id="subtotal-<?= $id ?>">
                        <?= function_exists('formatRupiah') ? formatRupiah($item['price'] * $item['qty']) : 'Rp '.number_format($item['price'] * $item['qty'],0,',','.') ?>
                    </div>

                    <button type="button" class="cart-item__remove" onclick="removeItem(<?= $id ?>)" aria-label="Hapus Item" title="Hapus dari keranjang">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M10 11v6M14 11v6"/>
                        </svg>
                    </button>
                    
                </div>
                <?php endforeach; ?>
            </div>

            <aside class="cart-summary">
                <form method="POST" id="checkoutForm">
                    <h3 class="cart-summary__title">Ringkasan Belanja</h3>

                    <div class="cart-summary__row">
                        <span>Total Harga (<?= $cartCount ?> barang)</span>
                        <span id="totalDisplay" class="font-mono text-main"><?= function_exists('formatRupiah') ? formatRupiah($cartTotal) : 'Rp '.number_format($cartTotal,0,',','.') ?></span>
                    </div>
                    
                    <div class="cart-summary__row">
                        <span>Biaya Layanan Kantin</span>
                        <span class="font-mono text-muted">Gratis</span>
                    </div>

                    <div style="margin-top:24px;">
                        <label for="cart_note" style="font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:1px; color:var(--text-muted);">
                            Catatan Pesanan (Opsional)
                        </label>
                        <textarea id="cart_note" name="cart_note" class="note-input" rows="3" placeholder="Contoh: Sambal dipisah, bungkus rapi..."><?= e($_SESSION['cart_note'] ?? '') ?></textarea>
                    </div>

                    <div class="cart-summary__total">
                        <span>Total Bayar</span>
                        <span id="grandTotalDisplay" class="font-mono" style="color:var(--accent-color);"><?= function_exists('formatRupiah') ? formatRupiah($cartTotal) : 'Rp '.number_format($cartTotal,0,',','.') ?></span>
                    </div>

                    <div class="btn-action-group">
                        <?php if (function_exists('isLoggedIn') && isLoggedIn()): ?>
                            <button type="submit" name="go_checkout" class="btn btn--primary btn--full" style="padding:14px; font-size:15px; background-color: #f97316; color: #ffffff; border: none; border-radius: 100px;">
                            Lanjut ke Pembayaran
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-left:8px;">
                                <path d="M5 12h14M12 5l7 7-7 7"/>
                            </svg>
                        </button>
                        <?php else: ?>
                            <a href="<?= base_url('auth/login.php?redirect=' . urlencode(base_url('public/checkout/index.php'))) ?>" class="btn btn--primary btn--full" style="padding:14px; font-size:15px;">
                                Login untuk Melanjutkan
                            </a>
                        <?php endif; ?>

                        <div style="display:flex; gap:10px;">
                            <a href="<?= base_url('public/index.php') ?>" class="btn btn--ghost" style="flex:1; justify-content:center;">
                                Tambah Menu
                            </a>
                            <button type="button" class="btn btn--ghost" style="flex:1; justify-content:center; color:var(--danger-color); border-color:#ef444430;" onclick="clearCart()">
                                Kosongkan
                            </button>
                        </div>
                    </div>
                </form>
            </aside>
        </div>
        <?php endif; ?>
    </div>
</main>

<?php if(file_exists('../../components/footer.php')) include '../../components/footer.php'; ?>

<script>
const BASE_URL = <?= defined('BASE_URL') ? json_encode(BASE_URL) : '""' ?>;
// Map harga per item dari PHP agar aman diakses oleh JS
const PRICE_MAP = <?= json_encode(array_map(fn($i) => (float)$i['price'], $cart)) ?>;

function formatRupiah(n) {
    return 'Rp ' + Math.round(n).toLocaleString('id-ID').replace(/,/g, '.');
}

async function updateQty(id, delta) {
    const qtyEl = document.getElementById('qty-' + id);
    let currentQty = parseInt(qtyEl.textContent) || 1;
    const newQty = Math.max(1, currentQty + delta);
    
    // Jika tombol min ditekan tapi qty sudah 1, tawarkan untuk hapus item
    if (currentQty === 1 && delta === -1) {
        removeItem(id);
        return;
    }

    try {
        const res = await fetch(BASE_URL + '/public/cart/action.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'update', id, qty: newQty })
        });
        const data = await res.json();
        
        if (data.success) {
            qtyEl.textContent = newQty;
            const price = PRICE_MAP[id] || 0;
            document.getElementById('subtotal-' + id).textContent = formatRupiah(price * newQty);
            updateTotals(data.cart_total, data.cart_count);
        } else {
            showToast(data.message || 'Gagal memperbarui kuantitas', 'error');
        }
    } catch (err) {
        console.error('Update Qty Error:', err);
        showToast('Terjadi kesalahan jaringan.', 'error');
    }
}

async function removeItem(id) {
    if (!confirm('Apakah Anda yakin ingin menghapus menu ini dari keranjang?')) return;
    
    try {
        const res = await fetch(BASE_URL + '/public/cart/action.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'remove', id })
        });
        const data = await res.json();
        
        if (data.success) {
            const el = document.getElementById('cart-item-' + id);
            // Animasi penghapusan halus
            el.style.transform = 'translateX(-20px)';
            el.style.opacity = '0';
            setTimeout(() => {
                el.style.height = '0';
                el.style.margin = '0';
                el.style.padding = '0';
                el.style.border = 'none';
                setTimeout(() => el.remove(), 300);
            }, 200);
            
            updateTotals(data.cart_total, data.cart_count);
            showToast('Item berhasil dihapus', 'success');
            
            // Reload halaman jika keranjang benar-benar kosong untuk menampilkan empty state
            if (data.cart_count === 0) {
                setTimeout(() => location.reload(), 600);
            }
        }
    } catch (err) {
        showToast('Gagal menghapus item.', 'error');
    }
}

async function clearCart() {
    if (!confirm('Kosongkan seluruh keranjang Anda?')) return;
    
    try {
        const res = await fetch(BASE_URL + '/public/cart/action.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'clear' })
        });
        const data = await res.json();
        if (data.success) location.reload();
    } catch (err) {
        showToast('Gagal mengosongkan keranjang.', 'error');
    }
}

function updateTotals(total, count) {
    const totalEl = document.getElementById('totalDisplay');
    const grandEl = document.getElementById('grandTotalDisplay');
    const formatted = formatRupiah(total);
    
    if (totalEl) totalEl.textContent = formatted;
    if (grandEl) grandEl.textContent = formatted;

    // Update badge notifikasi di Navbar (jika ada class .nav-cart-count)
    const badge = document.querySelector('.nav-cart-count');
    if (badge) {
        badge.textContent = count;
        if (count === 0) badge.remove(); // Sembunyikan badge jika kosong
    }
}

function showToast(msg, type = 'info') {
    const c = document.getElementById('toastContainer');
    if (!c) return;
    const t = document.createElement('div');
    t.className = `toast toast--${type}`;
    t.innerHTML = `
        <span class="toast-dot"></span>
        <span>${msg}</span>
        <button class="toast-close" onclick="this.parentElement.remove()">&times;</button>
    `;
    c.appendChild(t);
    // Animasi muncul
    requestAnimationFrame(() => {
        requestAnimationFrame(() => t.classList.add('show'));
    });
    // Hapus otomatis
    setTimeout(() => {
        t.classList.remove('show');
        setTimeout(() => t.remove(), 300);
    }, 4000);
}
</script>
</body>
</html>