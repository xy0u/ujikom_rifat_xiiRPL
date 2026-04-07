<?php
session_start();
require "../core/database.php";
require "../core/helpers.php";

$cartCount = function_exists('getCartCount') ? getCartCount() : 0;

if (!function_exists('e')) {
    function e($string) { return htmlspecialchars((string)$string, ENT_QUOTES, 'UTF-8'); }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
     <meta charset="UTF-8">
     <meta name="viewport" content="width=device-width, initial-scale=1.0">
     <title>Hubungi Kami — Kantin Digital</title>
     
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
        .container { max-width: 1000px; margin: 0 auto; padding: 0 24px; }

        /* ── Page Header ───────────────────────────────────────────────── */
        .page-header { text-align: center; margin-bottom: 64px; }
        .page-title { font-family: 'Space Grotesk', sans-serif; font-size: clamp(32px, 5vw, 48px); font-weight: 700; color: #fff; margin-bottom: 12px; }
        .page-subtitle { color: var(--text-muted); font-size: 16px; max-width: 600px; margin: 0 auto; }
        .text-accent { color: var(--accent-color); }

        /* ── Contact Info Cards Grid ───────────────────────────────────── */
        .info-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); 
            gap: 24px; 
            margin-bottom: 48px;
        }

        .info-card {
            background: linear-gradient(145deg, var(--bg-surface) 0%, rgba(19, 22, 30, 0.6) 100%);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            padding: 32px;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 20px;
            transition: all 0.3s ease;
        }
        
        .info-card:hover {
            transform: translateY(-8px);
            border-color: rgba(249, 115, 22, 0.3);
            background: rgba(249, 115, 22, 0.03);
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        }

        .info-icon {
            width: 72px; height: 72px; border-radius: 20px;
            background: rgba(249, 115, 22, 0.1);
            color: var(--accent-color);
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
            border: 1px solid rgba(249, 115, 22, 0.2);
            transition: transform 0.3s ease;
        }
        
        .info-card:hover .info-icon {
            transform: scale(1.1) rotate(-5deg);
        }

        .info-content h3 { font-family: 'Space Grotesk', sans-serif; font-size: 20px; font-weight: 700; color: #fff; margin-bottom: 12px; }
        .info-content p { color: var(--text-muted); font-size: 15px; line-height: 1.6; margin: 0; }

        /* ── Map ───────────────────────────────────────────────────────── */
        .map-section { 
            border-radius: var(--radius-lg); 
            overflow: hidden; 
            border: 1px solid var(--border-color); 
            height: 450px; 
            position: relative; 
            background: #0a0c10;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        .map-iframe { 
            width: 100%; 
            height: 100%; 
            border: none; 
            filter: invert(90%) hue-rotate(180deg) contrast(80%) grayscale(20%); /* Dark mode map effect */ 
        }

        @media (max-width: 768px) {
            .info-grid { grid-template-columns: 1fr; }
        }
     </style>
</head>

<body>
     <?php if(file_exists('../components/navbar.php')) include '../components/navbar.php'; ?>

     <main class="section">
          <div class="container">
               
               <div class="page-header">
                    <h1 class="page-title">Informasi <span class="text-accent">Kontak</span></h1>
                    <p class="page-subtitle">Punya pertanyaan atau kendala seputar pesanan? Silakan hubungi kami melalui saluran layanan di bawah ini atau kunjungi lokasi kami.</p>
               </div>

               <div class="info-grid">
                    <div class="info-card">
                         <div class="info-icon">
                              <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                         </div>
                         <div class="info-content">
                              <h3>Lokasi Kantin</h3>
                              <p>SMK Negeri 1 Ciamis<br>Jl. Jenderal Sudirman No. 123<br>Ciamis, Jawa Barat 46211</p>
                         </div>
                    </div>

                    <div class="info-card">
                         <div class="info-icon">
                              <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                         </div>
                         <div class="info-content">
                              <h3>Telepon & WhatsApp</h3>
                              <p>Telepon: (0265) 771234<br>WhatsApp: +62 812-3456-7890<br>(07:00 - 16:00 WIB)</p>
                         </div>
                    </div>

                    <div class="info-card">
                         <div class="info-icon">
                              <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"></rect><path d="M2 4l10 10L22 4"></path></svg>
                         </div>
                         <div class="info-content">
                              <h3>Alamat Email</h3>
                              <p>bantuan@kantindigital.com<br>info@kantindigital.com<br>Balasan maksimal 1x24 Jam</p>
                         </div>
                    </div>
               </div>

               <div class="map-section">
                    <iframe class="map-iframe" src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3957.2514210340767!2d108.35122171477524!3d-7.325595994713374!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e6f5ea6c4d7ec69%3A0xcb13511ebdd1c080!2sSMK%20Negeri%201%20Ciamis!5e0!3m2!1sen!2sid!4v1680000000000!5m2!1sen!2sid" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Lokasi SMK Negeri 1 Ciamis"></iframe>
               </div>

          </div>
     </main>

     <?php if(file_exists('../components/footer.php')) include '../components/footer.php'; ?>
     
</body>
</html>