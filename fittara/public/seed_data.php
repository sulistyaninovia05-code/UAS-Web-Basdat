
<?php

if ($categories->countDocuments() > 0) {
    die("Data kategori sudah tersedia. Seed dibatalkan.");
}

// Data kategori FITTARA
$categories->insertMany([
    [
        'name' => 'Blouse',
        'slug' => 'blouse',
        'description' => 'Koleksi blouse wanita',
        'image' => 'blouse.jpg',
        'is_active' => true,
        'created_at' => new MongoDB\BSON\UTCDateTime()
    ],
    [
        'name' => 'Kemeja',
        'slug' => 'kemeja',
        'description' => 'Koleksi kemeja wanita',
        'image' => 'kemeja.jpg',
        'is_active' => true,
        'created_at' => new MongoDB\BSON\UTCDateTime()
    ],
    [
        'name' => 'Tunik',
        'slug' => 'tunik',
        'description' => 'Koleksi tunik wanita',
        'image' => 'tunik.jpg',
        'is_active' => true,
        'created_at' => new MongoDB\BSON\UTCDateTime()
    ]
]);


// Data produk FITTARA
$products->insertMany([
    [
        'name' => 'Blouse Casual',
        'description' => 'Blouse casual wanita dengan desain minimalis',
        'price' => 85000.0,
        'stock' => 20,
        'category_id' => $categories->findOne(['slug' => 'blouse'])['_id'],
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
        'category_id' => $categories->findOne(['slug' => 'kemeja'])['_id'],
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
        'category_id' => $categories->findOne(['slug' => 'tunik'])['_id'],
        'image' => 'tunik-elegant.jpg',
        'sizes' => ['S', 'M', 'L'],
        'colors' => ['Brown', 'Black'],
        'is_active' => true,
        'is_deleted' => false,
        'created_at' => new MongoDB\BSON\UTCDateTime(),
        'updated_at' => new MongoDB\BSON\UTCDateTime()
    ]
]);


echo "Data kategori berhasil ditambahkan!";

?>
