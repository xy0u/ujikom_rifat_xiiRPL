<style>
     /* ── Footer Styles ─────────────────────────────────────────────── */
     .footer {
          background-color: var(--bg-card); /* Warna latar sedikit berbeda dari body */
          border-top: 1px solid var(--border);
          padding-top: 80px;
          color: var(--text-2);
          font-family: var(--font-body);
          position: relative;
          z-index: 10;
     }

     .footer-container {
          max-width: 1280px;
          margin: 0 auto;
          padding: 0 24px;
          display: flex;
          flex-wrap: wrap;
          gap: 64px;
          justify-content: space-between;
     }

     /* Bagian Kiri: Brand */
     .footer-brand {
          flex: 1;
          min-width: 280px;
          max-width: 380px;
     }

     .footer-logo {
          font-family: var(--font-display);
          font-size: 24px;
          font-weight: 800;
          color: #fff;
          margin-bottom: 16px;
          letter-spacing: 0.05em;
          display: flex;
          align-items: center;
          gap: 4px;
     }

     .footer-logo-bracket {
          color: var(--accent);
     }

     .footer-tagline {
          font-size: 15px;
          line-height: 1.7;
          margin-bottom: 28px;
          color: var(--text-3);
     }

     /* Social Icons */
     .footer-social {
          display: flex;
          gap: 14px;
     }

     .footer-social-link {
          width: 42px;
          height: 42px;
          border-radius: 50%;
          background: rgba(255, 255, 255, 0.03);
          border: 1px solid var(--border);
          display: flex;
          align-items: center;
          justify-content: center;
          color: var(--text-1);
          transition: all 0.3s ease;
     }

     .footer-social-link:hover {
          background: var(--accent);
          border-color: var(--accent);
          color: #fff;
          transform: translateY(-4px);
          box-shadow: 0 10px 20px rgba(249, 115, 22, 0.3);
     }

     /* Bagian Kanan: Link Grid */
     .footer-links {
          display: flex;
          flex-wrap: wrap;
          gap: 80px;
     }

     .footer-col-title {
          font-family: var(--font-display);
          color: #fff;
          font-size: 16px;
          font-weight: 700;
          margin-bottom: 24px;
          text-transform: uppercase;
          letter-spacing: 0.08em;
     }

     .footer-col-list {
          list-style: none;
          padding: 0;
          margin: 0;
          display: flex;
          flex-direction: column;
          gap: 14px;
     }

     .footer-col-list a {
          color: var(--text-2);
          text-decoration: none;
          font-size: 14px;
          font-weight: 500;
          transition: color 0.2s ease, transform 0.2s ease;
          display: inline-block;
     }

     .footer-col-list a:hover {
          color: var(--accent);
          transform: translateX(6px); /* Efek geser kanan saat di-hover */
     }

     /* Bagian Bawah: Copyright */
     .footer-bottom {
          margin-top: 80px;
          border-top: 1px solid var(--border);
          padding: 24px 0;
          background-color: var(--bg); /* Kembali ke warna sangat gelap */
     }

     .footer-bottom-container {
          max-width: 1280px;
          margin: 0 auto;
          padding: 0 24px;
          display: flex;
          flex-wrap: wrap;
          justify-content: space-between;
          align-items: center;
          gap: 16px;
     }

     .footer-copy {
          font-size: 14px;
          color: var(--text-3);
     }

     .footer-bottom-links {
          display: flex;
          gap: 24px;
     }

     .footer-bottom-links a {
          color: var(--text-3);
          font-size: 13px;
          transition: color 0.2s;
     }

     .footer-bottom-links a:hover {
          color: var(--text-1);
     }

     /* Responsive Design */
     @media (max-width: 768px) {
          .footer { padding-top: 56px; }
          .footer-container { flex-direction: column; gap: 48px; }
          .footer-links { gap: 48px; flex-direction: column; width: 100%; }
          .footer-bottom { margin-top: 48px; }
          .footer-bottom-container { flex-direction: column; text-align: center; }
     }
</style>

<footer class="footer">
     <div class="footer-container">
          <div class="footer-brand">
               <div class="footer-logo">
                    <span class="footer-logo-bracket">[</span>KANTIN DIGITAL<span class="footer-logo-bracket">]</span>
               </div>
               <p class="footer-tagline">Solusi cerdas untuk memesan makanan dan minuman di area kampus dengan cepat, higienis, dan tanpa antre.</p>
               <div class="footer-social">
                    <a href="#" class="footer-social-link" aria-label="Instagram">
                         <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                              <rect x="2" y="2" width="20" height="20" rx="5" ry="5" />
                              <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z" />
                              <line x1="17.5" y1="6.5" x2="17.51" y2="6.5" />
                         </svg>
                    </a>
                    <a href="#" class="footer-social-link" aria-label="Twitter">
                         <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                              <path d="M22 4s-.7 2.1-2 3.4c1.6 10-9.4 17.3-18 11.6 2.2.1 4.4-.6 6-2C3 15.5.5 9.6 3 5c2.2 2.6 5.6 4.1 9 4-.9-4.2 4-6.6 7-3.8 1.1 0 3-1.2 3-1.2z" />
                         </svg>
                    </a>
                    <a href="#" class="footer-social-link" aria-label="WhatsApp">
                         <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                              <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z" />
                         </svg>
                    </a>
               </div>
          </div>

          <div class="footer-links">
               <div class="footer-col">
                    <h4 class="footer-col-title">Katalog</h4>
                    <ul class="footer-col-list">
                         <li><a href="<?= function_exists('base_url') ? base_url('public/index.php') : '#' ?>">Semua Produk</a></li>
                         <li><a href="<?= function_exists('base_url') ? base_url('public/index.php?cat=2') : '#' ?>">Makanan Berat</a></li>
                         <li><a href="<?= function_exists('base_url') ? base_url('public/index.php?cat=1') : '#' ?>">Minuman Segar</a></li>
                         <li><a href="<?= function_exists('base_url') ? base_url('public/index.php?cat=5') : '#' ?>">Cemilan / Snack</a></li>
                    </ul>
               </div>
               <div class="footer-col">
                    <h4 class="footer-col-title">Akun Saya</h4>
                    <ul class="footer-col-list">
                         <li><a href="<?= function_exists('base_url') ? base_url('auth/login.php') : '#' ?>">Masuk</a></li>
                         <li><a href="<?= function_exists('base_url') ? base_url('auth/register.php') : '#' ?>">Daftar Baru</a></li>
                         <li><a href="<?= function_exists('base_url') ? base_url('public/profile.php') : '#' ?>">Profil Akun</a></li>
                         <li><a href="<?= function_exists('base_url') ? base_url('public/orders.php') : '#' ?>">Riwayat Pesanan</a></li>
                    </ul>
               </div>
               <div class="footer-col">
                    <h4 class="footer-col-title">Pusat Bantuan</h4>
                    <ul class="footer-col-list">
                         <li><a href="contact.php">Hubungi Kami</a></li>
                         <li><a href="faq.php">Syarat & Ketentuan</a></li>
                    </ul>
               </div>
          </div>
     </div>

     <div class="footer-bottom">
          <div class="footer-bottom-container">
               <p class="footer-copy">&copy; <?= date('Y') ?> Kantin Digital. Dibuat untuk Uji Kompetensi RPL.</p>
               <div class="footer-bottom-links">
                    <a href="faq.php">Kebijakan Privasi</a>
                    <a href="terms.php">Ketentuan Layanan</a>
               </div>
          </div>
     </div>
</footer>

<script src="<?= function_exists('base_url') ? base_url('assets/js/public.js') : '/assets/js/public.js' ?>"></script>