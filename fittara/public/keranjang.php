
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';

$userId = new MongoDB\BSON\ObjectId($_SESSION['user_id']);

$cart = $carts->findOne([
    'user_id' => $userId
]);

$cartItems = $cart['items'] ?? [];

$total = 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Keranjang Belanja | FITTARA</title>

<link rel="stylesheet" href="css/home.css">
<link rel="stylesheet" href="css/products.css">
<link rel="stylesheet" href="css/cart.css">
</head>
<body>

<header class="navbar">

    <a href="index.php" class="logo">FITTARA<span>.</span></a>

    <nav class="nav-menu">
        <a href="index.php">Beranda</a>
        <a href="katalog.php">Shop</a>
        <a href="keranjang.php" class="active">Keranjang</a>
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
        <span class="eyebrow">YOUR SHOPPING CART</span>
        <h1>Keranjang Belanja</h1>
        <p>
            Periksa kembali koleksi fashion pilihanmu
            sebelum melanjutkan pembelian.
        </p>
    </div>
</section>

<section class="catalog-section">

    <div class="catalog-info">
        <div>
            <span class="eyebrow">FITTARA COLLECTION</span>
            <h2>Produk Pilihanmu</h2>
        </div>
    </div>

    <?php if (empty($cartItems)): ?>

        <div class="empty-products">
            <h3>Keranjang masih kosong</h3>
            <p>Yuk, temukan fashion favoritmu di FITTARA.</p>
            <a href="katalog.php">Mulai Belanja</a>
        </div>

    <?php else: ?>

        <?php foreach ($cartItems as $item): ?>

            <?php
            $subtotal = (float) $item['price'] * (int) $item['quantity'];
            $total += $subtotal;
            ?>

           
<div class="cart-item">

    <div class="cart-product-image">
        <?php
        $cartImage = basename($item['image'] ?? '');
        $cartImagePath = __DIR__ . '/images/' . $cartImage;
        ?>

        <?php if ($cartImage !== '' && is_file($cartImagePath)): ?>
            <img
                src="images/<?= htmlspecialchars($cartImage) ?>"
                alt="<?= htmlspecialchars($item['name']) ?>"
            >
        <?php else: ?>
            <div class="image-placeholder">FITTARA</div>
        <?php endif; ?>
    </div>

    <div class="cart-product-info">

        <h3><?= htmlspecialchars($item['name']) ?></h3>

        <p>
            Ukuran: <?= htmlspecialchars($item['size']) ?>
        </p>

        <p>
            Warna: <?= htmlspecialchars($item['color']) ?>
        </p>

        <span class="cart-quantity">
            Jumlah: <?= (int) $item['quantity'] ?>
        </span>

        <strong>
            Rp <?= number_format($item['price'], 0, ',', '.') ?>
        </strong>

    </div>

    <div class="cart-product-subtotal">
        Rp <?= number_format($subtotal, 0, ',', '.') ?>
    </div>

</div>


        <?php endforeach; ?>

        <div class="cart-total">
            <h3>
                Total: Rp <?= number_format($total, 0, ',', '.') ?>
            </h3>
        </div>

    <?php endif; ?>

</section>

</body>
</html>
