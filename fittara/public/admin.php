
<?php

require_once __DIR__ . '/../vendor/autoload.php';

session_start();

// ==========================================
// KEAMANAN HALAMAN ADMIN
// ==========================================

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: katalog.php');
    exit;
}

// ==========================================
// KONEKSI MONGODB
// ==========================================

require_once __DIR__ . '/../config/database.php';

$halaman = 'dashboard';

// ==========================================
// FUNGSI FORMAT RUPIAH
// ==========================================

function formatRupiah($angka)
{
    return 'Rp ' . number_format(
        (float) $angka,
        0,
        ',',
        '.'
    );
}

// ==========================================
// 1. TOTAL PRODUK AKTIF
// ==========================================

$totalProduk = $products->countDocuments([
    'is_active' => true,
    'is_deleted' => false
]);

// ==========================================
// 2. TOTAL PESANAN
// ==========================================

$totalPesanan = $orders->countDocuments([]);

// ==========================================
// 3. TOTAL PEMASUKAN
// Hanya pembayaran yang sudah diterima
// ==========================================

$totalPemasukan = 0;

$pesananSudahDibayar = $orders->find([
    'payment_status' => 'Sudah Dibayar'
]);

foreach ($pesananSudahDibayar as $pesanan) {
    $totalPemasukan += (float) ($pesanan['total'] ?? 0);
}

// ==========================================
// 4. PRODUK DENGAN STOK MENIPIS
// Batas stok menipis: 5 atau kurang
// ==========================================

$stokMenipis = $products->find(
    [
        'is_active' => true,
        'is_deleted' => false,
        'stock' => [
            '$lte' => 5
        ]
    ],
    [
        'sort' => [
            'stock' => 1
        ]
    ]
);

$daftarStokMenipis = [];

foreach ($stokMenipis as $produk) {
    $daftarStokMenipis[] = $produk;
}

$totalStokMenipis = count($daftarStokMenipis);

// ==========================================
// 5. PESANAN TERBARU
// ==========================================

$pesananTerbaru = $orders->find(
    [],
    [
        'sort' => [
            'created_at' => -1
        ],
        'limit' => 5
    ]
);

// ==========================================
// FUNGSI MENAMPILKAN STATUS
// ==========================================

