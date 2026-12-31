<?php

require_once __DIR__ . '/../../vendor/autoload.php';

session_start();

// Pastikan pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

// Pastikan hanya admin yang bisa masuk
if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../katalog.php');
    exit;
}

$halaman = "dashboard";

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Dashboard Admin | FITTARA</title>

    <link rel="stylesheet" href="admin.css">

</head>

<body>

    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Isi Dashboard -->
    <main class="main-content">

        <div class="topbar">

            <div>
                <p class="breadcrumb">ADMIN / DASHBOARD</p>

                <h1>Dashboard</h1>

                <p class="subtitle">
                    Selamat datang kembali di FITTARA.
                </p>
            </div>

            <div class="admin-profile">
                <div class="avatar">A</div>

                <div>
                    <strong>Admin FITTARA</strong>
                    <small>Store Management</small>
                </div>
            </div>

        </div>


        <!-- Banner -->
        <section class="welcome-banner">

            <div>
                <p class="small-title">
                    FITTARA STORE
                </p>

                <h2>Find your fit.<br>
                    Find your style.</h2>

                <p>
                    Kelola produk, pesanan, dan perkembangan
                    toko dalam satu tempat.
                </p>
            </div>

            <span class="banner-logo">F.</span>

        </section>


        <!-- Ringkasan -->
        <h2 class="section-title">
            Ringkasan Toko
        </h2>

        <section class="summary-grid">

            <div class="summary-card">

                <div class="card-icon">▤</div>

                <p>Total Produk</p>

                <h2>48</h2>

                <small>Seluruh produk aktif</small>

            </div>


            <div class="summary-card">

                <div class="card-icon">▣</div>

                <p>Total Pesanan</p>

                <h2>125</h2>

                <small>Pesanan pelanggan</small>

            </div>


            <div class="summary-card">

                <div class="card-icon">Rp</div>

                <p>Total Pemasukan</p>

                <h2>Rp 8.450.000</h2>

                <small>Pendapatan toko</small>

            </div>


            <div class="summary-card">

                <div class="card-icon">!</div>

                <p>Stok Menipis</p>

                <h2>6 Produk</h2>

                <small>Perlu diperhatikan</small>

            </div>

        </section>


        <!-- Bagian bawah dashboard -->
        <section class="dashboard-bottom">

            <div class="panel">

                <div class="panel-heading">

                    <div>
                        <h3>Pesanan Terbaru</h3>

                        <p>Aktivitas pembelian pelanggan</p>
                    </div>

                    <a href="pesanan.php">Lihat semua →</a>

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

                        <tr>
                            <td>#FIT001</td>
                            <td>Aulia</td>
                            <td>Rp 189.000</td>
                            <td>
                                <span class="status selesai">
                                    Selesai
                                </span>
                            </td>
                        </tr>

                        <tr>
                            <td>#FIT002</td>
                            <td>Nadia</td>
                            <td>Rp 219.000</td>
                            <td>
                                <span class="status proses">
                                    Diproses
                                </span>
                            </td>
                        </tr>

                        <tr>
                            <td>#FIT003</td>
                            <td>Putri</td>
                            <td>Rp 249.000</td>
                            <td>
                                <span class="status pending">
                                    Pending
                                </span>
                            </td>
                        </tr>

                    </tbody>

                </table>

            </div>


            <div class="panel">

                <div class="panel-heading">
                    <div>
                        <h3>Stok Menipis</h3>
                        <p>Segera perbarui persediaan</p>
                    </div>
                </div>

                <div class="stock-item">
                    <span>Blouse Casual</span>
                    <strong>3 pcs</strong>
                </div>

                <div class="stock-item">
                    <span>Kemeja Oversize</span>
                    <strong>5 pcs</strong>
                </div>

                <div class="stock-item">
                    <span>Tunik Elegant</span>
                    <strong>2 pcs</strong>
                </div>

                <a href="stok.php" class="text-link">
                    Kelola stok →
                </a>

            </div>

        </section>

    </main>

</body>
</html>