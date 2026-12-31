
<?php
session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';

use MongoDB\BSON\ObjectId;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: produk.php');
    exit;
}

$id = $_POST['id'] ?? '';

if (!preg_match('/^[a-f0-9]{24}$/i', $id)) {
    header('Location: produk.php?error=id');
    exit;
}

$result = $products->updateOne(
    [
        '_id' => new ObjectId($id),
        'is_deleted' => false
    ],
    [
        '$set' => [
            'is_deleted' => true,
            'is_active' => false,
            'updated_at' => new MongoDB\BSON\UTCDateTime()
        ]
    ]
);

if ($result->getModifiedCount() > 0) {
    header('Location: produk.php?success=hapus');
} else {
    header('Location: produk.php?error=hapus');
}
exit;
