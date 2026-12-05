<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Registration.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$database = new Database();
$user = new User($database);
if (!$user->isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$rawRegId = $_POST['reg_id'] ?? null;
$parsedRegId = filter_var($rawRegId, FILTER_VALIDATE_INT);
$regId = $parsedRegId === false ? 0 : $parsedRegId;
$status = $_POST['status'] ?? '';
$status = is_string($status) ? $status : '';

$registration = new Registration($database);
$updated = $registration->updateStatus($regId, $status);

echo json_encode([
    'success' => $updated,
    'reg_id' => $regId,
    'status' => $status,
], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
