<?php
// Mencegah error output yang bisa merusak response JSON
error_reporting(0);
require "../core/database.php"; 

$xendit_webhook_token = $_ENV['XENDIT_WEBHOOK_TOKEN'] ?? '';

// 1. Ambil Token dari Header
$received_token = '';
if (isset($_SERVER['HTTP_X_CALLBACK_TOKEN'])) {
    $received_token = $_SERVER['HTTP_X_CALLBACK_TOKEN'];
} else {
    foreach (getallheaders() as $key => $val) {
        if (strtolower($key) === 'x-callback-token') {
            $received_token = $val;
            break;
        }
    }
}

// 2. Validasi Token (Keamanan Wajib)
if ($received_token !== $xendit_webhook_token) {
    http_response_code(403);
    exit('Forbidden: Token tidak valid');
}

// 3. Baca Payload dari Xendit
$raw  = file_get_contents("php://input");
$data = json_decode($raw, true);

if (!$data || empty($data['id'])) {
    http_response_code(400);
    exit('Bad Request');
}

$invoice_id = mysqli_real_escape_string($conn, $data['id']);
$status     = strtoupper($data['status'] ?? '');

// 4. Update Database
$order_status_map = [
    'PAID'     => 'PAID',
    'SETTLED'  => 'PAID',
    'EXPIRED'  => 'FAILED',
    'FAILED'   => 'FAILED',
];
$new_order_status = $order_status_map[$status] ?? null;

if ($new_order_status) {
    // Update status di tabel orders
    mysqli_query($conn, "UPDATE orders SET status='$new_order_status' WHERE invoice_id='$invoice_id'");
    
    // Update status di tabel payments
    mysqli_query($conn, "UPDATE payments SET status='$status' WHERE invoice_id='$invoice_id'");
}

http_response_code(200);
exit('OK');