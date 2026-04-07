<?php
session_start();
require "../core/database.php";
require "../core/helpers.php";

$cartCount = function_exists('getCartCount') ? getCartCount() : 0;

if (!function_exists('e')) {
    function e($string) { return htmlspecialchars((string)$string, ENT_QUOTES, 'UTF-8'); }
}

$faqs = [
     [
          'q' => 'Bagaimana cara memesan makanan/minuman?',
          'a' => 'Sangat mudah! Pilih menu yang Anda inginkan dari halaman utama, klik tombol "+ Keranjang". Setelah selesai memilih, buka Keranjang Anda, klik "Lanjut ke Pembayaran", dan selesaikan transaksi sesuai metode yang tersedia.'
     ],
     [
          'q' => 'Apakah pesanan bisa diantar ke kelas/ruangan?',
          'a' => 'Untuk saat ini, layanan kami baru mendukung sistem "Take Away" (ambil mandiri di kantin). Fitur pesan-antar sedang dalam tahap pengembangan oleh tim kami.'
     ],
     [
          'q' => 'Metode pembayaran apa saja yang didukung?',
          'a' => 'Kantin Digital terintegrasi dengan Xendit, sehingga kami menerima berbagai metode pembayaran modern: Transfer Bank (Virtual Account), e-Wallet (OVO, GoPay, DANA, ShopeePay), dan QRIS.'
     ],
     [
          'q' => 'Bisakah saya membatalkan pesanan yang sudah dibuat?',
          'a' => 'Pembatalan pesanan hanya dapat dilakukan JIKA status pesanan Anda masih "PENDING" (belum dibayar). Jika status sudah "PAID" atau pesanan sedang diproses, pembatalan tidak dapat dilakukan melalui sistem.'
     ],
     [
          'q' => 'Berapa lama rata-rata waktu tunggu pesanan disiapkan?',
          'a' => 'Waktu persiapan sangat bergantung pada jenis menu dan kepadatan kantin. Rata-rata berkisar antara 5 hingga 15 menit. Anda bisa memantau status pesanan secara realtime di menu "Pesanan Saya".'
     ],
     [
          'q' => 'Bagaimana jika pesanan yang saya terima tidak sesuai?',
          'a' => 'Kami memohon maaf atas ketidaknyamanan tersebut. Silakan langsung membawa pesanan beserta bukti digital (nomor invoice) ke meja kasir kantin untuk kami ganti dengan yang baru.'
     ],
     [
          'q' => 'Apakah ada batas minimal atau maksimal untuk pemesanan?',
          'a' => 'Tidak ada batas minimal! Anda bebas memesan mulai dari 1 item saja. Namun, untuk batas maksimal akan disesuaikan dengan sisa stok menu yang tersedia secara realtime.'
     ]
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
     <meta charset="UTF-8">
     <meta name="viewport" content="width=device-width, initial-scale=1.0">
     <title>FAQ — Kantin Digital</title>
     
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
        .page-title { font-family: 'Space Grotesk', sans-serif; font-size: clamp(32px, 5vw, 48px); font-weight: 700; color: #fff; margin-bottom: 12px; }
        .page-subtitle { color: var(--text-muted); font-size: 16px; max-width: 600px; margin: 0 auto; }
        .text-accent { color: var(--accent-color); }

        /* ── FAQ Accordion ─────────────────────────────────────────────── */
        .faq-list { display: flex; flex-direction: column; gap: 16px; }
        
        .faq-item {
            background: linear-gradient(145deg, var(--bg-surface) 0%, rgba(19, 22, 30, 0.6) 100%);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            overflow: hidden;
            transition: all 0.3s ease;
        }
        
        .faq-item.active {
            border-color: rgba(249, 115, 22, 0.4);
            box-shadow: 0 10px 30px rgba(0,0,0,0.3), 0 0 20px rgba(249, 115, 22, 0.05);
        }

        .faq-question {
            width: 100%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 24px 32px;
            background: transparent;
            border: none;
            color: #fff;
            font-family: 'Space Grotesk', sans-serif;
            font-size: 18px;
            font-weight: 600;
            text-align: left;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .faq-question:hover { background: rgba(255,255,255,0.02); }

        /* Smooth Plus to Cross Icon Animation */
        .faq-icon {
            flex-shrink: 0;
            width: 24px;
            height: 24px;
            position: relative;
            color: var(--accent-color);
        }
        .faq-icon::before, .faq-icon::after {
            content: ''; position: absolute; background: currentColor; border-radius: 2px;
            top: 50%; left: 50%; transform: translate(-50%, -50%); transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .faq-icon::before { width: 16px; height: 2px; }
        .faq-icon::after { width: 2px; height: 16px; }
        
        .faq-item.active .faq-icon::after { transform: translate(-50%, -50%) rotate(90deg); opacity: 0; }
        .faq-item.active .faq-icon::before { transform: translate(-50%, -50%) rotate(180deg); }

        /* Smooth CSS Grid Accordion */
        .faq-answer {
            display: grid;
            grid-template-rows: 0fr;
            transition: grid-template-rows 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .faq-item.active .faq-answer {
            grid-template-rows: 1fr;
        }

        .faq-answer-inner {
            overflow: hidden;
            padding: 0 32px;
            color: var(--text-muted);
            font-size: 15px;
            line-height: 1.7;
        }
        
        .faq-item.active .faq-answer-inner { padding-bottom: 28px; }

        /* ── Call to Action Card ───────────────────────────────────────── */
        .faq-cta {
            margin-top: 64px;
            background: rgba(249, 115, 22, 0.05);
            border: 1px dashed rgba(249, 115, 22, 0.3);
            border-radius: var(--radius-lg);
            padding: 48px 32px;
            text-align: center;
        }
        
        .faq-cta h3 { font-family: 'Space Grotesk', sans-serif; font-size: 24px; color: #fff; margin-bottom: 12px; }
        .faq-cta p { color: var(--text-muted); margin-bottom: 24px; font-size: 15px; }

        .btn-outline {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            padding: 14px 32px; border-radius: 100px; font-family: 'Space Grotesk', sans-serif;
            font-weight: 700; font-size: 15px; color: var(--accent-color);
            background: transparent; border: 1px solid var(--accent-color);
            text-decoration: none; transition: all 0.3s ease;
        }
        .btn-outline:hover { background: var(--accent-color); color: #fff; box-shadow: 0 10px 20px rgba(249, 115, 22, 0.2); transform: translateY(-2px);}

        @media (max-width: 640px) {
            .faq-question { padding: 20px; font-size: 16px; }
            .faq-answer-inner { padding: 0 20px; }
            .faq-item.active .faq-answer-inner { padding-bottom: 20px; }
            .faq-cta { padding: 32px 20px; }
        }
     </style>
</head>

<body>
     <?php if(file_exists('../components/navbar.php')) include '../components/navbar.php'; ?>

     <main class="section">
          <div class="container">
               
               <div class="page-header">
                    <h1 class="page-title">Pusat <span class="text-accent">Bantuan</span></h1>
                    <p class="page-subtitle">Temukan jawaban atas pertanyaan yang paling sering diajukan oleh pengguna Kantin Digital.</p>
               </div>

               <div class="faq-list">
                    <?php foreach ($faqs as $index => $faq): ?>
                         <article class="faq-item">
                              <button class="faq-question" onclick="toggleFaq(this)" aria-expanded="false">
                                   <span><?= e($faq['q']) ?></span>
                                   <div class="faq-icon"></div>
                              </button>
                              <div class="faq-answer">
                                   <div class="faq-answer-inner">
                                        <p><?= e($faq['a']) ?></p>
                                   </div>
                              </div>
                         </article>
                    <?php endforeach; ?>
               </div>

               <div class="faq-cta">
                    <h3>Belum Menemukan Jawaban?</h3>
                    <p>Jangan ragu untuk menghubungi tim bantuan kami. Kami siap membantu Anda memecahkan kendala apapun.</p>
                    <a href="<?= function_exists('base_url') ? base_url('public/contact.php') : 'contact.php' ?>" class="btn-outline">
                         <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                         Hubungi Kami
                    </a>
               </div>

          </div>
     </main>

     <?php if(file_exists('../components/footer.php')) include '../components/footer.php'; ?>

     <script>
          // Script interaktif untuk FAQ Accordion
          function toggleFaq(btn) {
               const item = btn.closest('.faq-item');
               const isCurrentlyActive = item.classList.contains('active');

               // Opsional: Tutup semua FAQ yang sedang terbuka (Accordion style)
               document.querySelectorAll('.faq-item').forEach(el => {
                    el.classList.remove('active');
                    el.querySelector('.faq-question').setAttribute('aria-expanded', 'false');
               });

               // Jika yang diklik sebelumnya tidak aktif, maka buka
               if (!isCurrentlyActive) {
                    item.classList.add('active');
                    btn.setAttribute('aria-expanded', 'true');
               }
          }
     </script>
</body>
</html>