<?php
session_start();
require '../core/database.php';
require '../core/helpers.php';
requireAdmin();

$title = 'Manajemen Produk';

// ===== HANDLE POST (BEFORE HTML) =====
// ===== HANDLE POST (BEFORE HTML) =====
if (isset($_POST['save'])) {
    $id     = (int) ($_POST['id'] ?? 0);
    $name   = mysqli_real_escape_string($conn, trim($_POST['name']));
    $price  = (int) str_replace(['.', ','], '', $_POST['price']);
    $stock  = (int) $_POST['stock'];
    $cat_id = (int) ($_POST['category_id'] ?? 0);
    $status = in_array($_POST['status'], ['available', 'soldout', 'coming']) ? $_POST['status'] : 'available';

    if (empty($name) || $price <= 0) {
        flash('error', 'Nama produk dan harga wajib diisi.');
        redirect(base_url('admin/products.php'));
    }

    $filename = '';
    // Logika Upload Gambar
    if (!empty($_FILES['image']['name'])) {
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        $ext     = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed) && $_FILES['image']['size'] < 2 * 1024 * 1024) {
            $filename = time() . '_' . uniqid() . '.' . $ext;
            $dest     = '../public/uploads/' . $filename;
            if (!move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                $filename = ''; // Kosongkan jika gagal pindah file
            }
        } else {
            flash('error', 'File gambar tidak valid atau terlalu besar (maks 2MB).');
            redirect(base_url('admin/products.php'));
        }
    }

    if ($id > 0) {
        // Logika UPDATE Produk
        $sql = "UPDATE products SET name='$name', price=$price, stock=$stock, category_id=$cat_id, status='$status'";
        if (!empty($filename)) {
            $sql .= ", image='$filename'";
        }
        $sql .= " WHERE id=$id";
        mysqli_query($conn, $sql);
        flash('success', "Produk \"$name\" berhasil diupdate!");
    } else {
        // Logika INSERT (Tambah Produk Baru)
        mysqli_query($conn, "INSERT INTO products (name, price, stock, category_id, status, image) VALUES ('$name', $price, $stock, $cat_id, '$status', '$filename')");
        flash('success', "Produk \"$name\" berhasil ditambahkan!");
    }
    redirect(base_url('admin/products.php'));
}

if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    $p  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT name FROM products WHERE id=$id"));
    if ($p) {
        mysqli_query($conn, "DELETE FROM products WHERE id=$id");
        flash('success', "Produk \"{$p['name']}\" berhasil dihapus.");
    }
    redirect(base_url('admin/products.php'));
}

// ===== DATA QUERIES =====
$flash       = getFlash();
$edit        = null;
if (isset($_GET['edit'])) {
    $edit_id = (int) $_GET['edit'];
    $edit    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM products WHERE id=$edit_id"));
}

$search       = $_GET['search'] ?? '';
$filter_cat   = (int) ($_GET['cat'] ?? 0);
$filter_status = $_GET['status'] ?? '';
$page         = max(1, (int) ($_GET['page'] ?? 1));
$limit        = 20;
$offset       = ($page - 1) * $limit;

$where = [];
if ($search)       $where[] = "p.name LIKE '%" . mysqli_real_escape_string($conn, $search) . "%'";
if ($filter_cat)   $where[] = "p.category_id=$filter_cat";
if ($filter_status) $where[] = "p.status='" . mysqli_real_escape_string($conn, $filter_status) . "'";
$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$total       = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM products p $where_sql"))['t'];
$total_pages = max(1, ceil($total / $limit));

$products   = mysqli_query($conn, "SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id $where_sql ORDER BY p.id DESC LIMIT $offset, $limit");
$categories = mysqli_query($conn, 'SELECT * FROM categories ORDER BY name');
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produk — Admin Kantin Digital</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('public/assets/css/admin.css') ?>">
</head>

