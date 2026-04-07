<?php
session_start();
require "../../core/database.php";
require "../../core/helpers.php";
require "../../kunci/xendit.php";

if (!isLoggedIn()) {
    redirect(base_url('auth/login.php'));
}

$order_id = (int) ($_GET['order'] ?? 0);
$user_id  = (int) $_SESSION['user_id'];

$order = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT * FROM orders WHERE id=$order_id AND user_id=$user_id"
));

if (!$order) {
    flash('error', 'Pesanan tidak ditemukan.');
    redirect(base_url('public/orders.php'));
}

$allowed_retry = ['FAILED', 'PENDING', 'failed', 'pending'];
if (!in_array($order['status'], $allowed_retry)) {
    flash('error', 'Pesanan ini tidak bisa dibayar ulang.');
    redirect(base_url('public/orders.php'));
}

// Buat Invoice Xendit baru via cURL
$base_http   = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
$base_path   = BASE_URL;
$success_url = $base_http . $base_path . '/public/checkout/success.php?order=' . $order_id;
$failure_url = $base_http . $base_path . '/public/orders.php';

$external_id = 'KANTIN-RETRY-' . $order_id . '-' . time();
$payload = json_encode([
    'external_id'           => $external_id,
    'amount'                => $order['total'],
    'payer_email'           => $_SESSION['user_email'] ?? '',
    'description'           => 'Pembayaran Ulang Order #' . str_pad($order_id, 4, '0', STR_PAD_LEFT) . ' - Kantin Digital',
    'success_redirect_url'  => $success_url,
    'failure_redirect_url'  => $failure_url,
    'currency'              => 'IDR',
]);

$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL            => 'https://api.xendit.co/v2/invoices',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'Authorization: Basic ' . base64_encode(XENDIT_API_KEY . ':'),
    ],
]);

$response  = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$invoice = json_decode($response, true);

if ($http_code !== 200 && $http_code !== 201 || empty($invoice['invoice_url'])) {
    flash('error', 'Gagal membuat invoice baru. Silakan coba lagi.');
    redirect(base_url('public/orders.php'));
}

// Update order dengan invoice_id baru & kembalikan ke PENDING
$inv_id = mysqli_real_escape_string($conn, $invoice['id']);
mysqli_query($conn, "UPDATE orders SET invoice_id='$inv_id', status='PENDING' WHERE id=$order_id");

// Update atau insert tabel payments
$p_check = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM payments WHERE order_id=$order_id"));
if ($p_check) {
    mysqli_query($conn, "UPDATE payments SET invoice_id='$inv_id', status='PENDING' WHERE order_id=$order_id");
} else {
    mysqli_query($conn, "INSERT INTO payments (order_id, invoice_id, status) VALUES ($order_id, '$inv_id', 'PENDING')");
}

// Arahkan ke halaman pembayaran Xendit
header("Location: " . $invoice['invoice_url']);
exit;
