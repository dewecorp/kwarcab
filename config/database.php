<?php
declare(strict_types=1);

$envFile = dirname(__DIR__) . '/.env';
if (is_file($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$k, $v] = explode('=', $line, 2);
        $_ENV[trim($k)] = trim($v, " \t\"'");
    }
}

if (($_ENV['APP_ENV'] ?? 'production') === 'production') {
    $dbUser = (string) ($_ENV['DB_USER'] ?? 'root');
    $dbPass = (string) ($_ENV['DB_PASS'] ?? '');
    if ($dbUser === 'root' && $dbPass === '') {
        @error_log('SECURITY WARNING: DB_USER=root dan DB_PASS kosong pada APP_ENV=production. Set kredensial database hosting yang kuat di .env.');
    }
}

return [
    'host'    => $_ENV['DB_HOST'] ?? '127.0.0.1',
    'name'    => $_ENV['DB_NAME'] ?? 'kwarcab',
    'user'    => $_ENV['DB_USER'] ?? 'root',
    'pass'    => $_ENV['DB_PASS'] ?? '',
    'charset' => 'utf8mb4',
];
