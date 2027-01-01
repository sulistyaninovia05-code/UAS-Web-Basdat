
<?php

require_once __DIR__ . '/../vendor/autoload.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

require_once __DIR__ . '/../app/models/User.php';
require_once __DIR__ . '/../app/controllers/RegisterController.php';

$userModel = new User($users);

$registerController = new RegisterController($userModel);

$result = $registerController->handleRegister(
    $_SERVER['REQUEST_METHOD'],
    $_POST
);

$message = $result['message'];
$messageType = $result['messageType'];

require __DIR__ . '/../views/auth/register.php';
