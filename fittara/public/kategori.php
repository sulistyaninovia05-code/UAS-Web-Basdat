
<?php
session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';

use MongoDB\BSON\ObjectId;

$error = '';

// ==============================
// PROSES FORM KATEGORI
// ==============================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    // TAMBAH KATEGORI
    if ($action === 'tambah') {

        $name = trim($_POST['name'] ?? '');

        if ($name === '') {
            $error = 'Nama kategori wajib diisi.';
        } else {

            $existing = $categories->findOne([
                'name' => [
                    '$regex' => '^' . preg_quote($name) . '$',
                    '$options' => 'i'
                ],
                'is_deleted' => ['$ne' => true]
            ]);

            if ($existing) {
                $error = 'Kategori tersebut sudah tersedia.';
            } else {

                $categories->insertOne([
                    'name' => $name,
                    'is_active' => true,
                    'is_deleted' => false,
                    'created_at' => new MongoDB\BSON\UTCDateTime(),
                    'updated_at' => new MongoDB\BSON\UTCDateTime()
                ]);

                header('Location: kategori.php?success=tambah');
                exit;
            }
        }
    }

    // EDIT KATEGORI
    elseif ($action === 'edit') {

        $id = $_POST['id'] ?? '';
        $name = trim($_POST['name'] ?? '');

        if (!preg_match('/^[a-f0-9]{24}$/i', $id)) {
            $error = 'ID kategori tidak valid.';
        } elseif ($name === '') {
            $error = 'Nama kategori wajib diisi.';
        } else {

            $categoryId = new ObjectId($id);

            $existing = $categories->findOne([
                'name' => [
                    '$regex' => '^' . preg_quote($name) . '$',
                    '$options' => 'i'
                ],
                '_id' => ['$ne' => $categoryId],
                'is_deleted' => ['$ne' => true]
            ]);

            if ($existing) {
                $error = 'Nama kategori sudah digunakan.';
            } else {

                $categories->updateOne(
                    [
                        '_id' => $categoryId,
                        'is_deleted' => ['$ne' => true]
                    ],
                    ['$set' => [
                        'name' => $name,
                        'updated_at' => new MongoDB\BSON\UTCDateTime()
                    ]]
                );

                header('Location: kategori.php?success=edit');
                exit;
            }
        }
    }

    // NONAKTIFKAN KATEGORI
    elseif ($action === 'nonaktifkan') {

        $id = $_POST['id'] ?? '';

        if (!preg_match('/^[a-f0-9]{24}$/i', $id)) {
            $error = 'ID kategori tidak valid.';
        } else {

            $categoryId = new ObjectId($id);

            $used = $products->countDocuments([
                'category_id' => $categoryId,
                'is_deleted' => ['$ne' => true],
                'is_active' => true
            ]);

            if ($used > 0) {
                $error = 'Kategori masih digunakan produk aktif. Nonaktifkan atau pindahkan produk terlebih dahulu.';
            } else {

                $categories->updateOne(
                    [
                        '_id' => $categoryId,
                        'is_deleted' => ['$ne' => true]
                    ],
                    ['$set' => [
                        'is_active' => false,
                        'updated_at' => new MongoDB\BSON\UTCDateTime()
                    ]]
                );

                header('Location: kategori.php?success=nonaktif');
                exit;
            }
        }
    }

    // HAPUS KATEGORI
    elseif ($action === 'hapus') {

        $id = $_POST['id'] ?? '';

        if (!preg_match('/^[a-f0-9]{24}$/i', $id)) {
            $error = 'ID kategori tidak valid.';
        } else {

            $categoryId = new ObjectId($id);

            // Periksa apakah masih digunakan produk
            $used = $products->countDocuments([
                'category_id' => $categoryId,
                'is_deleted' => ['$ne' => true]
            ]);

            if ($used > 0) {

                $error = 'Kategori tidak bisa dihapus karena masih digunakan produk. Pindahkan atau hapus produk terlebih dahulu.';

            } else {

                $categories->updateOne(
                    [
                        '_id' => $categoryId,
                        'is_deleted' => ['$ne' => true]
                    ],
                    ['$set' => [
                        'is_active' => false,
                        'is_deleted' => true,
                        'updated_at' => new MongoDB\BSON\UTCDateTime()
                    ]]
                );

                header('Location: kategori.php?success=hapus');
                exit;
            }
        }
    }
}

// ==============================
// AMBIL DAFTAR KATEGORI
// ==============================

$categoryList = $categories->find(
    [
        'is_deleted' => ['$ne' => true]
    ],
    [
        'sort' => ['name' => 1]
    ]
)->toArray();

$halaman = 'kategori';

// Fungsi keamanan output
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// ==============================
// AMBIL KATEGORI UNTUK EDIT
// ==============================

$editCategory = null;

