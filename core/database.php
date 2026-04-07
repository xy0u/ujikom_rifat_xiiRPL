<?php

// 1. Fungsi untuk membaca dan mem-parsing file .env
function loadEnv($path) {
    if (!file_exists($path)) {
        throw new Exception("File .env tidak ditemukan di: " . $path);
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        // Abaikan baris yang diawali dengan tanda pagar (komentar)
        if (strpos(trim($line), '#') === 0) continue;

        // Pisahkan nama variabel dan valuenya
        if (strpos($line, '=') !== false) {
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value, " \t\n\r\0\x0B\"");
            
            // Simpan ke variabel global PHP
            if (!array_key_exists($name, $_SERVER) && !array_key_exists($name, $_ENV)) {
                putenv(sprintf('%s=%s', $name, $value));
                $_ENV[$name] = $value;
                $_SERVER[$name] = $value;
            }
        }
    }
}

// 2. Load file .env (Asumsi file .env ada di luar folder 'core')
try {
    loadEnv(__DIR__ . '/../.env');
} catch (Exception $e) {
    die("Setup Error: " . $e->getMessage() . " <br>Pastikan Anda sudah membuat file .env berdasarkan .env.example");
}

// 3. Ambil data dari .env
$db_user = $_ENV['DB_USERNAME'] ?? 'root';
$db_pass = $_ENV['DB_PASSWORD'] ?? '';
$db_name = $_ENV['DB_DATABASE'] ?? 'ujikom_kantin_digital';

// 4. JALAN TOL KHUSUS MAC XAMPP
// Kita paksa PHP mencari MySQL langsung ke sarang XAMPP
$socket = null;
if (file_exists('/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock')) {
    $socket = '/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock';
}

// Lakukan koneksi dengan menambahkan parameter port dan socket
$conn = mysqli_connect('localhost', $db_user, $db_pass, $db_name, 3306, $socket);

// Cek koneksi
if (!$conn) {
     die("Koneksi database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($conn, 'utf8mb4');