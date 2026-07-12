<?php

declare(strict_types=1);

$autoloader = null;
$searchPaths = [
    __DIR__ . '/../vendor/autoload.php',
    __DIR__ . '/../../../../vendor/autoload.php',
    __DIR__ . '/../../../vendor/autoload.php',
];

foreach ($searchPaths as $path) {
    if (file_exists($path)) {
        $autoloader = $path;
        break;
    }
}

if ($autoloader === null) {
    fwrite(STDERR, "Autoloader not found. Run composer install at the WebHatchery root.\n");
    exit(1);
}

require_once $autoloader;

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->load();

function requiredEnv(string $name): string
{
    $value = trim((string) ($_ENV[$name] ?? ''));
    if ($value === '') {
        fwrite(STDERR, "{$name} environment variable is required.\n");
        exit(1);
    }

    return $value;
}

$host = requiredEnv('DB_HOST');
$port = requiredEnv('DB_PORT');
$name = requiredEnv('DB_NAME');
$user = requiredEnv('DB_USER');
$password = (string) ($_ENV['DB_PASSWORD'] ?? '');

$pdo = new PDO(
    "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
    $user,
    $password,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

function runSqlFile(PDO $pdo, string $file): void
{
    $sql = file_get_contents($file);
    if ($sql === false) {
        throw new RuntimeException("Cannot read {$file}");
    }

    // Strip full-line comments, then execute statement by statement.
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    $statements = array_filter(
        array_map('trim', preg_split('/;\s*(?:\r?\n|$)/', $sql)),
        static fn (string $statement): bool => $statement !== ''
    );

    foreach ($statements as $statement) {
        $pdo->exec($statement);
    }
}

$migrations = glob(__DIR__ . '/../database/[0-9]*.sql') ?: [];
sort($migrations);

if ($migrations === []) {
    fwrite(STDERR, "No migration files found in database/.\n");
    exit(1);
}

foreach ($migrations as $migration) {
    echo 'Running ' . basename($migration) . "...\n";
    runSqlFile($pdo, $migration);
}

$gameCount = (int) $pdo->query('SELECT COUNT(*) FROM games')->fetchColumn();

if ($gameCount === 0) {
    $seed = __DIR__ . '/../database/seed_dev.sql';
    if (file_exists($seed)) {
        echo "Games table empty — loading seed_dev.sql...\n";
        runSqlFile($pdo, $seed);
    }
} else {
    echo "Games table already has {$gameCount} rows — skipping seed.\n";
}

foreach (['games', 'platforms', 'genres', 'game_stores', 'prices', 'release_date_changes', 'wishlist_items', 'alerts'] as $table) {
    $count = (int) $pdo->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
    echo str_pad($table, 22) . $count . "\n";
}

echo "Database initialised.\n";
