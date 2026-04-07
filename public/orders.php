<?php
session_start();
require "../core/database.php";
require "../core/helpers.php";
requireLogin();

$user_id = (int) $_SESSION['user_id'];
$orders  = mysqli_query($conn, "SELECT * FROM orders WHERE user_id=$user_id ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Saya — Kantin Digital</title>
    <link rel="stylesheet" href="<?= base_url('public/assets/css/public.css') ?>">
</head>
<body>
<?php include "../components/navbar.php"; ?>

<main class="section">
    <div class="container container--narrow">
        <h1 style="margin-bottom:32px;letter-spacing:-1px;">Pesanan Saya</h1>

        <?php if (mysqli_num_rows($orders) === 0): ?>
            <div class="card" style="text-align:center;padding:60px;">
                <p style="color:var(--text-muted);">Kamu belum pernah melakukan pemesanan.</p>
                <a href="<?= base_url('public/index.php') ?>" class="btn btn--primary"
                   style="width:auto;display:inline-block;margin-top:20px;">Pesan Sekarang</a>
            </div>
        <?php else: ?>
            <?php while ($o = mysqli_fetch_assoc($orders)): ?>
                <div class="cart-item" style="display:flex;justify-content:space-between;align-items:center;">
                    <div>
                        <h3 style="font-size:18px;">Order #<?= str_pad($o['id'], 4, '0', STR_PAD_LEFT) ?></h3>
                        <p style="color:var(--text-muted);font-size:14px;"><?= formatDate($o['created_at']) ?></p>
                    </div>
                    <div style="text-align:right;">
                        <p style="font-weight:700;margin-bottom:5px;"><?= formatRupiah($o['total']) ?></p>
                        <?= orderStatusBadge($o['status']) ?>
                        <div style="margin-top:12px;">
                            <a href="<?= base_url('public/checkout/invoice.php?id=' . $o['id']) ?>"
                               class="btn btn--ghost btn--sm">Lihat Invoice</a>
                            <?php if (strtolower($o['status']) === 'failed' || strtolower($o['status']) === 'pending'): ?>
                                <a href="<?= base_url('public/checkout/retry.php?order=' . $o['id']) ?>"
                                   class="btn btn--primary btn--sm" style="margin-left:6px;">Bayar Ulang</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>
</main>

<?php include "../components/footer.php"; ?>
<script src="<?= base_url('public/assets/js/public.js') ?>"></script>
</body>
</html>
