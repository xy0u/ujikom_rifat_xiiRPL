# 🍔 Kantin Digital

Kantin Digital adalah sistem pemesanan makanan dan minuman berbasis web yang dirancang khusus untuk mempermudah transaksi di area kantin/kampus. Dibangun menggunakan PHP Native (Vanilla PHP) dengan antarmuka pengguna (UI) modern yang mengusung gaya *Glassmorphism* dan *Dark Mode*.

Proyek ini dikembangkan sebagai pemenuhan tugas **Uji Kompetensi Keahlian (Ujikom) Rekayasa Perangkat Lunak (RPL)**.

---

## ✨ Fitur Utama

### 🧑‍💻 Fitur Pelanggan (Customer)
- **Katalog Produk Menarik:** Menampilkan daftar menu dengan efek visual modern.
- **Pencarian & Filter Realtime:** Cari makanan/minuman dengan cepat.
- **Keranjang Belanja (Cart):** Tambah, kurangi, hapus item, dan hitung subtotal otomatis.
- **Wishlist Favorit:** Simpan menu favorit untuk dipesan nanti.
- **Checkout & Payment Gateway:** Integrasi penuh dengan **Xendit API** (Pembayaran via Virtual Account, e-Wallet, QRIS, dll).
- **Riwayat Pesanan:** Pantau status pesanan secara *realtime* (Pending, Paid, Failed).
- **Manajemen Profil:** Edit detail akun dengan mudah.

### 🛡️ Fitur Admin (Seller Panel)
- **Dashboard Analitik:** Ringkasan total pendapatan, pesanan sukses, dan statistik lainnya.
- **Manajemen Produk (CRUD):** Tambah, edit, hapus menu, beserta fitur *upload* gambar produk.
- **Manajemen Kategori:** Kelompokkan menu berdasarkan jenisnya (Makanan, Minuman, Snack).
- **Kelola Pesanan:** Pantau pesanan masuk dan ubah status pengiriman/pengambilan.

---

## 🛠️ Teknologi yang Digunakan

* **Backend:** PHP 8.x (Native / Vanilla)
* **Database:** MySQL / MariaDB
* **Frontend:** HTML5, CSS3 (Custom CSS, CSS Variables), Vanilla JavaScript (ES6)
* **Payment Gateway:** Xendit API & Webhooks
* **Keamanan:** Password Hashing (`password_hash`), Prepared Statements (mencegah SQL Injection), CSRF Protection (dasar).

---


# 📚 Dokumentasi Resmi Kantin Digital

Dokumentasi ini disusun untuk memenuhi **Poin G (Dokumentasi)** pada Uji Kompetensi Keahlian (Ujikom) Rekayasa Perangkat Lunak. 

Dokumentasi ini dibagi menjadi dua bagian utama: **User Guide** (Panduan Pengguna) dan **Technical Documentation** (Dokumentasi Teknis).

---

# 📚 Dokumentasi Resmi Kantin Digital

Dokumentasi ini disusun untuk memenuhi **Poin G (Dokumentasi)** pada Uji Kompetensi Keahlian (Ujikom) Rekayasa Perangkat Lunak. 

Dokumentasi ini dibagi menjadi dua bagian utama: **User Guide** (Panduan Pengguna) dan **Technical Documentation** (Dokumentasi Teknis).

---

## 📖 Bagian 1: User Guide (Panduan Pengguna)

### 1.1 Cara Login
1. Buka halaman utama aplikasi Kantin Digital.
2. Klik tombol **Login** yang berada di pojok kanan atas (Navbar).
3. Masukkan **Email** dan **Password** yang telah didaftarkan.
   - *Akun Admin Demo:* `admin@kantin.com` / `password123`
   - *Akun Customer Demo:* `customer@kantin.com` / `password123`
4. Klik tombol **Masuk**. Sistem akan otomatis mengarahkan Anda ke halaman yang sesuai (Dashboard untuk Admin, Katalog untuk Customer).

---

### 1.2 Cara Menggunakan Fitur Admin (Seller Panel)
*Pastikan Anda telah login menggunakan akun dengan role `admin`.*

1. **Akses Dashboard:** Klik profil Anda di pojok kanan atas, lalu pilih menu **Admin Panel**.
2. **Mengelola Kategori:**  
   Masuk ke menu "Kategori Menu". Anda dapat:
   - Menambahkan kategori baru (contoh: Makanan, Minuman)
   - Mengedit nama kategori
   - Menghapus kategori

