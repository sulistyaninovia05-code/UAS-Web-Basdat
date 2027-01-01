<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Login | FITTARA</title>

    <link rel="stylesheet" href="css/auth.css">

    <style>

        .login-type {
            display: flex;
            gap: 12px;
            margin: 20px 0;
        }

        .login-type label {
            flex: 1;
            padding: 13px;
            border: 1px solid #ded2c8;
            border-radius: 9px;
            cursor: pointer;
            text-align: center;
            font-size: 14px;
        }

        .login-type input {
            margin-right: 6px;
            accent-color: #94745e;
        }

        .admin-code-field {
            display: none;
            margin-top: 15px;
        }

        .admin-code-field.active {
            display: block;
        }

        .admin-code-field input {
            width: 100%;
            box-sizing: border-box;
            margin-top: 8px;
        }

        .auth-message {
            margin: 15px 0;
            padding: 12px;
            border-radius: 8px;
            font-size: 14px;
        }

        .auth-message.error {
            background: #fff0f0;
            color: #a33b3b;
        }

    </style>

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

        <a href="index.php" class="auth-logo">
            FITTARA.
        </a>

        <h2>Masuk ke Akunmu</h2>

        <p class="auth-description">
            Selamat datang kembali di FITTARA.
        </p>


        <?php if ($message !== ''): ?>

            <div class="auth-message error">
                <?= htmlspecialchars($message) ?>
            </div>

        <?php endif; ?>


        <form action="" method="POST">

            <label>Masuk Sebagai</label>

            <div class="login-type">

                <label>

                    <input
                        type="radio"
                        name="login_type"
                        value="customer"
                        <?= $loginType === 'customer' ? 'checked' : '' ?>
                        onchange="toggleAdminCode()"
                    >

                    Pelanggan

                </label>


                <label>

                    <input
                        type="radio"
                        name="login_type"
                        value="admin"
                        <?= $loginType === 'admin' ? 'checked' : '' ?>
                        onchange="toggleAdminCode()"
                    >

                    Admin

                </label>

            </div>


            <label for="email">
                Email
            </label>

            <input
                type="email"
                id="email"
                name="email"
                placeholder="Masukkan email"
                value="<?= htmlspecialchars($email) ?>"
                required
            >


            <label for="password">
                Password
            </label>

            <input
                type="password"
                id="password"
                name="password"
                placeholder="Masukkan password"
                required
            >


            <div
                class="admin-code-field <?= $loginType === 'admin' ? 'active' : '' ?>"
                id="adminCodeField"
            >

                <label for="admin_code">
                    Kode Khusus Admin
                </label>

                <input
                    type="password"
                    id="admin_code"
                    name="admin_code"
                    placeholder="Masukkan kode khusus admin"
                    autocomplete="off"
                    <?= $loginType === 'admin' ? 'required' : '' ?>
                >

            </div>


            <div class="forgot-password">

                <a href="#">
                    Lupa password?
                </a>

            </div>


            <button type="submit" name="login">
                Masuk ke FITTARA
            </button>

        </form>


        <p class="auth-switch">

            Belum punya akun?

            <a href="register.php">
                Daftar di sini
            </a>

        </p>

    </div>

</div>


<script>

function toggleAdminCode() {

    const selected = document.querySelector(
        'input[name="login_type"]:checked'
    ).value;

    const adminField = document.getElementById(
        'adminCodeField'
    );

    const adminInput = document.getElementById(
        'admin_code'
    );

    if (selected === 'admin') {

        adminField.classList.add('active');

        adminInput.required = true;

    } else {

        adminField.classList.remove('active');

        adminInput.required = false;

        adminInput.value = '';

    }

}

</script>

</body>

</html>
