<?php

declare(strict_types=1);

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Event.php';
require_once __DIR__ . '/../classes/Registration.php';

$database = new Database();
$user = new User($database);
$user->requireAdmin('../login.php');

$eventManager = new Event($database);
$registration = new Registration($database);
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$postString = static fn (string $key): string =>
    isset($_POST[$key]) && is_string($_POST[$key]) ? $_POST[$key] : '';
$postInt = static function (string $key): int {
    $value = $_POST[$key] ?? null;
    $parsed = filter_var($value, FILTER_VALIDATE_INT);

    return $parsed === false ? 0 : $parsed;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $postString('action');
    $result = ['success' => false, 'errors' => ['action' => 'Choose a valid event action.']];

    if ($action === 'create_event') {
        $result = $eventManager->createEvent(
            $postString('event_key'),
            $postString('name'),
            $postString('day_label'),
            $postString('event_date'),
            $postString('guest')
        );
    } elseif ($action === 'update_event') {
        $result = $eventManager->updateEvent(
            $postInt('event_id'),
            $postString('name'),
            $postInt('is_active'),
            $postInt('schedule_id'),
            $postString('day_label'),
            $postString('event_date'),
            $postString('guest')
        );
    } elseif ($action === 'delete_event') {
        $result = $eventManager->deleteEvent($postInt('event_id'));
    }

    $success = $result['success'];
    if ($success) {
        $_SESSION['admin_flash'] = [
            'type' => 'success',
            'message' => match ($action) {
                'create_event' => 'Event and schedule created.',
                'update_event' => 'Event and schedule updated.',
                'delete_event' => 'Unused event deleted.',
                default => 'Event action completed.',
            },
        ];
    } else {
        $errorMessages = array_filter($result['errors'], 'is_string');
        $_SESSION['admin_flash'] = [
            'type' => 'error',
            'message' => $errorMessages === []
                ? 'The event action could not be completed.'
                : implode(' ', $errorMessages),
        ];
    }

    header('Location: dashboard.php');
    exit;
}

$adminFlash = isset($_SESSION['admin_flash']) && is_array($_SESSION['admin_flash'])
    ? $_SESSION['admin_flash']
    : null;
unset($_SESSION['admin_flash']);

$events = $eventManager->getAllEventsWithSchedules(false);
$analytics = $registration->getGadAnalytics();
$genderRows = $analytics['by_gender'];
$tierRows = $analytics['by_tier'];
$crossRows = $analytics['by_gender_and_tier'];
$totalRegistrations = array_sum(array_column($genderRows, 'registration_count'));
$totalTickets = array_sum(array_column($genderRows, 'tickets_sold'));
$totalRevenue = array_sum(array_column($genderRows, 'revenue'));
$genderRevenueTotal = array_sum(array_column($genderRows, 'revenue'));
$tierRevenueTotal = array_sum(array_column($tierRows, 'revenue'));
$sharePercent = static fn (float $amount, float $total): float =>
    $total > 0 ? min(100, max(0, ($amount / $total) * 100)) : 0.0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Dashboard - GATEPASS</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<header class="site-header admin-header" id="top">
    <a class="brand" href="../index.php">GATEPASS</a>
    <nav class="site-nav" aria-label="Account navigation">
        <span class="user-greeting admin-role">Admin dashboard</span>
        <a class="nav-pill" href="../index.php">
            <svg class="nav-pill-icon" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M14 4h6v6M20 4l-9 9M18 14v4a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            View site
        </a>
        <a class="nav-logout" href="../logout.php">
            <svg class="nav-logout-icon" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 17l5-5-5-5M15 12H4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            Logout
        </a>
    </nav>
</header>

