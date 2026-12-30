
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

$productId = new MongoDB\BSON\ObjectId($id);

$product = $products->findOne([
    '_id' => $productId,
    'is_active' => true,
    'is_deleted' => false
]);

if (!$product) {
    die('Produk tidak ditemukan.');
}

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $size = trim($_POST['size'] ?? '');
    $color = trim($_POST['color'] ?? '');
    $quantity = filter_var(
        $_POST['quantity'] ?? 1,
        FILTER_VALIDATE_INT
    );

   $sizes = isset($product['sizes'])
    ? (array) $product['sizes']
    : [];

$colors = isset($product['colors'])
    ? (array) $product['colors']
    : [];

$stock = (int) $product['stock'];

    if (
        !in_array($size, $sizes, true) ||
        !in_array($color, $colors, true)
    ) {
        $message = 'Silakan pilih ukuran dan warna yang tersedia.';
        $messageType = 'error';

    } elseif ($quantity === false || $quantity < 1) {
        $message = 'Jumlah produk tidak valid.';
        $messageType = 'error';

    } elseif ($quantity > $stock) {
        $message = 'Jumlah melebihi stok yang tersedia.';
        $messageType = 'error';

    } else {

        $userId = new MongoDB\BSON\ObjectId($_SESSION['user_id']);

        $cart = $carts->findOne([
            'user_id' => $userId
        ]);

        $items = $cart ? ($cart['items'] ?? []) : [];

        // Ubah daftar item menjadi array PHP
        $items = is_array($items)
            ? $items
            : iterator_to_array($items);

        $found = false;

        foreach ($items as &$item) {

            if (
                (string) $item['product_id'] === (string) $productId &&
                $item['size'] === $size &&
                $item['color'] === $color
            ) {

                $newQuantity = (int) $item['quantity'] + $quantity;

                if ($newQuantity > $stock) {
                    $message = 'Jumlah produk di keranjang melebihi stok.';
                    $messageType = 'error';
                } else {
                    $item['quantity'] = $newQuantity;
                    $found = true;
                }

                break;
            }
        }

        unset($item);

        if ($messageType !== 'error') {

            if (!$found) {
                $items[] = [
                    'product_id' => $productId,
                    'name' => $product['name'],
                    'price' => (float) $product['price'],
                    'image' => $product['image'],
                    'size' => $size,
                    'color' => $color,
                    'quantity' => $quantity
                ];
            }

            $carts->updateOne(
                ['user_id' => $userId],
                [
                    '$set' => [
                        'items' => $items,
                        'updated_at' => new MongoDB\BSON\UTCDateTime()
                    ],
                    '$setOnInsert' => [
                        'created_at' => new MongoDB\BSON\UTCDateTime()
                    ]
                ],
                ['upsert' => true]
            );

            header('Location: keranjang.php?added=1');
            exit;
        }
    }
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
        <a href="keranjang.php">Keranjang</a>
    </nav>

    <div class="nav-actions">
        <span>
            Halo, <?= htmlspecialchars($_SESSION['name'] ?? 'Pelanggan') ?>
        </span>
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

        <?php if ($message !== ''): ?>
            <div class="cart-message <?= $messageType ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="detail-options">

                <h3>Pilih Ukuran</h3>

                <select name="size" required>
                    <option value="">Pilih ukuran</option>

                    <?php foreach ($product['sizes'] ?? [] as $size): ?>
                        <option value="<?= htmlspecialchars($size) ?>">
                            <?= htmlspecialchars($size) ?>
                        </option>
                    <?php endforeach; ?>

                </select>

            </div>

            <div class="detail-options">

                <h3>Pilih Warna</h3>

                <select name="color" required>
                    <option value="">Pilih warna</option>

                    <?php foreach ($product['colors'] ?? [] as $color): ?>
                        <option value="<?= htmlspecialchars($color) ?>">
                            <?= htmlspecialchars($color) ?>
                        </option>
                    <?php endforeach; ?>

                </select>

            </div>

            <div class="detail-options">

                <h3>Jumlah</h3>

                <input
                    type="number"
                    name="quantity"
                    value="1"
                    min="1"
                    max="<?= (int) $product['stock'] ?>"
                    required
                >

            </div>

            <button
                class="btn-detail"
                type="submit"
                <?= (int) $product['stock'] < 1 ? 'disabled' : '' ?>
            >
                Tambahkan ke Keranjang
            </button>

        </form>

        <a href="katalog.php" class="back-link">
            ← Kembali ke Katalog
        </a>

    </div>

</section>

</body>
</html>
