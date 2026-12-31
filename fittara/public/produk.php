<?php
session_start();

$halaman = "produk";
?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <title>Data Produk | FITTARA</title>

    <link rel="stylesheet" href="admin.css">

</head>

<body>

    <?php include 'sidebar.php'; ?>


    <main class="main-content">

        <div class="topbar">

            <div>

                <p class="breadcrumb">
                    ADMIN / DATA PRODUK
                </p>

                <h1>Data Produk</h1>

                <p class="subtitle">
                    Kelola koleksi pakaian FITTARA.
                </p>

            </div>


            <a href="tambah-produk.php"
               class="btn-primary">

                + Tambah Produk

            </a>

        </div>


        <div class="panel">

            <div class="panel-heading">

                <div>

                    <h3>Daftar Produk</h3>

                    <p>Seluruh koleksi pakaian</p>

                </div>

            </div>


            <table>

                <thead>

                    <tr>

                        <th>No</th>
                        <th>Nama Produk</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th>Aksi</th>

                    </tr>

                </thead>


                <tbody>

                    <tr>

                        <td>1</td>

                        <td>Blouse Casual</td>

                        <td>Blouse</td>

                        <td>Rp 189.000</td>

                        <td>20</td>

                        <td>

                            <a href="edit-produk.php?id=1"
                               class="btn-edit">

                                Edit

                            </a>

                            <a href="hapus-produk.php?id=1"
                               class="btn-delete">

                                Hapus

                            </a>

                        </td>

                    </tr>


                    <tr>

                        <td>2</td>

                        <td>Kemeja Oversize</td>

                        <td>Kemeja</td>

                        <td>Rp 219.000</td>

                        <td>15</td>

                        <td>

                            <a href="edit-produk.php?id=2"
                               class="btn-edit">

                                Edit

                            </a>

                            <a href="hapus-produk.php?id=2"
                               class="btn-delete">

                                Hapus

                            </a>

                        </td>

                    </tr>


                    <tr>

                        <td>3</td>

                        <td>Tunik Elegant</td>

                        <td>Tunik</td>

                        <td>Rp 249.000</td>

                        <td>8</td>

                        <td>

                            <a href="edit-produk.php?id=3"
                               class="btn-edit">

                                Edit

                            </a>

                            <a href="hapus-produk.php?id=3"
                               class="btn-delete">

                                Hapus

                            </a>

                        </td>

                    </tr>


                    <tr>

                        <td>4</td>

                        <td>Sweater Knit</td>

                        <td>Sweater</td>

                        <td>Rp 199.000</td>

                        <td>12</td>

                        <td>

                            <a href="edit-produk.php?id=4"
                               class="btn-edit">

                                Edit

                            </a>

                            <a href="hapus-produk.php?id=4"
                               class="btn-delete">

                                Hapus

                            </a>

                        </td>

                    </tr>


                </tbody>

            </table>

        </div>

    </main>

</body>
</html>