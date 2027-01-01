<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | FITTARA</title>

   <link rel="stylesheet" href="css/register.css">
</head>
<body>

<div class="auth-container">

    <div class="auth-image">
        <div class="auth-image-text">
            <h1>FITTARA</h1>
            <p>Fashion for Every Woman</p>
        </div>
    </div>

    <div class="auth-form">

        <a href="index.php" class="auth-logo">FITTARA.</a>

        <h2>Buat Akun Baru</h2>

        <p class="auth-description">
            Daftar sekarang dan temukan gaya terbaikmu.
        </p>

        <?php if ($message !== ''): ?>
    <div class="auth-message <?= $messageType ?>">
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

        <form action="" method="POST">

            <label>Nama Lengkap</label>
            <input
                type="text"
                name="name"
                placeholder="Masukkan nama lengkap"
                required
            >

            <label>Email</label>
            <input
                type="email"
                name="email"
                placeholder="Masukkan email"
                required
            >

            <label>Password</label>
            <input
                type="password"
                name="password"
                placeholder="Buat password"
                required
                minlength="8"
            >

            <label>Konfirmasi Password</label>
            <input
                type="password"
                name="confirm_password"
                placeholder="Ulangi password"
                required
                minlength="8"
            >

            <button type="submit" name="register">
                Daftar Sekarang
            </button>

        </form>

        <p class="auth-switch">
            Sudah punya akun?
            <a href="login.php">Login di sini</a>
        </p>

    </div>

</div>

</body>
</html>
