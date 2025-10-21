<?php
// Set a default timezone
date_default_timezone_set('UTC');

// 1. Load all our classes
require_once __DIR__ . '/app/utils.php';
require_once __DIR__ . '/app/models/StringModel.php';
require_once __DIR__ . '/app/controllers/StringController.php';

use App\Controllers\StringController;
use App\Utils;

// 2. Parse the request
$method = $_SERVER['REQUEST_METHOD'];
$path = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$parts = explode('/', $path);
$queryParams = $_GET;

// Our resource is always 'strings'
$resource = $parts[0] ?? null;
$param = $parts[1] ?? null;

// 3. The Router
if ($resource !== 'strings') {
    // Handle root request (e.g., https://hng-analyzer.samayo.com.ng/)
    if(empty($resource)) {
        Utils::json(['status' => 'API is running', 'message' => 'Welcome to the String Analyzer API']);
    } else {
        Utils::json(['error' => 'Not Found', 'message' => "Endpoint '/$resource' does not exist."], 404);
    }
}

// We have a request for /strings. Instantiate the controller.
$controller = new StringController();

// 4. Call the correct controller method based on HTTP method and path
try {
    switch ($method) {
        case 'POST':
            if ($param === null) {
                $controller->create(); // POST /strings
            }
            break;

        case 'GET':
            if ($param === 'filter-by-natural-language') {
                $controller->getNatural($queryParams); // GET /strings/filter-by-natural-language
            } elseif ($param !== null) {
                $controller->get($param); // GET /strings/{value}
            } else {
                $controller->getAll($queryParams); // GET /strings
            }
            break;

        case 'DELETE':
            if ($param !== null) {
                $controller->delete($param); // DELETE /strings/{value}
            }
            break;
        
        default:
            // Handle other methods like PUT, OPTIONS, etc.
            Utils::json(['error' => 'Method Not Allowed'], 405);
            break;
    }
} catch (Exception $e) {
    // Generic error handler
    Utils::json(['error' => 'Internal Server Error', 'message' => $e->getMessage()], 500);
}

// If nothing matched (e.g., POST /strings/foo), send a 404
Utils::json(['error' => 'Not Found', 'message' => 'The requested endpoint does not exist.'], 404);