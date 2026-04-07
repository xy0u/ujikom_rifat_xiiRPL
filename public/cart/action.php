<?php
session_start();
require '../../core/database.php';
require '../../core/helpers.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
if (!$data)
     $data = $_POST;

$action = $data['action'] ?? '';

switch ($action) {
     case 'add':
          $id         = (int) ($data['id'] ?? 0);
          $qty        = max(1, (int) ($data['qty'] ?? 1));
          $name       = sanitize($data['name'] ?? '');
          $price      = (float) ($data['price'] ?? 0);
          $variant_id = (int) ($data['variant_id'] ?? 0);

          if (!$id || !$name || $price <= 0) {
               echo json_encode(['success' => false, 'message' => 'Data tidak valid']);
               exit;
          }

          $stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE id = ? AND stock >= ?");
          mysqli_stmt_bind_param($stmt, 'ii', $id, $qty);
          mysqli_stmt_execute($stmt);
          $product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
          if (!$product) {
               echo json_encode(['success' => false, 'message' => 'Produk tidak tersedia atau stok tidak mencukupi']);
               exit;
          }

          $variant_name = '';
          $final_price  = (float)$product['price'];
          if ($variant_id > 0) {
               $vStmt = mysqli_prepare($conn, "SELECT name, extra_price FROM product_variants WHERE id=? AND product_id=?");
               mysqli_stmt_bind_param($vStmt, 'ii', $variant_id, $id);
               mysqli_stmt_execute($vStmt);
               $variant = mysqli_fetch_assoc(mysqli_stmt_get_result($vStmt));
               if ($variant) {
                    $variant_name = $variant['name'];
                    $final_price  = $final_price + (float)$variant['extra_price'];
               }
          }

          addToCart($id, $qty, $final_price, $product['name'], $product['image'] ?? '', $variant_id, $variant_name);
          echo json_encode([
               'success'    => true,
               'cart_count' => getCartCount(),
               'cart_total' => getCartTotal(),
          ]);
          break;

     case 'update':
          $id = (int) ($data['id'] ?? 0);
          $qty = (int) ($data['qty'] ?? 1);

          if ($qty <= 0) {
               removeFromCart($id);
          } elseif (isset($_SESSION['cart'][$id])) {
               $_SESSION['cart'][$id]['qty'] = $qty;
          }

          echo json_encode([
               'success' => true,
               'cart_count' => getCartCount(),
               'cart_total' => getCartTotal(),
          ]);
          break;

     case 'remove':
          $id = (int) ($data['id'] ?? 0);
          removeFromCart($id);
          echo json_encode([
               'success' => true,
               'cart_count' => getCartCount(),
               'cart_total' => getCartTotal(),
          ]);
          break;

     case 'clear':
          clearCart();
          echo json_encode(['success' => true, 'cart_count' => 0, 'cart_total' => 0]);
          break;

     case 'get':
          echo json_encode([
               'success' => true,
               'cart' => $_SESSION['cart'] ?? [],
               'cart_count' => getCartCount(),
               'cart_total' => getCartTotal(),
          ]);
          break;

     default:
          echo json_encode(['success' => false, 'message' => 'Aksi tidak dikenal']);
}