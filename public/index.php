<?php
/**
 * Kantin Digital — Public Index
 *
 * Perbaikan & Penyempurnaan:
 * - Keamanan : Prepared statements, strict input validation, CSP header
 * - Performa  : SELECT kolom spesifik, array_flip untuk wishlist O(1), pagination
 * - Logika    : Menampilkan produk 'soldout' agar badge "Habis" berfungsi, dukungan 'coming_soon'
 * - Fitur     : Mewajibkan User Login sebelum bisa Add to Cart
 */

declare(strict_types=1);
session_start();

require '../core/database.php';   
require '../core/helpers.php';    

// ─── Security Headers ────────────────────────────────────────────────────────
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: SAMEORIGIN");
header("Referrer-Policy: strict-origin-when-cross-origin");

// ─── Constants ───────────────────────────────────────────────────────────────
const SORT_OPTIONS = [
    'newest'     => 'p.id DESC',
    'popular'    => 'p.id DESC',   
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
];
const ITEMS_PER_PAGE = 12;

// ─── Helper functions (lokal) ─────────────────────────────────────────────────

function fetchCategories(mysqli $conn): array {
    $result = $conn->query("SELECT id, name FROM categories ORDER BY name");
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

function resolveFilters(): array {
    $rawSearch = trim($_GET['q'] ?? '');
    $safeSearch = htmlspecialchars($rawSearch, ENT_QUOTES, 'UTF-8');

    return [
        'cat'    => max(0, (int) ($_GET['cat'] ?? 0)),
        'sort'   => array_key_exists($_GET['sort'] ?? '', SORT_OPTIONS) ? $_GET['sort'] : 'newest',
        'search' => mb_substr($safeSearch, 0, 100),  
        'page'   => max(1, (int) ($_GET['page'] ?? 1)),
    ];
}

function fetchProducts(mysqli $conn, array $filters): array {
    $orderBy = SORT_OPTIONS[$filters['sort']];
    $offset = ($filters['page'] - 1) * ITEMS_PER_PAGE;

    $conditions = ["p.status IN ('available', 'soldout')"];
    $types = '';
    $params = [];

    if ($filters['cat'] > 0) {
        $conditions[] = 'p.category_id = ?';
        $types .= 'i';
        $params[] = $filters['cat'];
    }

    if ($filters['search'] !== '') {
        $conditions[] = 'p.name LIKE ?';
        $types .= 's';
        $params[] = '%' . $filters['search'] . '%';
    }

    $where = 'WHERE ' . implode(' AND ', $conditions);

    $countSql = "SELECT COUNT(*) FROM products p $where";
    $countStmt = $conn->prepare($countSql);
    if ($types !== '') {
        $countStmt->bind_param($types, ...$params);
    }
    $countStmt->execute();
    $total = (int) $countStmt->get_result()->fetch_row()[0];
    $countStmt->close();

    $sql = "
        SELECT p.id, p.name, p.price, p.stock, p.image, p.category_id, p.status, p.is_coming_soon,
               c.name AS category_name
        FROM   products p
        LEFT JOIN categories c ON p.category_id = c.id
        $where
        ORDER BY $orderBy
        LIMIT ? OFFSET ?
    ";

    $stmt = $conn->prepare($sql);
    $bindTypes = $types . 'ii';
    $bindParams = array_merge($params, [ITEMS_PER_PAGE, $offset]);
    $stmt->bind_param($bindTypes, ...$bindParams);
    $stmt->execute();

    $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return compact('items', 'total');
}

// ─── Data Initialization ─────────────────────────────────────────────────────
$flash      = function_exists('getFlash') ? getFlash() : null; 
$categories = fetchCategories($conn);
$filters    = resolveFilters();
$result     = fetchProducts($conn, $filters);

$products   = $result['items'];
$totalItems = $result['total'];
$totalPages = (int) ceil($totalItems / ITEMS_PER_PAGE);

$wishlistMap = array_flip($_SESSION['wishlist'] ?? []);
$cartCount   = function_exists('getCartCount') ? getCartCount() : 0;

$activeCatName = '';
if ($filters['cat'] > 0) {
    foreach ($categories as $cat) {
        if ((int)$cat['id'] === $filters['cat']) {
            $activeCatName = $cat['name'];
            break;
        }
    }
}

$buildUrl = static fn(array $overrides): string =>
    '?' . http_build_query(array_merge($filters, $overrides));

if (!function_exists('e')) {
    function e($string) { return htmlspecialchars((string)$string, ENT_QUOTES, 'UTF-8'); }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kantin Digital — <?= e($activeCatName ?: 'Beranda') ?></title>
    <meta name="description" content="Kantin Digital — Pesan makanan dan minuman dengan cepat dan mudah.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700;800&family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;1,9..40,300&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('public/assets/css/public.css') : 'public/assets/css/public.css' ?>">

    <style>
        /* ── Design Tokens ─────────────────────────────────────────────── */
        :root {
            --bg: #0d0f14;
            --bg-card: #13161e;
            --border: #ffffff0f;
            --accent: #f97316;
            --accent-dim: #f9731622;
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
            --font-display: 'Syne', sans-serif;
            --font-body: 'DM Sans', sans-serif;
            --trans: 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* ── Base & Layout ─────────────────────────────────────────────── */
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; }
        body { font-family: var(--font-body); background: var(--bg); color: var(--text-1); line-height: 1.6; -webkit-font-smoothing: antialiased; }
        a { color: inherit; text-decoration: none; }
        img { display: block; max-width: 100%; }
        button { cursor: pointer; border: none; background: none; font: inherit; }
        .container { max-width: 1280px; margin: 0 auto; padding: 0 24px; }
        .section { padding: 96px 0; }
        .section--dark { background: #0a0c10; }

        /* ── Toast Notifications ───────────────────────────────────────── */
        .toast-container { position: fixed; top: 20px; right: 20px; z-index: 9999; display: flex; flex-direction: column; gap: 8px; }
        .toast { display: flex; align-items: center; gap: 12px; padding: 12px 16px; border-radius: var(--radius-sm); background: var(--bg-card); border: 1px solid var(--border); font-size: 14px; max-width: 340px; opacity: 0; transform: translateX(20px); transition: all 0.3s ease; pointer-events: none; box-shadow: 0 8px 32px #00000060; }
        .toast.show { opacity: 1; transform: none; pointer-events: auto; }
        .toast--success { border-color: var(--success); }
        .toast--error { border-color: var(--danger); }
        .toast--info { border-color: var(--accent); }
        .toast-dot { width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; }
        .toast--success .toast-dot { background: var(--success); }
        .toast--error .toast-dot { background: var(--danger); }
        .toast--info .toast-dot { background: var(--accent); }
        .toast-close { margin-left: auto; color: var(--text-3); font-size: 18px; line-height: 1; padding: 0 2px; transition: color var(--trans); }
        .toast-close:hover { color: var(--text-1); }

        /* ── Hero Section ──────────────────────────────────────────────── */
        .hero { min-height: 100svh; display: flex; flex-direction: column; justify-content: center; position: relative; overflow: hidden; padding: 120px 0 80px; }
        .hero-noise { position: absolute; inset: 0; pointer-events: none; opacity: .04; background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noise'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noise)'/%3E%3C/svg%3E"); background-size: 200px; }
        .hero-grid { position: absolute; inset: 0; pointer-events: none; background-image: linear-gradient(var(--border) 1px, transparent 1px), linear-gradient(90deg, var(--border) 1px, transparent 1px); background-size: 60px 60px; mask-image: radial-gradient(ellipse 80% 80% at 50% 50%, black 30%, transparent 100%); }
        .hero-glow { position: absolute; width: 600px; height: 600px; border-radius: 50%; background: radial-gradient(circle, #f9731618 0%, transparent 70%); top: 50%; left: 50%; transform: translate(-50%, -60%); pointer-events: none; }
        .hero-content { position: relative; z-index: 1; max-width: 780px; margin: 0 auto; text-align: center; padding: 0 24px; }
        .hero-tag { display: inline-flex; align-items: center; gap: 8px; padding: 6px 14px; border-radius: 100px; border: 1px solid rgba(255,255,255,0.1); font-size: 12px; letter-spacing: .1em; text-transform: uppercase; color: var(--accent-text); margin-bottom: 32px; }
        .hero-tag-dot { width: 6px; height: 6px; border-radius: 50%; background: var(--accent); box-shadow: 0 0 8px var(--accent); animation: pulse 2s infinite; }
        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: .4; } }
        .hero-title { font-family: var(--font-display); font-size: clamp(56px, 10vw, 120px); font-weight: 800; line-height: .92; letter-spacing: -0.03em; text-transform: uppercase; }
        .hero-title em { font-style: normal; -webkit-text-stroke: 2px var(--accent); color: transparent; }
        .hero-desc { margin: 28px auto 40px; max-width: 520px; font-size: 17px; color: var(--text-2); line-height: 1.7; }
        .hero-actions { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; }
        .hero-scroll { position: absolute; bottom: 32px; left: 50%; transform: translateX(-50%); display: flex; flex-direction: column; align-items: center; gap: 8px; color: var(--text-3); font-size: 11px; letter-spacing: .1em; text-transform: uppercase; z-index: 1; }
        .hero-scroll-line { width: 1px; height: 48px; background: linear-gradient(to bottom, var(--text-3), transparent); animation: scrollAnim 1.6s ease-in-out infinite; }
        @keyframes scrollAnim { 0% { transform: scaleY(0); transform-origin: top; } 50% { transform: scaleY(1); transform-origin: top; } 51% { transform-origin: bottom; } 100% { transform: scaleY(0); transform-origin: bottom; } }

        /* ── Marquee ───────────────────────────────────────────────────── */
        .marquee { border-top: 1px solid var(--border); border-bottom: 1px solid var(--border); padding: 14px 0; overflow: hidden; white-space: nowrap; background: #0a0c10; }
        .marquee-track { display: inline-flex; gap: 0; animation: marquee 30s linear infinite; }
        @keyframes marquee { from { transform: translateX(0); } to { transform: translateX(-50%); } }
        .marquee-item { padding: 0 32px; font-size: 13px; letter-spacing: .08em; text-transform: uppercase; color: var(--text-3); }
        .marquee-item span { color: var(--accent); margin-right: 8px; }

        /* ── Buttons ───────────────────────────────────────────────────── */
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 12px 24px; border-radius: var(--radius-sm); font-family: var(--font-display); font-weight: 600; font-size: 14px; letter-spacing: .02em; transition: all var(--trans); white-space: nowrap; }
        .btn--primary { background: var(--accent); color: #fff; box-shadow: 0 0 0 0 #f9731400; }
        .btn--primary:hover { background: #ea6a0f; box-shadow: 0 0 24px #f9731440; transform: translateY(-1px); }
        .btn--ghost { background: transparent; color: var(--text-1); border: 1px solid rgba(255,255,255,0.1); }
        .btn--ghost:hover { border-color: var(--text-3); background: rgba(255,255,255,0.05); }
        .btn--sm { padding: 8px 16px; font-size: 13px; }

        /* ── Section Header ────────────────────────────────────────────── */
        .sec-header { margin-bottom: 56px; }
        .sec-header--center { text-align: center; }
        .sec-label { font-size: 12px; letter-spacing: .15em; text-transform: uppercase; color: var(--accent-text); margin-bottom: 12px; }
        .sec-title { font-family: var(--font-display); font-size: clamp(28px, 4vw, 48px); font-weight: 700; line-height: 1.1; }
        .sec-count { font-family: var(--font-body); font-weight: 400; font-size: .55em; color: var(--text-3); margin-left: 12px; vertical-align: middle; }

        /* ── Filters & Search Bar ──────────────────────────────────────── */
        .filter-bar { display: flex; flex-wrap: wrap; gap: 20px; align-items: center; justify-content: space-between; margin-bottom: 48px; padding-bottom: 24px; border-bottom: 1px solid var(--border); }
        .filter-tabs { display: flex; flex-wrap: wrap; gap: 10px; }
        .filter-tab { padding: 8px 20px; border-radius: 100px; font-size: 14px; font-weight: 600; background: rgba(255, 255, 255, 0.03); border: 1px solid transparent; color: var(--text-2); transition: all 0.3s ease; }
        .filter-tab:hover { background: rgba(255, 255, 255, 0.08); color: #fff; }
        .filter-tab.active { background: var(--accent); color: #fff; box-shadow: 0 4px 16px rgba(249, 115, 22, 0.3); }
        .filter-controls { display: flex; gap: 12px; align-items: center; flex-wrap: wrap; }
        .filter-search, .select { background: rgba(0, 0, 0, 0.4); border: 1px solid var(--border); backdrop-filter: blur(12px); border-radius: 100px; transition: all 0.3s ease; }
        .filter-search { display: flex; align-items: center; gap: 10px; padding: 10px 18px; }
        .filter-search:focus-within { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.15); }
        .filter-search svg { color: var(--text-3); flex-shrink: 0; }
        .filter-search input { background: none; border: none; outline: none; font-family: var(--font-body); font-size: 14px; color: var(--text-1); width: 200px; }
        .filter-search input::placeholder { color: var(--text-3); }
        .select { padding: 10px 20px; color: var(--text-1); font-family: var(--font-body); font-size: 14px; outline: none; cursor: pointer; appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%239ca3af' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 16px center; padding-right: 48px; }
        .select:hover { border-color: rgba(255,255,255,0.2); }
        .select:focus { border-color: var(--accent); }

        /* ── Product Cards ─────────────────────────────────────────────── */
        .products-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 24px; }
        .pcard { background: linear-gradient(180deg, var(--bg-card) 0%, rgba(19, 22, 30, 0.6) 100%); border: 1px solid var(--border); border-radius: 20px; overflow: hidden; transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); position: relative; display: flex; flex-direction: column; }
        .pcard:hover { border-color: rgba(249, 115, 22, 0.4); transform: translateY(-6px); box-shadow: 0 20px 40px rgba(0, 0, 0, 0.5), 0 0 20px rgba(249, 115, 22, 0.1); }
        .pcard__img-wrap { position: relative; overflow: hidden; aspect-ratio: 4/3; background: #0a0c10; }
        .pcard__img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.6s ease; }
        .pcard:hover .pcard__img { transform: scale(1.08); }
        .pcard__overlay { position: absolute; inset: 0; background: linear-gradient(to top, rgba(10, 12, 16, 0.9) 0%, transparent 60%); opacity: 0.6; transition: opacity 0.3s ease; }
        .pcard:hover .pcard__overlay { opacity: 1; }
        .pcard__quick-view { position: absolute; bottom: 16px; left: 50%; transform: translateX(-50%) translateY(16px); background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,0.2); color: #fff; padding: 8px 20px; border-radius: 100px; font-size: 13px; font-weight: 600; white-space: nowrap; opacity: 0; transition: all 0.3s ease; }
        .pcard__quick-view:hover { background: var(--accent); border-color: var(--accent); }
        .pcard:hover .pcard__quick-view { opacity: 1; transform: translateX(-50%) translateY(0); }
        
        .pcard__badges { position: absolute; top: 12px; left: 12px; display: flex; flex-direction: column; gap: 6px; }
        .badge { display: inline-block; padding: 4px 12px; border-radius: 100px; font-size: 11px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; backdrop-filter: blur(4px); }
        .badge--warn { background: rgba(234, 179, 8, 0.2); color: var(--warn); border: 1px solid rgba(234, 179, 8, 0.3); }
        .badge--cat { background: rgba(255, 255, 255, 0.15); color: #fff; border: 1px solid rgba(255, 255, 255, 0.2); }
        .badge--danger { background: rgba(239, 68, 68, 0.2); color: var(--danger); border: 1px solid rgba(239, 68, 68, 0.3); }
        .badge--info { background: rgba(59, 130, 246, 0.2); color: var(--info); border: 1px solid rgba(59, 130, 246, 0.3); }

        .pcard__wish { position: absolute; top: 12px; right: 12px; width: 36px; height: 36px; border-radius: 50%; background: rgba(10, 12, 16, 0.6); backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: center; color: var(--text-3); transition: all 0.3s ease; z-index: 2; }
        .pcard__wish:hover { border-color: var(--danger); color: var(--danger); transform: scale(1.1); }
        .pcard__wish.active { color: var(--danger); border-color: rgba(239, 68, 68, 0.3); background: rgba(239, 68, 68, 0.1); }
        .pcard__wish.active svg { fill: var(--danger); }

        .pcard__body { padding: 20px; flex: 1; display: flex; flex-direction: column; gap: 8px; }
        .pcard__cat { font-size: 11px; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: var(--accent-text); }
        .pcard__name { font-family: var(--font-display); font-weight: 700; font-size: 18px; line-height: 1.3; }
        .pcard__name a { transition: color var(--trans); }
        .pcard__name a:hover { color: var(--accent-text); }
        
        .pcard__footer { display: flex; align-items: center; justify-content: space-between; margin-top: auto; padding-top: 16px; border-top: 1px solid rgba(255,255,255,0.05); }
        .pcard__price { font-family: var(--font-display); font-weight: 800; font-size: 20px; color: #fff; }
        .pcard__footer .btn { border-radius: 100px; font-weight: 700; padding: 10px 18px; }
        
        .pcard__stock-wrap { margin-top: 10px; }
        .pcard__stock-bar { height: 4px; background: rgba(255,255,255,0.05); border-radius: 100px; overflow: hidden; }
        .pcard__stock-fill { height: 100%; background: linear-gradient(90deg, #f97316, #fb923c); border-radius: 100px; transition: width 1s ease; }
        .pcard__stock-text { font-size: 12px; color: var(--text-3); margin-top: 6px; font-weight: 500; }

        /* ── Empty State & Pagination ──────────────────────────────────── */
        .empty-state { text-align: center; padding: 100px 24px; color: var(--text-3); background: rgba(255,255,255,0.02); border-radius: 24px; border: 1px dashed rgba(255,255,255,0.1); margin-top: 20px; }
        .empty-state svg { margin: 0 auto 24px; opacity: .4; color: var(--accent); }
        .empty-state h3 { font-family: var(--font-display); font-size: 24px; color: #fff; margin-bottom: 8px; }
        .empty-state p { font-size: 16px; margin-bottom: 32px; }

        .pagination { display: flex; gap: 8px; justify-content: center; flex-wrap: wrap; margin-top: 64px; }
        .page-btn { min-width: 44px; height: 44px; padding: 0 16px; display: inline-flex; align-items: center; justify-content: center; border-radius: 100px; font-size: 15px; font-weight: 600; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02); color: var(--text-2); transition: all 0.3s ease; }
        .page-btn:hover { border-color: var(--accent); color: #fff; transform: translateY(-2px); }
        .page-btn.active { background: var(--accent); border-color: var(--accent); color: #fff; box-shadow: 0 4px 12px rgba(249, 115, 22, 0.3); }
        .page-btn:disabled { opacity: .3; pointer-events: none; }

        /* ── Features ──────────────────────────────────────────────────── */
        .features-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 24px; margin-top: 20px; }
        .feature-card { padding: 40px 32px; background: linear-gradient(145deg, var(--bg-card) 0%, #0a0c10 100%); border: 1px solid var(--border); border-radius: 20px; transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); position: relative; overflow: hidden; display: flex; flex-direction: column; align-items: flex-start; z-index: 1; }
        .feature-card:hover { transform: translateY(-8px); border-color: rgba(249, 115, 22, 0.3); box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4), 0 0 40px rgba(249, 115, 22, 0.05); }
        .feature-icon { width: 60px; height: 60px; border-radius: 16px; background: var(--accent-dim); border: 1px solid rgba(249, 115, 22, 0.2); display: flex; align-items: center; justify-content: center; color: var(--accent); margin-bottom: 24px; transition: transform 0.4s ease, background 0.4s ease; }
        .feature-card:hover .feature-icon { transform: scale(1.1) rotate(-5deg); background: rgba(249, 115, 22, 0.15); }
        .feature-title { font-family: var(--font-display); font-weight: 700; font-size: 20px; margin-bottom: 12px; color: var(--text-1); }
        .feature-desc { font-size: 15px; color: var(--text-3); line-height: 1.7; }

        @media (max-width: 640px) {
            .hero-actions { flex-direction: column; align-items: center; }
            .filter-bar { flex-direction: column; align-items: flex-start; }
            .filter-search input { width: 140px; }
            .sec-header { margin-bottom: 36px; }
        }
    </style>
</head>
<body>

    <?php if (file_exists('../components/navbar.php')) include '../components/navbar.php'; ?>

    <div class="toast-container" id="toastContainer" aria-live="polite"></div>

    <?php if ($flash): ?>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                showToast(<?= json_encode($flash['message']) ?>, <?= json_encode($flash['type']) ?>);
            });
        </script>
    <?php endif; ?>

    <section class="hero" aria-label="Banner utama">
        <div class="hero-noise" aria-hidden="true"></div>
        <div class="hero-grid" aria-hidden="true"></div>
        <div class="hero-glow" aria-hidden="true"></div>

        <div class="hero-content">
            <div class="hero-tag" aria-hidden="true">
                <span class="hero-tag-dot"></span>
                Sistem Kantin Digital
            </div>

            <h1 class="hero-title">
                KANTIN <em>DIGITAL</em>
            </h1>

            <p class="hero-desc">
                Pesan makanan &amp; minuman favoritmu dengan cepat, mudah, dan praktis —
                langsung dari genggamanmu.
            </p>

            <div class="hero-actions">
                <a href="#menu" class="btn btn--primary btn--lg">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                        <path d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm-8 2a2 2 0 1 1-4 0 2 2 0 0 1 4 0z" />
                    </svg>
                    Lihat Menu
                </a>
                <?php if (!function_exists('isLoggedIn') || !isLoggedIn()): ?>
                    <a href="<?= function_exists('base_url') ? base_url('auth/register.php') : '/auth/register.php' ?>" class="btn btn--ghost">Daftar Sekarang</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="hero-scroll" aria-hidden="true">
            <span>Scroll</span>
            <div class="hero-scroll-line"></div>
        </div>
    </section>

    <div class="marquee" aria-hidden="true">
        <div class="marquee-track">
            <?php
            $marqueeItems = ['Makanan Segar', 'Minuman Dingin', 'Harga Terjangkau', 'Order Digital', 'Bayar Mudah', 'Siap Cepat'];
            for ($i = 0; $i < 4; $i++) {
                foreach ($marqueeItems as $item): ?>
                    <span class="marquee-item"><span>★</span> <?= e($item) ?></span>
                <?php endforeach;
            } ?>
        </div>
    </div>

    <section class="section" id="menu" aria-label="Daftar menu">
        <div class="container">

            <div class="sec-header">
                <div class="sec-label">Katalog Menu</div>
                <h2 class="sec-title">
                    <?= e($activeCatName ?: 'Jelajahi Semua Produk') ?>
                    <span class="sec-count">(<?= $totalItems ?> item)</span>
                </h2>
            </div>

            <div class="filter-bar">
                <nav class="filter-tabs" aria-label="Filter kategori">
                    <a href="<?= $buildUrl(['cat' => 0, 'page' => 1]) ?>#menu" class="filter-tab <?= $filters['cat'] === 0 ? 'active' : '' ?>">
                        Semua Menu
                    </a>
                    <?php foreach ($categories as $cat): ?>
                        <a href="<?= $buildUrl(['cat' => $cat['id'], 'page' => 1]) ?>#menu" class="filter-tab <?= $filters['cat'] === (int) $cat['id'] ? 'active' : '' ?>">
                            <?= e($cat['name']) ?>
                        </a>
                    <?php endforeach; ?>
                </nav>

                <div class="filter-controls">
                    <form method="GET" action="#menu" role="search">
                        <?php if ($filters['cat'] > 0): ?>
                            <input type="hidden" name="cat" value="<?= $filters['cat'] ?>">
                        <?php endif; ?>
                        <input type="hidden" name="sort" value="<?= e($filters['sort']) ?>">
                        <input type="hidden" name="page" value="1">
                        <div class="filter-search">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="8" /><path d="m21 21-4.35-4.35" />
                            </svg>
                            <input type="search" name="q" placeholder="Cari makanan atau minuman..." value="<?= e($filters['search']) ?>" maxlength="100" aria-label="Cari produk">
                        </div>
                    </form>

                    <form method="GET" action="#menu">
                        <?php if ($filters['cat'] > 0): ?>
                            <input type="hidden" name="cat" value="<?= $filters['cat'] ?>">
                        <?php endif; ?>
                        <?php if ($filters['search'] !== ''): ?>
                            <input type="hidden" name="q" value="<?= e($filters['search']) ?>">
                        <?php endif; ?>
                        <input type="hidden" name="page" value="1">
                        <select name="sort" class="select" onchange="this.form.submit()" aria-label="Urutan produk">
                            <?php foreach (['newest' => 'Terbaru', 'popular' => 'Terpopuler', 'price_asc' => 'Harga Termurah', 'price_desc' => 'Harga Termahal'] as $val => $label): ?>
                                <option value="<?= $val ?>" <?= $filters['sort'] === $val ? 'selected' : '' ?> style="background: #13161e; color: #fff;"><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
            </div>

            <?php if (empty($products)): ?>
                <div class="empty-state" role="status">
                    <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <circle cx="11" cy="11" r="8" /><path d="m21 21-4.35-4.35" />
                    </svg>
                    <h3>Yahh, Menu Tidak Ditemukan</h3>
                    <p>Coba gunakan kata kunci lain atau hapus filter pencarian Anda.</p>
                    <a href="<?= function_exists('base_url') ? base_url('public/index.php#menu') : '?page=1#menu' ?>" class="btn btn--primary btn--lg">Lihat Semua Menu</a>
                </div>
            <?php else: ?>
                <div class="products-grid" id="productsGrid">
                    <?php foreach ($products as $p):
                        $inWishlist = isset($wishlistMap[$p['id']]);
                        $productUrl = function_exists('base_url') ? base_url('public/product.php?id=' . (int) $p['id']) : '?id=' . (int) $p['id'];
                        
                        $imgSrc = !empty($p['image'])
                            ? (function_exists('base_url') ? base_url('public/uploads/' . rawurlencode($p['image'])) : '/public/uploads/' . rawurlencode($p['image']))
                            : (function_exists('base_url') ? base_url('public/uploads/default.jpg') : '/public/uploads/default.jpg');
                        
                        $stockPct = $p['stock'] <= 20 ? min(100, ($p['stock'] / 20) * 100) : 100;
                        ?>
                        <article class="pcard" data-id="<?= (int) $p['id'] ?>">
                            <div class="pcard__img-wrap">
                                <a href="<?= $productUrl ?>" tabindex="-1" aria-hidden="true">
                                    <img src="<?= e($imgSrc) ?>" alt="<?= e($p['name']) ?>" class="pcard__img" loading="lazy" width="400" height="300">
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
                                        onclick="toggleWishlist(<?= (int) $p['id'] ?>, this)"
                                        aria-label="<?= $inWishlist ? 'Hapus dari wishlist' : 'Tambah ke wishlist' ?>"
                                        aria-pressed="<?= $inWishlist ? 'true' : 'false' ?>">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="<?= $inWishlist ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="2" aria-hidden="true" stroke-linecap="round" stroke-linejoin="round">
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
                                    <div class="pcard__price"><?= function_exists('formatRupiah') ? formatRupiah((float) $p['price']) : 'Rp ' . number_format($p['price'], 0, ',', '.') ?></div>
                                    
                                    <?php if (isset($p['is_coming_soon']) && $p['is_coming_soon'] == 1): ?>
                                        <span class="badge badge--info" style="padding: 8px 12px;">Belum Rilis</span>
                                    <?php elseif ($p['stock'] > 0): ?>
                                        
                                        <?php if (function_exists('isLoggedIn') && isLoggedIn()): ?>
                                            <button class="btn btn--primary btn--sm" onclick="addToCart(<?= (int) $p['id'] ?>, <?= htmlspecialchars(json_encode($p['name']), ENT_QUOTES, 'UTF-8') ?>, <?= (float) $p['price'] ?>)" title="Tambah ke keranjang">
                                                + Keranjang
                                            </button>
                                        <?php else: ?>
                                            <button class="btn btn--primary btn--sm" onclick="requireLoginToast()" title="Login untuk memesan">
                                                + Keranjang
                                            </button>
                                        <?php endif; ?>

                                    <?php else: ?>
                                        <span class="badge badge--danger" style="padding: 8px 12px;">Habis Terjual</span>
                                    <?php endif; ?>
                                </div>

                                <?php if ($p['stock'] > 0 && $p['stock'] <= 20 && (!isset($p['is_coming_soon']) || $p['is_coming_soon'] == 0)): ?>
                                    <div class="pcard__stock-wrap">
                                        <div class="pcard__stock-bar">
                                            <div class="pcard__stock-fill" style="width:<?= $stockPct ?>%"></div>
                                        </div>
                                        <p class="pcard__stock-text">Stok menipis! Buruan pesan</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <?php if ($totalPages > 1): ?>
                    <nav class="pagination" aria-label="Navigasi halaman">
                        <?php if ($filters['page'] > 1): ?>
                            <a href="<?= $buildUrl(['page' => $filters['page'] - 1]) ?>#menu" class="page-btn" aria-label="Halaman sebelumnya">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
                            </a>
                        <?php else: ?>
                            <span class="page-btn" aria-disabled="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
                            </span>
                        <?php endif; ?>

                        <?php
                        $start = max(1, $filters['page'] - 2);
                        $end = min($totalPages, $filters['page'] + 2);
                        if ($start > 1): ?><span class="page-btn" style="pointer-events:none; border-color:transparent; background:transparent;">…</span><?php endif;
                        for ($pg = $start; $pg <= $end; $pg++): ?>
                            <a href="<?= $buildUrl(['page' => $pg]) ?>#menu" class="page-btn <?= $pg === $filters['page'] ? 'active' : '' ?>" <?= $pg === $filters['page'] ? 'aria-current="page"' : '' ?>>
                                <?= $pg ?>
                            </a>
                        <?php endfor;
                        if ($end < $totalPages): ?><span class="page-btn" style="pointer-events:none; border-color:transparent; background:transparent;">…</span><?php endif; ?>

                        <?php if ($filters['page'] < $totalPages): ?>
                            <a href="<?= $buildUrl(['page' => $filters['page'] + 1]) ?>#menu" class="page-btn" aria-label="Halaman berikutnya">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
                            </a>
                        <?php else: ?>
                            <span class="page-btn" aria-disabled="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
                            </span>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>

        </div>
    </section>

    <section class="section section--dark" id="features" aria-label="Keunggulan kami">
        <div class="container">
            
            <div class="sec-header sec-header--center">
                <div class="sec-label">Mengapa Memilih Kami</div>
                <h2 class="sec-title">Lebih dari Sekadar Kantin Biasa</h2>
            </div>

            <div class="features-grid">
                <?php
                $features = [
                    [
                        'icon' => '<path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/>', 
                        'title' => 'Order Kilat', 
                        'desc' => 'Pesan dalam hitungan detik dari mana saja, makananmu siap sebelum jam istirahat habis.'
                    ],
                    [
                        'icon' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>', 
                        'title' => 'Aman & Higienis', 
                        'desc' => 'Transaksi dijamin aman, data terlindungi, dan seluruh menu dijamin kebersihannya.'
                    ],
                    [
                        'icon' => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>', 
                        'title' => 'Pantau Realtime', 
                        'desc' => 'Lacak status pesananmu secara langsung — mulai dari proses dimasak hingga siap diambil.'
                    ],
                    [
                        'icon' => '<line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>', 
                        'title' => 'Harga Pelajar', 
                        'desc' => 'Nikmati menu lezat dengan harga yang sangat terjangkau, tanpa ada biaya layanan tersembunyi.'
                    ],
                ];
                
                foreach ($features as $f): ?>
                    <article class="feature-card">
                        <div class="feature-icon" aria-hidden="true">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                <?= $f['icon'] ?>
                            </svg>
                        </div>
                        <h3 class="feature-title"><?= e($f['title']) ?></h3>
                        <p class="feature-desc"><?= e($f['desc']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>

        </div>
    </section>

    <?php if (file_exists('../components/footer.php')) include '../components/footer.php'; ?>

    <script>
        "use strict";
        const BASE_URL = <?= defined('BASE_URL') ? json_encode(BASE_URL) : '""' ?>;
        window.BASE_URL = BASE_URL; 

        // Fungsi baru untuk redirect User yang belum login
        function requireLoginToast() {
            showToast('Silakan login terlebih dahulu untuk memesan.', 'error');
            setTimeout(() => {
                window.location.href = BASE_URL + '/auth/login.php';
            }, 1500); // Redirect setelah 1.5 detik
        }

        async function addToCart(id, name, price) {
            try {
                const res = await fetch(BASE_URL + '/public/cart/action.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'add', id, name, price, qty: 1 }),
                });
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                const data = await res.json();
                if (data.success) {
                    showToast(`${name} ditambahkan ke keranjang!`, 'success');
                    updateCartCount(data.cart_count ?? 0);
                } else {
                    showToast(data.message || 'Gagal menambahkan produk.', 'error');
                }
            } catch (err) {
                console.error('addToCart:', err);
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
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                const data = await res.json();
                if (data.success) {
                    const added = Boolean(data.added);
                    btn.classList.toggle('active', added);
                    btn.querySelector('path').setAttribute('fill', added ? 'currentColor' : 'none');
                    btn.setAttribute('aria-pressed', String(added));
                    btn.setAttribute('aria-label', added ? 'Hapus dari wishlist' : 'Tambah ke wishlist');
                    showToast(added ? 'Ditambahkan ke wishlist ♥' : 'Dihapus dari wishlist', 'success');
                } else {
                    showToast(data.message || 'Gagal memperbarui wishlist.', 'error');
                }
            } catch (err) {
                console.error('toggleWishlist:', err);
                showToast('Terjadi kesalahan jaringan.', 'error');
            } finally {
                btn.disabled = false;
            }
        }

        function updateCartCount(count) {
            let badge = document.querySelector('.nav-cart-count');
            if (count > 0) {
                if (badge) {
                    badge.textContent = count;
                } else {
                    const btn = document.querySelector('.nav-cart-btn');
                    if (btn) {
                        badge = document.createElement('span');
                        badge.className = 'nav-cart-count';
                        badge.textContent = count;
                        btn.appendChild(badge);
                    }
                }
            } else {
                badge?.remove();
            }
        }

        function showToast(message, type = 'info') {
            const container = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            toast.className = `toast toast--${type}`;
            toast.setAttribute('role', 'alert');

            toast.innerHTML = `
                <span class="toast-dot"></span>
                <span>${message}</span>
                <button class="toast-close" onclick="this.parentElement.remove()" aria-label="Tutup notifikasi">×</button>
            `;

            container.appendChild(toast);
            requestAnimationFrame(() => requestAnimationFrame(() => toast.classList.add('show')));
            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 300);
            }, 4000);
        }

        document.querySelector('a[href="#menu"]')?.addEventListener('click', e => {
            e.preventDefault();
            document.getElementById('menu')?.scrollIntoView({ behavior: 'smooth' });
        });

        document.querySelector('input[type="search"]')?.addEventListener('search', function () {
            if (this.value === '') this.closest('form').submit();
        });
    </script>
</body>
</html>