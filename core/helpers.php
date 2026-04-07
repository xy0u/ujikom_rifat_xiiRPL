<?php
// core/helpers.php

if (!defined('BASE_URL')) {
    $appUrl = $_ENV['APP_URL'] ?? 'http://localhost:8000';
    
    // Menghapus garis miring di akhir URL jika ada
    define('BASE_URL', rtrim($appUrl, '/'));
}

function base_url($path = '') {
    return BASE_URL . ($path ? '/' . ltrim($path, '/') : '');
}

function sanitize($str)
{
     return htmlspecialchars(trim($str ?? ''), ENT_QUOTES, 'UTF-8');
}

function e($str)
{
     return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect($url)
{
     header("Location: $url");
     exit;
}

function flash($type, $message)
{
     if (session_status() === PHP_SESSION_NONE)
          session_start();
     $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash()
{
     if (session_status() === PHP_SESSION_NONE)
          session_start();
     $flash = $_SESSION['flash'] ?? null;
     unset($_SESSION['flash']);
     return $flash;
}

// PERBAIKAN: Fungsi formatDate yang hilang
function formatDate($date)
{
     if (!$date)
          return '-';
     return date('d M Y', strtotime($date));
}

function formatRupiah($amount)
{
     return 'Rp ' . number_format((int) $amount, 0, ',', '.');
}

function isLoggedIn()
{
     if (session_status() === PHP_SESSION_NONE)
          session_start();
     return isset($_SESSION['user_id']);
}

function isAdmin()
{
     if (session_status() === PHP_SESSION_NONE)
          session_start();
     return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function requireLogin()
{
     if (!isLoggedIn())
          redirect(base_url('auth/login.php'));
}

// PERBAIKAN: Fungsi untuk menampilkan gambar dari folder uploads
function productImageUrl($image = '')
{
     if (!empty($image)) {
          return base_url('public/uploads/' . $image);
     }
     return base_url('public/uploads/default.jpg');
}

// Hitung total item di keranjang (mendukung format array maupun integer)
function getCartCount()
{
     if (session_status() === PHP_SESSION_NONE)
          session_start();
     if (empty($_SESSION['cart'])) return 0;
     $count = 0;
     foreach ($_SESSION['cart'] as $item) {
          $count += is_array($item) ? (int)($item['qty'] ?? 0) : (int)$item;
     }
     return $count;
}

// Hitung total harga keranjang
function getCartTotal()
{
     if (session_status() === PHP_SESSION_NONE)
          session_start();
     if (empty($_SESSION['cart'])) return 0;
     $total = 0;
     foreach ($_SESSION['cart'] as $item) {
          if (is_array($item)) {
               $total += (float)($item['price'] ?? 0) * (int)($item['qty'] ?? 0);
          }
     }
     return $total;
}

// Tambah produk ke keranjang (mendukung varian)
// $cart_key = "productId" atau "productId_variantId"
function addToCart(int $id, int $qty, float $price, string $name, string $image = '', int $variant_id = 0, string $variant_name = '')
{
     if (session_status() === PHP_SESSION_NONE)
          session_start();
     if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

     $cart_key = $variant_id > 0 ? "{$id}_{$variant_id}" : (string)$id;

     if (isset($_SESSION['cart'][$cart_key]) && is_array($_SESSION['cart'][$cart_key])) {
          $_SESSION['cart'][$cart_key]['qty'] += $qty;
     } else {
          $_SESSION['cart'][$cart_key] = [
               'product_id'   => $id,
               'variant_id'   => $variant_id ?: null,
               'variant_name' => $variant_name,
               'qty'          => $qty,
               'price'        => $price,
               'name'         => $name,
               'image'        => $image,
          ];
     }
}

// Hapus satu item dari keranjang
function removeFromCart(int $id)
{
     if (session_status() === PHP_SESSION_NONE)
          session_start();
     unset($_SESSION['cart'][$id]);
}

// Kosongkan seluruh keranjang
function clearCart()
{
     if (session_status() === PHP_SESSION_NONE)
          session_start();
     $_SESSION['cart'] = [];
}

function csrfField()
{
     if (session_status() === PHP_SESSION_NONE)
          session_start();
     if (empty($_SESSION['csrf_token']))
          $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
     return '<input type="hidden" name="csrf_token" value="' . $_SESSION['csrf_token'] . '">';
}
function requireAdmin()
{
     if (session_status() === PHP_SESSION_NONE)
          session_start();
     // Cek apakah bukan admin
     if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
          redirect(base_url('auth/login.php'));
     }
}

// Badge HTML untuk status pesanan
function orderStatusBadge($status)
{
     $map = [
          'pending'    => ['label' => 'Menunggu',   'class' => 'badge--warning'],
          'processing' => ['label' => 'Diproses',   'class' => 'badge--info'],
          'ready'      => ['label' => 'Siap',       'class' => 'badge--primary'],
          'completed'  => ['label' => 'Selesai',    'class' => 'badge--success'],
          'cancelled'  => ['label' => 'Dibatalkan', 'class' => 'badge--danger'],
          'paid'       => ['label' => 'Dibayar',    'class' => 'badge--success'],
          'settled'    => ['label' => 'Lunas',      'class' => 'badge--success'],
          'failed'     => ['label' => 'Gagal',      'class' => 'badge--danger'],
     ];
     $key = strtolower($status ?? '');
     $cfg = $map[$key] ?? ['label' => ucfirst($key ?: '-'), 'class' => 'badge--default'];
     return '<span class="badge ' . $cfg['class'] . '">' . $cfg['label'] . '</span>';
}

// Waktu relatif, mis. "5 menit lalu"
function timeAgo($datetime)
{
     if (!$datetime) return '-';
     $diff = time() - strtotime($datetime);
     if ($diff < 60)     return $diff . ' detik lalu';
     if ($diff < 3600)   return floor($diff / 60) . ' menit lalu';
     if ($diff < 86400)  return floor($diff / 3600) . ' jam lalu';
     if ($diff < 604800) return floor($diff / 86400) . ' hari lalu';
     return date('d M Y', strtotime($datetime));
}

// Format tanggal + jam, mis. "23 Feb 2026, 14:30"
function formatDateTime($datetime)
{
     if (!$datetime) return '-';
     return date('d M Y, H:i', strtotime($datetime));
}

// Helper paginasi — kembalikan array offset & info halaman
function paginate($total, $per_page, $page, $base_url = '')
{
     $total_pages = max(1, (int) ceil($total / $per_page));
     $offset      = ($page - 1) * $per_page;
     return [
          'total_pages' => $total_pages,
          'offset'      => $offset,
          'has_prev'    => $page > 1,
          'has_next'    => $page < $total_pages,
     ];
}