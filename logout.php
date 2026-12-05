<?php

declare(strict_types=1);

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/User.php';

$database = new Database();
$user = new User($database);
$user->logout();

header('Location: login.php');
exit;
