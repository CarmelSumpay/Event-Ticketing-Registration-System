<?php

declare(strict_types=1);

class User
{
    public function __construct(private Database $database)
    {
    }

    public function register(
        string $fullName,
        string $email,
        string $password,
        ?string $gender = null,
        ?string $pronouns = null
    ): array {
        $fullName = trim($fullName);
        $email = strtolower(trim($email));
        $gender = ($gender !== null && trim($gender) !== '') ? trim($gender) : null;
        $pronouns = ($pronouns !== null && trim($pronouns) !== '') ? trim($pronouns) : null;
        $errors = [];

        $allowedGenders = ['Woman', 'Man', 'Non-binary', 'Self-describe'];
        if ($gender !== null && !in_array($gender, $allowedGenders, true)) {
            $errors['gender'] = 'Select a valid gender option.';
        }

        $nameLength = preg_match_all('/./us', $fullName);
        if ($nameLength === false || $nameLength < 4) {
            $errors['full_name'] = 'Full name must be at least 4 characters.';
        } elseif ($nameLength > 100) {
            $errors['full_name'] = 'Full name cannot exceed 100 characters.';
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Enter a valid email address.';
        } elseif (strlen($email) > 150) {
            $errors['email'] = 'Email cannot exceed 150 characters.';
        }

        $passwordLength = preg_match_all('/./us', $password);
        if ($passwordLength === false || $passwordLength < 8) {
            $errors['password'] = 'Password must be at least 8 characters.';
        }
        if ($pronouns !== null) {
            $pronounLength = preg_match_all('/./us', $pronouns);
            if ($pronounLength === false || $pronounLength > 50) {
                $errors['pronouns'] = 'Pronouns must be valid text and cannot exceed 50 characters.';
            }
        }

        if ($errors !== []) {
            return ['success' => false, 'errors' => $errors];
        }

        $duplicateCheck = $this->database->executePrepared(
            'SELECT user_id FROM users WHERE email = ? LIMIT 1',
            's',
            [$email]
        );
        $duplicateCheck->store_result();
        $emailExists = $duplicateCheck->num_rows > 0;
        $duplicateCheck->close();

        if ($emailExists) {
            return [
                'success' => false,
                'errors' => ['email' => 'An account with this email already exists.'],
            ];
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        if ($passwordHash === false) {
            throw new RuntimeException('Unable to secure the password.');
        }

        $this->database->executePrepared(
            "INSERT INTO users (full_name, email, password_hash, role, gender, pronouns)
             VALUES (?, ?, ?, 'attendee', ?, ?)",
            'sssss',
            [$fullName, $email, $passwordHash, $gender, $pronouns]
        )->close();

        return ['success' => true, 'errors' => []];
    }

    public function login(string $email, string $password): bool
    {
        $statement = $this->database->executePrepared(
            'SELECT user_id, full_name, password_hash, role, gender, pronouns
            FROM users WHERE email = ? LIMIT 1',
            's',
            [strtolower(trim($email))]
        );
        $statement->bind_result($userId, $fullName, $passwordHash, $role, $gender, $pronouns);

        if (!$statement->fetch()) {
            $statement->close();
            return false;
        }

        $statement->close();

        if (!password_verify($password, $passwordHash)) {
            return false;
        }

        $this->startSession();
        if (!session_regenerate_id(true)) {
            throw new RuntimeException('Unable to renew the session ID.');
        }

        $_SESSION['user_id'] = (int) $userId;
        $_SESSION['full_name'] = $fullName;
        $_SESSION['role'] = $role;
        $_SESSION['gender'] = $gender;
        $_SESSION['pronouns'] = $pronouns;

        return true;
    }

    public function logout(): void
    {
        $this->startSession();
        $_SESSION = [];
        $cookieCleared = true;
        if (ini_get('session.use_cookies')) {
            $cookieParams = session_get_cookie_params();
            $cookieCleared = setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $cookieParams['path'],
                'domain' => $cookieParams['domain'],
                'secure' => $cookieParams['secure'],
                'httponly' => $cookieParams['httponly'],
                'samesite' => $cookieParams['samesite'] ?? 'Lax',
            ]);
        }

        if (!session_destroy()) {
            throw new RuntimeException('Unable to destroy the session.');
        }

        if (!$cookieCleared) {
            throw new RuntimeException('Unable to clear the session cookie.');
        }
    }

    public function isLoggedIn(): bool
    {
        $this->startSession();

        return isset($_SESSION['user_id']);
    }

    public function isAdmin(): bool
    {
        return $this->isLoggedIn() && ($_SESSION['role'] ?? null) === 'admin';
    }

    public function requireLogin(string $redirect = 'login.php'): void
    {
        if (!$this->isLoggedIn()) {
            header('Location: ' . $redirect);
            exit;
        }
    }

    public function requireAdmin(string $redirect = '../login.php'): void
    {
        if (!$this->isAdmin()) {
            header('Location: ' . $redirect);
            exit;
        }
    }

    private function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        if (!session_start()) {
            throw new RuntimeException('Unable to start the session.');
        }
    }
}
