<?php

try {
    // Memanggil konfigurasi database
    require_once __DIR__ . '/../config/database.php';

    // Menguji koneksi langsung ke server MongoDB
    $result = $client
        ->selectDatabase('admin')
        ->command(['ping' => 1]);

    echo "Koneksi MongoDB berhasil!";

} catch (Throwable $e) {
    error_log("MongoDB Test Error: " . $e->getMessage());

    echo "Koneksi MongoDB gagal. Periksa konfigurasi dan server database.";
}

?>