<body class="admin-body">

    <?php include 'layout.php'; ?>

    <main class="admin-main" id="adminMain">
        <header class="admin-topbar">
            <div class="admin-topbar-left">
                <button class="admin-sidebar-toggle" id="sidebarToggle">
                    <span></span><span></span><span></span>
                </button>
                <nav class="admin-breadcrumb">
                    <span class="breadcrumb-item">Admin</span>
                    <span class="breadcrumb-sep">/</span>
                    <span class="breadcrumb-item breadcrumb-item--active">Produk</span>
                </nav>
            </div>
            <div class="admin-topbar-right">
                <div class="admin-topbar-user">
                    <div class="admin-topbar-avatar">
                        <?= strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 1)) ?>
                    </div>
                    <span class="admin-topbar-name"><?= e($_SESSION['user_name'] ?? 'Admin') ?></span>
                </div>
                <a href="<?= base_url('auth/logout.php') ?>" class="btn btn--ghost btn--sm">Logout</a>
            </div>
        </header>

        <div class="admin-content">
            <div class="admin-page-header">
                <h1 class="admin-page-title">Manajemen Produk</h1>
                <button class="btn btn--primary" onclick="toggleForm()">+ Tambah Produk</button>
            </div>

            <?php if ($flash): ?>
                <div class="alert alert--<?= $flash['type'] ?>"><?= e($flash['message']) ?></div>
            <?php endif; ?>

            <!-- Form Tambah/Edit -->
            <div id="productForm" style="display:<?= $edit ? 'block' : 'none' ?>; margin-bottom:16px;">
                <div class="admin-card">
                    <div class="admin-card__header">
                        <h2 class="admin-card__title"><?= $edit ? 'Edit Produk' : 'Tambah Produk Baru' ?></h2>
                    </div>
                    <div class="admin-card__body">
                        <form action="products.php" method="POST" enctype="multipart/form-data">
                            <?php if ($edit): ?>
                                <input type="hidden" name="id" value="<?= $edit['id'] ?>">
                            <?php endif; ?>

                            <div class="form-row-2">
                                <div class="form-group">
                                    <label class="form-label">Nama Produk *</label>
                                    <input type="text" name="name" class="input"
                                        value="<?= htmlspecialchars($edit['name'] ?? '') ?>" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Harga (Rp) *</label>
                                    <input type="number" name="price" class="input"
                                        value="<?= $edit['price'] ?? '' ?>" placeholder="0" min="0" required>
                                </div>
                            </div>

                            <div class="form-row-2">
                                <div class="form-group">
                                    <label class="form-label">Stok *</label>
                                    <input type="number" name="stock" class="input"
                                        value="<?= $edit['stock'] ?? '' ?>" placeholder="0" min="0" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Kategori</label>
                                    <select name="category_id" class="select">
                                        <option value="">-- Pilih Kategori --</option>
                                        <?php
                                        mysqli_data_seek($categories, 0);
                                        while ($cat = mysqli_fetch_assoc($categories)):
                                        ?>
                                            <option value="<?= $cat['id'] ?>" <?= ($edit['category_id'] ?? 0) == $cat['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($cat['name']) ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="form-row-2">
                                <div class="form-group">
                                    <label class="form-label">Status</label>
                                    <select name="status" class="select">
                                        <option value="available" <?= ($edit['status'] ?? '') === 'available' ? 'selected' : '' ?>>Available</option>
                                        <option value="soldout"   <?= ($edit['status'] ?? '') === 'soldout'   ? 'selected' : '' ?>>Sold Out</option>
                                        <option value="coming"    <?= ($edit['status'] ?? '') === 'coming'    ? 'selected' : '' ?>>Coming Soon</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Gambar Produk <?= $edit ? '(kosongkan jika tidak diganti)' : '*' ?></label>
                                    <input type="file" name="image" class="input" accept="image/*" <?= $edit ? '' : 'required' ?>>
                                    <?php if (!empty($edit['image'])): ?>
                                        <small class="text-muted">Gambar saat ini: <?= htmlspecialchars($edit['image']) ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div style="display:flex;gap:10px;">
                                <button type="submit" name="save" class="btn btn--primary">
                                    <?= $edit ? 'Update Produk' : 'Simpan Produk' ?>
                                </button>
                                <button type="button" class="btn btn--ghost" onclick="cancelForm()">Batal</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Filter & Search -->
            <div class="admin-card" style="margin-bottom:16px;">
                <div class="admin-card__body">
                    <form method="GET" class="filter-form-row">
                        <div class="input-icon-wrap" style="flex:2;">
                            <svg class="input-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="11" cy="11" r="8" /><path d="m21 21-4.35-4.35" />
                            </svg>
                            <input type="text" name="search" class="input input--sm" value="<?= htmlspecialchars($search) ?>" placeholder="Cari nama produk...">
                        </div>
                        <select name="cat" class="select select--sm">
                            <option value="">Semua Kategori</option>
                            <?php
                            mysqli_data_seek($categories, 0);
                            while ($cat = mysqli_fetch_assoc($categories)):
                            ?>
                                <option value="<?= $cat['id'] ?>" <?= $filter_cat == $cat['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['name']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <select name="status" class="select select--sm">
                            <option value="">Semua Status</option>
                            <option value="available" <?= $filter_status === 'available' ? 'selected' : '' ?>>Available</option>
                            <option value="soldout"   <?= $filter_status === 'soldout'   ? 'selected' : '' ?>>Sold Out</option>
                            <option value="coming"    <?= $filter_status === 'coming'    ? 'selected' : '' ?>>Coming Soon</option>
                        </select>
                        <button type="submit" class="btn btn--primary btn--sm">Filter</button>
                        <a href="<?= base_url('admin/products.php') ?>" class="btn btn--ghost btn--sm">Reset</a>
                    </form>
                </div>
            </div>

            <!-- Products Table -->
            <div class="admin-card">
                <div class="admin-card__header">
                    <h2 class="admin-card__title">
                        Daftar Produk
                        <span class="text-muted text-sm" style="margin-left:8px;font-weight:400;">(<?= $total ?> produk)</span>
                    </h2>
                </div>
                <div class="admin-card__body" style="padding:0;">
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Produk</th>
                                    <th>Kategori</th>
                                    <th>Harga</th>
                                    <th>Stok</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($products) > 0): ?>
                                    <?php while ($p = mysqli_fetch_assoc($products)): ?>
                                        <tr>
                                            <td class="font-mono text-muted">#<?= $p['id'] ?></td>
                                            <td>
                                                <div style="display:flex;align-items:center;gap:12px;">
                                                    <img src="<?= base_url('public/uploads/' . htmlspecialchars($p['image'] ?: 'default.jpg')) ?>"
                                                        alt="<?= htmlspecialchars($p['name']) ?>"
                                                        onerror="this.src='<?= base_url('public/assets/img/default.jpg') ?>'"
                                                        style="width:40px;height:40px;object-fit:cover;border-radius:6px;background:var(--surface2);">
                                                    <span><?= htmlspecialchars($p['name']) ?></span>
                                                </div>
                                            </td>
                                            <td class="text-muted text-sm"><?= htmlspecialchars($p['category_name'] ?? '—') ?></td>
                                            <td class="font-mono"><?= formatRupiah($p['price']) ?></td>
                                            <td>
                                                <span class="badge <?= $p['stock'] == 0 ? 'badge--danger' : ($p['stock'] < 5 ? 'badge--warning' : 'badge--default') ?>">
                                                    <?= $p['stock'] ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge <?= $p['status'] === 'available' ? 'badge--success' : ($p['status'] === 'soldout' ? 'badge--danger' : 'badge--info') ?>">
                                                    <?= ucfirst($p['status']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="table-actions">
                                                    <a href="?edit=<?= $p['id'] ?>" class="btn btn--ghost btn--xs">Edit</a>
                                                    <a href="?hapus=<?= $p['id'] ?>"
                                                        class="btn btn--danger btn--xs"
                                                        onclick="return confirm('Hapus produk \'<?= htmlspecialchars(addslashes($p['name'])) ?>\'?')">
                                                        Hapus
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="table-empty">Tidak ada produk ditemukan</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if ($total_pages > 1): ?>
                        <div class="pagination">
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&cat=<?= $filter_cat ?>&status=<?= urlencode($filter_status) ?>"
                                    class="pagination-btn <?= $i == $page ? 'active' : '' ?>">
                                    <?= $i ?>
                                </a>
                            <?php endfor; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <?php include 'layout-footer.php'; ?>
    <script src="<?= base_url('public/assets/js/admin.js') ?>"></script>
    <script>
        function toggleForm() {
            const f = document.getElementById('productForm');
            f.style.display = f.style.display === 'none' ? 'block' : 'none';
            if (f.style.display === 'block') f.scrollIntoView({behavior: 'smooth', block: 'start'});
        }
        function cancelForm() {
            document.getElementById('productForm').style.display = 'none';
            window.location.href = '<?= base_url('admin/products.php') ?>';
        }
    </script>
</body>

</html>
