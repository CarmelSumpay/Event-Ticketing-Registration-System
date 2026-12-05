<?php

declare(strict_types=1);

class Registration
{
    private const MAX_PHOTO_SIZE = 2097152;

    public function __construct(private Database $database)
    {
    }

    public function formatPeso(float $amount): string
    {
        return 'PHP ' . number_format($amount, 2);
    }

    public function getSpendLevel(float $total): string
    {
        if ($total >= 10000) {
            return 'Platinum';
        }
        if ($total >= 5000) {
            return 'Gold';
        }
        if ($total >= 2000) {
            return 'Silver';
        }

        return 'Standard';
    }

    public function getGroupType(int $qty): string
    {
        return match (true) {
            $qty >= 5 => 'Group',
            $qty >= 2 => 'Pair or trio',
            default => 'Solo',
        };
    }

    public function getAllTiers(): array
    {
        $statement = $this->database->executePrepared(
            'SELECT tier_id, tier_key, label, price, perks
             FROM ticket_tiers
             ORDER BY price ASC'
        );
        $statement->bind_result($tierId, $tierKey, $label, $price, $perks);

        $tiers = [];
        while ($statement->fetch()) {
            $tiers[] = [
                'tier_id' => (int) $tierId,
                'tier_key' => $tierKey,
                'label' => $label,
                'price' => (float) $price,
                'perks' => $perks,
            ];
        }
        $statement->close();

        return $tiers;
    }

    public function createBooking(
        int $userId,
        int $scheduleId,
        int $tierId,
        int $age,
        int $qty,
        array $file
    ): array {
        $errors = [];
        if ($userId < 1) {
            $errors['user_id'] = 'A valid user is required.';
        }
        if ($scheduleId < 1) {
            $errors['schedule_id'] = 'Select a valid event schedule.';
        }
        if ($tierId < 1) {
            $errors['tier_id'] = 'Select a valid ticket tier.';
        }
        if ($age < 13 || $age > 120) {
            $errors['age'] = 'Age must be between 13 and 120.';
        }
        if ($qty < 1 || $qty > 10) {
            $errors['qty'] = 'Quantity must be between 1 and 10.';
        }
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $errors['photo'] = 'Upload a badge photo.';
        }
        if ($errors !== []) {
            return ['success' => false, 'errors' => $errors];
        }

        $scheduleStatement = $this->database->executePrepared(
            'SELECT s.schedule_id
             FROM event_schedules s
             INNER JOIN events e ON e.event_id = s.event_id
             WHERE s.schedule_id = ? AND e.is_active = 1
             LIMIT 1',
            'i',
            [$scheduleId]
        );
        $scheduleStatement->store_result();
        $scheduleExists = $scheduleStatement->num_rows > 0;
        $scheduleStatement->close();
        if (!$scheduleExists) {
            return ['success' => false, 'errors' => ['schedule_id' => 'The selected event schedule is unavailable.']];
        }

        $tierStatement = $this->database->executePrepared(
            'SELECT price FROM ticket_tiers WHERE tier_id = ? LIMIT 1',
            'i',
            [$tierId]
        );
        $tierStatement->bind_result($tierPrice);
        if (!$tierStatement->fetch()) {
            $tierStatement->close();

            return ['success' => false, 'errors' => ['tier_id' => 'The selected ticket tier does not exist.']];
        }
        $price = (float) $tierPrice;
        $tierStatement->close();

        $temporaryPath = $file['tmp_name'] ?? '';
        $fileSize = is_string($temporaryPath) && is_file($temporaryPath)
            ? filesize($temporaryPath)
            : false;
        if (!is_string($temporaryPath) || $temporaryPath === '' || !is_uploaded_file($temporaryPath)) {
            return ['success' => false, 'errors' => ['photo' => 'The uploaded badge photo is invalid.']];
        }
        if ($fileSize === false || $fileSize > self::MAX_PHOTO_SIZE) {
            return ['success' => false, 'errors' => ['photo' => 'Badge photos must be no larger than 2 MB.']];
        }

        $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($fileInfo === false) {
            throw new RuntimeException('Unable to inspect the uploaded badge photo.');
        }
        $mimeType = finfo_file($fileInfo, $temporaryPath);
        finfo_close($fileInfo);
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        if (!is_string($mimeType) || !isset($extensions[$mimeType])) {
            return [
                'success' => false,
                'errors' => ['photo' => 'Badge photos must be JPG, PNG, or WebP images.'],
            ];
        }

        $uploadDirectory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads';
        if (!is_dir($uploadDirectory) || !is_writable($uploadDirectory)) {
            throw new RuntimeException('The badge photo upload directory is unavailable.');
        }
        $fileName = 'badge_' . bin2hex(random_bytes(8)) . '.' . $extensions[$mimeType];
        $destination = $uploadDirectory . DIRECTORY_SEPARATOR . $fileName;
        if (!move_uploaded_file($temporaryPath, $destination)) {
            throw new RuntimeException('Unable to save the uploaded badge photo.');
        }

