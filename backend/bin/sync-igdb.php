<?php

declare(strict_types=1);

require_once __DIR__ . '/../tests/bootstrap.php';

use App\Actions\SyncGamesAction;
use App\Core\Database;
use App\External\IgdbClient;
use App\Repositories\AlertRepository;
use App\Repositories\GameSyncRepository;
use App\Repositories\WishlistRepository;

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->load();

$pdo = Database::pdo();
$action = new SyncGamesAction(
    new IgdbClient(__DIR__ . '/../storage/igdb_token.json'),
    new GameSyncRepository($pdo),
    new WishlistRepository($pdo),
    new AlertRepository($pdo)
);

$result = $action->syncAll();
echo sprintf(
    "IGDB sync complete: %d games refreshed, %d date changes, %d alerts raised.\n",
    $result['synced'],
    $result['date_changes'],
    $result['alerts']
);
