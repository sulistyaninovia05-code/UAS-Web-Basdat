
<?php
session_start();

// ==========================================
// 1. VALIDASI SESSION CUSTOMER
// ==========================================

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Role akun customer kamu adalah customer
if (($_SESSION['role'] ?? '') !== 'customer') {
    header('Location: index.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';

use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;

$error = '';
$success = '';

try {
    $userId = new ObjectId($_SESSION['user_id']);
} catch (Throwable $e) {
    session_destroy();
    header('Location: login.php');
    exit;
}


// ==========================================
// 2. AMBIL KERANJANG PELANGGAN
// ==========================================

$cart = $carts->findOne([
    'user_id' => $userId
]);

$cartItems = isset($cart['items'])
    ? array_values((array) $cart['items'])
    : [];


// ==========================================
// 3. AMBIL PRODUK YANG DIPILIH
// ==========================================

$selectedIndexes = $_POST['selected'] ?? [];

if (!is_array($selectedIndexes)) {
    $selectedIndexes = [];
}

$selectedIndexes = array_values(array_unique(
    array_filter(
        array_map('intval', $selectedIndexes),
        function ($index) use ($cartItems) {
            return $index >= 0 && isset($cartItems[$index]);
        }
    )
));

$checkoutItems = [];

foreach ($selectedIndexes as $index) {
    $checkoutItems[] = $cartItems[$index];
}


// ==========================================
// 4. FUNGSI FORMAT RUPIAH
// ==========================================

function rupiah($angka)
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}


// ==========================================
// 5. HITUNG TOTAL SEMENTARA
// ==========================================

$total = 0;

foreach ($checkoutItems as $item) {
    $total += (float) $item['price'] * (int) $item['quantity'];
}


// ==========================================
// 6. PROSES BUAT PESANAN
// ==========================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['buat_pesanan'])
) {

    $recipient = trim($_POST['recipient'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    $province = trim($_POST['province_name'] ?? '');
    $city = trim($_POST['city_name'] ?? '');
    $district = trim($_POST['district_name'] ?? '');
    $village = trim($_POST['village_name'] ?? '');

    $addressDetail = trim($_POST['address_detail'] ?? '');
    $paymentMethod = trim($_POST['payment_method'] ?? '');

    $allowedPayments = [
        'Transfer Bank',
        'COD'
    ];

    // VALIDASI ALAMAT

    if (
        $recipient === '' ||
        $phone === '' ||
        $province === '' ||
        $city === '' ||
        $district === '' ||
        $village === '' ||
        $addressDetail === ''
    ) {

        $error = 'Semua alamat pengiriman wajib diisi.';

    } elseif (
        !preg_match('/^[0-9+\-\s]{9,16}$/', $phone)
    ) {

        $error = 'Nomor telepon tidak valid.';

    } elseif (
        !in_array($paymentMethod, $allowedPayments, true)
    ) {

        $error = 'Metode pembayaran tidak valid.';

    } elseif (empty($checkoutItems)) {

        $error = 'Tidak ada produk yang dipilih untuk checkout.';

    } else {

        $stockChanges = [];
        $orderInserted = false;

        try {

            $orderItems = [];
            $total = 0;

            // ==================================
            // 7. VALIDASI PRODUK DAN STOK
            // ==================================

            foreach ($checkoutItems as $item) {

                $product = $products->findOne([
                    '_id' => $item['product_id'],
                    'is_active' => true,
                    'is_deleted' => false
                ]);

                $quantity = (int) ($item['quantity'] ?? 0);

                if (!$product || $quantity < 1) {
                    throw new Exception(
                        'Produk tidak tersedia atau jumlah tidak valid.'
                    );
                }

                if ((int) $product['stock'] < $quantity) {
                    throw new Exception(
                        'Stok produk ' . $product['name'] .
                        ' tidak mencukupi.'
                    );
                }

                $price = (float) $product['price'];

                $total += $price * $quantity;

                $orderItems[] = [
                    'product_id' => $item['product_id'],
                    'name' => $product['name'],
                    'price' => $price,
                    'quantity' => $quantity,
                    'size' => $item['size'] ?? '',
                    'color' => $item['color'] ?? '',
                    'image' => $product['image'] ?? ''
                ];
            }


            // ==================================
            // 8. KURANGI STOK PRODUK
            // ==================================

            foreach ($orderItems as $item) {

                $result = $products->updateOne(
                    [
                        '_id' => $item['product_id'],
                        'stock' => [
                            '$gte' => $item['quantity']
                        ],
                        'is_active' => true,
                        'is_deleted' => false
                    ],
                    [
                        '$inc' => [
                            'stock' => -$item['quantity']
                        ]
                    ]
                );

                if ($result->getModifiedCount() !== 1) {
                    throw new Exception(
                        'Stok produk berubah. Silakan ulangi checkout.'
                    );
                }

                $stockChanges[] = $item;
            }


            // ==================================
            // 9. TENTUKAN STATUS PESANAN
            // ==================================

            $initialStatus = ($paymentMethod === 'COD')
                ? 'Menunggu Konfirmasi'
                : 'Menunggu Pembayaran';


            // ==================================
            // 10. SIMPAN PESANAN KE MONGODB
            // ==================================

            $orderResult = $orders->insertOne([

                'user_id' => $userId,

                'items' => $orderItems,

                'total' => $total,

                'shipping_address' => [
                    'recipient' => $recipient,
                    'phone' => $phone,
                    'address' =>
                        $addressDetail . ', ' .
                        $village . ', ' .
                        $district . ', ' .
                        $city . ', ' .
                        $province
                ],

                'payment_method' => $paymentMethod,

                'payment_status' => 'Belum Dibayar',

                'status' => $initialStatus,

                'created_at' => new UTCDateTime(),

                'updated_at' => new UTCDateTime()

            ]);

            $orderInserted = true;


            // ==================================
            // 11. HAPUS PRODUK YANG SUDAH DIBELI
            // DARI KERANJANG
            // ==================================

            $remainingItems = [];

            foreach ($cartItems as $index => $item) {

                if (!in_array($index, $selectedIndexes, true)) {
                    $remainingItems[] = $item;
                }

            }

            $carts->updateOne(
                [
                    'user_id' => $userId
                ],
                [
                    '$set' => [
                        'items' => $remainingItems,
                        'updated_at' => new UTCDateTime()
                    ]
                ]
            );


            // ==================================
            // 12. REDIRECT SETELAH BERHASIL
            // ==================================

            $_SESSION['order_success'] =
                (string) $orderResult->getInsertedId();

            header('Location: checkout.php?success=1');
            exit;


        } catch (Throwable $ex) {

            // Kembalikan stok hanya jika pesanan
            // belum berhasil tersimpan.

            if (!$orderInserted) {

                foreach ($stockChanges as $item) {

                    $products->updateOne(
                        [
                            '_id' => $item['product_id']
                        ],
                        [
                            '$inc' => [
                                'stock' => $item['quantity']
                            ]
                        ]
                    );

                }

            }

            error_log(
                'Checkout FITTARA: ' . $ex->getMessage()
            );

            $error = $orderInserted
                ? 'Pesanan sudah tersimpan, tetapi keranjang gagal diperbarui. Hubungi admin sebelum mencoba checkout lagi.'
                : 'Checkout gagal: ' . $ex->getMessage();

        }

    }

}


// ==========================================
// 13. PESAN SETELAH BERHASIL
// ==========================================

if (isset($_GET['success'])) {

    $success =
        'Pesanan berhasil dibuat. Silakan menunggu konfirmasi admin.';

    $checkoutItems = [];
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Checkout | FITTARA</title>

    <link rel="stylesheet" href="css/home.css">

    <link rel="stylesheet" href="css/checkout.css">

    <style>

        .checkout-container {
            max-width: 1000px;
            margin: 40px auto;
            padding: 20px;
        }

        .checkout-grid {
            display: grid;
            grid-template-columns: 1.4fr 1fr;
            gap: 25px;
        }

        .checkout-card {
            background: #fff;
            padding: 25px;
            border: 1px solid #EDE5DB;
            border-radius: 12px;
            margin-bottom: 20px;
        }

        .checkout-card h2 {
            color: #4B2E24;
            margin-bottom: 20px;
        }

        .checkout-card label {
            display: block;
            margin: 13px 0 7px;
            color: #49362E;
        }

        .checkout-card input:not([type="radio"]),
        .checkout-card select,
        .checkout-card textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #EDE5DB;
            border-radius: 7px;
            box-sizing: border-box;
        }

        .checkout-card input[type="radio"] {
            width: auto;
            margin-right: 8px;
        }

        .checkout-card button {
            background: #795548;
            color: white;
            padding: 13px 20px;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            width: 100%;
            margin-top: 20px;
        }

        .checkout-card button:hover {
            background: #604237;
        }

        .checkout-alert {
            padding: 13px;
            margin-bottom: 18px;
            border-radius: 8px;
            background: #f5eee6;
            color: #4B2E24;
        }

        .checkout-success {
            background: #e9f5eb;
            color: #287A48;
        }

        .checkout-product {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            border-bottom: 1px solid #EDE5DB;
            padding: 12px 0;
        }

        .checkout-total {
            display: flex;
            justify-content: space-between;
            font-size: 19px;
            color: #4B2E24;
            margin-top: 20px;
        }

        @media(max-width: 750px) {
            .checkout-grid {
                grid-template-columns: 1fr;
            }
        }

    </style>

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


    <!-- KONTEN CHECKOUT -->

    <main class="checkout-container">

        <h1>Checkout Pesanan</h1>

        <p>Lengkapi alamat pengiriman dan metode pembayaran.</p>


        <!-- PESAN ERROR -->

        <?php if ($error !== ''): ?>

            <div class="checkout-alert">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>


        <!-- PESAN BERHASIL -->

        <?php if ($success !== ''): ?>

            <div class="checkout-alert checkout-success">

                <?= htmlspecialchars($success) ?>

                <p>
                    Nomor pesanan:
                    <?= htmlspecialchars($_SESSION['order_success'] ?? '-') ?>
                </p>

                <a href="katalog.php">Lanjut Belanja</a>

                |

                <a href="index.php">Kembali ke Beranda</a>

            </div>


        <?php elseif (empty($checkoutItems)): ?>

            <div class="checkout-card">

                <p>Tidak ada produk yang dipilih untuk checkout.</p>

                <a href="keranjang.php">
                    Kembali ke Keranjang
                </a>

            </div>


        <?php else: ?>


            <!-- FORM CHECKOUT -->

            <form method="POST" id="checkoutForm">

                <div class="checkout-grid">

                    <!-- ALAMAT PENGIRIMAN -->

                    <div>

                        <div class="checkout-card">

                            <h2>Alamat Pengiriman</h2>

                            <label>Nama Penerima</label>

                            <input
                                type="text"
                                name="recipient"
                                required
                                value="<?= htmlspecialchars($_SESSION['name'] ?? '') ?>"
                            >

                            <label>Nomor Telepon</label>

                            <input
                                type="tel"
                                name="phone"
                                required
                                pattern="[0-9+\-\s]{9,16}"
                                placeholder="08xxxxxxxxxx"
                            >

                            <label>Provinsi</label>

                            <select id="province" required>
                                <option value="">Memuat provinsi...</option>
                            </select>

                            <label>Kabupaten/Kota</label>

                            <select id="city" required disabled>
                                <option value="">Pilih provinsi dahulu</option>
                            </select>

                            <label>Kecamatan</label>

                            <select id="district" required disabled>
                                <option value="">Pilih kabupaten/kota dahulu</option>
                            </select>

                            <label>Desa/Kelurahan</label>

                            <select id="village" required disabled>
                                <option value="">Pilih kecamatan dahulu</option>
                            </select>

                            <!-- NAMA WILAYAH UNTUK PHP -->

                            <input
                                type="hidden"
                                name="province_name"
                                id="province_name"
                            >

                            <input
                                type="hidden"
                                name="city_name"
                                id="city_name"
                            >

                            <input
                                type="hidden"
                                name="district_name"
                                id="district_name"
                            >

                            <input
                                type="hidden"
                                name="village_name"
                                id="village_name"
                            >

                            <label>Alamat Lengkap</label>

                            <textarea
                                name="address_detail"
                                rows="3"
                                required
                                placeholder="Nama jalan, nomor rumah, RT/RW, patokan..."
                            ></textarea>

                        </div>


                        <!-- METODE PEMBAYARAN -->

                        <div class="checkout-card">

                            <h2>Metode Pembayaran</h2>

                            <label>
                                <input
                                    type="radio"
                                    name="payment_method"
                                    value="Transfer Bank"
                                    required
                                >
                                Transfer Bank
                            </label>

                            <label>
                                <input
                                    type="radio"
                                    name="payment_method"
                                    value="COD"
                                    required
                                >
                                Cash on Delivery (COD)
                            </label>

                        </div>

                    </div>


                    <!-- RINGKASAN BELANJA -->

                    <div>

                        <div class="checkout-card">

                            <h2>Ringkasan Belanja</h2>

                            <?php foreach ($checkoutItems as $item): ?>

                                <div class="checkout-product">

                                    <div>

                                        <strong>
                                            <?= htmlspecialchars($item['name'] ?? '-') ?>
                                        </strong>

                                        <p>
                                            <?= (int) $item['quantity'] ?> pcs
                                            |
                                            <?= htmlspecialchars($item['size'] ?? '-') ?>
                                            |
                                            <?= htmlspecialchars($item['color'] ?? '-') ?>
                                        </p>

                                    </div>

                                    <strong>
                                        <?= rupiah(
                                            (float) $item['price'] *
                                            (int) $item['quantity']
                                        ) ?>
                                    </strong>

                                </div>

                            <?php endforeach; ?>


                            <div class="checkout-total">

                                <strong>Total</strong>

                                <strong>
                                    <?= rupiah($total) ?>
                                </strong>

                            </div>


                            <button
                                type="submit"
                                name="buat_pesanan"
                                value="1"
                            >
                                Buat Pesanan
                            </button>

                        </div>

                    </div>

                </div>


                <!-- PERTAHANKAN PRODUK TERPILIH -->

                <?php foreach ($selectedIndexes as $index): ?>

                    <input
                        type="hidden"
                        name="selected[]"
                        value="<?= (int) $index ?>"
                    >

                <?php endforeach; ?>

            </form>

        <?php endif; ?>

    </main>


    <!-- JAVASCRIPT API WILAYAH INDONESIA -->

    <script>

    document.addEventListener('DOMContentLoaded', function () {

        const API =
            'https://www.emsifa.com/api-wilayah-indonesia/api';

        const province = document.getElementById('province');
        const city = document.getElementById('city');
        const district = document.getElementById('district');
        const village = document.getElementById('village');

        const checkoutForm =
            document.getElementById('checkoutForm');

        // Tidak menjalankan API pada halaman sukses
        if (
            !province ||
            !city ||
            !district ||
            !village ||
            !checkoutForm
        ) {
            return;
        }


        // ==================================
        // MEMUAT DATA WILAYAH
        // ==================================

        async function loadRegion(url, select, placeholder) {

            select.innerHTML =
                '<option value="">Memuat data...</option>';

            select.disabled = true;

            try {

                const response = await fetch(url);

                if (!response.ok) {
                    throw new Error(
                        'HTTP Error: ' + response.status
                    );
                }

                const data = await response.json();

                select.innerHTML =
                    `<option value="">${placeholder}</option>`;

                data.forEach(item => {

                    const option =
                        document.createElement('option');

                    // ID untuk mengambil data wilayah berikutnya
                    option.value = item.id;

                    // Nama untuk ditampilkan
                    option.textContent = item.name;

                    // Nama untuk dikirim ke PHP
                    option.dataset.name = item.name;

                    select.appendChild(option);

                });

                select.disabled = false;

            } catch (error) {

                select.innerHTML =
                    '<option value="">Gagal memuat data</option>';

                select.disabled = true;

                console.error(
                    'API wilayah gagal:',
                    error
                );

            }

        }


        // ==================================
        // MEMUAT PROVINSI
        // ==================================

        loadRegion(
            `${API}/provinces.json`,
            province,
            'Pilih Provinsi'
        );


        // ==================================
        // PILIH PROVINSI
        // ==================================

        province.addEventListener('change', function () {

            city.innerHTML =
                '<option value="">Pilih kabupaten/kota dahulu</option>';

            district.innerHTML =
                '<option value="">Pilih kecamatan dahulu</option>';

            village.innerHTML =
                '<option value="">Pilih desa/kelurahan dahulu</option>';

            city.disabled = true;
            district.disabled = true;
            village.disabled = true;

            if (province.value) {

                loadRegion(
                    `${API}/regencies/${province.value}.json`,
                    city,
                    'Pilih Kabupaten/Kota'
                );

            }

        });


        // ==================================
        // PILIH KABUPATEN/KOTA
        // ==================================

        city.addEventListener('change', function () {

            district.innerHTML =
                '<option value="">Pilih kecamatan dahulu</option>';

            village.innerHTML =
                '<option value="">Pilih desa/kelurahan dahulu</option>';

            district.disabled = true;
            village.disabled = true;

            if (city.value) {

                loadRegion(
                    `${API}/districts/${city.value}.json`,
                    district,
                    'Pilih Kecamatan'
                );

            }

        });


        // ==================================
        // PILIH KECAMATAN
        // ==================================

        district.addEventListener('change', function () {

            village.innerHTML =
                '<option value="">Pilih desa/kelurahan dahulu</option>';

            village.disabled = true;

            if (district.value) {

                loadRegion(
                    `${API}/villages/${district.value}.json`,
                    village,
                    'Pilih Desa/Kelurahan'
                );

            }

        });


        // ==================================
        // KIRIM NAMA WILAYAH KE PHP
        // ==================================

        checkoutForm.addEventListener('submit', function (event) {

            if (
                !province.value ||
                !city.value ||
                !district.value ||
                !village.value
            ) {

                event.preventDefault();

                alert('Silakan lengkapi alamat pengiriman.');

                return;

            }

            document.getElementById('province_name').value =
                province.options[province.selectedIndex].dataset.name;

            document.getElementById('city_name').value =
                city.options[city.selectedIndex].dataset.name;

            document.getElementById('district_name').value =
                district.options[district.selectedIndex].dataset.name;

            document.getElementById('village_name').value =
                village.options[village.selectedIndex].dataset.name;

        });

    });

    </script>

</body>

</html>
