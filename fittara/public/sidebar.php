<aside class="sidebar">

    <!-- Logo -->
    <div class="brand">

        <h2>FITTARA<span>.</span></h2>

        <p>STORE MANAGEMENT</p>

    </div>


    <!-- Menu utama -->
    <div class="menu-group">

        <p class="menu-title">OVERVIEW</p>

        <a href="admin.php"
           class="<?= $halaman == 'dashboard' ? 'active' : '' ?>">

            <span class="menu-icon">⌂</span>
            Dashboard

        </a>

    </div>


    <!-- Menu produk -->
    <div class="menu-group">

        <p class="menu-title">MASTER DATA</p>

        <a href="produk.php"
           class="<?= $halaman == 'produk' ? 'active' : '' ?>">

            <span class="menu-icon">▤</span>
            Data Produk

        </a>


        <a href="kategori.php"
           class="<?= $halaman == 'kategori' ? 'active' : '' ?>">

            <span class="menu-icon">◇</span>
            Kategori

        </a>


        <a href="stok.php"
           class="<?= $halaman == 'stok' ? 'active' : '' ?>">

            <span class="menu-icon">▣</span>
            Stok Barang

        </a>

    </div>


    <!-- Menu transaksi -->
    <div class="menu-group">

        <p class="menu-title">TRANSAKSI</p>

        <a href="pesanan.php"
           class="<?= $halaman == 'pesanan' ? 'active' : '' ?>">

            <span class="menu-icon">▢</span>
            Pesanan

        </a>


        <a href="pemasukan.php"
           class="<?= $halaman == 'pemasukan' ? 'active' : '' ?>">

            <span class="menu-icon">Rp</span>
            Pemasukan

        </a>


        <a href="laporan.php"
           class="<?= $halaman == 'laporan' ? 'active' : '' ?>">

            <span class="menu-icon">▥</span>
            Laporan Penjualan

        </a>

    </div>


    <!-- Menu bawah -->
    <div class="sidebar-bottom">

        <a href="index.php">
            <span class="menu-icon">←</span>
            Kembali ke Toko
        </a>

        <a href="logout.php" class="logout">
            <span class="menu-icon">↪</span>
            Logout
        </a>

    </div>

</aside>