<?php
if (!function_exists('rbj_load_dotenv')) {
    function rbj_load_dotenv(string $path): void
    {
        static $loaded = false;
        if ($loaded || !is_file($path) || !is_readable($path)) {
            $loaded = true;
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) {
            $loaded = true;
            return;
        }

        foreach ($lines as $line) {
            $line = trim($line);
            // Strip UTF-8 BOM if present (common when file is saved from Windows editors).
            $line = preg_replace('/^\xEF\xBB\xBF/', '', $line) ?? $line;
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            $parts = explode('=', $line, 2);
            if (count($parts) !== 2) {
                continue;
            }
            $key = trim($parts[0]);
            $value = trim($parts[1]);
            if ($key === '') {
                continue;
            }

            if (
                (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
                (str_starts_with($value, "'") && str_ends_with($value, "'"))
            ) {
                $value = substr($value, 1, -1);
            }

            // .env should be authoritative for app-level RBJ_* settings
            // to avoid stale OS/User env values overriding local config.
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        $loaded = true;
    }
}

rbj_load_dotenv(__DIR__ . '/.env');

if (!function_exists('rbj_env')) {
    function rbj_env(string $key, ?string $default = null): ?string
    {
        $value = getenv($key);
        if ($value !== false && $value !== null) {
            return (string)$value;
        }
        if (array_key_exists($key, $_ENV) && $_ENV[$key] !== null) {
            return (string)$_ENV[$key];
        }
        if (array_key_exists($key, $_SERVER) && $_SERVER[$key] !== null) {
            return (string)$_SERVER[$key];
        }
        return $default;
    }
}

if (!function_exists('rbj_env_bool')) {
    function rbj_env_bool(string $key, bool $default = false): bool
    {
        $raw = rbj_env($key);
        if ($raw === null || $raw === '') {
            return $default;
        }
        $parsed = filter_var($raw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        return $parsed !== null ? $parsed : $default;
    }
}

if (!function_exists('rbj_env_int')) {
    function rbj_env_int(string $key, int $default): int
    {
        $raw = rbj_env($key);
        if ($raw === null || $raw === '') {
            return $default;
        }
        $value = filter_var($raw, FILTER_VALIDATE_INT);
        return $value !== false ? (int)$value : $default;
    }
}

// Database configuration (override via .env values).
$servername = trim((string)rbj_env('RBJ_DB_HOST', 'localhost'));
$username = trim((string)rbj_env('RBJ_DB_USER', 'root'));
$password = (string)rbj_env('RBJ_DB_PASS', '');
$dbname = trim((string)rbj_env('RBJ_DB_NAME', 'motofit_db'));
$db_charset = trim((string)rbj_env('RBJ_DB_CHARSET', 'utf8mb4'));
if ($db_charset === '') {
    $db_charset = 'utf8mb4';
}

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset
$conn->set_charset($db_charset);

// SMTP configuration for PHPMailer (override via environment variables).
$smtp_encryption = strtolower(trim((string)rbj_env('RBJ_SMTP_ENCRYPTION', 'tls')));
if (!in_array($smtp_encryption, ['tls', 'ssl', 'none'], true)) {
    $smtp_encryption = 'tls';
}

$rbj_mail = [
    'enabled' => rbj_env_bool('RBJ_SMTP_ENABLED', false),
    'host' => trim((string)rbj_env('RBJ_SMTP_HOST', '')),
    'port' => rbj_env_int('RBJ_SMTP_PORT', 587),
    'username' => trim((string)rbj_env('RBJ_SMTP_USERNAME', '')),
    'password' => (string)rbj_env('RBJ_SMTP_PASSWORD', ''),
    'encryption' => $smtp_encryption, // tls|ssl|none
    'from_email' => trim((string)rbj_env('RBJ_SMTP_FROM_EMAIL', '')),
    'from_name' => trim((string)rbj_env('RBJ_SMTP_FROM_NAME', 'RBJ Accessories')),
    'reply_to' => trim((string)rbj_env('RBJ_SMTP_REPLY_TO', '')),
    'debug' => rbj_env_bool('RBJ_SMTP_DEBUG', false)
];
?>
