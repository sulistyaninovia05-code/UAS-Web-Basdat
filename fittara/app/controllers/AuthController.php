
<?php

class AuthController
{
    private $userModel;
    private $adminConfig;

    public function __construct($userModel, $adminConfig)
    {
        $this->userModel = $userModel;
        $this->adminConfig = $adminConfig;
    }

    public function handleLogin($method, $post)
    {
        $loginType = $post['login_type'] ?? 'customer';
        $email = strtolower(trim($post['email'] ?? ''));
        $message = '';

        if ($method !== 'POST') {
            return [
                'message' => '',
                'email' => $email,
                'loginType' => $loginType
            ];
        }

        $password = $post['password'] ?? '';
        $adminCode = $post['admin_code'] ?? '';

        // Validasi input
        if ($email === '' || $password === '') {
            $message = 'Email dan password wajib diisi.';

        } elseif (!in_array($loginType, ['customer', 'admin'], true)) {
            $message = 'Pilihan login tidak valid.';

        } else {

            // Cari pengguna melalui Model
            $user = $this->userModel->findActiveByEmail($email);

            if (
                !$user ||
                !isset($user['password']) ||
                !password_verify($password, $user['password'])
            ) {
                $message = 'Email atau password salah.';

            } elseif ($loginType === 'admin') {

                // Validasi akun admin
                $validAdminEmail = (
                    $email === strtolower($this->adminConfig['admin_email'])
                );

                $validAdminRole = (
                    isset($user['role']) &&
                    $user['role'] === 'admin'
                );

                $validAdminCode = (
                    isset($this->adminConfig['admin_code_hash']) &&
                    password_verify(
                        $adminCode,
                        $this->adminConfig['admin_code_hash']
                    )
                );

                if (
                    !$validAdminEmail ||
                    !$validAdminRole ||
                    !$validAdminCode
                ) {
                    $message = 'Email, password, atau kode admin salah.';

                } else {
                    $this->createSession($user, 'admin');

                    header('Location: admin.php');
                    exit;
                }

            } else {

                // Validasi akun pelanggan
                if (
                    !isset($user['role']) ||
                    $user['role'] !== 'customer'
                ) {
                    $message = 'Akun tidak dapat masuk sebagai pelanggan.';

                } else {
                    $this->createSession($user, 'customer');

                    header('Location: katalog.php');
                    exit;
                }
            }
        }

        return [
            'message' => $message,
            'email' => $email,
            'loginType' => $loginType
        ];
    }

    private function createSession($user, $role)
    {
        session_regenerate_id(true);

        $_SESSION['user_id'] = (string) $user['_id'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $role;
    }
}
