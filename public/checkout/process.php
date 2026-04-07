<?php
session_start();
require "../../core/database.php";
require "../../core/helpers.php";

// Validasi akses
if (!function_exists('isLoggedIn') || !isLoggedIn() || empty($_SESSION['cart'])) {
    redirect(base_url('public/index.php'));
}

$user_id    = (int) $_SESSION['user_id'];
$user_email = $_SESSION['user_email'] ?? 'customer@kantin.com';
$total      = 0;

// Hitung total & validasi stok
foreach ($_SESSION['cart'] as $cart_key => $cartItem) {
    $product_id = is_array($cartItem) ? (int)($cartItem['product_id'] ?? $cart_key) : (int)$cart_key;
    $qty        = is_array($cartItem) ? (int)($cartItem['qty'] ?? 0) : (int)$cartItem;
    
    $p = mysqli_fetch_assoc(mysqli_query($conn, "SELECT price, stock, name FROM products WHERE id=$product_id"));
    if (!$p || $p['stock'] < $qty) {
        // Jika fungsi flash belum terdefinisi, lewati atau gunakan session manual
        if(function_exists('showToast')) { showToast('error', 'Stok tidak mencukupi.'); }
        redirect(base_url('public/cart/index.php'));
    }
    $total += $p['price'] * $qty;
}

// Simpan order ke database
mysqli_begin_transaction($conn);
try {
    // FIX: Hapus 'notes' karena tidak ada di tabel orders database Anda
    $stmt = mysqli_prepare($conn, "INSERT INTO orders (user_id, total, status) VALUES (?, ?, 'PENDING')");
    mysqli_stmt_bind_param($stmt, 'ii', $user_id, $total);
    mysqli_stmt_execute($stmt);
    $order_id = mysqli_insert_id($conn);

    foreach ($_SESSION['cart'] as $cart_key => $cartItem) {
        $product_id = is_array($cartItem) ? (int)($cartItem['product_id'] ?? $cart_key) : (int)$cart_key;
        $qty        = is_array($cartItem) ? (int)($cartItem['qty'] ?? 0) : (int)$cartItem;
        $price      = is_array($cartItem) ? (float)($cartItem['price'] ?? 0) : 0;
        
        if (!$price) {
            $p = mysqli_fetch_assoc(mysqli_query($conn, "SELECT price FROM products WHERE id=$product_id"));
            $price = (float)($p['price'] ?? 0);
        }
        
        mysqli_query($conn, "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES ($order_id, $product_id, $qty, $price)");
        mysqli_query($conn, "UPDATE products SET stock = stock - $qty WHERE id=$product_id");
    }
    mysqli_commit($conn);
} catch (Exception $e) {
    mysqli_rollback($conn);
    die("Terjadi kesalahan sistem: " . $e->getMessage());
}

// Kosongkan keranjang
$_SESSION['cart'] = [];
unset($_SESSION['cart_note']);

// Mengambil API Key dari .env
$xendit_api_key = $_ENV['XENDIT_API_KEY'] ?? '';

if (empty($xendit_api_key)) {
    die("Sistem Payment Gateway belum dikonfigurasi (API Key kosong).");
}

// Persiapan URL Callback Xendit
$base_http   = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
$success_url = $base_http . '/public/orders.php?status=success';
$failure_url = $base_http . '/public/orders.php?status=failed';

$external_id = 'KANTIN-' . $order_id . '-' . time();
$payload = json_encode([
    'external_id'           => $external_id,
    'amount'                => $total,
    'payer_email'           => $user_email,
    'description'           => 'Pembayaran Order #' . $order_id . ' - Kantin Digital',
    'success_redirect_url'  => $success_url,
    'failure_redirect_url'  => $failure_url,
    'currency'              => 'IDR',
]);

// Request ke Xendit
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL            => 'https://api.xendit.co/v2/invoices',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'Authorization: Basic ' . base64_encode($xendit_api_key . ':'),
    ],
]);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$invoice = json_decode($response, true);

if ($http_code !== 200 && $http_code !== 201 || empty($invoice['invoice_url'])) {
    mysqli_query($conn, "UPDATE orders SET status='FAILED' WHERE id=$order_id");
    die("Gagal membuat tagihan pembayaran. Pastikan API Key Xendit valid.");
}

$inv_id = mysqli_real_escape_string($conn, $invoice['id']);
mysqli_query($conn, "UPDATE orders SET invoice_id='$inv_id' WHERE id=$order_id");
mysqli_query($conn, "INSERT INTO payments (order_id, invoice_id, status) VALUES ($order_id, '$inv_id', 'PENDING')");

// Redirect Customer ke halaman pembayaran Xendit
header("Location: " . $invoice['invoice_url']);
exit;