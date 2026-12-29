
<?php

require_once __DIR__ . '/../vendor/autoload.php';

try {
    $client = new MongoDB\Client("mongodb://localhost:27017");

    $db = $client->selectDatabase("fittara_db");

    $users = $db->selectCollection("users");
    $categories = $db->selectCollection("categories");
    $products = $db->selectCollection("products");
    $carts = $db->selectCollection("carts");
    $orders = $db->selectCollection("orders");

} catch (Exception $e) {
    die("Koneksi MongoDB gagal: " . $e->getMessage());
}

?>
