CREATE TABLE users (
    user_id INT NOT NULL AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('attendee', 'admin') NOT NULL DEFAULT 'attendee',
    gender VARCHAR(50) NULL,
    pronouns VARCHAR(50) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE events (
    event_id INT NOT NULL AUTO_INCREMENT,
    event_key VARCHAR(50) NOT NULL,
    name VARCHAR(150) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (event_id),
    UNIQUE KEY uq_events_event_key (event_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE event_schedules (
    schedule_id INT NOT NULL AUTO_INCREMENT,
    event_id INT NOT NULL,
    day_label VARCHAR(30) NOT NULL,
    event_date DATE NOT NULL,
    guest VARCHAR(150) NOT NULL DEFAULT '',
    PRIMARY KEY (schedule_id),
    KEY idx_event_schedules_event_id (event_id),
    CONSTRAINT fk_event_schedules_event
        FOREIGN KEY (event_id) REFERENCES events (event_id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ticket_tiers (
    tier_id INT NOT NULL AUTO_INCREMENT,
    tier_key VARCHAR(30) NOT NULL,
    label VARCHAR(50) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    perks VARCHAR(255) NOT NULL,
    PRIMARY KEY (tier_id),
    UNIQUE KEY uq_ticket_tiers_tier_key (tier_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE registrations (
    reg_id INT NOT NULL AUTO_INCREMENT,
    ticket_code VARCHAR(20) NOT NULL,
    user_id INT NOT NULL,
    schedule_id INT NOT NULL,
    tier_id INT NOT NULL,
    age INT NOT NULL,
    qty INT NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    photo VARCHAR(255) NOT NULL,
    status ENUM('confirmed', 'checked_in', 'cancelled') NOT NULL DEFAULT 'confirmed',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (reg_id),
    UNIQUE KEY uq_registrations_ticket_code (ticket_code),
    KEY idx_registrations_user_id (user_id),
    KEY idx_registrations_schedule_id (schedule_id),
    KEY idx_registrations_tier_id (tier_id),
    CONSTRAINT fk_registrations_user
        FOREIGN KEY (user_id) REFERENCES users (user_id)
        ON DELETE RESTRICT,
    CONSTRAINT fk_registrations_schedule
        FOREIGN KEY (schedule_id) REFERENCES event_schedules (schedule_id)
        ON DELETE RESTRICT,
    CONSTRAINT fk_registrations_tier
        FOREIGN KEY (tier_id) REFERENCES ticket_tiers (tier_id)
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO users (full_name, email, password_hash, role)
VALUES (
    'Gatepass Administrator',
    'admin@gatepass.local',
    '$2y$10$T3aPydgQjxXUuGeaWbYt8.HxBmjVrehBOJG8Dbvfj874QRMJOY2Ba',
    'admin'
);

INSERT INTO events (event_id, event_key, name, is_active) VALUES
    (1, 'chezka_comeback', '3C: Chezka’s Comeback Concert', 1),
    (2, 'techfest_after_dark', 'Bicol TechFest After Dark', 1),
    (3, 'midnight_music_fest', 'Midnight Music Fest', 1),
    (4, 'cyberglow_esports_night', 'CyberGlow E-Sports Night', 1);

INSERT INTO event_schedules (schedule_id, event_id, day_label, event_date, guest) VALUES
    (1, 1, 'Day 1', '2026-11-04', 'Pia Jane Lastrollo'),
    (2, 1, 'Day 2', '2026-11-06', 'Angel Charm Rabino'),
    (3, 2, 'Day 1', '2026-11-14', ''),
    (4, 2, 'Day 2', '2026-11-15', ''),
    (5, 3, 'Day 1', '2026-12-05', ''),
    (6, 3, 'Day 2', '2026-12-07', ''),
    (7, 4, 'Day 1', '2027-01-24', ''),
    (8, 4, 'Day 2', '2027-01-26', '');

INSERT INTO ticket_tiers (tier_id, tier_key, label, price, perks) VALUES
    (1, 'general', 'General', 1500.00, 'Standing area, wristband'),
    (2, 'vip', 'VIP', 4500.00, 'Reserved seat, free drink'),
    (3, 'backstage', 'Backstage', 9000.00, 'Meet the speakers, front row');