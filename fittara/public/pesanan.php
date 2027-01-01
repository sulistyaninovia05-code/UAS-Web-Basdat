<?php
session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;

$halaman = 'pesanan';
$error = '';
$success = '';

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
function rupiahPesanan($value) {
    return 'Rp ' . number_format((float)$value, 0, ',', '.');
}
function tanggalPesanan($value) {
    if ($value instanceof UTCDateTime) {
        return $value->toDateTime()->setTimezone(new DateTimeZone('Asia/Jakarta'))->format('d-m-Y H:i');
    }
    return '-';
}

// Perbarui status pesanan dan pembayaran oleh admin.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_order') {
    $id = trim($_POST['order_id'] ?? '');
    $status = trim($_POST['status'] ?? '');
    $paymentStatus = trim($_POST['payment_status'] ?? '');

    $allowedStatus = ['Menunggu Pembayaran', 'Menunggu Konfirmasi', 'Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'];
    $allowedPayment = ['Belum Dibayar', 'Sudah Dibayar'];

    if (!preg_match('/^[a-f0-9]{24}$/i', $id)) {
        $error = 'ID pesanan tidak valid.';
    } elseif (!in_array($status, $allowedStatus, true) || !in_array($paymentStatus, $allowedPayment, true)) {
        $error = 'Status yang dipilih tidak valid.';
    } else {
        try {
            $orderId = new ObjectId($id);
            $existing = $orders->findOne(['_id' => $orderId]);
            if (!$existing) {
                $error = 'Pesanan tidak ditemukan.';
            } elseif ($status === 'Dibatalkan' && $paymentStatus === 'Sudah Dibayar') {
                $error = 'Pesanan yang dibatalkan tidak dapat ditandai sebagai pembayaran berhasil.';
            } elseif (($existing['payment_method'] ?? '') === 'COD' && $paymentStatus === 'Sudah Dibayar' && $status !== 'Selesai') {
                $error = 'Pembayaran COD baru dapat ditandai lunas setelah pesanan selesai/diterima.';
            } elseif ($status === 'Selesai' && $paymentStatus !== 'Sudah Dibayar') {
                $error = 'Selesaikan pesanan hanya setelah pembayaran diterima. Untuk COD, konfirmasi pembayaran saat barang diterima.';
            } else {
                $orders->updateOne(
                    ['_id' => $orderId],
                    ['$set' => [
                        'status' => $status,
                        'payment_status' => $paymentStatus,
                        'updated_at' => new UTCDateTime()
                    ]]
                );
                header('Location: pesanan.php?updated=1');
                exit;
            }
        } catch (Throwable $ex) {
            $error = 'Gagal memperbarui pesanan: ' . $ex->getMessage();
        }
    }
}

if (isset($_GET['updated'])) $success = 'Status pesanan berhasil diperbarui.';

$orderList = $orders->find([], ['sort' => ['created_at' => -1]])->toArray();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manajemen Pesanan | FITTARA</title>
<link rel="stylesheet" href="css/admin.css">
<style>
.order-table-wrap{overflow-x:auto}.order-table{width:100%;border-collapse:collapse}.order-table th,.order-table td{padding:13px 12px;text-align:left;border-bottom:1px solid #EDE5DB;vertical-align:top}.order-table th{background:#FAF7F2;color:#795548}.order-actions{min-width:245px}.order-actions select{width:100%;padding:9px;margin:4px 0 9px;border:1px solid #EDE5DB;border-radius:7px;background:#fff;color:#49362E}.order-actions button{padding:9px 14px;border:0;border-radius:7px;background:#4B2E24;color:#fff;cursor:pointer}.notice{padding:12px 16px;border-radius:8px;margin-bottom:16px;background:#f5eee6;color:#4B2E24}.detail{margin-top:8px;color:#795548}.detail summary{cursor:pointer}.muted{color:#8D7B70;font-size:13px}
</style>
</head>
<body>
<?php include __DIR__ . '/sidebar.php'; ?>
<main class="main-content">
    <div class="topbar"><div><p class="breadcrumb">ADMIN / TRANSAKSI</p><h1>Manajemen Pesanan</h1><p class="subtitle">Lihat pesanan pelanggan dan perbarui status pesanan serta pembayaran.</p></div></div>
    <?php if ($success): ?><div class="notice"><?= e($success) ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="notice" style="color:#A65C55"><?= e($error) ?></div><?php endif; ?>
    <div class="panel">
        <div class="panel-heading"><div><h3>Daftar Pesanan</h3><p>Seluruh pesanan yang tersimpan di MongoDB.</p></div></div>
        <div class="order-table-wrap"><table class="order-table">
            <thead><tr><th>No.</th><th>ID Pesanan</th><th>Pelanggan</th><th>Tanggal</th><th>Total</th><th>Metode</th><th>Status Pesanan</th><th>Status Pembayaran</th><th>Perbarui</th></tr></thead>
            <tbody>
            <?php if (!$orderList): ?>
                <tr><td colspan="9" style="text-align:center;padding:25px">Belum ada pesanan pelanggan.</td></tr>
            <?php else: foreach ($orderList as $i => $order):
                $oid = (string)$order['_id'];
                $orderStatus = $order['status'] ?? 'Menunggu Konfirmasi';
                $payStatus = $order['payment_status'] ?? 'Belum Dibayar';
                $method = $order['payment_method'] ?? '-';
                $recipient = $order['shipping_address']['recipient'] ?? 'Pelanggan';
            ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td>#<?= e(substr($oid, -8)) ?>
                        <details class="detail"><summary>Detail</summary>
                            <div class="muted">Penerima: <?= e($recipient) ?><br>Telepon: <?= e($order['shipping_address']['phone'] ?? '-') ?><br>Alamat: <?= e($order['shipping_address']['address'] ?? '-') ?></div>
                            <?php if (!empty($order['items'])): ?><ul><?php foreach ($order['items'] as $item): ?><li><?= e($item['name'] ?? 'Produk') ?> — <?= (int)($item['quantity'] ?? 1) ?> pcs (<?= e($item['size'] ?? '-') ?> / <?= e($item['color'] ?? '-') ?>)</li><?php endforeach; ?></ul><?php endif; ?>
                        </details>
                    </td>
                    <td><?= e($recipient) ?></td>
                    <td><?= e(tanggalPesanan($order['created_at'] ?? null)) ?></td>
                    <td><?= rupiahPesanan($order['total'] ?? 0) ?></td>
                    <td><?= e($method) ?></td>
                    <td><?= e($orderStatus) ?></td>
                    <td><?= e($payStatus) ?></td>
                    <td class="order-actions">
                        <form method="POST">
                            <input type="hidden" name="action" value="update_order">
                            <input type="hidden" name="order_id" value="<?= e($oid) ?>">
                            <label class="muted">Status pesanan</label>
                            <select name="status">
                                <?php foreach (['Menunggu Pembayaran','Menunggu Konfirmasi','Diproses','Dikirim','Selesai','Dibatalkan'] as $s): ?>
                                    <option value="<?= e($s) ?>" <?= $orderStatus === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <label class="muted">Status pembayaran</label>
                            <select name="payment_status">
                                <?php foreach (['Belum Dibayar','Sudah Dibayar'] as $p): ?>
                                    <option value="<?= e($p) ?>" <?= $payStatus === $p ? 'selected' : '' ?>><?= e($p) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit">Simpan Perubahan</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table></div>
    </div>
</main>
</body>
</html>
