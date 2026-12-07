<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Support\Env;

Env::load(dirname(__DIR__));

$host = Env::get('DB_HOST');
$port = (int) (Env::get('DB_PORT', '3306') ?? '3306');
$database = Env::get('DB_DATABASE');
$username = Env::get('DB_USERNAME');
$password = Env::get('DB_PASSWORD', '') ?? '';

if ($host === null || $database === null || $username === null) {
    fwrite(STDERR, "Database initialization skipped: incomplete connection settings.\n");
    exit(0);
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$attempts = 30;
$connection = null;

for ($attempt = 1; $attempt <= $attempts; $attempt++) {
    try {
        $connection = new mysqli($host, $username, $password, $database, $port);
        break;
    } catch (mysqli_sql_exception $exception) {
        if ($attempt === $attempts) {
            throw $exception;
        }
        fwrite(STDOUT, "Waiting for MySQL ({$attempt}/{$attempts})...\n");
        sleep(2);
    }
}

$connection->set_charset('utf8mb4');
$result = $connection->query(
    "SELECT COUNT(*) AS total FROM information_schema.tables " .
    "WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE'"
);
$row = $result->fetch_assoc();
$tableCount = (int) ($row['total'] ?? 0);

if ($tableCount > 0) {
    fwrite(STDOUT, "Database already initialized ({$tableCount} tables).\n");
    exit(0);
}

$schemaPath = dirname(__DIR__) . '/Database/veterinaria_x.sql';
$schema = file_get_contents($schemaPath);

if ($schema === false) {
    throw new RuntimeException("Unable to read database schema: {$schemaPath}");
}

$connection->multi_query($schema);
do {
    if ($result = $connection->store_result()) {
        $result->free();
    }
} while ($connection->more_results() && $connection->next_result());

fwrite(STDOUT, "Database initialized successfully.\n");

