<?php
session_start();
require '../core/database.php';
require '../core/helpers.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { redirect(base_url('public/index.php')); }

$product = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT p.*, c.name as cat_name
     FROM products p LEFT JOIN categories c ON p.category_id=c.id
     WHERE p.id=$id"
));
if (!$product) { redirect(base_url('public/index.php')); }

$variants_q = mysqli_query($conn, "SELECT * FROM product_variants WHERE product_id=$id AND status='available' ORDER BY id");
$variants = [];
while ($v = mysqli_fetch_assoc($variants_q)) $variants[] = $v;

$imgSrc = !empty($product['image'])
    ? base_url('public/uploads/' . rawurlencode($product['image']))
    : base_url('public/uploads/default.jpg');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($product['name']) ?> — Kantin Digital</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('public/assets/css/public.css') ?>">
    <style>
        .product-detail { max-width: 1100px; margin: 0 auto; padding: 100px 24px 60px; display: grid; grid-template-columns: 1fr 1fr; gap: 60px; align-items: start; }
        @media(max-width:768px){ .product-detail{ grid-template-columns:1fr; gap:32px; padding-top:80px; } }
        .pd-img-wrap { border-radius: 16px; overflow: hidden; background: #13161e; aspect-ratio: 4/3; }
        .pd-img-wrap img { width:100%; height:100%; object-fit:cover; }
        .pd-cat { font-size:12px; letter-spacing:.1em; text-transform:uppercase; color:#f97316; margin-bottom:12px; }
        .pd-name { font-size: clamp(24px,4vw,40px); font-weight:800; line-height:1.1; margin-bottom:16px; }
        .pd-price { font-size:28px; font-weight:700; font-family:'Space Mono',monospace; color:#f0f0f0; margin-bottom:8px; }
        .pd-price-variant { font-size:14px; color:#9ca3af; margin-bottom:24px; }
        .pd-stock { font-size:13px; color:#9ca3af; margin-bottom:28px; }
        .pd-stock span { color:#22c55e; font-weight:600; }
        .section-label { font-size:12px; font-weight:600; text-transform:uppercase; letter-spacing:.1em; color:#9ca3af; margin-bottom:10px; }
        .variants-grid { display:flex; flex-wrap:wrap; gap:8px; margin-bottom:28px; }
        .variant-btn { padding:8px 16px; border-radius:8px; border:1px solid #2a2d36; background:transparent; color:#f0f0f0; font-size:13px; font-family:'Space Grotesk',sans-serif; cursor:pointer; transition:all .15s; display:flex; flex-direction:column; align-items:center; gap:2px; }
        .variant-btn:hover { border-color:#f97316; }
        .variant-btn.selected { border-color:#f97316; background:#f9731615; color:#f97316; }
        .variant-btn .v-extra { font-size:11px; color:#6b7280; }
        .variant-btn.selected .v-extra { color:#fb923c; }
        .qty-row { display:flex; align-items:center; gap:12px; margin-bottom:28px; }
        .qty-ctrl { display:flex; align-items:center; background:#13161e; border:1px solid #2a2d36; border-radius:8px; overflow:hidden; }
        .qty-ctrl button { width:40px; height:40px; font-size:20px; background:none; border:none; color:#f0f0f0; cursor:pointer; transition:background .15s; }
        .qty-ctrl button:hover { background:#1a1d26; }
        .qty-ctrl span { width:44px; text-align:center; font-weight:600; font-size:16px; }
        .btn-add-cart { display:flex; align-items:center; gap:10px; padding:14px 32px; background:#f97316; color:#fff; border:none; border-radius:10px; font-size:16px; font-weight:700; font-family:'Space Grotesk',sans-serif; cursor:pointer; transition:all .2s; width:100%; justify-content:center; }
        .btn-add-cart:hover { background:#ea6a0f; transform:translateY(-2px); box-shadow:0 8px 24px #f9731440; }
        .btn-add-cart:disabled { opacity:.5; cursor:not-allowed; transform:none; }
        .back-link { display:inline-flex; align-items:center; gap:6px; color:#9ca3af; font-size:14px; margin-bottom:32px; }
        .back-link:hover { color:#f0f0f0; }
        .toast-container { position:fixed; top:20px; right:20px; z-index:9999; display:flex; flex-direction:column; gap:8px; }
        .toast { display:flex; align-items:center; gap:10px; padding:12px 16px; border-radius:8px; background:#13161e; border:1px solid #2a2d36; font-size:14px; max-width:320px; opacity:0; transform:translateX(20px); transition:all .3s; pointer-events:none; }
        .toast.show { opacity:1; transform:none; pointer-events:auto; }
        .toast--success { border-color:#22c55e; }
        .toast--error { border-color:#ef4444; }
    </style>
</head>
<body>
<?php include '../components/navbar.php'; ?>
<div class="toast-container" id="toastContainer"></div>

<div class="product-detail">
    <!-- Gambar -->
    <div>
        <a href="<?= base_url('public/index.php') ?>" class="back-link">
            ← Kembali ke Menu
        </a>
        <div class="pd-img-wrap">
            <img src="<?= e($imgSrc) ?>" alt="<?= e($product['name']) ?>"
                 onerror="this.src='<?= base_url('public/uploads/default.jpg') ?>'">
        </div>
    </div>

    <!-- Info Produk -->
    <div>
        <div class="pd-cat"><?= e($product['cat_name'] ?? 'Produk') ?></div>
        <h1 class="pd-name"><?= e($product['name']) ?></h1>
        <div class="pd-price" id="displayPrice"><?= formatRupiah($product['price']) ?></div>
        <div class="pd-price-variant" id="variantLabel">Harga dasar</div>
        <div class="pd-stock">
            <?php if ($product['stock'] > 0): ?>
                Tersedia: <span><?= $product['stock'] ?> porsi</span>
            <?php else: ?>
                <span style="color:#ef4444">Stok habis</span>
            <?php endif; ?>
        </div>

        <?php if (!empty($variants)): ?>
        <!-- Pilihan Varian -->
        <div class="section-label">Pilih Varian</div>
        <div class="variants-grid">
            <button class="variant-btn selected" data-variant="0" data-extra="0" data-name=""
                    onclick="selectVariant(this)">
                <span>Original</span>
                <span class="v-extra">+Rp 0</span>
            </button>
            <?php foreach ($variants as $v): ?>
            <button class="variant-btn"
                    data-variant="<?= $v['id'] ?>"
                    data-extra="<?= $v['extra_price'] ?>"
                    data-name="<?= e($v['name']) ?>"
                    onclick="selectVariant(this)">
                <span><?= e($v['name']) ?></span>
                <span class="v-extra">+<?= formatRupiah($v['extra_price']) ?></span>
            </button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Quantity -->
        <div class="section-label">Jumlah</div>
        <div class="qty-row">
            <div class="qty-ctrl">
                <button type="button" onclick="changeQty(-1)">−</button>
                <span id="qtyVal">1</span>
                <button type="button" onclick="changeQty(1)">+</button>
            </div>
            <span style="font-size:13px;color:#9ca3af;">Maks. <?= $product['stock'] ?> porsi</span>
        </div>

        <!-- Tombol Tambah -->
        <?php if ($product['stock'] > 0): ?>
        <button class="btn-add-cart" onclick="addToCartFromDetail()" id="addBtn">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
            </svg>
            Tambah ke Keranjang
        </button>
        <?php else: ?>
        <button class="btn-add-cart" disabled>Stok Habis</button>
        <?php endif; ?>
    </div>
</div>

<?php include '../components/footer.php'; ?>

<script>
window.BASE_URL = <?= json_encode(BASE_URL) ?>;
const PRODUCT_ID    = <?= (int)$product['id'] ?>;
const PRODUCT_NAME  = <?= json_encode($product['name']) ?>;
const BASE_PRICE    = <?= (float)$product['price'] ?>;
const MAX_STOCK     = <?= (int)$product['stock'] ?>;

let selectedVariantId   = 0;
let selectedVariantName = '';
let selectedExtraPrice  = 0;
let qty = 1;

function selectVariant(btn) {
    document.querySelectorAll('.variant-btn').forEach(b => b.classList.remove('selected'));
    btn.classList.add('selected');
    selectedVariantId   = parseInt(btn.dataset.variant) || 0;
    selectedVariantName = btn.dataset.name || '';
    selectedExtraPrice  = parseFloat(btn.dataset.extra) || 0;
    updatePriceDisplay();
}

function changeQty(delta) {
    qty = Math.max(1, Math.min(MAX_STOCK, qty + delta));
    document.getElementById('qtyVal').textContent = qty;
}

function updatePriceDisplay() {
    const total = BASE_PRICE + selectedExtraPrice;
    document.getElementById('displayPrice').textContent = 'Rp ' + Math.round(total).toLocaleString('id-ID');
    document.getElementById('variantLabel').textContent = selectedVariantName
        ? 'Varian: ' + selectedVariantName + (selectedExtraPrice > 0 ? ' (+Rp ' + Math.round(selectedExtraPrice).toLocaleString('id-ID') + ')' : '')
        : 'Harga dasar';
}

async function addToCartFromDetail() {
    const btn = document.getElementById('addBtn');
    btn.disabled = true;
    btn.textContent = 'Menambahkan...';

    const finalPrice = BASE_PRICE + selectedExtraPrice;
    try {
        const res = await fetch(window.BASE_URL + '/public/cart/action.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'add',
                id: PRODUCT_ID,
                name: PRODUCT_NAME,
                price: finalPrice,
                qty: qty,
                variant_id: selectedVariantId,
                variant_name: selectedVariantName
            })
        });
        const data = await res.json();
        if (data.success) {
            showToast('✓ ' + PRODUCT_NAME + ' ditambahkan ke keranjang!', 'success');
            // Update cart badge di navbar
            const badge = document.querySelector('.nav-cart-count');
            if (badge) {
                badge.textContent = data.cart_count;
            } else if (data.cart_count > 0) {
                const cartBtn = document.querySelector('.nav-cart-btn');
                if (cartBtn) {
                    const span = document.createElement('span');
                    span.className = 'nav-cart-count';
                    span.textContent = data.cart_count;
                    cartBtn.appendChild(span);
                }
            }
        } else {
            showToast(data.message || 'Gagal menambahkan', 'error');
        }
    } catch(e) {
        showToast('Terjadi kesalahan koneksi', 'error');
    }
    btn.disabled = false;
    btn.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg> Tambah ke Keranjang';
}

function showToast(msg, type) {
    const c = document.getElementById('toastContainer');
    const t = document.createElement('div');
    t.className = 'toast toast--' + type;
    t.textContent = msg;
    c.appendChild(t);
    requestAnimationFrame(() => t.classList.add('show'));
    setTimeout(() => { t.classList.remove('show'); setTimeout(() => t.remove(), 300); }, 3500);
}
</script>
</body>
</html>
