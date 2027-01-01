<?php

require_once __DIR__ . '/../vendor/autoload.php';

session_start();

require_once __DIR__ . '/../config/database.php';

$productList = $products->find([
    'is_active' => true,
    'is_deleted' => false
]);

$categoryList = $categories->find([
    'is_active' => true
]);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>FITTARA | Fashion for Every Woman</title>

    <link rel="stylesheet" href="css/home.css">
</head>
<body>


<!-- NAVBAR -->
<header class="navbar">

    <a href="index.php" class="logo">FITTARA<span>.</span></a>

    <nav class="nav-menu">
        <a href="index.php" class="active">Beranda</a>
        <a href="#kategori">Kategori</a>
        <a href="#produk">Shop</a>
        <a href="#tentang">Tentang Kami</a>
    </nav>

    <div class="nav-actions">

        <?php if (isset($_SESSION['user_id'])): ?>

            <span class="user-greeting">
                Halo, <?= htmlspecialchars($_SESSION['name'] ?? 'Pengguna') ?>
            </span>

            <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>

                <a href="admin/dashboard.php" class="btn-primary">
                    Dashboard Admin
                </a>

            <?php else: ?>

                <a href="katalog.php">Katalog</a>

                <a href="keranjang.php" class="cart-icon">
                    ♡
                </a>

            <?php endif; ?>

            <a href="logout.php" class="btn-logout">
                Keluar
            </a>

        <?php else: ?>

            <a href="login.php" class="btn-login">
                Masuk
            </a>

            <a href="register.php" class="btn-register">
                Daftar
            </a>

        <?php endif; ?>

    </div>

</header>


<!-- HERO SECTION -->
<section class="hero">

    <div class="hero-content">
        <span class="eyebrow">NEW COLLECTION 2026</span>

        <h1>Tampil Cantik,<br>
            Percaya Diri dengan<br>
            <span>FITTARA.</span>
        </h1>

        <p>
            Temukan koleksi fashion wanita yang elegan,
            nyaman, dan sesuai dengan gaya kamu.
        </p>

        <a href="#produk" class="btn-primary">
            Belanja Sekarang →
        </a>
    </div>

    <div class="hero-visual">
        <div class="hero-decoration">
            <span>F</span>
            <p>Fashion for Every Woman</p>
        </div>
    </div>

</section>

<!-- BENEFITS -->
<section class="benefits">

    <div class="benefit-item">
        <span>♧</span>
        <div>
            <h3>Pengiriman Cepat</h3>
            <p>Pesanan dikirim dengan aman</p>
        </div>
    </div>

    <div class="benefit-item">
        <span>♡</span>
        <div>
            <h3>Kualitas Terbaik</h3>
            <p>Nyaman untuk setiap aktivitas</p>
        </div>
    </div>

    <div class="benefit-item">
        <span>✧</span>
        <div>
            <h3>Fashion Pilihan</h3>
            <p>Gaya cantik untuk setiap wanita</p>
        </div>
    </div>

</section>

<!-- CATEGORY -->
<section class="section" id="kategori">

    <div class="section-heading">
        <div>
            <span class="eyebrow">EXPLORE COLLECTION</span>
            <h2>Temukan Gaya Favoritmu</h2>
        </div>
        <a href="#produk" class="text-link">Lihat Semua →</a>
    </div>

    <div class="category-grid">

        <?php foreach ($categoryList as $category): ?>
            <a href="#produk" class="category-card">
               <?php
$categoryImages = [
    'Blouse' => 'blouse-casual.jpg',
    'Kemeja' => 'kemeja-oversize.jpg',
    'Tunik' => 'tunik-elegant.jpg',
    'Sweater' => 'sweater.jpg',
    'Kaos' => 'kaos.jpg'
];

$categoryName = $category['name'];
$imageName = $categoryImages[$categoryName] ?? '';
?>

<div class="category-image">
    <?php if ($imageName && is_file(__DIR__ . '/images/' . $imageName)): ?>
        <img
            src="images/<?= htmlspecialchars($imageName) ?>"
            alt="<?= htmlspecialchars($categoryName) ?>"
        >
    <?php else: ?>
        <span>FITTARA</span>
    <?php endif; ?>
</div>

                <h3>
                    <?= htmlspecialchars($category['name']) ?>
                </h3>
            </a>
        <?php endforeach; ?>

    </div>

</section>

<!-- PRODUCTS -->
<section class="section products-section" id="produk">

    <div class="section-heading">
        <div>
            <span class="eyebrow">OUR COLLECTION</span>
            <h2>Koleksi Favorit</h2>
            <p>Pilihan fashion terbaik untuk melengkapi harimu.</p>
        </div>

        <span class="product-count">
            <?= $products->countDocuments([
                'is_active' => true,
                'is_deleted' => false
            ]) ?> Produk
        </span>
    </div>

    <div class="product-grid">

        <?php foreach ($productList as $product): ?>

            <article class="product-card">

                <div class="product-image">

                    <?php
                    $imageName = basename($product['image'] ?? '');
                    $imagePath = __DIR__ . '/images/' . $imageName;
                    ?>

                    <?php if ($imageName !== '' && is_file($imagePath)): ?>
                        <img
                            src="images/<?= htmlspecialchars($imageName) ?>"
                            alt="<?= htmlspecialchars($product['name']) ?>"
                        >
                    <?php else: ?>
                        <div class="image-placeholder">
                            <span>FITTARA</span>
                        </div>
                    <?php endif; ?>

                    <span class="product-label">NEW</span>
                </div>

                <div class="product-info">

                    <h3>
                        <?= htmlspecialchars($product['name']) ?>
                    </h3>

                    <p class="product-description">
                        <?= htmlspecialchars($product['description']) ?>
                    </p>

                    <div class="product-bottom">
                        <strong>
                            Rp <?= number_format($product['price'], 0, ',', '.') ?>
                        </strong>

                        <span>
                            Stok: <?= (int) $product['stock'] ?>
                        </span>
                    </div>

                    <a href="#" class="btn-detail">
                        Lihat Detail
                    </a>

                </div>

            </article>

        <?php endforeach; ?>

    </div>

</section>

<!-- ABOUT -->
<section class="about-section" id="tentang">

    <span class="eyebrow">ABOUT FITTARA</span>

    <h2>Fashion yang Membuatmu<br>
        Lebih Percaya Diri.</h2>

    <p>
        FITTARA hadir untuk menemani setiap perempuan
        mengekspresikan gaya dan kepercayaan dirinya
        melalui pilihan fashion yang nyaman dan elegan.
    </p>

</section>

<!-- FOOTER -->
<footer class="footer">

    <a href="index.php" class="logo">FITTARA<span>.</span></a>

    <p>Fashion for Every Woman.</p>

    <p>© 2026 FITTARA. All Rights Reserved.</p>

</footer>

</body>
</html>
