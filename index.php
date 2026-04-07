<?php
/**
 * Kantin Digital - Root Router
 * File ini berfungsi untuk mengarahkan pengguna yang mengakses root folder (/) 
 * langsung menuju ke folder /public/ yang merupakan halaman utama aplikasi.
 */

// Lakukan redirect permanen (301) ke folder public
header("Location: public/index.php", true, 301);
exit(); 