
<?php
require_once __DIR__ . '/../config/database.php';

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($name === '' || $email === '' || $password === '') {
        $message = 'Semua kolom wajib diisi.';
        $messageType = 'error';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Format email tidak valid.';
        $messageType = 'error';

    } elseif (strlen($password) < 8) {
        $message = 'Password minimal 8 karakter.';
        $messageType = 'error';

    } elseif ($password !== $confirmPassword) {
        $message = 'Konfirmasi password tidak cocok.';
        $messageType = 'error';

    } elseif ($users->countDocuments(['email' => $email]) > 0) {
        $message = 'Email sudah terdaftar.';
        $messageType = 'error';

    } else {
        $users->insertOne([
            'name' => $name,
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'phone' => '',
            'role' => 'customer',
            'created_at' => new MongoDB\BSON\UTCDateTime(),
            'is_active' => true
        ]);

        $message = 'Registrasi berhasil! Silakan login.';
        $messageType = 'success';
    }
}
?>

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
