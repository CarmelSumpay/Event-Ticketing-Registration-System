<?php

declare(strict_types=1);

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/User.php';
require_once __DIR__ . '/classes/Event.php';
require_once __DIR__ . '/classes/Registration.php';

$database = new Database();
$user = new User($database);
$user->requireLogin();

$events = (new Event($database))->getAllEventsWithSchedules(true);
$registration = new Registration($database);
$tiers = $registration->getAllTiers();
$errors = [];
$form = [
    'schedule_id' => '',
    'tier_id' => '',
    'age' => '',
    'qty' => '1',
];
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$postString = static fn (string $key): string =>
    isset($_POST[$key]) && is_string($_POST[$key]) ? $_POST[$key] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_keys($form) as $field) {
        $form[$field] = $postString($field);
    }

    $scheduleId = filter_var($form['schedule_id'], FILTER_VALIDATE_INT);
    $tierId = filter_var($form['tier_id'], FILTER_VALIDATE_INT);
    $age = filter_var($form['age'], FILTER_VALIDATE_INT);
    $quantity = filter_var($form['qty'], FILTER_VALIDATE_INT);

    $result = $registration->createBooking(
        (int) $_SESSION['user_id'],
        $scheduleId === false ? 0 : $scheduleId,
        $tierId === false ? 0 : $tierId,
        $age === false ? 0 : $age,
        $quantity === false ? 0 : $quantity,
        $_FILES['badge_photo'] ?? []
    );

    if ($result['success']) {
        $_SESSION['flash_success'] = 'Your booking is confirmed. Ticket code: ' . $result['ticket_code'];
        header('Location: index.php');
        exit;
    }

    $errors = array_values($result['errors']);
}

$flashSuccess = isset($_SESSION['flash_success']) && is_string($_SESSION['flash_success'])
    ? $_SESSION['flash_success']
    : null;
unset($_SESSION['flash_success']);
$bookings = $registration->getUserBookings((int) $_SESSION['user_id']);
$attendeeName = isset($_SESSION['full_name']) && is_string($_SESSION['full_name'])
    ? $_SESSION['full_name']
    : '';
$attendeePronouns = isset($_SESSION['pronouns']) && is_string($_SESSION['pronouns'])
    ? $_SESSION['pronouns']
    : '';

require __DIR__ . '/templates/page.php';