if (isset($_GET['edit']) && preg_match('/^[a-f0-9]{24}$/i', $_GET['edit'])) {

    $editCategory = $categories->findOne([
        '_id' => new ObjectId($_GET['edit']),
        'is_deleted' => ['$ne' => true]
    ]);
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kategori | FITTARA</title>

    <link rel="stylesheet" href="css/admin.css">

</head>

<body>

<?php include 'sidebar.php'; ?>

<main class="main-content">

    <!-- HEADER -->

    <div class="topbar">

        <div>

            <p class="breadcrumb">
                ADMIN / MASTER DATA / KATEGORI
            </p>

            <h1>Kategori</h1>

            <p class="subtitle">
                Kelola kategori koleksi pakaian FITTARA.
            </p>

        </div>

    </div>


    <!-- NOTIFIKASI BERHASIL -->

    <?php if (isset($_GET['success'])): ?>

        <?php
        $messages = [
            'tambah' => 'Kategori berhasil ditambahkan.',
            'edit' => 'Kategori berhasil diperbarui.',
            'nonaktif' => 'Kategori berhasil dinonaktifkan.',
            'hapus' => 'Kategori berhasil dihapus.'
        ];
        ?>

        <div class="panel" style="margin-bottom:20px; color:#527658;">

            <?= e($messages[$_GET['success']] ?? 'Berhasil.') ?>

        </div>

    <?php endif; ?>


    <!-- NOTIFIKASI ERROR -->

    <?php if ($error !== ''): ?>

        <div class="panel" style="margin-bottom:20px; color:#A65C55;">

            <?= e($error) ?>

        </div>

    <?php endif; ?>


    <!-- FORM TAMBAH / EDIT -->

    <div class="panel" style="margin-bottom:25px;">

        <div class="panel-heading">

            <div>

                <h3>
                    <?= $editCategory ? 'Edit Kategori' : 'Tambah Kategori' ?>
                </h3>

                <p>
                    <?= $editCategory
                        ? 'Ubah nama kategori.'
                        : 'Tambahkan kategori pakaian baru.' ?>
                </p>

            </div>

        </div>


        <form method="POST">

            <input
                type="hidden"
                name="action"
                value="<?= $editCategory ? 'edit' : 'tambah' ?>">


            <?php if ($editCategory): ?>

                <input
                    type="hidden"
                    name="id"
                    value="<?= e((string)$editCategory['_id']) ?>">

            <?php endif; ?>


            <div class="form-group">

                <label>Nama Kategori</label>

                <input
                    type="text"
                    name="name"
                    placeholder="Contoh: Blouse"
                    value="<?= e($editCategory['name'] ?? '') ?>"
                    required>

            </div>


            <button type="submit" class="btn-primary">

                <?= $editCategory
                    ? 'Simpan Perubahan'
                    : '+ Tambah Kategori' ?>

            </button>


            <?php if ($editCategory): ?>

                <a href="kategori.php" class="btn-edit">
                    Batal
                </a>

            <?php endif; ?>

        </form>

    </div>


    <!-- DAFTAR KATEGORI -->

    <div class="panel">

        <div class="panel-heading">

            <div>

                <h3>Daftar Kategori</h3>

                <p>
                    Total <?= count($categoryList) ?> kategori.
                </p>

            </div>

        </div>


        <table>

            <thead>

                <tr>

                    <th>No</th>
                    <th>Nama Kategori</th>
                    <th>Status</th>
                    <th>Aksi</th>

                </tr>

            </thead>


            <tbody>

                <?php if (count($categoryList) > 0): ?>

                    <?php foreach ($categoryList as $index => $category): ?>

                        <tr>

                            <td>
                                <?= $index + 1 ?>
                            </td>


                            <td>

                                <strong>
                                    <?= e($category['name'] ?? '-') ?>
                                </strong>

                            </td>


                            <td>

                                <?php if ($category['is_active'] ?? false): ?>

                                    <span class="status selesai">
                                        Aktif
                                    </span>

                                <?php else: ?>

                                    <span class="status pending">
                                        Nonaktif
                                    </span>

                                <?php endif; ?>

                            </td>


                            <td>

                                <a
                                    href="kategori.php?edit=<?= e((string)$category['_id']) ?>"
                                    class="btn-edit">

                                    Edit

                                </a>


                                <?php if ($category['is_active'] ?? false): ?>

                                    <form
                                        method="POST"
                                        style="display:inline;"
                                        onsubmit="return confirm('Yakin ingin menonaktifkan kategori ini?')">

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="nonaktifkan">

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= e((string)$category['_id']) ?>">

                                        <button
                                            type="submit"
                                            class="btn-delete">

                                            Nonaktifkan

                                        </button>

                                    </form>

                                <?php endif; ?>


                                <!-- TOMBOL HAPUS -->

                                <form
                                    method="POST"
                                    style="display:inline;"
                                    onsubmit="return confirm('Yakin ingin menghapus kategori ini?')">

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="hapus">

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= e((string)$category['_id']) ?>">

                                    <button
                                        type="submit"
                                        class="btn-delete">

                                        Hapus

                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="4" style="text-align:center; padding:30px;">

                            Belum ada kategori.

                        </td>

                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</main>

</body>
</html>
