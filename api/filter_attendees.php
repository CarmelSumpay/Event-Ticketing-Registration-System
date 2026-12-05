<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Registration.php';

$database = new Database();
$user = new User($database);
if (!$user->isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$sort = $_GET['sort'] ?? 'DESC';
$search = $_GET['search'] ?? '';
if (!is_string($sort) || !is_string($search)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid filter parameters']);
    exit;
}

$eventId = null;
if (isset($_GET['event_id']) && $_GET['event_id'] !== '') {
    $parsedEventId = filter_var($_GET['event_id'], FILTER_VALIDATE_INT);
    if ($parsedEventId === false || $parsedEventId < 1) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid event_id']);
        exit;
    }
    $eventId = $parsedEventId;
}

$registration = new Registration($database);
$rows = $registration->getAttendees($sort, $search, $eventId);
foreach ($rows as &$row) {
    $row['formatted_total'] = $registration->formatPeso($row['total']);
    $row['spend_level'] = $registration->getSpendLevel($row['total']);
    $row['group_type'] = $registration->getGroupType($row['qty']);
}
unset($row);

echo json_encode([
    'success' => true,
    'count' => count($rows),
    'attendees' => $rows,
], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
