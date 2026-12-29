
<?php

require_once __DIR__ . '/../config/database.php';

// Buat kategori Sweater dan Kaos jika belum ada
$categories->updateOne(
    ['slug' => 'sweater'],
    ['$setOnInsert' => [
        'name' => 'Sweater',
        'slug' => 'sweater',
        'description' => 'Koleksi sweater wanita',
        'image' => 'sweater.jpg',
        'is_active' => true,
        'created_at' => new MongoDB\BSON\UTCDateTime()
    ]],
    ['upsert' => true]
);

$categories->updateOne(
    ['slug' => 'kaos'],
    ['$setOnInsert' => [
        'name' => 'Kaos',
        'slug' => 'kaos',
        'description' => 'Koleksi kaos wanita',
        'image' => 'kaos.jpg',
        'is_active' => true,
        'created_at' => new MongoDB\BSON\UTCDateTime()
    ]],
    ['upsert' => true]
);

// Ambil kategori
$sweater = $categories->findOne(['slug' => 'sweater']);
$kaos = $categories->findOne(['slug' => 'kaos']);

// Cek agar produk tidak duplikat
if (
    $products->countDocuments([
        'name' => ['$in' => ['Basic Knit Sweater', 'Basic Casual Tee']]
    ]) > 0
) {
    die("Produk sudah tersedia. Tidak ada data yang ditambahkan.");
}

// Tambahkan produk
$products->insertMany([
    [
        'name' => 'Basic Knit Sweater',
        'description' => 'Sweater wanita yang nyaman untuk aktivitas sehari-hari',
        'price' => 129000.0,
        'stock' => 15,
        'category_id' => $sweater['_id'],
        'image' => 'sweater.jpg',
        'sizes' => ['S', 'M', 'L'],
        'colors' => ['Brown', 'Cream'],
        'is_active' => true,
        'is_deleted' => false,
        'created_at' => new MongoDB\BSON\UTCDateTime(),
        'updated_at' => new MongoDB\BSON\UTCDateTime()
    ],
    [
        'name' => 'Basic Casual Tee',
        'description' => 'Kaos basic wanita dengan desain minimalis',
        'price' => 75000.0,
        'stock' => 20,
        'category_id' => $kaos['_id'],
        'image' => 'kaos.jpg',
        'sizes' => ['S', 'M', 'L', 'XL'],
        'colors' => ['Cream', 'Brown'],
        'is_active' => true,
        'is_deleted' => false,
        'created_at' => new MongoDB\BSON\UTCDateTime(),
        'updated_at' => new MongoDB\BSON\UTCDateTime()
    ]
]);

echo "Kategori dan dua produk berhasil ditambahkan!";

?>
