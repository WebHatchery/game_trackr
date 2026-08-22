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
    header('HTTP/1.1 500 Internal Server Error');
    echo "Autoloader not found. Run composer install before starting the backend.";
    exit(1);
}

require_once $autoloader;

spl_autoload_register(function (string $class): void {
    if (strpos($class, 'App\\') !== 0) {
        return;
    }

    $path = __DIR__ . '/../src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (file_exists($path)) {
        require_once $path;
    }
}, true, true);

use App\Controllers\AlertController;
use App\Controllers\DashboardController;
use App\Controllers\GameController;
use App\Controllers\HealthController;
use App\Controllers\IgdbController;
use App\Controllers\SyncController;
use App\Controllers\WishlistController;
use App\Core\Env;
use App\Core\Router;
use App\Core\Response;
use App\Middleware\SyncTokenMiddleware;
use App\Middleware\WebHatcheryJwtMiddleware;
use Dotenv\Dotenv;

try {
    $dotenv = Dotenv::createImmutable(__DIR__ . '/../');
    $dotenv->load();
} catch (\Throwable $exception) {
}

try {
    $allowedOrigin = Env::required('CORS_ORIGIN');
} catch (\Throwable $exception) {
    header('HTTP/1.1 500 Internal Server Error');
    header('Content-Type: application/json');
    error_log('Game Trackr configuration error: ' . $exception->getMessage());
    echo json_encode(['success' => false, 'message' => 'An unexpected server error occurred.']);
    exit(1);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    header('Access-Control-Allow-Origin: ' . $allowedOrigin);
    header('Access-Control-Allow-Headers: X-Requested-With, Content-Type, Accept, Origin, Authorization');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, PATCH, OPTIONS');
    header('Access-Control-Max-Age: 86400');
    exit(0);
}

header('Access-Control-Allow-Origin: ' . $allowedOrigin);

$router = new Router();
$router->setBasePath($_ENV['API_BASE_PATH'] ?? '/api/v1');

$router->get('/health', [HealthController::class, 'check']);

$router->get('/games', [GameController::class, 'index']);
$router->get('/games/{id}', [GameController::class, 'show']);

$router->get('/releases/dashboard', [DashboardController::class, 'show'], [WebHatcheryJwtMiddleware::optional()]);

$router->get('/wishlist', [WishlistController::class, 'index'], [WebHatcheryJwtMiddleware::required()]);
$router->post('/wishlist', [WishlistController::class, 'store'], [WebHatcheryJwtMiddleware::required()]);
$router->put('/wishlist/{gameId}', [WishlistController::class, 'update'], [WebHatcheryJwtMiddleware::required()]);
$router->delete('/wishlist/{gameId}', [WishlistController::class, 'destroy'], [WebHatcheryJwtMiddleware::required()]);

$router->get('/alerts', [AlertController::class, 'index'], [WebHatcheryJwtMiddleware::required()]);
$router->post('/alerts/{id}/seen', [AlertController::class, 'markSeen'], [WebHatcheryJwtMiddleware::required()]);

$router->get('/igdb/search', [IgdbController::class, 'search'], [WebHatcheryJwtMiddleware::required()]);
$router->post('/games/import', [IgdbController::class, 'import'], [WebHatcheryJwtMiddleware::required()]);

$router->post('/sync/igdb', [SyncController::class, 'igdb'], [new SyncTokenMiddleware()]);
$router->post('/sync/prices', [SyncController::class, 'prices'], [new SyncTokenMiddleware()]);

try {
    $router->handle();
} catch (\Throwable $exception) {
    error_log('Game Trackr unhandled exception: ' . $exception->getMessage());
    (new Response())->error('An unexpected server error occurred.', 500);
}
