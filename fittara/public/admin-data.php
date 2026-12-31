<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* DATA BARANG */
if (!isset($_SESSION['data_produk'])) {
    $_SESSION['data_produk'] = [
        [
            'id' => 1,
            'nama' => 'Blouse Coklat',
            'kategori' => 'Blouse',
            'harga' => 125000,
            'stok' => 15,
            'gambar' => ''
        ],
        [
            'id' => 2,
            'nama' => 'Tunik Cream',
            'kategori' => 'Tunik',
            'harga' => 145000,
            'stok' => 8,
            'gambar' => ''
        ],
        [
            'id' => 3,
            'nama' => 'Kemeja Wanita',
            'kategori' => 'Kemeja',
            'harga' => 110000,
            'stok' => 4,
            'gambar' => ''
        ]
    ];
}

/* DATA KATEGORI */
if (!isset($_SESSION['data_kategori'])) {
    $_SESSION['data_kategori'] = [
        'Blouse',
        'Tunik',
        'Kemeja',
        'Outer',
        'Dress'
    ];
}

/* DATA PESANAN */
if (!isset($_SESSION['data_pesanan'])) {
    $_SESSION['data_pesanan'] = [
        [
            'id' => 'ORD001',
            'nama' => 'Aisyah',
            'produk' => 'Blouse Coklat',
            'jumlah' => 2,
            'total' => 250000,
            'tanggal' => '2026-12-29',
            'status' => 'Menunggu'
        ],
        [
            'id' => 'ORD002',
            'nama' => 'Nabila',
            'produk' => 'Tunik Cream',
            'jumlah' => 1,
            'total' => 145000,
            'tanggal' => '2026-12-30',
            'status' => 'Selesai'
        ],
        [
            'id' => 'ORD003',
            'nama' => 'Putri',
            'produk' => 'Kemeja Wanita',
            'jumlah' => 1,
            'total' => 110000,
            'tanggal' => '2026-12-31',
            'status' => 'Diproses'
        ]
    ];
}

function rupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function aman($teks) {
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

function totalPemasukan() {
    $total = 0;

    foreach ($_SESSION['data_pesanan'] as $pesanan) {
        if ($pesanan['status'] === 'Selesai') {
            $total += $pesanan['total'];
        }
    }

    return $total;
}
?>