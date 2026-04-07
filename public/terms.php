<?php
session_start();
require "../core/database.php";
require "../core/helpers.php";

$cartCount = function_exists('getCartCount') ? getCartCount() : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
     <meta charset="UTF-8">
     <meta name="viewport" content="width=device-width, initial-scale=1.0">
     <title>Syarat & Ketentuan — Kantin Digital</title>
     
     <link rel="preconnect" href="https://fonts.googleapis.com">
     <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600;700&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
     <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/public.css') : '/assets/css/public.css' ?>">
     
     <style>
        /* ── Design Tokens ─────────────────────────────────────────────── */
        :root {
            --bg-body: #0d0f14;
            --bg-surface: #13161e;
            --border-color: #ffffff15;
            --text-main: #f3f4f6;
            --text-muted: #9ca3af;
            --accent-color: #f97316;
            --radius-lg: 20px;
        }

        body { background: var(--bg-body); color: var(--text-main); font-family: 'DM Sans', sans-serif; line-height: 1.6; }
        
        .section { padding: 80px 0 120px; min-height: 80vh;}
        .container { max-width: 860px; margin: 0 auto; padding: 0 24px; }

        /* ── Page Header ───────────────────────────────────────────────── */
        .page-header { text-align: center; margin-bottom: 56px; }
        .page-title { font-family: 'Space Grotesk', sans-serif; font-size: clamp(32px, 5vw, 48px); font-weight: 700; color: #fff; margin-bottom: 12px; letter-spacing: -0.02em; text-transform: uppercase;}
        .page-subtitle { color: var(--text-muted); font-size: 16px; max-width: 600px; margin: 0 auto; }
        .text-accent { color: var(--accent-color); }

        /* ── Content Card ──────────────────────────────────────────────── */
        .terms-content {
            background: linear-gradient(145deg, var(--bg-surface) 0%, rgba(19, 22, 30, 0.6) 100%);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            padding: 48px 56px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        }

        .terms-section { margin-bottom: 48px; }
        .terms-section:last-child { margin-bottom: 0; }

        .terms-section h2 {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 20px;
            color: #fff;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 12px;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            padding-bottom: 12px;
        }
        
        .terms-section h2 span {
            color: var(--accent-color);
            font-weight: 800;
        }

        .terms-section h3 {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 16px;
            color: #e5e7eb;
            margin: 24px 0 12px;
        }

        .terms-section p {
            color: var(--text-muted);
            line-height: 1.8;
            font-size: 15px;
            margin-bottom: 16px;
        }

        .terms-section ul, .terms-section ol {
            color: var(--text-muted);
            margin: 16px 0 16px 24px;
            line-height: 1.8;
            font-size: 15px;
        }

        .terms-section li { margin-bottom: 8px; }

        /* ── Highlight Box ─────────────────────────────────────────────── */
        .terms-box {
            background: rgba(249, 115, 22, 0.05);
            border: 1px dashed rgba(249, 115, 22, 0.3);
            padding: 24px 32px;
            border-radius: 12px;
            margin-top: 48px;
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .terms-box-icon {
            flex-shrink: 0;
            color: var(--accent-color);
        }

        .terms-box p {
            margin: 0;
            color: #d1d5db;
            font-size: 15px;
            font-weight: 500;
        }

        .last-updated {
            margin-top: 32px;
            text-align: right;
            color: var(--text-muted);
            font-size: 14px;
            font-style: italic;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
        }

        @media (max-width: 640px) {
            .terms-content { padding: 32px 24px; }
            .terms-box { flex-direction: column; text-align: center; }
        }
     </style>
</head>

<body>
     <?php if(file_exists('../components/navbar.php')) include '../components/navbar.php'; ?>

     <main class="section">
          <div class="container">
               
               <div class="page-header">
                    <h1 class="page-title">Syarat & <span class="text-accent">Ketentuan</span></h1>
                    <p class="page-subtitle">Harap baca dengan saksama aturan dan pedoman penggunaan layanan Kantin Digital sebelum Anda mulai bertransaksi.</p>
               </div>

               <div class="terms-content">
                    
                    <div class="terms-section">
                         <h2><span>1.</span> Penerimaan Syarat</h2>
                         <p>Dengan mengakses, mendaftar, dan menggunakan layanan Kantin Digital, Anda menyatakan telah membaca, memahami, dan menyetujui untuk terikat oleh seluruh syarat dan ketentuan ini. Jika Anda tidak setuju dengan bagian manapun dari pedoman ini, Anda tidak diperkenankan untuk menggunakan layanan kami.</p>
                    </div>

                    <div class="terms-section">
                         <h2><span>2.</span> Akun Pengguna</h2>
                         <h3>2.1 Pendaftaran Akun</h3>
                         <p>Untuk dapat melakukan pemesanan dan menggunakan fitur utama, Anda wajib membuat akun yang valid. Anda setuju untuk memberikan informasi yang akurat, lengkap, dan terkini saat proses registrasi.</p>

                         <h3>2.2 Keamanan & Tanggung Jawab</h3>
                         <p>Anda bertanggung jawab penuh untuk menjaga kerahasiaan kata sandi (password) akun Anda. Segala aktivitas transaksi yang terjadi di bawah akun Anda adalah tanggung jawab Anda sepenuhnya. Segera laporkan kepada admin jika Anda mencurigai adanya akses tidak sah pada akun Anda.</p>
                    </div>

                    <div class="terms-section">
                         <h2><span>3.</span> Pemesanan dan Pembayaran</h2>
                         <h3>3.1 Proses Transaksi</h3>
                         <p>Setiap pemesanan yang dilakukan melalui platform kami merupakan penawaran mengikat untuk membeli produk. Kantin Digital berhak penuh untuk menerima atau menolak pesanan berdasarkan ketersediaan stok atau kendala teknis.</p>

                         <h3>3.2 Kebijakan Harga</h3>
                         <p>Seluruh harga produk yang tercantum adalah dalam mata uang Rupiah (IDR) dan sudah termasuk pajak yang berlaku. Harga dapat berubah sewaktu-waktu tanpa pemberitahuan sebelumnya, namun tidak akan memengaruhi pesanan yang sudah berstatus "PAID".</p>

                         <h3>3.3 Metode Pembayaran</h3>
                         <p>Pembayaran diproses secara aman melalui Xendit Payment Gateway. Pesanan Anda baru akan masuk ke antrean dapur setelah sistem kami berhasil mengonfirmasi pembayaran Anda.</p>
                    </div>

                    <div class="terms-section">
                         <h2><span>4.</span> Pengambilan Pesanan</h2>
                         <p>Sistem kami saat ini menerapkan model <strong>Take Away</strong> (Ambil di tempat). Produk yang telah dipesan dan dibayar harus diambil langsung di area kantin pada jam operasional. Waktu tunggu rata-rata adalah 5 hingga 15 menit setelah pembayaran dikonfirmasi, tergantung antrean.</p>
                    </div>

                    <div class="terms-section">
                         <h2><span>5.</span> Pembatalan dan Pengembalian (Refund)</h2>
                         <h3>5.1 Pembatalan oleh Pelanggan</h3>
                         <p>Pembatalan pesanan <strong>hanya dapat dilakukan</strong> jika status pesanan Anda masih "PENDING". Jika pesanan sudah dibayar ("PAID") dan diproses, sistem tidak dapat membatalkan transaksi.</p>

                         <h3>5.2 Pembatalan oleh Kantin</h3>
                         <p>Pihak kantin berhak membatalkan pesanan secara sepihak apabila produk tiba-tiba habis atau terjadi kesalahan sistem (seperti error harga). Jika ini terjadi, dana yang telah masuk akan dikembalikan (refund) sepenuhnya kepada pelanggan.</p>
                    </div>

                    <div class="terms-section">
                         <h2><span>6.</span> Privasi Data</h2>
                         <p>Kami sangat menghargai privasi Anda. Pengumpulan dan penggunaan data pribadi (seperti Nama, Email, dan Riwayat Pesanan) dilakukan secara ketat hanya untuk keperluan pemrosesan transaksi dan peningkatan layanan, sesuai dengan standar keamanan data dasar.</p>
                    </div>

                    <div class="terms-section">
                         <h2><span>7.</span> Perubahan Kebijakan</h2>
                         <p>Kami berhak memperbarui atau memodifikasi syarat dan ketentuan ini kapan saja untuk menyesuaikan dengan kebijakan kampus atau pembaruan sistem. Perubahan akan berlaku seketika setelah diterbitkan di halaman ini.</p>
                    </div>

                    <div class="terms-box">
                         <div class="terms-box-icon">
                              <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                   <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                   <polyline points="22 4 12 14.01 9 11.01"></polyline>
                              </svg>
                         </div>
                         <p>Dengan tetap mengakses dan menggunakan platform Kantin Digital, Anda menyatakan secara sadar telah menyetujui ikatan hukum atas semua pedoman yang tertulis di atas.</p>
                    </div>

                    <div class="last-updated">
                         <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                         Terakhir diperbarui: 21 Februari 2026
                    </div>

               </div>
          </div>
     </main>

     <?php if(file_exists('../components/footer.php')) include '../components/footer.php'; ?>
     
</body>
</html>