<main class="admin-main">
    <section class="section-head admin-page-heading">
        <h1 class="section-title">Admin dashboard</h1>
        <p class="section-sub">Manage events, monitor ticket sales, and update attendee check-in status.</p>
    </section>

    <!-- Section switcher: hidden until admin-tabs.js runs, so without JS all sections simply stack as before. -->
    <div class="admin-tabs" role="tablist" aria-label="Dashboard sections" data-admin-tabs hidden>
        <button type="button" class="admin-tab" role="tab" id="tab-events" data-tab="events" aria-controls="panel-events" aria-selected="true">
            <svg class="admin-tab-icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><rect x="3.5" y="5" width="17" height="15.5" rx="2.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M3.5 10h17M8 3v4M16 3v4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            Event &amp; schedule management
        </button>
        <button type="button" class="admin-tab" role="tab" id="tab-analytics" data-tab="analytics" aria-controls="panel-analytics" aria-selected="false" tabindex="-1">
            <svg class="admin-tab-icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            GAD disaggregated analytics
        </button>
        <button type="button" class="admin-tab" role="tab" id="tab-attendees" data-tab="attendees" aria-controls="panel-attendees" aria-selected="false" tabindex="-1">
            <svg class="admin-tab-icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="M16 20v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 18.5V20M10 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7zM20 20v-1.5a3.5 3.5 0 0 0-2.5-3.35M15.5 4.2a3.5 3.5 0 0 1 0 6.6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            Attendee management
        </button>
    </div>

    <?php if ($adminFlash !== null && isset($adminFlash['message']) && is_string($adminFlash['message'])): ?>
    <p class="admin-flash <?= ($adminFlash['type'] ?? '') === 'success' ? 'admin-flash-success' : 'admin-flash-error' ?>" role="status">
        <?= $escape($adminFlash['message']) ?>
    </p>
    <?php endif; ?>

    <section class="box admin-panel" id="panel-events" data-tab-panel="events" aria-labelledby="events-heading">
        <div class="section-head">
            <h2 class="section-title" id="events-heading">Event &amp; schedule management</h2>
            <p class="section-sub">Create events, update schedule details, archive events, or delete events with no tickets.</p>
        </div>

        <div class="admin-event-create">
            <h3>Add a new event and schedule</h3>
            <form method="post" action="dashboard.php" class="admin-form">
                <input type="hidden" name="action" value="create_event">
                <div class="form-row">
                    <label for="new-event-key">Event key
                        <input id="new-event-key" type="text" name="event_key" maxlength="50" required>
                    </label>
                    <label for="new-event-name">Event name
                        <input id="new-event-name" type="text" name="name" maxlength="150" required>
                    </label>
                </div>
                <div class="form-row">
                    <label for="new-day-label">Schedule day label
                        <input id="new-day-label" type="text" name="day_label" maxlength="30" placeholder="Day 1" required>
                    </label>
                    <label for="new-event-date">Schedule date
                        <input id="new-event-date" type="date" name="event_date" required>
                    </label>
                </div>
                <label for="new-event-guest">Guest or performer <span class="field-hint">Optional</span>
                    <input id="new-event-guest" type="text" name="guest" maxlength="150">
                </label>
                <button type="submit" class="btn-primary">Create event</button>
            </form>
        </div>

        <div class="admin-event-list">
            <h3>Existing events <span class="admin-muted">(<?= count($events) ?>)</span></h3>
            <?php if ($events === []): ?>
            <p>No events have been created yet.</p>
            <?php else: ?>
                <?php foreach ($events as $event): ?>
                <article class="admin-event-card">
                    <div class="admin-event-heading">
                        <div>
                            <h4><?= $escape((string) $event['name']) ?></h4>
                            <p class="admin-event-meta">
                                Key: <code><?= $escape((string) $event['event_key']) ?></code>
                                <span class="<?= (int) $event['is_active'] === 1 ? 'event-state-active' : 'event-state-archived' ?>">
                                    <?= (int) $event['is_active'] === 1 ? 'Active' : 'Archived' ?>
                                </span>
                            </p>
                        </div>
                    </div>

                    <?php if ($event['schedules'] === []): ?>
                    <p class="admin-muted">No schedules are attached to this event.</p>
                    <?php endif; ?>
                    <?php foreach ($event['schedules'] as $schedule): ?>
                    <form method="post" action="dashboard.php" class="admin-schedule-form">
                        <input type="hidden" name="action" value="update_event">
                        <input type="hidden" name="event_id" value="<?= (int) $event['event_id'] ?>">
                        <input type="hidden" name="schedule_id" value="<?= (int) $schedule['schedule_id'] ?>">
                        <div class="form-row">
                            <label for="event-name-<?= (int) $schedule['schedule_id'] ?>">Event name
                                <input id="event-name-<?= (int) $schedule['schedule_id'] ?>" type="text" name="name" maxlength="150" value="<?= $escape((string) $event['name']) ?>" required>
                            </label>
                            <label for="event-active-<?= (int) $schedule['schedule_id'] ?>">Availability
                                <select id="event-active-<?= (int) $schedule['schedule_id'] ?>" name="is_active">
                                    <option value="1" <?= (int) $event['is_active'] === 1 ? 'selected' : '' ?>>Active</option>
                                    <option value="0" <?= (int) $event['is_active'] === 0 ? 'selected' : '' ?>>Archived</option>
                                </select>
                            </label>
                        </div>
                        <div class="form-row">
                            <label for="schedule-day-<?= (int) $schedule['schedule_id'] ?>">Day label
                                <input id="schedule-day-<?= (int) $schedule['schedule_id'] ?>" type="text" name="day_label" maxlength="30" value="<?= $escape((string) $schedule['day_label']) ?>" required>
                            </label>
                            <label for="schedule-date-<?= (int) $schedule['schedule_id'] ?>">Date
                                <input id="schedule-date-<?= (int) $schedule['schedule_id'] ?>" type="date" name="event_date" value="<?= $escape((string) $schedule['event_date']) ?>" required>
                            </label>
                        </div>
                        <label for="schedule-guest-<?= (int) $schedule['schedule_id'] ?>">Guest or performer
                            <input id="schedule-guest-<?= (int) $schedule['schedule_id'] ?>" type="text" name="guest" maxlength="150" value="<?= $escape((string) $schedule['guest']) ?>">
                        </label>
                        <button type="submit" class="btn-primary">Save event &amp; schedule</button>
                    </form>
                    <?php endforeach; ?>

                    <form method="post" action="dashboard.php" class="admin-delete-form" onsubmit="return confirm('Delete this event only if it has no tickets?');">
                        <input type="hidden" name="action" value="delete_event">
                        <input type="hidden" name="event_id" value="<?= (int) $event['event_id'] ?>">
                        <button type="submit" class="btn-danger">Delete unused event</button>
                    </form>
                </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="admin-section-footer">
            <a class="back-to-top" href="#top" data-back-to-top>
                <svg class="back-to-top-icon" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M12 19V5M5 12l7-7 7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Back to top
            </a>
        </div>
    </section>

    <section class="box admin-panel" id="panel-analytics" data-tab-panel="analytics" aria-labelledby="analytics-heading">
        <div class="section-head">
            <h2 class="section-title" id="analytics-heading">GAD disaggregated analytics</h2>
            <p class="section-sub">Non-cancelled registrations and ticket revenue, disaggregated by gender identity and ticket tier.</p>
        </div>

        <div class="admin-kpis">
            <article class="admin-kpi">
                <span>Total registrations</span>
                <strong><?= number_format($totalRegistrations) ?></strong>
            </article>
            <article class="admin-kpi">
                <span>Total tickets sold</span>
                <strong><?= number_format($totalTickets) ?></strong>
            </article>
            <article class="admin-kpi">
                <span>Total valid revenue</span>
                <strong><?= $escape($registration->formatPeso((float) $totalRevenue)) ?></strong>
            </article>
        </div>

        <div class="admin-analytics-grid">
            <section class="admin-analytics-panel" aria-labelledby="gender-analytics-heading">
                <h3 id="gender-analytics-heading">Breakdown by Gender Identity</h3>
                <div class="table-wrap">
                    <table class="attendee-table admin-analytics-table">
                        <thead>
                            <tr><th>Gender</th><th class="num">Registrations</th><th class="num">Tickets sold</th><th class="num">Revenue</th><th>% share</th></tr>
                        </thead>
                        <tbody>
                            <?php if ($genderRows === []): ?>
                            <tr><td colspan="5">No valid registrations yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($genderRows as $row): ?>
                                <?php $percent = $sharePercent((float) $row['revenue'], (float) $genderRevenueTotal); ?>
                                <tr>
                                    <td><?= $escape((string) $row['gender']) ?></td>
                                    <td class="num"><?= number_format((int) $row['registration_count']) ?></td>
                                    <td class="num"><?= number_format((int) $row['tickets_sold']) ?></td>
                                    <td class="num"><?= $escape($registration->formatPeso((float) $row['revenue'])) ?></td>
                                    <td class="share-cell">
                                        <span><?= number_format($percent, 1) ?>%</span>
                                        <span class="share-bar" aria-hidden="true"><span style="width: <?= number_format($percent, 2, '.', '') ?>%"></span></span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="admin-analytics-panel" aria-labelledby="tier-analytics-heading">
                <h3 id="tier-analytics-heading">Breakdown by Ticket Tier</h3>
                <div class="table-wrap">
                    <table class="attendee-table admin-analytics-table">
                        <thead>
                            <tr><th>Ticket tier</th><th class="num">Registrations</th><th class="num">Tickets sold</th><th class="num">Revenue</th><th>% share</th></tr>
                        </thead>
                        <tbody>
                            <?php if ($tierRows === []): ?>
                            <tr><td colspan="5">No valid registrations yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($tierRows as $row): ?>
                                <?php $percent = $sharePercent((float) $row['revenue'], (float) $tierRevenueTotal); ?>
                                <tr>
                                    <td><?= $escape((string) $row['tier_label']) ?></td>
                                    <td class="num"><?= number_format((int) $row['registration_count']) ?></td>
                                    <td class="num"><?= number_format((int) $row['tickets_sold']) ?></td>
                                    <td class="num"><?= $escape($registration->formatPeso((float) $row['revenue'])) ?></td>
                                    <td class="share-cell">
                                        <span><?= number_format($percent, 1) ?>%</span>
                                        <span class="share-bar" aria-hidden="true"><span style="width: <?= number_format($percent, 2, '.', '') ?>%"></span></span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="admin-analytics-panel admin-cross-panel" aria-labelledby="cross-analytics-heading">
                <h3 id="cross-analytics-heading">Cross-Disaggregation (Gender &times; Ticket Tier)</h3>
                <div class="table-wrap">
                    <table class="attendee-table admin-analytics-table">
                        <thead>
                            <tr><th>Gender</th><th>Ticket tier</th><th class="num">Registrations</th><th class="num">Tickets sold</th><th class="num">Revenue</th></tr>
                        </thead>
                        <tbody>
                            <?php if ($crossRows === []): ?>
                            <tr><td colspan="5">No valid registrations yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($crossRows as $row): ?>
                                <tr>
                                    <td><?= $escape((string) $row['gender']) ?></td>
                                    <td><?= $escape((string) $row['tier_label']) ?></td>
                                    <td class="num"><?= number_format((int) $row['registration_count']) ?></td>
                                    <td class="num"><?= number_format((int) $row['tickets_sold']) ?></td>
                                    <td class="num"><?= $escape($registration->formatPeso((float) $row['revenue'])) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </section>

    <section class="box admin-panel" id="panel-attendees" data-tab-panel="attendees" aria-labelledby="attendees-heading">
        <div class="attendees-heading">
            <h2 class="attendees-title" id="attendees-heading">Attendee management <span class="attendee-count" id="attendeeCount">0</span></h2>
            <div class="admin-attendee-filters">
                <label for="adminSearch">Search
                    <input id="adminSearch" type="text" placeholder="Name, email, event, or ticket code">
                </label>
                <label for="adminEventFilter">Event
                    <select id="adminEventFilter">
                        <option value="">All events</option>
                        <?php foreach ($events as $event): ?>
                        <option value="<?= (int) $event['event_id'] ?>"><?= $escape((string) $event['name']) ?><?= (int) $event['is_active'] === 1 ? '' : ' (Archived)' ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label for="adminSort">Sort by total
                    <select id="adminSort">
                        <option value="DESC">Highest first</option>
                        <option value="ASC">Lowest first</option>
                    </select>
                </label>
            </div>
        </div>
        <div class="table-wrap">
            <table class="attendee-table admin-attendee-table">
                <thead>
                    <tr>
                        <th>Row #</th>
                        <th>Badge photo</th>
                        <th>Name &amp; email</th>
                        <th>Gender &amp; pronouns</th>
                        <th>Event</th>
                        <th>Day &amp; date</th>
                        <th>Tier &amp; qty</th>
                        <th>Ticket code</th>
                        <th>Total</th>
                        <th>Spend level</th>
                        <th>Group type</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="attendeeTableBody">
                    <tr><td colspan="12">Loading attendees...</td></tr>
                </tbody>
            </table>
        </div>
    </section>
</main>

<script src="../assets/admin-tabs.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
<script src="../assets/app.js"></script>
</body>
</html>