3. **Mengelola Produk:**  
   Masuk ke menu "Produk/Menu".
   - Klik **Tambah Produk Baru**
   - Isi:
     - Nama Produk
     - Kategori
     - Harga
     - Stok
     - Upload Gambar (maks 2MB, format JPG/PNG/WEBP)
   - Klik **Simpan**

4. **Mengelola Pesanan:**  
   Masuk ke menu "Pesanan Masuk".
   - Melihat seluruh pesanan pelanggan
   - Mengubah status pesanan (manual)
   - Monitoring pesanan yang sudah dibayar otomatis

---

### 1.3 Cara Belanja & Pembayaran (Bagi Customer)

1. **Pilih Menu:**  
   Di halaman utama, pilih makanan/minuman lalu klik **+ Keranjang**.

2. **Checkout:**  
   - Klik ikon Keranjang di pojok kanan atas  
   - Periksa pesanan  
   - Tambahkan catatan (opsional)  
   - Klik **Lanjut ke Pembayaran**

3. **Pembayaran (Xendit):**  
   Anda akan diarahkan ke halaman Payment Gateway Xendit:
   - Virtual Account
   - E-Wallet
   - QRIS
   - dll

4. **Selesaikan Pembayaran:**  
   Setelah pembayaran sukses, status pesanan akan berubah menjadi **PAID** di menu *Pesanan Saya*.

---

### 1.4 Screenshot Halaman Utama

*(Catatan: Ganti dengan screenshot asli aplikasi Anda)*

![Screenshot Halaman Utama Kantin Digital](screenshots/home.png)

*Gambar 1. Halaman Utama (Katalog Menu) Kantin Digital dengan desain UI Glassmorphism.*

---

## ⚙️ Bagian 2: Technical Documentation

### 2.1 Struktur Database (ERD / Skema)

Sistem menggunakan **Relational Database** dengan tabel utama:

- **`users`** → (id, name, email, password, role, created_at)  
- **`categories`** → (id, name)  
- **`products`** → (id, name, category_id, price, stock, image, status, is_coming_soon)  
- **`orders`** → (id, user_id, total, status, invoice_id, created_at)  
- **`order_items`** → (id, order_id, product_id, quantity, price)  
- **`payments`** → (id, order_id, invoice_id, status)

**Relasi:**
- users → orders (1:N)
- categories → products (1:N)
- orders → order_items (1:N)
- products → order_items (1:N)

---

### 2.2 Flow Sistem (Checkout & Payment Gateway)

Alur transaksi:

1. User klik **Checkout**
2. Sistem validasi & buat order (`PENDING`)
3. Kirim request ke API Xendit (cURL)
4. Xendit buat **invoice_url**
5. User diarahkan ke halaman pembayaran
6. Xendit kirim **Webhook**
7. Sistem update status menjadi **PAID**

---

### 2.3 Cara Setup Project

1. **Persiapan**
   - PHP 8+
   - MySQL (XAMPP/Laragon)

2. **Clone Project**
   - Letakkan di folder `htdocs`

3. **Import Database**
   - Buat DB: `ujikom_kantin_digital`
   - Import `database.sql`

4. **Setup Environment**
   - Copy `.env.example` → `.env`
   - Isi konfigurasi database

5. **Jalankan Server**
   ```bash
   php -S localhost:8000

Buka di browser:

http://localhost:8000
2.4 Konfigurasi Xendit & Webhook

⚠️ Gunakan Ngrok karena webhook tidak bisa ke localhost langsung

1. API Key Xendit
Login ke Dashboard Xendit (Test Mode)
Settings → API Keys
Generate Secret Key

Simpan di .env:

XENDIT_API_KEY=your_key
2. Jalankan Ngrok
ngrok http 8000

Contoh URL:

https://abcd.ngrok-free.app
3. Setup Webhook
Xendit Dashboard → Webhooks → Invoices
Isi URL:
https://<URL-NGROK>/public/webhook.php
4. Webhook Token
Salin token dari Xendit
Simpan di .env:
XENDIT_WEBHOOK_TOKEN=your_token

✅ Integrasi selesai — status akan otomatis PAID setelah pembayaran sukses.