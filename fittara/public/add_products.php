
<?php
require_once __DIR__ . '/../config/database.php';

$categoryNames = [
    'Blouse',
    'Kemeja',
    'Tunik',
    'Sweater',
    'Kaos'
];

$categoryIds = [];

foreach ($categoryNames as $name) {
    $category = $categories->findOne(['name' => $name]);

    if (!$category) {
        die("Kategori $name tidak ditemukan.");
    }

    $categoryIds[$name] = $category['_id'];
}

$productData = [
    'Blouse' => [
        ['Blouse 1', 'blouse-1.jpg'],
        ['Blouse 2', 'blouse-2.jpg'],
        ['Blouse 3', 'blouse-3.jpg'],
        ['Blouse 4', 'blouse-4.jpg'],
        ['Blouse 5', 'blouse-5.jpg'],
        ['Blouse 6', 'blouse-6.jpg'],
        ['Blouse 7', 'blouse-7.jpg'],
        ['Blouse 8', 'blouse-8.jpg'],
    ],
    'Kemeja' => [
        ['Kemeja 1', 'kemeja-1.jpg'],
        ['Kemeja 2', 'kemeja-2.jpg'],
        ['Kemeja 3', 'kemeja-3.jpg'],
        ['Kemeja 4', 'kemeja-4.jpg'],
        ['Kemeja 5', 'kemeja-5.jpg'],
        ['Kemeja 6', 'kemeja-6.jpg'],
        ['Kemeja 7', 'kemeja-7.jpg'],
        ['Kemeja 8', 'kemeja-8.jpg'],
    ],
    'Tunik' => [
        ['Tunik 1', 'tunik-1.jpg'],
        ['Tunik 2', 'tunik-2.jpg'],
        ['Tunik 3', 'tunik-3.jpg'],
        ['Tunik 4', 'tunik-4.jpg'],
        ['Tunik 5', 'tunik-5.jpg'],
        ['Tunik 6', 'tunik-6.jpg'],
        ['Tunik 7', 'tunik-7.jpg'],
        ['Tunik 8', 'tunik-8.jpg'],
    ],
    'Sweater' => [
        ['Sweater 1', 'sweater-1.jpg'],
        ['Sweater 2', 'sweater-2.jpg'],
        ['Sweater 3', 'sweater-3.jpg'],
        ['Sweater 4', 'sweater-4.jpg'],
        ['Sweater 5', 'sweater-5.jpg'],
        ['Sweater 6', 'sweater-6.jpg'],
        ['Sweater 7', 'sweater-7.jpg'],
        ['Sweater 8', 'sweater-8.jpg'],
    ],
    'Kaos' => [
        ['Kaos 1', 'kaos-1.jpg'],
        ['Kaos 2', 'kaos-2.jpg'],
        ['Kaos 3', 'kaos-3.jpg'],
        ['Kaos 4', 'kaos-4.jpg'],
        ['Kaos 5', 'kaos-5.jpg'],
        ['Kaos 6', 'kaos-6.jpg'],
        ['Kaos 7', 'kaos-7.jpg'],
        ['Kaos 8', 'kaos-8.jpg'],
    ],
];

$totalAdded = 0;
$skipped = 0;

foreach ($productData as $categoryName => $items) {
    foreach ($items as [$name, $image]) {

        // Pastikan file gambar tersedia
        if (!file_exists(__DIR__ . '/images/' . $image)) {
            echo "Foto tidak ditemukan: $image<br>";
            $skipped++;
            continue;
        }

        // Hindari produk ganda jika script dijalankan ulang
        $existing = $products->findOne([
            'name' => $name,
            'category_id' => $categoryIds[$categoryName]
        ]);

        if ($existing) {
            $skipped++;
            continue;
        }

        $products->insertOne([
            'name' => $name,
            'description' => "Koleksi $name dari FITTARA dengan desain modern dan nyaman digunakan.",
            'price' => 75000,
            'stock' => 20,
            'category_id' => $categoryIds[$categoryName],
            'image' => $image,
            'sizes' => ['S', 'M', 'L', 'XL'],
            'colors' => ['Cream', 'Black', 'Brown'],
            'is_active' => true,
            'is_deleted' => false,
            'created_at' => new MongoDB\BSON\UTCDateTime(),
            'updated_at' => new MongoDB\BSON\UTCDateTime()
        ]);

        $totalAdded++;
    }
}

echo "<h2>Proses Penambahan Produk Selesai!</h2>";
echo "Produk berhasil ditambahkan: $totalAdded<br>";
echo "Produk dilewati: $skipped<br>";
echo "Total produk yang diharapkan: 45";
?>
