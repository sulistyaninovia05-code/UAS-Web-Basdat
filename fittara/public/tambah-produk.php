
<?php
session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';

$message = '';
$error = '';

// Ambil kategori dari MongoDB
$categoryList = $categories->find(
    ['is_active' => true],
    ['sort' => ['name' => 1]]
)->toArray();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $categoryId = trim($_POST['category_id'] ?? '');

    $priceInput = $_POST['price'] ?? '';
    $stockInput = $_POST['stock'] ?? '';

    $description = trim($_POST['description'] ?? '');

    $sizes = array_filter(array_map(
        'trim',
        explode(',', $_POST['sizes'] ?? 'S, M, L, XL')
    ));

    $colors = array_filter(array_map(
        'trim',
        explode(',', $_POST['colors'] ?? 'Cream, Black, Brown')
    ));

    if ($name === '' || $description === '' || $categoryId === '') {

        $error = 'Semua kolom wajib diisi.';

    } elseif (
        filter_var($priceInput, FILTER_VALIDATE_INT) === false ||
        (int)$priceInput <= 0
    ) {

        $error = 'Harga harus berupa angka bulat lebih dari 0.';

    } elseif (
        filter_var($stockInput, FILTER_VALIDATE_INT) === false ||
        (int)$stockInput < 0
    ) {

        $error = 'Stok harus berupa angka bulat dan tidak boleh negatif.';

    } elseif (!preg_match('/^[a-f0-9]{24}$/i', $categoryId)) {

        $error = 'Kategori tidak valid.';

    } else {

        $price = (int)$priceInput;
        $stock = (int)$stockInput;

        $category = $categories->findOne([
            '_id' => new MongoDB\BSON\ObjectId($categoryId),
            'is_active' => true
        ]);

        if (!$category) {
            $error = 'Kategori tidak ditemukan atau tidak aktif.';
        } elseif (
            !isset($_FILES['image']) ||
            $_FILES['image']['error'] !== UPLOAD_ERR_OK
        ) {
            $error = 'Silakan pilih gambar produk.';
        } else {

            $tmpName = $_FILES['image']['tmp_name'];
            $fileSize = $_FILES['image']['size'];

            $mime = mime_content_type($tmpName);

            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($allowedTypes[$mime])) {
                $error = 'Format gambar harus JPG, PNG, atau WEBP.';
            } elseif ($fileSize > 3 * 1024 * 1024) {
                $error = 'Ukuran gambar maksimal 3 MB.';
            } else {

                $extension = $allowedTypes[$mime];

                $imageName = 'produk_' . bin2hex(random_bytes(8)) . '.' . $extension;

                $imageFolder = __DIR__ . '/images/';

                if (!is_dir($imageFolder)) {
                    mkdir($imageFolder, 0755, true);
                }

                if (!move_uploaded_file(
                    $tmpName,
                    $imageFolder . $imageName
                )) {
                    $error = 'Gambar gagal diunggah.';
                } else {

                    try {

                        $products->insertOne([
                            'name' => $name,
                            'description' => $description,
                            'price' => $price,
                            'stock' => $stock,
                            'category_id' => new MongoDB\BSON\ObjectId($categoryId),
                            'image' => $imageName,
                            'sizes' => array_values($sizes),
                            'colors' => array_values($colors),
                            'is_active' => true,
                            'is_deleted' => false,
                            'created_at' => new MongoDB\BSON\UTCDateTime(),
                            'updated_at' => new MongoDB\BSON\UTCDateTime()
                        ]);

                        header('Location: produk.php?success=tambah');
                        exit;

                    } catch (Throwable $e) {

                        if (file_exists($imageFolder . $imageName)) {
                            unlink($imageFolder . $imageName);
                        }

                        $error = 'Produk gagal disimpan: ' . $e->getMessage();
                    }
                }
            }
        }
    }
}

$halaman = 'produk';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tambah Produk | FITTARA</title>

     <link rel="stylesheet" href="css/admin.css">
</head>

<body>

<?php include 'sidebar.php'; ?>

<main class="main-content">

    <div class="topbar">
        <div>
            <p class="breadcrumb">ADMIN / DATA PRODUK / TAMBAH</p>
            <h1>Tambah Produk</h1>
            <p class="subtitle">Tambahkan koleksi baru ke FITTARA.</p>
        </div>

        <a href="produk.php" class="btn-edit">
            Kembali
        </a>
    </div>

    <div class="panel">

        <div class="panel-heading">
            <div>
                <h3>Informasi Produk</h3>
                <p>Isi informasi produk yang ingin ditambahkan.</p>
            </div>
        </div>

        <?php if ($error !== ''): ?>
            <p style="color:#A65C55; margin-bottom:20px;">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

            <div class="form-group">
                <label>Nama Produk</label>
                <input
                    type="text"
                    name="name"
                    placeholder="Contoh: Blouse Casual"
                    value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                    required>
            </div>

            <div class="form-group">
                <label>Kategori</label>

                <select name="category_id" required>
                    <option value="">-- Pilih Kategori --</option>

                    <?php foreach ($categoryList as $category): ?>

                        <option
                            value="<?= $category['_id'] ?>"
                            <?= ($_POST['category_id'] ?? '') == (string)$category['_id'] ? 'selected' : '' ?>>

                            <?= htmlspecialchars($category['name']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>
            </div>

            <div class="form-group">
                <label>Harga Produk (Rp)</label>
                <input
                    type="number"
                    name="price"
                    min="1"
                    placeholder="Contoh: 189000"
                    value="<?= htmlspecialchars($_POST['price'] ?? '') ?>"
                    required>
            </div>

            <div class="form-group">
                <label>Stok Produk</label>
                <input
                    type="number"
                    name="stock"
                    min="0"
                    placeholder="Contoh: 20"
                    value="<?= htmlspecialchars($_POST['stock'] ?? '') ?>"
                    required>
            </div>

            <div class="form-group">
                <label>Deskripsi Produk</label>
                <textarea
                    name="description"
                    rows="5"
                    placeholder="Tuliskan deskripsi produk..."
                    required><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label>Ukuran</label>
                <input
                    type="text"
                    name="sizes"
                    value="<?= htmlspecialchars($_POST['sizes'] ?? 'S, M, L, XL') ?>"
                    placeholder="S, M, L, XL">
                <small>Pisahkan ukuran dengan koma.</small>
            </div>

            <div class="form-group">
                <label>Warna</label>
                <input
                    type="text"
                    name="colors"
                    value="<?= htmlspecialchars($_POST['colors'] ?? 'Cream, Black, Brown') ?>"
                    placeholder="Cream, Black, Brown">
                <small>Pisahkan warna dengan koma.</small>
            </div>

            <div class="form-group">
                <label>Gambar Produk</label>
                <input
                    type="file"
                    name="image"
                    accept=".jpg,.jpeg,.png,.webp"
                    required>
                <small>Format JPG, PNG, WEBP. Maksimal 3 MB.</small>
            </div>

            <button type="submit" class="btn-primary">
                Simpan Produk
            </button>

            <a href="produk.php" class="btn-edit">
                Batal
            </a>

        </form>

    </div>

</main>

</body>
</html>
