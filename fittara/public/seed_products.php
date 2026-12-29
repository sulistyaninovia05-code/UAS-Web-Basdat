
<?php

require_once __DIR__ . '/../config/database.php';

// Cegah produk dimasukkan dua kali
if ($products->countDocuments() > 0) {
    die("Data produk sudah tersedia. Penambahan dibatalkan.");
}

// Ambil ID kategori
$blouse = $categories->findOne(['slug' => 'blouse']);
$kemeja = $categories->findOne(['slug' => 'kemeja']);
$tunik = $categories->findOne(['slug' => 'tunik']);

if (!$blouse || !$kemeja || !$tunik) {
    die("Kategori belum lengkap.");
}
// Tambahkan data produk
$products->insertMany([
    [
        'name' => 'Blouse Casual',
        'description' => 'Blouse casual wanita dengan desain minimalis',
        'price' => 85000.0,
        'stock' => 20,
        'category_id' => $blouse['_id'],
        'image' => 'blouse-casual.jpg',
        'sizes' => ['S', 'M', 'L'],
        'colors' => ['White', 'Black', 'Cream'],
        'is_active' => true,
        'is_deleted' => false,
        'created_at' => new MongoDB\BSON\UTCDateTime(),
        'updated_at' => new MongoDB\BSON\UTCDateTime()
    ],
    [
        'name' => 'Kemeja Oversize',
        'description' => 'Kemeja oversize wanita dengan bahan nyaman',
        'price' => 110000.0,
        'stock' => 15,
        'category_id' => $kemeja['_id'],
        'image' => 'kemeja-oversize.jpg',
        'sizes' => ['M', 'L', 'XL'],
        'colors' => ['Blue', 'White'],
        'is_active' => true,
        'is_deleted' => false,
        'created_at' => new MongoDB\BSON\UTCDateTime(),
        'updated_at' => new MongoDB\BSON\UTCDateTime()
    ],
    [
        'name' => 'Tunik Elegant',
        'description' => 'Tunik wanita dengan tampilan elegan',
        'price' => 135000.0,
        'stock' => 10,
        'category_id' => $tunik['_id'],
        'image' => 'tunik-elegant.jpg',
        'sizes' => ['S', 'M', 'L'],
        'colors' => ['Brown', 'Black'],
        'is_active' => true,
        'is_deleted' => false,
        'created_at' => new MongoDB\BSON\UTCDateTime(),
        'updated_at' => new MongoDB\BSON\UTCDateTime()
    ]
]);

echo "Data produk berhasil ditambahkan!";

?>
