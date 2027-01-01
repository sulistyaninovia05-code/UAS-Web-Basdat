
<?php

class RegisterController
{
    private $userModel;

    public function __construct($userModel)
    {
        $this->userModel = $userModel;
    }

    public function handleRegister($method, $post)
    {
        $message = '';
        $messageType = '';

        if ($method !== 'POST') {
            return [
                'message' => '',
                'messageType' => ''
            ];
        }

        $name = trim($post['name'] ?? '');
        $email = strtolower(trim($post['email'] ?? ''));
        $password = $post['password'] ?? '';
        $confirmPassword = $post['confirm_password'] ?? '';

        if ($name === '' || $email === '' || $password === '') {

            $message = 'Semua kolom wajib diisi.';
            $messageType = 'error';

        } elseif (strlen($name) > 100) {

            $message = 'Nama maksimal 100 karakter.';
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

        } elseif ($this->userModel->emailExists($email)) {

            $message = 'Email sudah terdaftar.';
            $messageType = 'error';

        } else {

            try {

                $this->userModel->createCustomer(
                    $name,
                    $email,
                    $password
                );

                $message = 'Registrasi berhasil! Silakan login.';
                $messageType = 'success';

            } catch (Throwable $e) {

                error_log('Register error: ' . $e->getMessage());

                $message = 'Registrasi gagal. Silakan coba kembali.';
                $messageType = 'error';
            }
        }

        return [
            'message' => $message,
            'messageType' => $messageType
        ];
    }
}
