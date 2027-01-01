
<?php
session_start();

require_once '../config/database.php';

// Memastikan hanya admin yang dapat mengakses halaman
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$halaman = 'laporan';

// Mengambil seluruh data pesanan
$orderList = $orders->find(
    [],
    ['sort' => ['created_at' => -1]]
)->toArray();

// Inisialisasi laporan
$totalPesanan = count($orderList);
$totalPendapatan = 0;
$totalTransaksiBerhasil = 0;
$totalProdukTerjual = 0;

$produkTerlaris = [];
$riwayatPenjualan = [];

// Menghitung laporan dari transaksi yang sudah dibayar
foreach ($orderList as $order) {

    $paymentStatus = $order['payment_status'] ?? 'Belum Dibayar';

    if ($paymentStatus === 'Sudah Dibayar') {

        $totalTransaksiBerhasil++;
        $totalPendapatan += (float) ($order['total'] ?? 0);

        foreach (($order['items'] ?? []) as $item) {

            $namaProduk = $item['name'] ?? 'Produk';
            $jumlah = (int) ($item['quantity'] ?? 0);
            $harga = (float) ($item['price'] ?? 0);

            $totalProdukTerjual += $jumlah;

            if (!isset($produkTerlaris[$namaProduk])) {
                $produkTerlaris[$namaProduk] = [
                    'nama' => $namaProduk,
                    'jumlah' => 0,
                    'pendapatan' => 0
                ];
            }

            $produkTerlaris[$namaProduk]['jumlah'] += $jumlah;
            $produkTerlaris[$namaProduk]['pendapatan'] += $harga * $jumlah;
        }

        $riwayatPenjualan[] = $order;
    }
}

// Mengurutkan produk berdasarkan jumlah terjual
usort($produkTerlaris, function ($a, $b) {
    return $b['jumlah'] <=> $a['jumlah'];
});

