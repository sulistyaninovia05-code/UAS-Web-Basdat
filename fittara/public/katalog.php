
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
} else {
    $categoryId = '';
}

// Ambil kategori aktif
$categoryList = $categories->find(
    ['is_active' => true],
    ['sort' => ['name' => 1]]
)->toArray();

// Ambil produk berdasarkan kategori
$groupedProducts = [];
$totalProducts = 0;

foreach ($categoryList as $category) {

    // Jika pengguna memilih kategori tertentu
    if (
        $categoryId !== '' &&
        (string) $category['_id'] !== $categoryId
    ) {
        continue;
    }

    $categoryFilter = $filter;
    $categoryFilter['category_id'] = $category['_id'];

    $categoryProducts = $products->find(
        $categoryFilter,
        ['sort' => ['name' => 1]]
    )->toArray();

    if (count($categoryProducts) > 0) {
        $groupedProducts[] = [
            'category' => $category,
            'products' => $categoryProducts
        ];

        $totalProducts += count($categoryProducts);
    }
}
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
        <span>
            Halo, <?= htmlspecialchars($_SESSION['name'] ?? 'Pelanggan') ?>
        </span>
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

        <button type="submit">Cari Produk</button>

        <a href="katalog.php">Reset</a>

    </form>


<div class="category-navigation">

    <span>Jelajahi Kategori</span>

    <div class="category-menu">

        <a href="katalog.php"
           class="<?= $categoryId === '' ? 'active' : '' ?>">
            Semua
        </a>

        <?php foreach ($categoryList as $category): ?>

            <a
                href="katalog.php?category=<?= urlencode((string) $category['_id']) ?>"
                class="<?= $categoryId === (string) $category['_id'] ? 'active' : '' ?>"
            >
                <?= htmlspecialchars($category['name']) ?>
            </a>

        <?php endforeach; ?>

    </div>

</div>


    <div class="catalog-info">
        <div>
            <span class="eyebrow">PILIHAN TERBAIK</span>
            <h2>Koleksi FITTARA</h2>
        </div>

        <span class="product-count">
            <?= $totalProducts ?> Produk
        </span>
    </div>

    <?php if ($totalProducts > 0): ?>

        <?php foreach ($groupedProducts as $group): ?>

            <section class="category-product-section">

                <div class="category-product-heading">

                    <div>
                        <span class="eyebrow">FITTARA COLLECTION</span>
                        <h2>
                            <?= htmlspecialchars($group['category']['name']) ?>
                        </h2>
                    </div>

                    <span class="category-total">
                        <?= count($group['products']) ?> Produk
                    </span>

                </div>

                <div class="product-grid">

                    <?php foreach ($group['products'] as $product): ?>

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

                                <h3>
                                    <?= htmlspecialchars($product['name']) ?>
                                </h3>

                                <p class="product-description">
                                    <?= htmlspecialchars($product['description'] ?? '') ?>
                                </p>

                                <div class="product-bottom">

                                    <strong>
                                        Rp <?= number_format($product['price'], 0, ',', '.') ?>
                                    </strong>

                                    <span>
                                        Stok: <?= (int) $product['stock'] ?>
                                    </span>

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

        <?php endforeach; ?>

    <?php else: ?>

        <div class="empty-products">
            <h3>Produk tidak ditemukan</h3>
            <p>Coba gunakan kata kunci atau kategori lainnya.</p>
            <a href="katalog.php">Lihat Semua Produk</a>
        </div>

    <?php endif; ?>

</section>

</body>
</html>
