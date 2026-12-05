<?php

declare(strict_types=1);

class Event
{
    public function __construct(private Database $database)
    {
    }

    public function getAllEventsWithSchedules(bool $activeOnly = true): array
    {
        $sql = 'SELECT e.event_id, e.event_key, e.name, e.is_active, e.created_at,
                       s.schedule_id, s.day_label, s.event_date, s.guest
                FROM events e
                LEFT JOIN event_schedules s ON s.event_id = e.event_id';
        if ($activeOnly) {
            $sql .= ' WHERE e.is_active = 1';
        }
        $sql .= ' ORDER BY e.event_id, s.event_date, s.schedule_id';

        $statement = $this->database->executePrepared($sql);
        $statement->bind_result(
            $eventId,
            $eventKey,
            $name,
            $isActive,
            $createdAt,
            $scheduleId,
            $dayLabel,
            $eventDate,
            $guest
        );

        $events = [];
        while ($statement->fetch()) {
            if (!isset($events[$eventId])) {
                $events[$eventId] = [
                    'event_id' => (int) $eventId,
                    'event_key' => $eventKey,
                    'name' => $name,
                    'is_active' => (int) $isActive,
                    'created_at' => $createdAt,
                    'schedules' => [],
                ];
            }

            if ($scheduleId !== null) {
                $events[$eventId]['schedules'][] = [
                    'schedule_id' => (int) $scheduleId,
                    'day_label' => $dayLabel,
                    'event_date' => $eventDate,
                    'guest' => $guest,
                ];
            }
        }
        $statement->close();

        return array_values($events);
    }

    public function getEventById(int $eventId): ?array
    {
        $statement = $this->database->executePrepared(
            'SELECT e.event_id, e.event_key, e.name, e.is_active, e.created_at,
                    s.schedule_id, s.day_label, s.event_date, s.guest
             FROM events e
             LEFT JOIN event_schedules s ON s.event_id = e.event_id
             WHERE e.event_id = ?
             ORDER BY s.event_date, s.schedule_id',
            'i',
            [$eventId]
        );
        $statement->bind_result(
            $rowEventId,
            $eventKey,
            $name,
            $isActive,
            $createdAt,
            $scheduleId,
            $dayLabel,
            $eventDate,
            $guest
        );

        $event = null;
        while ($statement->fetch()) {
            if ($event === null) {
                $event = [
                    'event_id' => (int) $rowEventId,
                    'event_key' => $eventKey,
                    'name' => $name,
                    'is_active' => (int) $isActive,
                    'created_at' => $createdAt,
                    'schedules' => [],
                ];
            }

            if ($scheduleId !== null) {
                $event['schedules'][] = [
                    'schedule_id' => (int) $scheduleId,
                    'day_label' => $dayLabel,
                    'event_date' => $eventDate,
                    'guest' => $guest,
                ];
            }
        }
        $statement->close();

        return $event;
    }

    public function createEvent(
        string $eventKey,
        string $name,
        string $dayLabel,
        string $eventDate,
        string $guest
    ): array {
        $eventKey = trim($eventKey);
        $name = trim($name);
        $dayLabel = trim($dayLabel);
        $eventDate = trim($eventDate);
        $guest = trim($guest);
        $errors = [];

        foreach ([
            'event_key' => $eventKey,
            'name' => $name,
            'day_label' => $dayLabel,
            'event_date' => $eventDate,
            'guest' => $guest,
        ] as $field => $value) {
            if ($value === '') {
                $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' is required.';
            }
        }
        if ($eventDate !== '' && !$this->isValidDate($eventDate)) {
            $errors['event_date'] = 'Enter a valid date in YYYY-MM-DD format.';
        }
        if ($errors !== []) {
            return ['success' => false, 'errors' => $errors];
        }

        $duplicateCheck = $this->database->executePrepared(
            'SELECT event_id FROM events WHERE event_key = ? LIMIT 1',
            's',
            [$eventKey]
        );
        $duplicateCheck->store_result();
        $eventKeyExists = $duplicateCheck->num_rows > 0;
        $duplicateCheck->close();
        if ($eventKeyExists) {
            return [
                'success' => false,
                'errors' => ['event_key' => 'An event with this key already exists.'],
            ];
        }

        $connection = $this->database->getConnection();
        $connection->begin_transaction();
        try {
            $this->database->executePrepared(
                'INSERT INTO events (event_key, name, is_active) VALUES (?, ?, 1)',
                'ss',
                [$eventKey, $name]
            )->close();
            $eventId = (int) $connection->insert_id;

            $this->database->executePrepared(
                'INSERT INTO event_schedules (event_id, day_label, event_date, guest)
                 VALUES (?, ?, ?, ?)',
                'isss',
                [$eventId, $dayLabel, $eventDate, $guest]
            )->close();

            $connection->commit();
        } catch (Throwable $exception) {
            $connection->rollback();
            throw $exception;
        }

        return ['success' => true, 'errors' => []];
    }