// Fungsi format rupiah
function rupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// Mengubah tanggal MongoDB menjadi tanggal Indonesia
function tanggalIndonesia($tanggal) {
    if ($tanggal instanceof MongoDB\BSON\UTCDateTime) {
        return $tanggal->toDateTime()
            ->setTimezone(new DateTimeZone('Asia/Jakarta'))
            ->format('d-m-Y H:i');
    }

    return '-';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan | FITTARA</title>
    <link rel="stylesheet" href="css/admin.css">

    <style>
        .laporan-container {
            padding: 25px;
        }

        .laporan-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }

        .laporan-header h1 {
            color: #4B2E24;
            margin-bottom: 5px;
        }

        .laporan-header p {
            color: #8D7B70;
        }

        .ringkasan-laporan {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-bottom: 25px;
        }

        .laporan-card {
            background: #fff;
            border: 1px solid #EDE5DB;
            border-radius: 12px;
            padding: 20px;
        }

        .laporan-card p {
            color: #8D7B70;
            font-size: 13px;
            margin-bottom: 12px;
        }

        .laporan-card h2 {
            color: #4B2E24;
            font-size: 22px;
        }

        .laporan-section {
            background: #fff;
            border: 1px solid #EDE5DB;
            border-radius: 12px;
            padding: 22px;
            margin-bottom: 25px;
            overflow-x: auto;
        }

        .laporan-section h3 {
            color: #4B2E24;
            margin-bottom: 18px;
        }

        .tabel-laporan {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
        }

        .tabel-laporan th,
        .tabel-laporan td {
            padding: 13px;
            border-bottom: 1px solid #EDE5DB;
            text-align: left;
            font-size: 13px;
        }

        .tabel-laporan th {
            background: #FAF7F2;
            color: #4B2E24;
        }

        .status-lunas {
            color: #287A48;
            font-weight: 600;
        }

        .btn-cetak {
            background: #795548;
            color: white;
            border: none;
            border-radius: 7px;
            padding: 11px 18px;
            cursor: pointer;
        }

        .btn-cetak:hover {
            background: #4B2E24;
        }

        .kosong {
            text-align: center;
            color: #8D7B70;
            padding: 25px;
        }

        @media (max-width: 900px) {
            .ringkasan-laporan {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 550px) {
            .ringkasan-laporan {
                grid-template-columns: 1fr;
            }
        }

        @media print {
            .btn-cetak,
            aside,
            .sidebar {
                display: none !important;
            }

            .laporan-container {
                padding: 0;
            }
        }
    </style>
</head>

<body>

<?php include 'sidebar.php'; ?>

<main class="main-content">
    <div class="laporan-container">

        <div class="laporan-header">
            <div>
                <h1>Laporan Penjualan</h1>
                <p>Ringkasan dan analisis penjualan produk FITTARA.</p>
            </div>

            <button class="btn-cetak" onclick="window.print()">
                Cetak Laporan
            </button>
        </div>

        <!-- RINGKASAN PENJUALAN -->
        <div class="ringkasan-laporan">

            <div class="laporan-card">
                <p>Total Pendapatan</p>
                <h2><?= rupiah($totalPendapatan); ?></h2>
            </div>

            <div class="laporan-card">
                <p>Total Pesanan</p>
                <h2><?= $totalPesanan; ?></h2>
            </div>

            <div class="laporan-card">
                <p>Transaksi Berhasil</p>
                <h2><?= $totalTransaksiBerhasil; ?></h2>
            </div>

            <div class="laporan-card">
                <p>Produk Terjual</p>
                <h2><?= $totalProdukTerjual; ?></h2>
            </div>

        </div>

        <!-- PRODUK TERLARIS -->
        <section class="laporan-section">
            <h3>Produk Terlaris</h3>

            <table class="tabel-laporan">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Produk</th>
                        <th>Jumlah Terjual</th>
                        <th>Total Pendapatan</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (empty($produkTerlaris)): ?>
                        <tr>
                            <td colspan="4" class="kosong">
                                Belum ada data produk terjual.
                            </td>
                        </tr>
                    <?php else: ?>

                        <?php foreach ($produkTerlaris as $index => $produk): ?>
                            <tr>
                                <td><?= $index + 1; ?></td>
                                <td><?= htmlspecialchars($produk['nama']); ?></td>
                                <td><?= $produk['jumlah']; ?></td>
                                <td><?= rupiah($produk['pendapatan']); ?></td>
                            </tr>
                        <?php endforeach; ?>

                    <?php endif; ?>
                </tbody>
            </table>
        </section>

        <!-- RIWAYAT PENJUALAN -->
        <section class="laporan-section">
            <h3>Riwayat Transaksi Penjualan</h3>

            <table class="tabel-laporan">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>ID Pesanan</th>
                        <th>Tanggal</th>
                        <th>Total Pembayaran</th>
                        <th>Metode Pembayaran</th>
                        <th>Status Pesanan</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (empty($riwayatPenjualan)): ?>

                        <tr>
                            <td colspan="6" class="kosong">
                                Belum ada transaksi yang berhasil dibayar.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($riwayatPenjualan as $index => $order): ?>
                            <tr>
                                <td><?= $index + 1; ?></td>

                                <td>
                                    <?= htmlspecialchars(
                                        isset($order['_id'])
                                        ? (string) $order['_id']
                                        : '-'
                                    ); ?>
                                </td>

                                <td>
                                    <?= tanggalIndonesia($order['created_at'] ?? null); ?>
                                </td>

                                <td>
                                    <?= rupiah((float) ($order['total'] ?? 0)); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $order['payment_method'] ?? '-'
                                    ); ?>
                                </td>

                                <td class="status-lunas">
                                    <?= htmlspecialchars($order['status'] ?? '-'); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    <?php endif; ?>
                </tbody>
            </table>
        </section>

    </div>
</main>

</body>
</html>
