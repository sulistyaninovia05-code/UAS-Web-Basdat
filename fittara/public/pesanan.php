
<?php
session_start();

if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';

// Ambil pesanan yang sudah selesai dan pembayarannya sudah diterima
$orderList = $orders->find([
    'status' => 'Selesai',
    'payment_status' => 'Sudah Dibayar'
], [
    'sort' => ['created_at' => -1]
])->toArray();

$totalPemasukan = 0;
$totalTransaksi = count($orderList);
$pemasukanBulanIni = 0;

$awalBulan = new DateTime('first day of this month 00:00:00');
$awalBulan->setTime(0, 0, 0);
$awalBulanTimestamp = $awalBulan->getTimestamp();

foreach ($orderList as $order) {
    $total = (float) ($order['total'] ?? 0);
    $totalPemasukan += $total;

    $createdAt = $order['created_at'] ?? null;

    if ($createdAt instanceof MongoDB\BSON\UTCDateTime) {
        $tanggal = $createdAt->toDateTime()->getTimestamp();

        if ($tanggal >= $awalBulanTimestamp) {
            $pemasukanBulanIni += $total;
        }
    }
}

function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function tanggalIndonesia($tanggal) {
    if ($tanggal instanceof MongoDB\BSON\UTCDateTime) {
        return $tanggal->toDateTime()
            ->setTimezone(new DateTimeZone('Asia/Jakarta'))
            ->format('d-m-Y H:i');
    }
    return '-';
}

$halaman = 'pemasukan';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemasukan - FITTARA Admin</title>
    <link rel="stylesheet" href="css/admin.css">

    <style>
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .summary-card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            border: 1px solid #EDE5DB;
        }

        .summary-card h3 {
            font-size: 14px;
            color: #8D7B70;
            margin-bottom: 12px;
        }

        .summary-card .amount {
            font-size: 23px;
            font-weight: 700;
            color: #4B2E24;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        .table-wrapper table {
            width: 100%;
            border-collapse: collapse;
        }

        .table-wrapper th,
        .table-wrapper td {
            padding: 13px;
            text-align: left;
            border-bottom: 1px solid #EDE5DB;
            white-space: nowrap;
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">

    <div class="topbar">
        <h2>Pemasukan</h2>
    </div>

    <div class="breadcrumb">
        Dashboard / Pemasukan
    </div>

    <h2>Ringkasan Pemasukan</h2>
    <p class="subtitle">
        Informasi pemasukan dari transaksi FITTARA yang telah selesai.
    </p>

    <div class="summary-grid">

        <div class="summary-card">
            <h3>Total Pemasukan</h3>
            <div class="amount">
                <?= rupiah($totalPemasukan); ?>
            </div>
        </div>

        <div class="summary-card">
            <h3>Pemasukan Bulan Ini</h3>
            <div class="amount">
                <?= rupiah($pemasukanBulanIni); ?>
            </div>
        </div>

        <div class="summary-card">
            <h3>Total Transaksi Berhasil</h3>
            <div class="amount">
                <?= $totalTransaksi; ?> transaksi
            </div>
        </div>

    </div>

    <div class="panel">

        <div class="panel-heading">
            <h3>Riwayat Pemasukan</h3>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>ID Pesanan</th>
                        <th>Tanggal</th>
                        <th>Nama Penerima</th>
                        <th>Metode Pembayaran</th>
                        <th>Total Pemasukan</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (empty($orderList)): ?>

                        <tr>
                            <td colspan="6" style="text-align:center;">
                                Belum ada pemasukan yang tercatat.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($orderList as $index => $order): ?>

                            <tr>
                                <td><?= $index + 1; ?></td>

                                <td>
                                    <?= htmlspecialchars(
                                        (string)($order['_id'] ?? '-')
                                    ); ?>
                                </td>

                                <td>
                                    <?= tanggalIndonesia(
                                        $order['created_at'] ?? null
                                    ); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $order['shipping_address']['recipient'] ?? '-'
                                    ); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $order['payment_method'] ?? '-'
                                    ); ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= rupiah($order['total'] ?? 0); ?>
                                    </strong>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

</div>

</body>
</html>
