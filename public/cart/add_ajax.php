<?php
session_start();
require "../../core/database.php";
require "../../core/helpers.php";

header('Content-Type: application/json');

$product_id = (int) ($_POST['product_id'] ?? 0);
$qty = 1;

$product = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM products WHERE id = $product_id"));

if (!$product || $product['stock'] < 1) {
     echo json_encode(['success' => false, 'message' => 'Produk habis atau tidak ditemukan']);
     exit;
}

if (!isset($_SESSION['cart']))
     $_SESSION['cart'] = [];

// Tambah/Update keranjang
if (isset($_SESSION['cart'][$product_id])) {
     $_SESSION['cart'][$product_id] += $qty;
} else {
     $_SESSION['cart'][$product_id] = $qty;
}

echo json_encode([
     'success' => true,
     'message' => 'Berhasil ditambah!',
     'cartCount' => array_sum($_SESSION['cart'])
]);