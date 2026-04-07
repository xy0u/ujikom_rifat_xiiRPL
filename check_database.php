<?php
// FILE: check_database.php
require "core/database.php";
require "core/helpers.php";

echo "<h1>🔍 DATABASE CHECK</h1>";

// 1. CEK KONEKSI
echo "<h2>1. Koneksi Database</h2>";
if ($conn) {
     echo "<p style='color:green;'>✅ Koneksi berhasil</p>";
} else {
     echo "<p style='color:red;'>❌ Koneksi gagal</p>";
     exit;
}

// 2. CEK TABEL
$tables = ['users', 'categories', 'products', 'orders', 'order_items', 'payments'];
echo "<h2>2. Cek Tabel</h2>";
foreach ($tables as $t) {
     $check = mysqli_query($conn, "SHOW TABLES LIKE '$t'");
     $exists = mysqli_num_rows($check) > 0;
     echo "<p style='color:" . ($exists ? 'green' : 'red') . ";'>" . ($exists ? '✅' : '❌') . " Tabel $t</p>";
}

// 3. CEK ISI PRODUCTS
echo "<h2>3. Isi Tabel Products</h2>";
$result = mysqli_query($conn, "SELECT * FROM products");
$count = mysqli_num_rows($result);
if ($count > 0) {
     echo "<p style='color:green;'>✅ Ada $count produk</p>";
     echo "<table border='1' cellpadding='10'>";
     echo "<tr><th>ID</th><th>Nama</th><th>Harga</th><th>Stok</th></tr>";
     while ($row = mysqli_fetch_assoc($result)) {
          echo "<tr><td>{$row['id']}</td><td>{$row['name']}</td><td>{$row['price']}</td><td>{$row['stock']}</td></tr>";
     }
     echo "</table>";
} else {
     echo "<p style='color:red;'>❌ Tabel products KOSONG!</p>";
}

// 4. CEK FOLDER UPLOADS
echo "<h2>4. Cek Folder Uploads</h2>";
$upload_path = "public/uploads/";
if (is_dir($upload_path)) {
     echo "<p style='color:green;'>✅ Folder uploads ada" . (is_writable($upload_path) ? " & bisa ditulis" : " tapi TIDAK bisa ditulis") . "</p>";
} else {
     echo "<p style='color:red;'>❌ Folder uploads TIDAK ADA!</p>";
}
?>

<p><a href="<?= base_url('admin/dashboard.php') ?>">➡️ Ke Admin Panel</a></p>
<p><a href="<?= base_url('public/index.php') ?>">➡️ Ke Public Index</a></p>