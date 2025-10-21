<?php
namespace App;

class Utils {
    /**
     * Sends a JSON response and sets the HTTP status code.
     * @param mixed $data The data to encode as JSON.
     * @param int $statusCode The HTTP status code (e.g., 200, 404, 201).
     */
    public static function json($data = null, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');

        if ($statusCode === 204) {
            exit;
        }

        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit; // Stop execution
    }
}