<?php

declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>GATEPASS - Event Ticketing</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="site-header">
    <a class="brand" href="index.php">GATEPASS</a>
    <nav class="site-nav" aria-label="Account navigation">
        <?php if ($user->isLoggedIn()): ?>
        <span class="user-greeting">
            <?= $escape($attendeeName) ?>
            <?php if ($attendeePronouns !== ''): ?>
                <span class="user-pronouns">(<?= $escape($attendeePronouns) ?>)</span>
            <?php endif; ?>
        </span>
        <?php if ($user->isAdmin()): ?>
        <a class="nav-pill nav-pill-accent" href="admin/dashboard.php">
            <svg class="nav-pill-icon" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M4 4h7v7H4zM13 4h7v4h-7zM13 10h7v10h-7zM4 13h7v7H4z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>
            Admin Portal
        </a>
        <?php endif; ?>
        <a class="nav-logout" href="logout.php">
            <svg class="nav-logout-icon" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 17l5-5-5-5M15 12H4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            Logout
        </a>
        <?php else: ?>
        <a href="login.php">Login</a>
        <a href="register.php">Register</a>
        <?php endif; ?>
    </nav>
</header>

<main>
    <section class="hero" aria-labelledby="hero-title">
        <div class="hero-copy">
            <p class="hero-eyebrow">GATEPASS / BICOL EVENTS</p>
            <h1 id="hero-title">Make room for a night worth remembering.</h1>
            <p>Discover upcoming events, book your tickets, and find your digital badges here.</p>
            <a class="hero-cta" href="#book">Browse tickets</a>
        </div>
        <div class="hero-highlights">
            <p class="hero-highlights-title">Upcoming events</p>
            <?php if ($events === []): ?>
            <p>No active events are available right now.</p>
            <?php else: ?>
                <?php foreach ($events as $event): ?>
                <div class="hero-event">
                    <span class="hero-event-icon" aria-hidden="true">&#10022;</span>
                    <span>
                        <strong><?= $escape((string) $event['name']) ?></strong>
                        <?php foreach ($event['schedules'] as $schedule): ?>
                        <small><?= $escape((string) $schedule['day_label']) ?> - <?= $escape((string) $schedule['event_date']) ?></small>
                        <?php endforeach; ?>
                    </span>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <?php if ($flashSuccess !== null): ?>
    <p class="flash-success" role="status"><?= $escape($flashSuccess) ?></p>
    <?php endif; ?>

    <section class="box" id="book">
        <div class="section-head">
            <h2 class="section-title">Book your tickets</h2>
            <p class="section-sub">Choose an active event date and ticket tier. Your badge photo will be part of your digital ticket.</p>
        </div>

        <?php if ($errors !== []): ?>
        <div class="errors" role="alert">
            <strong>We couldn't complete your booking:</strong>
            <ul>
                <?php foreach ($errors as $message): ?>
                <li><?= $escape((string) $message) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <?php if ($events === [] || $tiers === []): ?>
        <p>Ticket bookings are unavailable because there are no active events or ticket tiers.</p>
        <?php else: ?>
        <form method="post" action="index.php" enctype="multipart/form-data">
            <label for="schedule-id">Event date</label>
            <select id="schedule-id" name="schedule_id" required>
                <option value="">Choose an event date</option>
                <?php foreach ($events as $event): ?>
                <?php if ($event['schedules'] !== []): ?>
                <optgroup label="<?= $escape((string) $event['name']) ?>">
                    <?php foreach ($event['schedules'] as $schedule): ?>
                    <option value="<?= (int) $schedule['schedule_id'] ?>" <?= $form['schedule_id'] === (string) $schedule['schedule_id'] ? 'selected' : '' ?>>
                        <?= $escape((string) $schedule['day_label']) ?> - <?= $escape((string) $schedule['event_date']) ?>
                        <?= $schedule['guest'] !== '' ? ' | Guest: ' . $escape((string) $schedule['guest']) : '' ?>
                    </option>
                    <?php endforeach; ?>
                </optgroup>
                <?php endif; ?>
                <?php endforeach; ?>
            </select>

            <label for="tier-id">Ticket tier</label>
            <select id="tier-id" name="tier_id" required>
                <option value="" data-price="0">Choose a ticket tier</option>
                <?php foreach ($tiers as $tier): ?>
                <option value="<?= (int) $tier['tier_id'] ?>" data-price="<?= (float) $tier['price'] ?>" <?= $form['tier_id'] === (string) $tier['tier_id'] ? 'selected' : '' ?>>
                    <?= $escape((string) $tier['label']) ?> - <?= $escape($registration->formatPeso((float) $tier['price'])) ?> (<?= $escape((string) $tier['perks']) ?>)
                </option>
                <?php endforeach; ?>
            </select>

            <div class="form-row">
                <div>
                    <label for="age">Age</label>
                    <input id="age" type="number" name="age" value="<?= $escape($form['age']) ?>" min="13" max="120" required>
                </div>
                <div>
                    <label for="qty">Number of tickets</label>
                    <input id="qty" type="number" name="qty" value="<?= $escape($form['qty']) ?>" min="1" max="10" required>
                </div>
            </div>

            <p id="live-total" class="live-total" aria-live="polite">Estimated total: PHP 0.00</p>

            <label for="badge-photo">Badge photo</label>
            <span class="field-hint">JPG, PNG or WebP, max 2 MB</span>
            <input id="badge-photo" type="file" name="badge_photo" accept=".jpg,.jpeg,.png,.webp" required>
            <figure class="badge-preview-frame">
                <img id="badge-photo-preview" class="badge-preview" alt="Selected badge photo preview" hidden>
                <figcaption class="badge-preview-caption">Badge preview</figcaption>
            </figure>

            <button type="submit" class="btn-primary">Confirm booking</button>
        </form>
        <?php endif; ?>
    </section>

    <section class="box" id="my-tickets">
        <div class="section-head">
            <h2 class="section-title">My tickets &amp; digital badges</h2>
            <p class="section-sub">Bookings below are private to your account.</p>
        </div>

        <?php if ($bookings === []): ?>
        <p>You don't have any tickets yet. Choose an event above to get started.</p>
        <?php else: ?>
        <div class="ticket-list">
            <?php foreach ($bookings as $booking): ?>
            <article class="ticket-card">
                <div class="ticket-stub">
                    <img class="digital-badge" src="uploads/<?= $escape((string) $booking['photo']) ?>" alt="Digital event badge for <?= $escape((string) $booking['event_name']) ?>">
                </div>
                <div class="ticket-details">
                    <div class="ticket-top">
                        <p class="code"><?= $escape((string) $booking['ticket_code']) ?></p>
                        <p class="attendee-status ticket-status is-<?= $escape((string) $booking['status']) ?>">Status: <?= $escape((string) $booking['status']) ?></p>
                    </div>
                    <h3><?= $escape((string) $booking['event_name']) ?></h3>
                    <dl class="ticket-meta">
                        <div>
                            <dt>Date</dt>
                            <dd><?= $escape((string) $booking['day_label']) ?> - <?= $escape((string) $booking['event_date']) ?></dd>
                        </div>
                        <?php if ($booking['guest'] !== ''): ?>
                        <div>
                            <dt>Guest</dt>
                            <dd><?= $escape((string) $booking['guest']) ?></dd>
                        </div>
                        <?php endif; ?>
                        <div>
                            <dt>Tickets</dt>
                            <dd><?= $escape((string) $booking['tier_label']) ?> &times; <?= (int) $booking['qty'] ?></dd>
                        </div>
                        <div class="ticket-total">
                            <dt>Total</dt>
                            <dd><?= $escape($registration->formatPeso((float) $booking['total'])) ?></dd>
                        </div>
                    </dl>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>
</main>

<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
<script src="assets/app.js"></script>
</body>
</html>