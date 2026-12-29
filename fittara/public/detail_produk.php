
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';

$id = $_GET['id'] ?? '';

if (!preg_match('/^[a-f0-9]{24}$/i', $id)) {
    die('ID produk tidak valid.');
}

$product = $products->findOne([
    '_id' => new MongoDB\BSON\ObjectId($id),
    'is_active' => true,
    'is_deleted' => false
]);

if (!$product) {
    die('Produk tidak ditemukan.');
}

$imageName = basename($product['image'] ?? '');
$imagePath = __DIR__ . '/images/' . $imageName;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($product['name']) ?> | FITTARA</title>

    <link rel="stylesheet" href="css/home.css">
    <link rel="stylesheet" href="css/products.css">
</head>
<body>

<header class="navbar">
    <a href="index.php" class="logo">FITTARA<span>.</span></a>

    <nav class="nav-menu">
        <a href="index.php">Beranda</a>
        <a href="katalog.php">Shop</a>
        <a href="#">Rekomendasi</a>
    </nav>

    <div class="nav-actions">
        <span>Halo, <?= htmlspecialchars($_SESSION['name']) ?></span>
        <a href="logout.php">Keluar</a>
    </div>
</header>

<section class="detail-container">

    <div class="detail-image">
        <?php if ($imageName !== '' && is_file($imagePath)): ?>
            <img
                src="images/<?= htmlspecialchars($imageName) ?>"
                alt="<?= htmlspecialchars($product['name']) ?>"
            >
        <?php else: ?>
            <div class="image-placeholder">FITTARA</div>
        <?php endif; ?>
    </div>

    <div class="detail-info">

        <span class="eyebrow">FITTARA COLLECTION</span>

        <h1><?= htmlspecialchars($product['name']) ?></h1>

        <p class="detail-price">
            Rp <?= number_format($product['price'], 0, ',', '.') ?>
        </p>

        <p class="detail-description">
            <?= htmlspecialchars($product['description']) ?>
        </p>

        <p class="detail-stock">
            Stok tersedia: <?= (int) $product['stock'] ?>
        </p>

        <div class="detail-options">
            <h3>Pilih Ukuran</h3>

            <div class="option-list">
                <?php foreach ($product['sizes'] ?? [] as $size): ?>
                    <span><?= htmlspecialchars($size) ?></span>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="detail-options">
            <h3>Pilihan Warna</h3>

            <div class="option-list">
                <?php foreach ($product['colors'] ?? [] as $color): ?>
                    <span><?= htmlspecialchars($color) ?></span>
                <?php endforeach; ?>
            </div>
        </div>

        <button class="btn-detail" type="button">
            Tambahkan ke Keranjang
        </button>

        <a href="katalog.php" class="back-link">
            ← Kembali ke Katalog
        </a>

    </div>

</section>

</body>
</html>
