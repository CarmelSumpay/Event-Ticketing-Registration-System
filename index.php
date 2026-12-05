<?php

declare(strict_types=1);

<<<<<<< HEAD
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/User.php';
require_once __DIR__ . '/classes/Event.php';
require_once __DIR__ . '/classes/Registration.php';
=======
// Visit index.php?reset=1 to clear all saved registrations
if (isset($_GET['reset'])) {
    $_SESSION = [];
    header('Location: index.php');
    exit;
}
>>>>>>> origin/main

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

<<<<<<< HEAD
=======
// Form was submitted
>>>>>>> origin/main
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_keys($form) as $field) {
        $form[$field] = $postString($field);
    }

    $scheduleId = filter_var($form['schedule_id'], FILTER_VALIDATE_INT);
    $tierId = filter_var($form['tier_id'], FILTER_VALIDATE_INT);
    $age = filter_var($form['age'], FILTER_VALIDATE_INT);
    $quantity = filter_var($form['qty'], FILTER_VALIDATE_INT);

<<<<<<< HEAD
    $result = $registration->createBooking(
        (int) $_SESSION['user_id'],
        $scheduleId === false ? 0 : $scheduleId,
        $tierId === false ? 0 : $tierId,
        $age === false ? 0 : $age,
        $quantity === false ? 0 : $quantity,
        $_FILES['badge_photo'] ?? []
=======
    // Age
    if (empty($age)) {
        $errors[] = 'Please enter your age.';
    } elseif (!filter_var($age, FILTER_VALIDATE_INT, ['options' => ['min_range' => 13, 'max_range' => 50]])) {
        $errors[] = 'Age must be a number from 13 to 50.';
    }

    // Quantity
    if (!filter_var($qty, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10]])) {
        $errors[] = 'Tickets must be a number from 1 to 10.';
    }

    // Event and tier must be one of our choices
    if (!array_key_exists($event, $events)) {
        $errors[] = 'Please choose an event.';
    }
    if (empty($_POST['event_date'])) {
        $errors[] = 'Please choose an event date.';
    } elseif (array_key_exists($event, $events)) {
        foreach ($events[$event]['schedule'] as $scheduled_day) {
            if ($event_date === $scheduled_day['date']) {
                $selected_schedule = $scheduled_day;
                break;
            }
        }

        if ($selected_schedule === null) {
            $errors[] = 'Please choose a valid date for the selected event.';
        }
    } else {
        $errors[] = 'Please choose a valid date for the selected event.';
    }
    if (!array_key_exists($tier, $tiers)) {
        $errors[] = 'Please choose a ticket tier.';
    }

    //File upload checks 
    $badge_upload = $_FILES['badge_photo'] ?? null;
    $badge_temp_directory = 'uploads/temp_badges';
    $badge_extension = '';
    $badge_source = '';
    $badge_is_new_upload = false;
    $posted_temp_badge = $_POST['temp_badge'] ?? '';

    if ($badge_upload !== null && !empty($badge_upload['name'])) {
        if ($badge_upload['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The upload failed. Try a smaller photo.';
        } elseif ($badge_upload['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Photo is too big. Maximum is 2 MB.';
        } else {
            $badge_extension = strtolower(pathinfo($badge_upload['name'], PATHINFO_EXTENSION));

            if (!in_array($badge_extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $errors[] = 'Photo must be a JPG, PNG or WebP image.';
            } else {
                $badge_source = $badge_upload['tmp_name'];
                $badge_is_new_upload = true;
            }
        }
    } elseif (
        is_array($temp_badge)
        && isset($temp_badge['filename'], $temp_badge['original_name'], $temp_badge['extension'])
        && $posted_temp_badge === $temp_badge['filename']
        && basename($temp_badge['filename']) === $temp_badge['filename']
        && in_array($temp_badge['extension'], ['jpg', 'jpeg', 'png', 'webp'], true)
        && is_file($badge_temp_directory . '/' . $temp_badge['filename'])
    ) {
        $badge_extension = $temp_badge['extension'];
        $badge_source = $badge_temp_directory . '/' . $temp_badge['filename'];
    } else {
        $errors[] = 'Please upload a badge photo.';
    }

    if ($badge_is_new_upload && !empty($errors)) {
        if (!is_dir($badge_temp_directory) && !mkdir($badge_temp_directory, 0700, true) && !is_dir($badge_temp_directory)) {
            $errors[] = 'The badge photo could not be saved temporarily. Please try again.';
        } else {
            $temporary_filename = uniqid('badge_') . '.' . $badge_extension;
            $temporary_path = $badge_temp_directory . '/' . $temporary_filename;

            if (move_uploaded_file($badge_upload['tmp_name'], $temporary_path)) {
                if (is_array($temp_badge) && isset($temp_badge['filename'])) {
                    $old_temporary_path = $badge_temp_directory . '/' . basename($temp_badge['filename']);
                    if (is_file($old_temporary_path)) {
                        unlink($old_temporary_path);
                    }
                }

                $temp_badge = [
                    'filename' => $temporary_filename,
                    'original_name' => basename($badge_upload['name']),
                    'extension' => $badge_extension,
                ];
                $_SESSION['temp_badge'] = $temp_badge;
                $badge_source = $temporary_path;
            } else {
                $errors[] = 'The badge photo could not be saved temporarily. Please try again.';
            }
        }
    }

    // Terms are last in the form, so report this validation last.
    if ($agree !== 'yes') {
        $errors[] = 'Please accept the terms.';
    }

    //  No errors: save everything 
    if (empty($errors)) {

        // Give the file a safe unique name, then move it to uploads/.
        $new_file_name = uniqid('badge_') . '.' . $badge_extension;
        $destination = 'uploads/' . $new_file_name;
        $photo_saved = $badge_is_new_upload
            ? move_uploaded_file($badge_source, $destination)
            : rename($badge_source, $destination);

        if ($photo_saved) {
            if (is_array($temp_badge) && isset($temp_badge['filename'])) {
                $old_temporary_path = $badge_temp_directory . '/' . basename($temp_badge['filename']);
                if (is_file($old_temporary_path)) {
                    unlink($old_temporary_path);
                }
            }
            unset($_SESSION['temp_badge']);

            // build the record and save it
            $record = [
                'id'        => next_ticket_id(count($_SESSION['registrations'])),
                'name'      => $name,
                'email'     => $email,
                'age'       => (int) $age,
                'event'     => $event,
                'event_name' => $events[$event]['name'],
                'event_date' => $event_date,
                'event_guest' => $selected_schedule['guest'],
                'tier'      => $tier,
                'qty'       => (int) $qty,
                'photo'     => $new_file_name,
                'total'     => calculate_ticket_total((float) $tiers[$tier]['price'], (int) $qty),
            ];
            add_registration($_SESSION['registrations'], $record);
            $_SESSION['receipt'] = $record;

            // Post/Redirect/Get: stops the form being sent twice on refresh
            header('Location: index.php');
            exit;
        }

        $errors[] = 'The badge photo could not be saved. Please try again.';
    }
}

// ---------- Prepare data for the page ----------
$receipt = $_SESSION['receipt'] ?? null;
if ($receipt !== null) {
    $receipt['total'] = calculate_ticket_total(
        (float) $tiers[$receipt['tier']]['price'],
        (int) $receipt['qty']
>>>>>>> origin/main
    );

    if ($result['success']) {
        $_SESSION['flash_success'] = 'Your booking is confirmed. Ticket code: ' . $result['ticket_code'];
        header('Location: index.php');
        exit;
    }

    $errors = $result['errors'];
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
