
<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;

try {

    // Membaca konfigurasi dari file .env
    $dotenv = Dotenv::createImmutable(__DIR__ . '/../');
    $dotenv->load();

    // Mengambil konfigurasi MongoDB
    $mongoUri = $_ENV['MONGODB_URI'];
    $databaseName = $_ENV['MONGODB_DATABASE'];

    // Menghubungkan ke MongoDB
    $client = new MongoDB\Client($mongoUri);

    // Memilih database
    $db = $client->selectDatabase($databaseName);

    // Memilih collection
    $users = $db->selectCollection("users");
    $categories = $db->selectCollection("categories");
    $products = $db->selectCollection("products");
    $carts = $db->selectCollection("carts");
    $orders = $db->selectCollection("orders");

} catch (Throwable $e) {

    error_log("Koneksi MongoDB gagal: " . $e->getMessage());

    die("Koneksi database gagal. Silakan coba beberapa saat lagi.");

}

?>
