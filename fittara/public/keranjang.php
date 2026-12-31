
<?php
require_once __DIR__ . '/../vendor/autoload.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';

$userId = new MongoDB\BSON\ObjectId($_SESSION['user_id']);

$cart = $carts->findOne(['user_id' => $userId]);

$cartItems = isset($cart['items'])
    ? array_values((array) $cart['items'])
    : [];

// PROSES UBAH JUMLAH DAN HAPUS PRODUK
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';
    $index = filter_var($_POST['index'] ?? '', FILTER_VALIDATE_INT);

    if ($index !== false && isset($cartItems[$index])) {

        if ($action === 'remove') {

            unset($cartItems[$index]);
            $cartItems = array_values($cartItems);

        } elseif ($action === 'update') {

            $quantity = filter_var(
                $_POST['quantity'] ?? '',
                FILTER_VALIDATE_INT
            );

            $item = $cartItems[$index];

            $product = $products->findOne([
                '_id' => $item['product_id'],
                'is_active' => true,
                'is_deleted' => false
            ]);

            if (
                $quantity !== false &&
                $quantity >= 1 &&
                $product &&
                $quantity <= (int) $product['stock']
            ) {
                $cartItems[$index]['quantity'] = $quantity;
            } else {
                $_SESSION['cart_error'] =
                    'Jumlah tidak valid atau melebihi stok tersedia.';
            }
        }

        $carts->updateOne(
            ['user_id' => $userId],
            [
                '$set' => [
                    'items' => $cartItems,
                    'updated_at' => new MongoDB\BSON\UTCDateTime()
                ]
            ]
        );
    }

    header('Location: keranjang.php');
    exit;
}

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
        <p>Periksa kembali koleksi fashion pilihanmu sebelum melanjutkan pembelian.</p>
    </div>
</section>

<section class="catalog-section">

    <div class="catalog-info">
        <div>
            <span class="eyebrow">FITTARA COLLECTION</span>
            <h2>Produk Pilihanmu</h2>
        </div>
    </div>

    <?php if (isset($_SESSION['cart_error'])): ?>
        <p class="cart-alert">
            <?= htmlspecialchars($_SESSION['cart_error']) ?>
        </p>
        <?php unset($_SESSION['cart_error']); ?>
    <?php endif; ?>

    <?php if (empty($cartItems)): ?>

        <div class="empty-products">
            <h3>Keranjang masih kosong</h3>
            <p>Yuk, temukan fashion favoritmu di FITTARA.</p>
            <a href="katalog.php">Mulai Belanja</a>
        </div>

    <?php else: ?>

        <?php foreach ($cartItems as $index => $item): ?>

            <?php
            $price = (float) $item['price'];
            $quantity = (int) $item['quantity'];
            $subtotal = $price * $quantity;
            $total += $subtotal;

            $imageName = basename($item['image'] ?? '');
            $imagePath = __DIR__ . '/images/' . $imageName;
            ?>

            <div class="cart-item">

                <div class="cart-product-image">

                    <?php if ($imageName !== '' && is_file($imagePath)): ?>
                        <img
                            src="images/<?= htmlspecialchars($imageName) ?>"
                            alt="<?= htmlspecialchars($item['name']) ?>"
                        >
                    <?php else: ?>
                        <div class="image-placeholder">FITTARA</div>
                    <?php endif; ?>

                </div>

                <label class="cart-select">
    <input
        type="checkbox"
        name="selected[]"
        value="<?= $index ?>"
        form="checkoutSelection"
        checked
    >
    Pilih untuk checkout
</label>

                <div class="cart-product-info">

                    <h3><?= htmlspecialchars($item['name']) ?></h3>

                    <p>
                        Ukuran: <?= htmlspecialchars($item['size']) ?>
                    </p>

                    <p>
                        Warna: <?= htmlspecialchars($item['color']) ?>
                    </p>

                    <strong>
                        Rp <?= number_format($price, 0, ',', '.') ?>
                    </strong>

                    <form method="POST" class="cart-quantity-form">

                        <input type="hidden" name="index" value="<?= $index ?>">
                        <input type="hidden" name="action" value="update">

                        <label>Jumlah:</label>

                        <button
                            type="button"
                            class="quantity-btn"
                            onclick="changeQuantity(this, -1)"
                        >−</button>

                        <input
                            type="number"
                            name="quantity"
                            value="<?= $quantity ?>"
                            min="1"
                            max="99"
                            class="quantity-input"
                        >

                        <button
                            type="button"
                            class="quantity-btn"
                            onclick="changeQuantity(this, 1)"
                        >+</button>

                        <button type="submit" class="update-cart-btn">
                            Perbarui
                        </button>

                    </form>

                </div>

                <div class="cart-product-actions">

                    <strong class="cart-product-subtotal">
                        Rp <?= number_format($subtotal, 0, ',', '.') ?>
                    </strong>

                    <form method="POST"
                          onsubmit="return confirm('Hapus produk ini dari keranjang?')">

                        <input type="hidden" name="index" value="<?= $index ?>">
                        <input type="hidden" name="action" value="remove">

                        <button type="submit" class="remove-cart-btn">
    <span class="remove-icon">×</span>
    Hapus Produk
</button>
                    </form>

                </div>

            </div>

        <?php endforeach; ?>


<form
    id="checkoutSelection"
    action="checkout.php"
    method="POST"
></form>

<div class="cart-selection-action">
    <p>Pilih produk yang ingin kamu checkout.</p>

    <button
        type="submit"
        form="checkoutSelection"
        class="checkout-btn"
    >
        Checkout Produk Dipilih →
    </button>
</div>


        <div class="cart-summary">

            <div class="cart-summary-total">
                <span>Total Belanja</span>

                <strong>
                    Rp <?= number_format($total, 0, ',', '.') ?>
                </strong>
            </div>

            <a href="katalog.php" class="continue-shopping">
                ← Lanjut Belanja
                    </a>

        </div>

    <?php endif; ?>

</section>

<script>

function changeQuantity(button, amount) {
    const form = button.closest('.cart-quantity-form');
    const input = form.querySelector('.quantity-input');

    const current = parseInt(input.value) || 1;
    const maximum = parseInt(input.max) || 99;

    const next = Math.max(1, Math.min(maximum, current + amount));

    if (next !== current) {
        input.value = next;
        form.requestSubmit();
    }
}

</script>

</body>
</html>
