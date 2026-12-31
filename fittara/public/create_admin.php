
<?php

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/database.php';

$email = 'adminfittara@gmail.com';
$password = '080808';

$result = $users->updateOne(
    ['email' => $email],
    [
        '$set' => [
            'name' => 'Admin FITTARA',
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'admin',
            'is_active' => true
        ]
    ]
);

if ($result->getMatchedCount() > 0) {
    echo 'Password admin berhasil diperbarui!';
} else {
    echo 'Akun admin tidak ditemukan!';
}
