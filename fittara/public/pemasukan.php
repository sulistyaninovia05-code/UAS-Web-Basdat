<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php'); exit;
}
require_once __DIR__ . '/../config/database.php';
use MongoDB\BSON\UTCDateTime;
$halaman = 'pemasukan';

// Pemasukan dicatat ketika pembayaran benar-benar diterima.
// Untuk data lama yang belum memiliki payment_status, jangan diasumsikan lunas.
$orderList = $orders->find(['payment_status' => 'Sudah Dibayar'], ['sort' => ['updated_at' => -1, 'created_at' => -1]])->toArray();
$totalPemasukan = 0;
$pemasukanHariIni = 0;
$pemasukanMingguIni = 0;
$pemasukanBulanIni = 0;
$now = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
$todayStart = $now->setTime(0,0,0)->getTimestamp();
$weekStart = $now->modify('monday this week')->setTime(0,0,0)->getTimestamp();
$monthStart = $now->modify('first day of this month')->setTime(0,0,0)->getTimestamp();
foreach ($orderList as $order) {
    $amount = (float)($order['total'] ?? 0);
    $totalPemasukan += $amount;
    $dateValue = $order['updated_at'] ?? $order['created_at'] ?? null;
    if ($dateValue instanceof UTCDateTime) {
        $timestamp = $dateValue->toDateTime()->getTimestamp();
        if ($timestamp >= $todayStart) $pemasukanHariIni += $amount;
        if ($timestamp >= $weekStart) $pemasukanMingguIni += $amount;
        if ($timestamp >= $monthStart) $pemasukanBulanIni += $amount;
    }
}
$totalTransaksi = count($orderList);
function rupiahMasuk($n) { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
function tanggalMasuk($v) {
    if ($v instanceof UTCDateTime) return $v->toDateTime()->setTimezone(new DateTimeZone('Asia/Jakarta'))->format('d-m-Y H:i');
    return '-';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pemasukan | FITTARA</title><link rel="stylesheet" href="css/admin.css">
<style>
.summary-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:18px;margin:20px 0}.income-card{background:#fff;border:1px solid #EDE5DB;border-radius:12px;padding:20px}.income-card p{color:#8D7B70;margin:0 0 12px}.income-card h2{color:#4B2E24;font-size:22px}.table-wrap{overflow-x:auto}.table-wrap table{width:100%;border-collapse:collapse}.table-wrap th,.table-wrap td{padding:13px;text-align:left;border-bottom:1px solid #EDE5DB;white-space:nowrap}.table-wrap th{background:#FAF7F2;color:#795548}
</style>
</head>
<body>
<?php include __DIR__ . '/sidebar.php'; ?>
<main class="main-content">
    <div class="topbar"><div><p class="breadcrumb">ADMIN / KEUANGAN</p><h1>Pemasukan Toko</h1><p class="subtitle">Pemasukan berdasarkan pembayaran yang sudah diterima.</p></div></div>
    <section class="summary-grid">
        <div class="income-card"><p>Total Pemasukan</p><h2><?= rupiahMasuk($totalPemasukan) ?></h2></div>
        <div class="income-card"><p>Pemasukan Hari Ini</p><h2><?= rupiahMasuk($pemasukanHariIni) ?></h2></div>
        <div class="income-card"><p>Pemasukan Minggu Ini</p><h2><?= rupiahMasuk($pemasukanMingguIni) ?></h2></div>
        <div class="income-card"><p>Pemasukan Bulan Ini</p><h2><?= rupiahMasuk($pemasukanBulanIni) ?></h2></div>
        <div class="income-card"><p>Transaksi Berhasil</p><h2><?= number_format($totalTransaksi) ?></h2></div>
    </section>
    <div class="panel"><div class="panel-heading"><div><h3>Riwayat Pemasukan</h3><p>Hanya transaksi dengan status pembayaran Sudah Dibayar.</p></div></div>
        <div class="table-wrap"><table><thead><tr><th>No.</th><th>Kode Pesanan</th><th>Pelanggan</th><th>Tanggal Pembayaran*</th><th>Metode</th><th>Total</th><th>Status</th></tr></thead><tbody>
        <?php if (!$orderList): ?><tr><td colspan="7" style="text-align:center;padding:25px">Belum ada pembayaran yang tercatat.</td></tr>
        <?php else: foreach ($orderList as $i => $order): $oid=(string)$order['_id']; $date=$order['updated_at'] ?? $order['created_at'] ?? null; ?>
        <tr><td><?= $i+1 ?></td><td>#<?= htmlspecialchars(substr($oid,-8),ENT_QUOTES,'UTF-8') ?></td><td><?= htmlspecialchars($order['shipping_address']['recipient'] ?? 'Pelanggan',ENT_QUOTES,'UTF-8') ?></td><td><?= tanggalMasuk($date) ?></td><td><?= htmlspecialchars($order['payment_method'] ?? '-',ENT_QUOTES,'UTF-8') ?></td><td><strong><?= rupiahMasuk($order['total'] ?? 0) ?></strong></td><td>Sudah Dibayar</td></tr>
        <?php endforeach; endif; ?>
        </tbody></table></div>
        <p style="font-size:12px;color:#8D7B70;margin-top:12px">*Untuk saat ini tanggal pembayaran memakai updated_at saat admin mengubah status. Idealnya nanti gunakan field paid_at khusus.</p>
    </div>
</main>
</body></html>