        $connection = $this->database->getConnection();
        $transactionStarted = false;
        try {
            $connection->begin_transaction();
            $transactionStarted = true;
            $total = $price * $qty;
            $this->database->executePrepared(
                'INSERT INTO registrations
                 (ticket_code, user_id, schedule_id, tier_id, age, qty, total, photo)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                'siiiiids',
                [
                    'pending-' . bin2hex(random_bytes(6)),
                    $userId,
                    $scheduleId,
                    $tierId,
                    $age,
                    $qty,
                    $total,
                    $fileName,
                ]
            )->close();
            $registrationId = (int) $connection->insert_id;
            $ticketCode = 'TKT-' . str_pad((string) $registrationId, 3, '0', STR_PAD_LEFT);
            $this->database->executePrepared(
                'UPDATE registrations SET ticket_code = ? WHERE reg_id = ?',
                'si',
                [$ticketCode, $registrationId]
            )->close();
            $connection->commit();
            $transactionStarted = false;
        } catch (Throwable $exception) {
            if ($transactionStarted) {
                $connection->rollback();
            }
            if (is_file($destination) && !unlink($destination)) {
                throw new RuntimeException('Booking failed and the uploaded badge photo could not be removed.', 0, $exception);
            }
            throw $exception;
        }

        return [
            'success' => true,
            'errors' => [],
            'reg_id' => $registrationId,
            'ticket_code' => $ticketCode,
        ];
    }

    public function getUserBookings(int $userId): array
    {
        if ($userId < 1) {
            throw new InvalidArgumentException('A valid user is required.');
        }

        $statement = $this->database->executePrepared(
            'SELECT r.reg_id, r.ticket_code, r.qty, r.total, r.photo, r.status,
                    s.day_label, s.event_date, s.guest,
                    e.name AS event_name, t.label AS tier_label
             FROM registrations r
             INNER JOIN event_schedules s ON s.schedule_id = r.schedule_id
             INNER JOIN events e ON e.event_id = s.event_id
             INNER JOIN ticket_tiers t ON t.tier_id = r.tier_id
             WHERE r.user_id = ?
             ORDER BY r.created_at DESC, r.reg_id DESC',
            'i',
            [$userId]
        );
        $statement->bind_result(
            $registrationId,
            $ticketCode,
            $quantity,
            $total,
            $photo,
            $status,
            $dayLabel,
            $eventDate,
            $guest,
            $eventName,
            $tierLabel
        );

        $bookings = [];
        while ($statement->fetch()) {
            $bookings[] = [
                'reg_id' => (int) $registrationId,
                'ticket_code' => $ticketCode,
                'qty' => (int) $quantity,
                'total' => (float) $total,
                'photo' => $photo,
                'status' => $status,
                'day_label' => $dayLabel,
                'event_date' => $eventDate,
                'guest' => $guest,
                'event_name' => $eventName,
                'tier_label' => $tierLabel,
            ];
        }
        $statement->close();

        return $bookings;
    }

    public function getAttendees(string $sort = 'DESC', string $search = '', ?int $eventId = null): array
    {
        $sort = strtoupper(trim($sort));
        if (!in_array($sort, ['ASC', 'DESC'], true)) {
            $sort = 'DESC';
        }

        $sql = 'SELECT r.reg_id, r.ticket_code, r.user_id, r.schedule_id, r.tier_id,
                       r.age, r.qty, r.total, r.photo, r.status, r.created_at,
                       u.full_name, u.email, u.gender, u.pronouns,
                       s.day_label, s.event_date, s.guest,
                       e.event_id, e.event_key, e.name AS event_name,
                       t.label AS tier_label, t.price AS tier_price
                FROM registrations r
                INNER JOIN users u ON u.user_id = r.user_id
                INNER JOIN event_schedules s ON s.schedule_id = r.schedule_id
                INNER JOIN events e ON e.event_id = s.event_id
                INNER JOIN ticket_tiers t ON t.tier_id = r.tier_id
                WHERE 1 = 1';
        $types = '';
        $params = [];

        $search = trim($search);
        if ($search !== '') {
            $sql .= ' AND (u.full_name LIKE ? OR u.email LIKE ? OR e.name LIKE ? OR r.ticket_code LIKE ?)';
            $searchTerm = '%' . $search . '%';
            $types .= 'ssss';
            array_push($params, $searchTerm, $searchTerm, $searchTerm, $searchTerm);
        }
        if ($eventId !== null) {
            $sql .= ' AND e.event_id = ?';
            $types .= 'i';
            $params[] = $eventId;
        }
        $sql .= ' ORDER BY r.total ' . $sort . ', r.reg_id DESC';

        $statement = $this->database->executePrepared($sql, $types, $params);
        $statement->bind_result(
            $regId,
            $ticketCode,
            $userId,
            $rowScheduleId,
            $rowTierId,
            $age,
            $qty,
            $total,
            $photo,
            $status,
            $createdAt,
            $fullName,
            $email,
            $gender,
            $pronouns,
            $dayLabel,
            $eventDate,
            $guest,
            $rowEventId,
            $eventKey,
            $eventName,
            $tierLabel,
            $tierPrice
        );
        $attendees = [];
        while ($statement->fetch()) {
            $attendees[] = [
                'reg_id' => (int) $regId,
                'ticket_code' => $ticketCode,
                'user_id' => (int) $userId,
                'schedule_id' => (int) $rowScheduleId,
                'tier_id' => (int) $rowTierId,
                'age' => (int) $age,
                'qty' => (int) $qty,
                'total' => (float) $total,
                'photo' => $photo,
                'status' => $status,
                'created_at' => $createdAt,
                'full_name' => $fullName,
                'email' => $email,
                'gender' => $gender,
                'pronouns' => $pronouns,
                'day_label' => $dayLabel,
                'event_date' => $eventDate,
                'guest' => $guest,
                'event_id' => (int) $rowEventId,
                'event_key' => $eventKey,
                'event_name' => $eventName,
                'tier_label' => $tierLabel,
                'tier_price' => (float) $tierPrice,
            ];
        }
        $statement->close();

        return $attendees;
    }

    public function getGadAnalytics(): array
    {
        $byGenderStatement = $this->database->executePrepared(
            "SELECT COALESCE(NULLIF(TRIM(u.gender), ''), 'Unspecified') AS gender,
                    COUNT(r.reg_id) AS registration_count,
                    COALESCE(SUM(r.qty), 0) AS tickets_sold,
                    COALESCE(SUM(r.total), 0) AS revenue
            FROM registrations r
            INNER JOIN users u ON u.user_id = r.user_id
            WHERE r.status != 'cancelled'
            GROUP BY COALESCE(NULLIF(TRIM(u.gender), ''), 'Unspecified')
            ORDER BY revenue DESC, gender ASC"
        );
        $byGenderStatement->bind_result($gender, $registrationCount, $ticketsSold, $revenue);
        $byGender = [];
        while ($byGenderStatement->fetch()) {
            $byGender[] = [
                'gender' => $gender,
                'registration_count' => (int) $registrationCount,
                'tickets_sold' => (int) $ticketsSold,
                'revenue' => (float) $revenue,
            ];
        }
        $byGenderStatement->close();

        $byTierStatement = $this->database->executePrepared(
            "SELECT t.label AS tier_label,
                    COUNT(r.reg_id) AS registration_count,
                    COALESCE(SUM(r.qty), 0) AS tickets_sold,
                    COALESCE(SUM(r.total), 0) AS revenue
            FROM registrations r
            INNER JOIN ticket_tiers t ON t.tier_id = r.tier_id
            WHERE r.status != 'cancelled'
            GROUP BY t.label
            ORDER BY revenue DESC"
        );
        $byTierStatement->bind_result($tierLabel, $registrationCount, $ticketsSold, $revenue);
        $byTier = [];
        while ($byTierStatement->fetch()) {
            $byTier[] = [
                'tier_label' => $tierLabel,
                'registration_count' => (int) $registrationCount,
                'tickets_sold' => (int) $ticketsSold,
                'revenue' => (float) $revenue,
            ];
        }
        $byTierStatement->close();

        $crossStatement = $this->database->executePrepared(
            "SELECT COALESCE(NULLIF(TRIM(u.gender), ''), 'Unspecified') AS gender,
                    t.label AS tier_label,
                    COUNT(r.reg_id) AS registration_count,
                    COALESCE(SUM(r.qty), 0) AS tickets_sold,
                    COALESCE(SUM(r.total), 0) AS revenue
            FROM registrations r
            INNER JOIN users u ON u.user_id = r.user_id
            INNER JOIN ticket_tiers t ON t.tier_id = r.tier_id
            WHERE r.status != 'cancelled'
            GROUP BY COALESCE(NULLIF(TRIM(u.gender), ''), 'Unspecified'), t.label
            ORDER BY gender ASC, revenue DESC"
        );
        $crossStatement->bind_result($gender, $tierLabel, $registrationCount, $ticketsSold, $revenue);
        $byGenderAndTier = [];
        while ($crossStatement->fetch()) {
            $byGenderAndTier[] = [
                'gender' => $gender,
                'tier_label' => $tierLabel,
                'registration_count' => (int) $registrationCount,
                'tickets_sold' => (int) $ticketsSold,
                'revenue' => (float) $revenue,
            ];
        }
        $crossStatement->close();

        return [
            'by_gender' => $byGender,
            'by_tier' => $byTier,
            'by_gender_and_tier' => $byGenderAndTier,
        ];
    }

    public function updateStatus(int $regId, string $status): bool
    {
        $allowedStatuses = ['confirmed', 'checked_in', 'cancelled'];
        if ($regId < 1 || !in_array($status, $allowedStatuses, true)) {
            return false;
        }

        $check = $this->database->executePrepared(
            'SELECT reg_id FROM registrations WHERE reg_id = ? LIMIT 1',
            'i',
            [$regId]
        );
        $check->store_result();
        $exists = $check->num_rows > 0;
        $check->close();
        if (!$exists) {
            return false;
        }

        $this->database->executePrepared(
            'UPDATE registrations SET status = ? WHERE reg_id = ?',
            'si',
            [$status, $regId]
        )->close();

        return true;
    }
}
