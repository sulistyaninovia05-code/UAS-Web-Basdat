<?php

require_once __DIR__ . '/../vendor/autoload.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

$adminConfig = require __DIR__ . '/../config/admin_security.php';

require_once __DIR__ . '/../app/models/User.php';
require_once __DIR__ . '/../app/controllers/AuthController.php';

$userModel = new User($users);

$authController = new AuthController(
    $userModel,
    $adminConfig
);

$result = $authController->handleLogin(
    $_SERVER['REQUEST_METHOD'],
    $_POST
);

$message = $result['message'];
$email = $result['email'];
$loginType = $result['loginType'];

require __DIR__ . '/../views/auth/login.php';