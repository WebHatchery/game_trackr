<?php

declare(strict_types=1);

require_once __DIR__ . '/../tests/bootstrap.php';

use App\Actions\SyncPricesAction;
use App\Core\Database;
use App\External\ItadClient;
use App\Repositories\AlertRepository;
use App\Repositories\PriceSyncRepository;

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->load();

$pdo = Database::pdo();
$action = new SyncPricesAction(
    new ItadClient(),
    new PriceSyncRepository($pdo),
    new AlertRepository($pdo)
);

$result = $action->syncAll();
echo sprintf(
    "Price sync complete: %d games, %d price rows, %d alerts raised.\n",
    $result['games'],
    $result['prices'],
    $result['alerts']
);