function classStatus($status)
{
    switch ($status) {

        case 'Selesai':
            return 'selesai';

        case 'Diproses':
            return 'proses';

        case 'Menunggu Pembayaran':
        case 'Menunggu Konfirmasi':
        case 'Menunggu':
            return 'pending';

        case 'Dibatalkan':
            return 'dibatalkan';

        default:
            return 'pending';
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Dashboard Admin | FITTARA</title>

    <link rel="stylesheet" href="css/admin.css">

</head>

<body>

    <!-- SIDEBAR -->
    <?php include __DIR__ . '/sidebar.php'; ?>


    <!-- ISI DASHBOARD -->
    <main class="main-content">

        <!-- TOPBAR -->
        <div class="topbar">

            <div>

                <p class="breadcrumb">
                    ADMIN / DASHBOARD
                </p>

                <h1>Dashboard</h1>

                <p class="subtitle">
                    Selamat datang kembali di FITTARA.
                </p>

            </div>


            <div class="admin-profile">

                <div class="avatar">A</div>

                <div>

                    <strong>
                        <?= htmlspecialchars(
                            $_SESSION['name'] ?? 'Admin FITTARA'
                        ) ?>
                    </strong>

                    <small>Store Management</small>

                </div>

            </div>

        </div>


        <!-- BANNER -->
        <section class="welcome-banner">

            <div>

                <p class="small-title">
                    FITTARA STORE
                </p>

                <h2>
                    Find your fit.<br>
                    Find your style.
                </h2>

                <p>
                    Kelola produk, pesanan, dan perkembangan
                    toko dalam satu tempat.
                </p>

            </div>

            <span class="banner-logo">F.</span>

        </section>


        <!-- RINGKASAN TOKO -->
        <h2 class="section-title">
            Ringkasan Toko
        </h2>


        <section class="summary-grid">

            <!-- TOTAL PRODUK -->
            <div class="summary-card">

                <div class="card-icon">▤</div>

                <p>Total Produk</p>

                <h2>
                    <?= number_format($totalProduk) ?>
                </h2>

                <small>
                    Seluruh produk aktif
                </small>

            </div>


            <!-- TOTAL PESANAN -->
            <div class="summary-card">

                <div class="card-icon">▣</div>

                <p>Total Pesanan</p>

                <h2>
                    <?= number_format($totalPesanan) ?>
                </h2>

                <small>
                    Seluruh pesanan pelanggan
                </small>

            </div>


            <!-- TOTAL PEMASUKAN -->
            <div class="summary-card">

                <div class="card-icon">Rp</div>

                <p>Total Pemasukan</p>

                <h2>
                    <?= formatRupiah($totalPemasukan) ?>
                </h2>

                <small>
                    Pembayaran sudah diterima
                </small>

            </div>


            <!-- STOK MENIPIS -->
            <div class="summary-card">

                <div class="card-icon">!</div>

                <p>Stok Menipis</p>

                <h2>
                    <?= number_format($totalStokMenipis) ?> Produk
                </h2>

                <small>
                    Stok 5 atau kurang
                </small>

            </div>

        </section>


        <!-- BAGIAN BAWAH DASHBOARD -->
        <section class="dashboard-bottom">


            <!-- PESANAN TERBARU -->
            <div class="panel">

                <div class="panel-heading">

                    <div>

                        <h3>Pesanan Terbaru</h3>

                        <p>
                            Aktivitas pembelian pelanggan
                        </p>

                    </div>

                    <a href="pesanan.php">
                        Lihat semua →
                    </a>

                </div>


                <table>

                    <thead>

                        <tr>

                            <th>Pesanan</th>

                            <th>Pelanggan</th>

                            <th>Total</th>

                            <th>Status</th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php

                        $adaPesanan = false;

                        foreach ($pesananTerbaru as $pesanan):

                            $adaPesanan = true;

                            $idPesanan = (string) $pesanan['_id'];

                            $namaPelanggan =
                                $pesanan['shipping_address']['recipient']
                                ?? 'Pelanggan';

                            $totalPesananItem =
                                (float) ($pesanan['total'] ?? 0);

                            $statusPesanan =
                                $pesanan['status'] ?? 'Menunggu';

                        ?>

                            <tr>

                                <td>
                                    #<?= htmlspecialchars(
                                        substr($idPesanan, -8)
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        (string) $namaPelanggan
                                    ) ?>
                                </td>

                                <td>
                                    <?= formatRupiah(
                                        $totalPesananItem
                                    ) ?>
                                </td>

                                <td>

                                    <span class="status <?= classStatus(
                                        $statusPesanan
                                    ) ?>">

                                        <?= htmlspecialchars(
                                            $statusPesanan
                                        ) ?>

                                    </span>

                                </td>

                            </tr>

                        <?php endforeach; ?>


                        <?php if (!$adaPesanan): ?>

                            <tr>

                                <td colspan="4"
                                    style="text-align:center; padding:25px;">

                                    Belum ada pesanan pelanggan.

                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>


            <!-- STOK MENIPIS -->
            <div class="panel">

                <div class="panel-heading">

                    <div>

                        <h3>Stok Menipis</h3>

                        <p>
                            Segera perbarui persediaan
                        </p>

                    </div>

                </div>


                <?php if (empty($daftarStokMenipis)): ?>

                    <div class="stock-item">

                        <span>
                            Semua stok produk masih aman.
                        </span>

                    </div>

                <?php else: ?>

                    <?php foreach (
                        array_slice($daftarStokMenipis, 0, 5)
                        as $produk
                    ): ?>

                        <div class="stock-item">

                            <span>
                                <?= htmlspecialchars(
                                    $produk['name'] ?? 'Produk'
                                ) ?>
                            </span>

                            <strong>
                                <?= (int) ($produk['stock'] ?? 0) ?>
                                pcs
                            </strong>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>


                <a href="stok.php" class="text-link">
                    Kelola stok →
                </a>

            </div>

        </section>

    </main>

</body>

</html>
