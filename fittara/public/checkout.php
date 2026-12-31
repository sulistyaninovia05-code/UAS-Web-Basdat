
<?php

// LOAD COMPOSER SEBELUM SESSION
require_once __DIR__ . '/../vendor/autoload.php';

session_start();

// CEK LOGIN
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// KONEKSI DATABASE
require_once __DIR__ . '/../config/database.php';

$userId = new MongoDB\BSON\ObjectId($_SESSION['user_id']);

$error = '';
$total = 0;

// ==================================================
// CEK STATUS PESANAN BERHASIL
// ==================================================

$success = isset($_GET['success'])
    && $_GET['success'] == '1'
    && isset($_SESSION['checkout_order_id']);

// ==================================================
// AMBIL DATA KERANJANG
// ==================================================

$cart = $carts->findOne([
    'user_id' => $userId
]);

$cartItems = isset($cart['items'])
    ? array_values((array) $cart['items'])
    : [];

// ==================================================
// LANGKAH A: MENERIMA PRODUK YANG DIPILIH
// ==================================================

if (
    !$success &&
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['selected'])
) {

    $selectedIndexes = array_unique(
        array_map('intval', (array) $_POST['selected'])
    );

    $selectedItems = [];
    $remainingItems = [];

    foreach ($cartItems as $index => $item) {

        if (in_array($index, $selectedIndexes, true)) {
            $selectedItems[] = $item;
        } else {
            $remainingItems[] = $item;
        }
    }

    if (empty($selectedItems)) {
        $_SESSION['cart_error'] = 'Pilih minimal satu produk untuk checkout.';
        header('Location: keranjang.php');
        exit;
    }

    $_SESSION['checkout_items'] = $selectedItems;
    $_SESSION['checkout_remaining'] = $remainingItems;

    header('Location: checkout.php');
    exit;
}

// ==================================================
// AMBIL PRODUK CHECKOUT DARI SESSION
// ==================================================

$checkoutItems = $_SESSION['checkout_items'] ?? [];
$remainingItems = $_SESSION['checkout_remaining'] ?? [];

if (!$success && empty($checkoutItems)) {
    header('Location: keranjang.php');
    exit;
}

// HITUNG TOTAL PEMBAYARAN
if (!$success) {

    foreach ($checkoutItems as $item) {

        $total +=
            (float) $item['price'] *
            (int) $item['quantity'];
    }
}

// ==================================================
// LANGKAH B: PROSES PEMBUATAN PESANAN
// ==================================================

