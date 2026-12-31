<?php
session_start();

$halaman = "pemasukan";
?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <title>Pemasukan | FITTARA</title>

   <link rel="stylesheet" href="css/admin.css">

</head>

<body>

    <?php include 'sidebar.php'; ?>


    <main class="main-content">

        <div class="topbar">

            <div>

                <p class="breadcrumb">
                    ADMIN / KEUANGAN
                </p>

                <h1>Pemasukan Toko</h1>

                <p class="subtitle">
                    Pantau pendapatan penjualan FITTARA.
                </p>

            </div>

        </div>


        <!-- Banner pemasukan -->

        <section class="welcome-banner">

            <div>

                <p class="small-title">
                    TOTAL PENDAPATAN
                </p>

                <h2>Rp 8.450.000</h2>

                <p>
                    Ringkasan pemasukan toko FITTARA.
                </p>

            </div>

            <span class="banner-logo">Rp</span>

        </section>


        <!-- Ringkasan pemasukan -->

        <section class="summary-grid">

            <div class="summary-card">

                <div class="card-icon">Rp</div>

                <p>Pemasukan Hari Ini</p>

                <h2>Rp 350.000</h2>

                <small>Penjualan hari ini</small>

            </div>


            <div class="summary-card">

                <div class="card-icon">Rp</div>

                <p>Pemasukan Minggu Ini</p>

                <h2>Rp 1.250.000</h2>

                <small>Penjualan minggu ini</small>

            </div>


            <div class="summary-card">

                <div class="card-icon">Rp</div>

                <p>Pemasukan Bulan Ini</p>

                <h2>Rp 3.200.000</h2>

                <small>Penjualan bulan ini</small>

            </div>


            <div class="summary-card">

                <div class="card-icon">▣</div>

                <p>Transaksi Berhasil</p>

                <h2>38</h2>

                <small>Pesanan selesai</small>

            </div>

        </section>


        <!-- Riwayat pemasukan -->

        <div class="panel">

            <div class="panel-heading">

                <div>

                    <h3>Riwayat Pemasukan</h3>

                    <p>Transaksi penjualan FITTARA</p>

                </div>

            </div>


            <table>

                <thead>

                    <tr>

                        <th>No</th>
                        <th>Kode Pesanan</th>
                        <th>Pelanggan</th>
                        <th>Tanggal</th>
                        <th>Total</th>
                        <th>Status</th>

                    </tr>

                </thead>


                <tbody>

                    <tr>

                        <td>1</td>
                        <td>#FIT001</td>
                        <td>Aulia</td>
                        <td>01 Des 2026</td>
                        <td>Rp 189.000</td>

                        <td>
                            <span class="status selesai">
                                Berhasil
                            </span>
                        </td>

                    </tr>


                    <tr>

                        <td>2</td>
                        <td>#FIT002</td>
                        <td>Nadia</td>
                        <td>02 Des 2026</td>
                        <td>Rp 219.000</td>

                        <td>
                            <span class="status selesai">
                                Berhasil
                            </span>
                        </td>

                    </tr>


                    <tr>

                        <td>3</td>
                        <td>#FIT003</td>
                        <td>Putri</td>
                        <td>03 Des 2026</td>
                        <td>Rp 249.000</td>

                        <td>
                            <span class="status selesai">
                                Berhasil
                            </span>
                        </td>

                    </tr>

                </tbody>

            </table>

        </div>

    </main>

</body>
</html>