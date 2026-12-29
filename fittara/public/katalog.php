<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';

$search = trim($_GET['search'] ?? '');
$categoryId = trim($_GET['category'] ?? '');

$filter = [
    'is_active' => true,
    'is_deleted' => false
];

if ($search !== '') {
    $filter['name'] = [
        '$regex' => preg_quote($search),
        '$options' => 'i'
    ];
}

if ($categoryId !== '' && preg_match('/^[a-f0-9]{24}$/i', $categoryId)) {
    $filter['category_id'] = new MongoDB\BSON\ObjectId($categoryId);
}

$productList = $products->find($filter);
$categoryList = $categories->find(['is_active' => true]);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Katalog Produk | FITTARA</title>

    <link rel="stylesheet" href="css/home.css">
    <link rel="stylesheet" href="css/products.css">
</head>
<body>

<header class="navbar">

    <a href="index.php" class="logo">FITTARA<span>.</span></a>

    <nav class="nav-menu">
        <a href="index.php">Beranda</a>
        <a href="katalog.php" class="active">Shop</a>
        <a href="#">Rekomendasi</a>
    </nav>

    <div class="nav-actions">
        <span>Halo, <?= htmlspecialchars($_SESSION['name'] ?? 'Pelanggan') ?></span>
        <a href="logout.php">Keluar</a>
    </div>

</header>

<section class="catalog-header">
    <div class="catalog-header-content">
        <span class="eyebrow">OUR COLLECTION</span>
        <h1>Temukan Fashion Favoritmu</h1>
        <p>
            Koleksi pilihan FITTARA untuk melengkapi gaya
            dan meningkatkan kepercayaan dirimu.
        </p>
    </div>
</section>

<section class="catalog-section">

<form method="GET" class="catalog-filter">

    <input
        type="text"
        name="search"
        placeholder="Cari produk..."
        value="<?= htmlspecialchars($search) ?>"
    >

    <select name="category">
        <option value="">Semua Kategori</option>

        <?php foreach ($categoryList as $category): ?>
            <option
                value="<?= $category['_id'] ?>"
                <?= $categoryId === (string) $category['_id'] ? 'selected' : '' ?>
            >
                <?= htmlspecialchars($category['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <button type="submit">Cari Produk</button>

    <a href="katalog.php">Reset</a>

</form>


    <div class="catalog-info">
    <div>
        <span class="eyebrow">PILIHAN TERBAIK</span>
        <h2>Koleksi FITTARA</h2>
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

                </div>

                <div class="product-info">

                    <h3><?= htmlspecialchars($product['name']) ?></h3>

                    <p class="product-description">
                        <?= htmlspecialchars($product['description']) ?>
                    </p>

                    <div class="product-bottom">
                        <strong>
                            Rp <?= number_format($product['price'], 0, ',', '.') ?>
                        </strong>

                        <span>Stok: <?= (int) $product['stock'] ?></span>
                    </div>

                    <a
    href="detail_produk.php?id=<?= urlencode((string) $product['_id']) ?>"
    class="btn-detail"
>
    Lihat Detail
</a>

                </div>

            </article>

        <?php endforeach; ?>

    </div>

</section>

</body>
</html>
