
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: katalog.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';

use MongoDB\BSON\ObjectId;

// Ambil seluruh kategori
$categoryList = $categories->find(
    [],
    ['sort' => ['name' => 1]]
)->toArray();

// Siapkan daftar nama kategori berdasarkan ID
$categoryNames = [];

foreach ($categoryList as $category) {
    $categoryNames[(string) $category['_id']] =
        $category['name'] ?? '-';
}

// Ambil produk yang belum dihapus
$productList = $products->find(
    ['is_deleted' => false],
    ['sort' => ['name' => 1]]
)->toArray();
function rupiah($angka)
{
    return 'Rp ' . number_format(
        (float) $angka,
        0,
        ',',
        '.'
    );
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Produk | FITTARA</title>

    <link rel="stylesheet" href="css/admin.css">
</head>

<body>

    <?php include 'sidebar.php'; ?>

    <main class="main-content">

        <div class="topbar">

            <div>
                <p class="breadcrumb">ADMIN / DATA PRODUK</p>

                <h1>Data Produk</h1>

                <p class="subtitle">
                    Kelola koleksi pakaian FITTARA.
                </p>
            </div>

            <a href="tambah-produk.php" class="btn-primary">
                + Tambah Produk
            </a>

        </div>

        <div class="panel">

            <div class="panel-heading">

                <div>
                    <h3>Daftar Produk</h3>

                    <p>
                        Total <?= count($productList) ?> produk
                        dalam koleksi FITTARA.
                    </p>
                </div>

            </div>

            <div class="table-responsive">
    <table>

                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Produk</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($productList) > 0): ?>

                        <?php $no = 1; ?>

                        <?php foreach ($productList as $product): ?>

                            <?php
                            $id = (string) $product['_id'];

                            $categoryId = isset($product['category_id'])
                                ? (string) $product['category_id']
                                : '';

                            $categoryName = $categoryNames[$categoryId] ?? '-';

                            $isActive = $product['is_active'] ?? false;
                            ?>

                            <tr>

                                <td><?= $no++ ?></td>

                                <td>
                                    <strong>
                                        <?= htmlspecialchars($product['name'] ?? '-') ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= htmlspecialchars($categoryName) ?>
                                </td>

                                <td>
                                    <?= rupiah($product['price'] ?? 0) ?>
                                </td>

                                <td>
                                    <?= (int) ($product['stock'] ?? 0) ?>
                                </td>

                                <td>
                                    <?php if ($isActive): ?>
                                        <span class="status selesai">Aktif</span>
                                    <?php else: ?>
                                        <span class="status pending">Nonaktif</span>
                                    <?php endif; ?>
                                </td>

                                <td>

                                    <a
                                        href="edit-produk.php?id=<?= urlencode($id) ?>"
                                        class="btn-edit">
                                        Edit
                                    </a>

                                    <form action="hapus-produk.php" method="POST"
      style="display:inline;"
      onsubmit="return confirm('Yakin ingin menghapus produk ini?')">

    <input type="hidden" name="id"
           value="<?= htmlspecialchars($id) ?>">

    <button type="submit" class="btn-delete">
        Hapus
    </button>

</form>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" style="text-align:center; padding:35px;">
                                Belum ada produk dalam database.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </main>

</body>
</html>
