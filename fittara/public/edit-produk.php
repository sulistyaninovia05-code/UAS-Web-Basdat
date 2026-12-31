
<?php
session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';

use MongoDB\BSON\ObjectId;

if (!isset($_GET['id']) || !preg_match('/^[a-f0-9]{24}$/i', $_GET['id'])) {
    die('ID produk tidak valid.');
}

$id = new ObjectId($_GET['id']);

$product = $products->findOne([
    '_id' => $id,
    'is_deleted' => false
]);

if (!$product) {
    die('Produk tidak ditemukan.');
}

$categoryList = $categories->find(
    ['is_active' => true],
    ['sort' => ['name' => 1]]
)->toArray();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $categoryId = trim($_POST['category_id'] ?? '');
  $price = (int) preg_replace('/\D/', '', $_POST['price'] ?? '');
    $stock = (int) ($_POST['stock'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $sizes = array_values(array_filter(array_map('trim', explode(',', $_POST['sizes'] ?? ''))));
    $colors = array_values(array_filter(array_map('trim', explode(',', $_POST['colors'] ?? ''))));

    if ($name === '' || $description === '' || $categoryId === '') {
        $error = 'Nama, kategori, dan deskripsi wajib diisi.';
    } elseif ($price <= 0 || $stock < 0) {
        $error = 'Harga harus lebih dari 0 dan stok tidak boleh negatif.';
    } elseif (!preg_match('/^[a-f0-9]{24}$/i', $categoryId)) {
        $error = 'Kategori tidak valid.';
    } else {

        $category = $categories->findOne([
            '_id' => new ObjectId($categoryId),
            'is_active' => true
        ]);

        if (!$category) {
            $error = 'Kategori tidak ditemukan.';
        } else {

            $imageName = $product['image'] ?? '';
            $newImageUploaded = false;

            if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {

                if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                    $error = 'Gambar gagal diunggah.';
                } else {

                    $tmpName = $_FILES['image']['tmp_name'];
                    $mime = mime_content_type($tmpName);
                    $allowedTypes = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp'
                    ];

                    if (!isset($allowedTypes[$mime])) {
                        $error = 'Format gambar harus JPG, PNG, atau WEBP.';
                    } elseif ($_FILES['image']['size'] > 3 * 1024 * 1024) {
                        $error = 'Ukuran gambar maksimal 3 MB.';
                    } else {

                        $imageName = 'produk_' . bin2hex(random_bytes(8)) . '.' . $allowedTypes[$mime];

                        if (!move_uploaded_file(
                            $tmpName,
                            __DIR__ . '/images/' . $imageName
                        )) {
                            $error = 'Gagal menyimpan gambar.';
                        } else {
                            $newImageUploaded = true;
                        }
                    }
                }
            }

            if ($error === '') {
                try {
                    $products->updateOne(
                        ['_id' => $id],
                        ['$set' => [
                            'name' => $name,
                            'category_id' => new ObjectId($categoryId),
                            'price' => $price,
                            'stock' => $stock,
                            'description' => $description,
                            'sizes' => $sizes,
                            'colors' => $colors,
                            'image' => $imageName,
                            'updated_at' => new MongoDB\BSON\UTCDateTime()
                        ]]
                    );

                    header('Location: produk.php?success=edit');
                    exit;

                } catch (Throwable $e) {
                    if ($newImageUploaded && file_exists(__DIR__ . '/images/' . $imageName)) {
                        unlink(__DIR__ . '/images/' . $imageName);
                    }

                    $error = 'Gagal memperbarui produk: ' . $e->getMessage();
                }
            }
        }
    }
}

$halaman = 'produk';

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Produk | FITTARA</title>
   
    <link rel="stylesheet" href="css/admin.css">
</head>

<body>

<?php include 'sidebar.php'; ?>

<main class="main-content">

    <div class="topbar">
        <div>
            <p class="breadcrumb">ADMIN / DATA PRODUK / EDIT</p>
            <h1>Edit Produk</h1>
            <p class="subtitle">Perbarui informasi koleksi FITTARA.</p>
        </div>

        <a href="produk.php" class="btn-edit">Kembali</a>
    </div>

    <div class="panel">

        <div class="panel-heading">
            <div>
                <h3>Informasi Produk</h3>
                <p>Ubah informasi produk di bawah ini.</p>
            </div>
        </div>

        <?php if ($error !== ''): ?>
            <p style="color:#A65C55; margin-bottom:20px;">
                <?= e($error) ?>
            </p>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

            <div class="form-group">
                <label>Nama Produk</label>
                <input type="text" name="name" required
                    value="<?= e($_POST['name'] ?? $product['name'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label>Kategori</label>
                <select name="category_id" required>
                    <option value="">Pilih Kategori</option>

                    <?php foreach ($categoryList as $category): ?>
                        <?php
                        $selectedCategory = $_POST['category_id']
                            ?? (string) ($product['category_id'] ?? '');
                        ?>

                        <option value="<?= e((string)$category['_id']) ?>"
                            <?= $selectedCategory === (string)$category['_id'] ? 'selected' : '' ?>>
                            <?= e($category['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Harga Produk (Rp)</label>
                <input type="number" name="price" min="1" required
                    value="<?= e($_POST['price'] ?? $product['price'] ?? 0) ?>">
            </div>

            <div class="form-group">
                <label>Stok Produk</label>
                <input type="number" name="stock" min="0" required
                    value="<?= e($_POST['stock'] ?? $product['stock'] ?? 0) ?>">
            </div>

            <div class="form-group">
                <label>Deskripsi</label>
                <textarea name="description" rows="5" required><?= e($_POST['description'] ?? $product['description'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label>Ukuran (pisahkan dengan koma)</label>
                <input type="text" name="sizes"
                    value="<?= e($_POST['sizes'] ?? implode(', ', (array)($product['sizes'] ?? []))) ?>">
            </div>

            <div class="form-group">
                <label>Warna (pisahkan dengan koma)</label>
                <input type="text" name="colors"
                    value="<?= e($_POST['colors'] ?? implode(', ', (array)($product['colors'] ?? []))) ?>">
            </div>

            <div class="form-group">
                <label>Gambar Saat Ini</label><br>

                <?php if (!empty($product['image'])): ?>
                    <img
                        src="images/<?= rawurlencode($product['image']) ?>"
                        alt="Gambar produk"
                        style="width:130px; height:150px; object-fit:cover; border-radius:8px;">
                <?php else: ?>
                    <p>Belum ada gambar.</p>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label>Ganti Gambar (opsional)</label>
                <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp">
                <small>JPG, PNG, WEBP maksimal 3 MB. Kosongkan jika tidak ingin mengganti.</small>
            </div>

            <button type="submit" class="btn-primary">
                Simpan Perubahan
            </button>

            <a href="produk.php" class="btn-edit">Batal</a>

        </form>

    </div>

</main>

</body>
</html>
