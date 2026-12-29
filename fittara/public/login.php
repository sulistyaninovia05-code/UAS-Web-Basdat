
<?php
session_start();

require_once __DIR__ . '/../config/database.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $message = 'Email dan password wajib diisi.';

    } else {

        $user = $users->findOne([
            'email' => $email,
            'is_active' => true
        ]);

        if ($user && password_verify($password, $user['password'])) {

            session_regenerate_id(true);

            $_SESSION['user_id'] = (string) $user['_id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'admin') {
    header('Location: admin/dashboard.php');
} else {
    header('Location: katalog.php');
}

            exit;

        } else {
            $message = 'Email atau password salah.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | FITTARA</title>

    <link rel="stylesheet" href="css/auth.css">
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

        <h2>Masuk ke Akunmu</h2>
        <p class="auth-description">
            Belanja lebih mudah dan personal di FITTARA.
        </p>

        <?php if ($message !== ''): ?>
    <div class="auth-message error">
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

        <form action="" method="POST">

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
                placeholder="Masukkan password"
                required
            >

            <div class="forgot-password">
                <a href="#">Lupa password?</a>
            </div>

            <button type="submit" name="login">
                Login
            </button>

        </form>

        <div class="auth-divider">atau</div>

        <button type="button" class="google-button">
            Login dengan Google
        </button>

        <p class="auth-switch">
            Belum punya akun?
            <a href="register.php">Daftar di sini</a>
        </p>

    </div>

</div>

</body>
</html>
