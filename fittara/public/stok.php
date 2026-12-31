
<?php
session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';

$halaman = 'stok';
$error = '';

// ==============================
// PROSES TAMBAH STOK
// ==============================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id = $_POST['id'] ?? '';
    $jumlah = filter_var($_POST['jumlah'] ?? null, FILTER_VALIDATE_INT);

    if (!preg_match('/^[a-f0-9]{24}$/i', $id)) {
        $error = 'ID produk tidak valid.';
    } elseif ($jumlah === false || $jumlah === null || $jumlah <= 0) {
        $error = 'Jumlah stok masuk harus berupa angka lebih dari 0.';
    } else {

        try {
            $result = $products->updateOne(
                [
                    '_id' => new MongoDB\BSON\ObjectId($id),
                    'is_deleted' => false
                ],
                [
                    '$inc' => ['stock' => $jumlah],
                    '$set' => [
                        'updated_at' => new MongoDB\BSON\UTCDateTime()
                    ]
                ]
            );

            if ($result->getModifiedCount() > 0) {
                header('Location: stok.php?success=masuk');
                exit;
            } else {
                $error = 'Produk tidak ditemukan atau stok tidak berubah.';
            }

        } catch (Throwable $e) {
            $error = 'Gagal memperbarui stok: ' . $e->getMessage();
        }
    }
}

// ==============================
// PENCARIAN PRODUK
// ==============================

$search = trim($_GET['search'] ?? '');

$filter = [
    'is_deleted' => ['$ne' => true]
];

if ($search !== '') {
    $filter['name'] = [
        '$regex' => preg_quote($search),
        '$options' => 'i'
    ];
}

// ==============================
// AMBIL DATA PRODUK
// ==============================

$productList = $products->find(
    $filter,
    ['sort' => ['name' => 1]]
)->toArray();

// ==============================
// HITUNG RINGKASAN STOK
// ==============================

$totalProduk = count($productList);
$totalStok = 0;
$stokMenipis = 0;
$stokHabis = 0;

foreach ($productList as $product) {

    $stock = (int) ($product['stock'] ?? 0);

    $totalStok += $stock;

    if ($stock === 0) {
        $stokHabis++;
    } elseif ($stock <= 5) {
        $stokMenipis++;
    }
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Stok Barang | FITTARA</title>

    <link rel="stylesheet" href="css/admin.css">

</head>

<body>

<?php include 'sidebar.php'; ?>

<main class="main-content">

    <!-- HEADER -->

    <div class="topbar">

        <div>

            <p class="breadcrumb">ADMIN / MASTER DATA / STOK BARANG</p>

            <h1>Stok Barang</h1>

            <p class="subtitle">
                Pantau dan kelola persediaan produk FITTARA.
            </p>

        </div>

    </div>


    <!-- NOTIFIKASI -->

    <?php if (isset($_GET['success']) && $_GET['success'] === 'masuk'): ?>

        <div class="panel" style="margin-bottom:20px; color:#527658;">
            Stok produk berhasil ditambahkan.
        </div>

    <?php endif; ?>

    <?php if ($error !== ''): ?>

        <div class="panel" style="margin-bottom:20px; color:#A65C55;">
            <?= e($error) ?>
        </div>

    <?php endif; ?>


    <!-- RINGKASAN STOK -->

    <div class="summary-grid">

        <div class="summary-card">

            <div class="card-icon">P</div>

            <p>Total Produk</p>

            <h2><?= $totalProduk ?></h2>

            <small>Produk dalam database</small>

        </div>


        <div class="summary-card">

            <div class="card-icon">S</div>

            <p>Total Persediaan</p>

            <h2><?= number_format($totalStok, 0, ',', '.') ?></h2>

            <small>Total seluruh unit stok</small>

        </div>


        <div class="summary-card">

            <div class="card-icon">!</div>

            <p>Stok Menipis</p>

            <h2><?= $stokMenipis ?></h2>

            <small>Stok 1 sampai 5 unit</small>

        </div>


        <div class="summary-card">

            <div class="card-icon">0</div>

            <p>Stok Habis</p>

            <h2><?= $stokHabis ?></h2>

            <small>Produk dengan stok nol</small>

        </div>

    </div>


    <!-- DAFTAR STOK -->

    <div class="panel">

        <div class="panel-heading">

            <div>

                <h3>Daftar Persediaan Produk</h3>

                <p>Informasi stok produk yang tersimpan di MongoDB.</p>

            </div>

        </div>


        <!-- PENCARIAN -->

        <form method="GET" style="display:flex; gap:10px; margin-bottom:25px;">

            <input
                type="text"
                name="search"
                placeholder="Cari nama produk..."
                value="<?= e($search) ?>"
                style="flex:1; padding:12px; border:1px solid var(--border); border-radius:7px; font-family:inherit;">

            <button type="submit" class="btn-primary">
                Cari
            </button>

            <a href="stok.php" class="btn-edit">
                Reset
            </a>

        </form>


        <table>

            <thead>

                <tr>

                    <th>No</th>
                    <th>Nama Produk</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Status Stok</th>
                    <th>Tambah Stok</th>

                </tr>

            </thead>


            <tbody>

                <?php if (count($productList) > 0): ?>

                    <?php foreach ($productList as $index => $product): ?>

                        <?php

                        $stock = (int) ($product['stock'] ?? 0);

                        if ($stock === 0) {
                            $status = 'Habis';
                            $statusClass = 'pending';
                        } elseif ($stock <= 5) {
                            $status = 'Menipis';
                            $statusClass = 'proses';
                        } else {
                            $status = 'Tersedia';
                            $statusClass = 'selesai';
                        }

                        ?>

                        <tr>

                            <td><?= $index + 1 ?></td>

                            <td>
                                <strong><?= e($product['name'] ?? '-') ?></strong>
                            </td>

                            <td>
                                <?= rupiah($product['price'] ?? 0) ?>
                            </td>

                            <td>
                                <?= $stock ?>
                            </td>

                            <td>
                                <span class="status <?= $statusClass ?>">
                                    <?= $status ?>
                                </span>
                            </td>

                            <td>

                                <form method="POST" style="display:flex; gap:6px;">

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= e((string)$product['_id']) ?>">

                                    <input
                                        type="number"
                                        name="jumlah"
                                        min="1"
                                        placeholder="Jumlah"
                                        required
                                        style="width:85px; padding:7px; border:1px solid var(--border); border-radius:6px;">

                                    <button type="submit" class="btn-primary">
                                        + Stok
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" style="text-align:center; padding:30px;">
                            Produk tidak ditemukan.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</main>

</body>
</html>