    public function updateEvent(
        int $eventId,
        string $name,
        int $isActive,
        int $scheduleId,
        string $dayLabel,
        string $eventDate,
        string $guest
    ): array {
        $name = trim($name);
        $dayLabel = trim($dayLabel);
        $eventDate = trim($eventDate);
        $guest = trim($guest);
        $errors = [];

        if ($eventId < 1) {
            $errors['event_id'] = 'Select a valid event.';
        }
        if ($scheduleId < 1) {
            $errors['schedule_id'] = 'Select a valid schedule.';
        }
        if ($name === '') {
            $errors['name'] = 'Name is required.';
        }
        if ($isActive !== 0 && $isActive !== 1) {
            $errors['is_active'] = 'Active status must be 0 or 1.';
        }
        if ($dayLabel === '') {
            $errors['day_label'] = 'Day label is required.';
        }
        if (!$this->isValidDate($eventDate)) {
            $errors['event_date'] = 'Enter a valid date in YYYY-MM-DD format.';
        }
        if ($errors !== []) {
            return ['success' => false, 'errors' => $errors];
        }

        $scheduleCheck = $this->database->executePrepared(
            'SELECT schedule_id FROM event_schedules
             WHERE schedule_id = ? AND event_id = ? LIMIT 1',
            'ii',
            [$scheduleId, $eventId]
        );
        $scheduleCheck->store_result();
        $scheduleExists = $scheduleCheck->num_rows > 0;
        $scheduleCheck->close();
        if (!$scheduleExists) {
            return [
                'success' => false,
                'errors' => ['schedule_id' => 'The selected schedule does not belong to this event.'],
            ];
        }

        $connection = $this->database->getConnection();
        $connection->begin_transaction();
        try {
            $this->database->executePrepared(
                'UPDATE events SET name = ?, is_active = ? WHERE event_id = ?',
                'sii',
                [$name, $isActive, $eventId]
            )->close();
            $this->database->executePrepared(
                'UPDATE event_schedules
                 SET day_label = ?, event_date = ?, guest = ?
                 WHERE schedule_id = ? AND event_id = ?',
                'sssii',
                [$dayLabel, $eventDate, $guest, $scheduleId, $eventId]
            )->close();
            $connection->commit();
        } catch (Throwable $exception) {
            $connection->rollback();
            throw $exception;
        }

        return ['success' => true, 'errors' => []];
    }

    public function deleteEvent(int $eventId): array
    {
        if ($eventId < 1) {
            return ['success' => false, 'errors' => ['Select a valid event.']];
        }

        try {
            $statement = $this->database->executePrepared(
                'DELETE FROM events WHERE event_id = ?',
                'i',
                [$eventId]
            );
            $deleted = $statement->affected_rows > 0;
            $statement->close();
        } catch (mysqli_sql_exception $exception) {
            if ($exception->getCode() !== 1451) {
                throw $exception;
            }

            return [
                'success' => false,
                'errors' => ['Cannot delete this event because tickets have already been sold. Archive it instead.'],
            ];
        }

        if (!$deleted) {
            return ['success' => false, 'errors' => ['Event not found.']];
        }

        return ['success' => true, 'errors' => []];
    }

    private function isValidDate(string $date): bool
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            return false;
        }

        [$year, $month, $day] = array_map('intval', explode('-', $date));

        return checkdate($month, $day, $year);
    }
}