if (
    !$success &&
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['recipient'])
) {

    $recipient = trim($_POST['recipient'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $paymentMethod = $_POST['payment_method'] ?? '';

    $validPayments = ['Transfer Bank', 'COD'];

    $phoneDigits = preg_replace('/\D/', '', $phone);

    // VALIDASI DATA
    if (
        $recipient === '' ||
        $phone === '' ||
        $address === ''
    ) {

        $error = 'Semua informasi pengiriman wajib diisi.';

    } elseif (
        strlen($phoneDigits) < 9 ||
        strlen($phoneDigits) > 15
    ) {

        $error = 'Nomor telepon tidak valid.';

    } elseif (
        !in_array($paymentMethod, $validPayments, true)
    ) {

        $error = 'Silakan pilih metode pembayaran.';

    } else {

        $decrementedProducts = [];

        try {

            // CEK DAN KURANGI STOK PRODUK
            foreach ($checkoutItems as $item) {

                $quantity = (int) $item['quantity'];

                if ($quantity < 1) {
                    throw new Exception(
                        'Jumlah produk tidak valid.'
                    );
                }

                $resultStock = $products->updateOne(
                    [
                        '_id' => $item['product_id'],
                        'is_active' => true,
                        'is_deleted' => false,
                        'stock' => [
                            '$gte' => $quantity
                        ]
                    ],
                    [
                        '$inc' => [
                            'stock' => -$quantity
                        ],
                        '$set' => [
                            'updated_at' =>
                                new MongoDB\BSON\UTCDateTime()
                        ]
                    ]
                );

                if ($resultStock->getModifiedCount() !== 1) {

                    throw new Exception(
                        'Stok produk ' .
                        $item['name'] .
                        ' tidak mencukupi. Silakan periksa kembali.'
                    );
                }

                // CATAT STOK YANG SUDAH DIKURANGI
                $decrementedProducts[] = [
                    'product_id' => $item['product_id'],
                    'quantity' => $quantity
                ];
            }

            // SIAPKAN DETAIL PESANAN
            $orderItems = [];

            foreach ($checkoutItems as $item) {

                $orderItems[] = [
                    'product_id' => $item['product_id'],
                    'name' => $item['name'],
                    'price' => (float) $item['price'],
                    'quantity' => (int) $item['quantity'],
                    'size' => $item['size'],
                    'color' => $item['color'],
                    'image' => $item['image']
                ];
            }

            // STATUS PESANAN
            
           if ($paymentMethod === 'Transfer Bank') {

    $status = 'Menunggu Pembayaran';
    $paymentStatus = 'Belum Dibayar';

} else {

    $status = 'Menunggu Konfirmasi';
    $paymentStatus = 'Belum Dibayar';

}

            // SIMPAN PESANAN KE MONGODB
            $resultOrder = $orders->insertOne([
                'user_id' => $userId,

                'items' => $orderItems,

                'total' => $total,

                'shipping_address' => [
                    'recipient' => $recipient,
                    'phone' => $phone,
                    'address' => $address
                ],
'payment_method' => $paymentMethod,

'payment_status' => $paymentStatus,

'status' => $status,

'created_at' => new MongoDB\BSON\UTCDateTime(),

                'updated_at' =>
                    new MongoDB\BSON\UTCDateTime()
            ]);

            // HANYA HAPUS PRODUK YANG DIPESAN
            $carts->updateOne(
                [
                    'user_id' => $userId
                ],
                [
                    '$set' => [
                        'items' => $remainingItems,
                        'updated_at' =>
                            new MongoDB\BSON\UTCDateTime()
                    ]
                ]
            );

            // SIMPAN NOMOR PESANAN
            $_SESSION['checkout_order_id'] =
                (string) $resultOrder->getInsertedId();

            // HAPUS SESSION CHECKOUT SEMENTARA
            unset(
                $_SESSION['checkout_items'],
                $_SESSION['checkout_remaining']
            );

            // ARAHKAN KE HALAMAN SUKSES
            header('Location: checkout.php?success=1');
            exit;

        } catch (Throwable $e) {

            // KEMBALIKAN STOK JIKA PROSES GAGAL
            foreach ($decrementedProducts as $decremented) {

                $products->updateOne(
                    [
                        '_id' => $decremented['product_id']
                    ],
                    [
                        '$inc' => [
                            'stock' => $decremented['quantity']
                        ]
                    ]
                );
            }

            $error = $e->getMessage();
        }
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Checkout | FITTARA</title>

    <link rel="stylesheet" href="css/home.css">
    <link rel="stylesheet" href="css/checkout.css">

</head>

<body>

<!-- NAVBAR -->

<header class="navbar">

    <a href="index.php" class="logo">
        FITTARA<span>.</span>
    </a>

    <nav class="nav-menu">

        <a href="index.php">Beranda</a>

        <a href="katalog.php">Shop</a>

        <a href="keranjang.php">Keranjang</a>

    </nav>

    <div class="nav-actions">

        <span>
            Halo,
            <?= htmlspecialchars($_SESSION['name'] ?? 'Pelanggan') ?>
        </span>

        <a href="logout.php">Keluar</a>

    </div>

</header>


<main class="checkout-container">

<?php if ($success): ?>

    <!-- HALAMAN PESANAN BERHASIL -->

    <div class="checkout-success">

        <div class="success-icon">✓</div>

        <span class="eyebrow">
            FITTARA ORDER
        </span>

        <h1>Pesanan Berhasil!</h1>

        <p>
            Terima kasih telah berbelanja di FITTARA.
            Pesananmu berhasil dibuat dan sedang diproses.
        </p>

        <p>
            Harap tunggu, pesananmu akan segera dipersiapkan
            dan dikirim ke alamat tujuan.
        </p>

        <p class="order-number">

            Nomor Pesanan:

            <?= htmlspecialchars(
                $_SESSION['checkout_order_id']
            ) ?>

        </p>

        <a href="katalog.php" class="checkout-submit">
            Kembali Belanja
        </a>

    </div>

<?php else: ?>

    <!-- JUDUL CHECKOUT -->

    <div class="checkout-heading">

        <span class="eyebrow">
            COMPLETE YOUR ORDER
        </span>

        <h1>Checkout</h1>

        <p>
            Lengkapi informasi pengiriman dan pembayaranmu.
        </p>

    </div>


    <!-- PESAN ERROR -->

    <?php if ($error !== ''): ?>

        <div class="checkout-error">

            <?= htmlspecialchars($error) ?>

        </div>

    <?php endif; ?>


    <form method="POST" class="checkout-layout">

        <div class="checkout-form">

            <!-- INFORMASI PENGIRIMAN -->

            <section class="checkout-card">

                <h2>Informasi Pengiriman</h2>

                <label for="recipient">
                    Nama Penerima
                </label>

                <input
                    type="text"
                    id="recipient"
                    name="recipient"
                    value="<?= htmlspecialchars(
                        $_POST['recipient'] ??
                        $_SESSION['name'] ??
                        ''
                    ) ?>"
                    required
                >

                <label for="phone">
                    Nomor Telepon
                </label>

                <input
                    type="tel"
                    id="phone"
                    name="phone"
                    placeholder="Contoh: 081234567890"
                    value="<?= htmlspecialchars(
                        $_POST['phone'] ?? ''
                    ) ?>"
                    required
                >

                <label for="address">
                    Alamat Lengkap
                </label>

                <textarea
                    id="address"
                    name="address"
                    rows="4"
                    placeholder="Nama jalan, nomor rumah, kelurahan, kecamatan, kota..."
                    required
                ><?= htmlspecialchars(
                    $_POST['address'] ?? ''
                ) ?></textarea>

            </section>


            <!-- METODE PEMBAYARAN -->

            <section class="checkout-card">

                <h2>Metode Pembayaran</h2>

                <label class="payment-option">

                    <input
                        type="radio"
                        name="payment_method"
                        value="Transfer Bank"
                        <?= (
                            $_POST['payment_method'] ?? ''
                        ) === 'Transfer Bank' ? 'checked' : '' ?>
                        required
                    >

                    <span>

                        <strong>Transfer Bank</strong>

                        <small>
                            Transfer melalui rekening bank.
                        </small>

                    </span>

                </label>


                <label class="payment-option">

                    <input
                        type="radio"
                        name="payment_method"
                        value="COD"
                        <?= (
                            $_POST['payment_method'] ?? ''
                        ) === 'COD' ? 'checked' : '' ?>
                    >

                    <span>

                        <strong>
                            Cash on Delivery (COD)
                        </strong>

                        <small>
                            Bayar ketika pesanan diterima.
                        </small>

                    </span>

                </label>

            </section>

        </div>


        <!-- RINGKASAN PESANAN -->

        <aside class="checkout-summary">

            <h2>Ringkasan Pesanan</h2>

            <?php foreach ($checkoutItems as $item): ?>

                <?php

                $imageName = basename(
                    $item['image'] ?? ''
                );

                $imagePath = __DIR__ .
                    '/images/' .
                    $imageName;

                $itemPrice = (float) $item['price'];

                $itemQuantity = (int) $item['quantity'];

                $subtotal = $itemPrice * $itemQuantity;

                ?>

                <div class="checkout-product">

                    <div class="checkout-product-image">

                        <?php if (
                            $imageName !== '' &&
                            is_file($imagePath)
                        ): ?>

                            <img
                                src="images/<?= htmlspecialchars(
                                    $imageName
                                ) ?>"
                                alt="<?= htmlspecialchars(
                                    $item['name']
                                ) ?>"
                            >

                        <?php else: ?>

                            <div class="image-placeholder">
                                FITTARA
                            </div>

                        <?php endif; ?>

                    </div>


                    <div class="checkout-product-info">

                        <strong>
                            <?= htmlspecialchars($item['name']) ?>
                        </strong>

                        <small>
                            Ukuran:
                            <?= htmlspecialchars($item['size']) ?>
                        </small>

                        <small>
                            Warna:
                            <?= htmlspecialchars($item['color']) ?>
                        </small>

                        <small>
                            Jumlah: <?= $itemQuantity ?>
                        </small>

                    </div>


                    <span>
                        Rp <?= number_format(
                            $subtotal,
                            0,
                            ',',
                            '.'
                        ) ?>
                    </span>

                </div>

            <?php endforeach; ?>


            <!-- TOTAL PEMBAYARAN -->

            <div class="checkout-total">

                <span>Total Pembayaran</span>

                <strong>
                    Rp <?= number_format(
                        $total,
                        0,
                        ',',
                        '.'
                    ) ?>
                </strong>

            </div>


            <button
                type="submit"
                class="checkout-submit"
            >
                Buat Pesanan
            </button>


            <a
                href="keranjang.php"
                class="checkout-back"
            >
                ← Kembali ke Keranjang
            </a>

        </aside>

    </form>

<?php endif; ?>

</main>

</body>

</html>
