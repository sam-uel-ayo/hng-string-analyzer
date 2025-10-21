<?php
namespace App\Controllers;

use App\Models\StringModel;
use App\Utils;

class StringController {
    private $model;

    public function __construct() {
        $this->model = new StringModel();
    }

    /**
     * Endpoint 1: POST /strings
     */
    public function create() {
        $input = json_decode(file_get_contents('php://input'), true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Utils::json(['error' => 'Bad Request', 'message' => 'Invalid JSON body.'], 400);
        }
        if (!isset($input['value'])) {
            Utils::json(['error' => 'Bad Request', 'message' => 'Missing "value" field.'], 400);
        }
        if (!is_string($input['value'])) {
            Utils::json(['error' => 'Unprocessable Entity', 'message' => '"value" must be a string.'], 422);
        }

        $result = $this->model->create($input['value']);

        if ($result['error'] === 'conflict') {
            Utils::json(['error' => 'Conflict', 'message' => 'String already exists.'], 409);
        }

        Utils::json($result['data'], 201); // 201 Created
    }

    /**
     * Endpoint 2: GET /strings/{value}
     */
    public function get($value) {
        $data = $this->model->findByValue(urldecode($value));
        if ($data === null) {
            Utils::json(['error' => 'Not Found', 'message' => 'String does not exist.'], 404);
        }
        Utils::json($data, 200);
    }

    /**
     * Endpoint 5: DELETE /strings/{value}
     */
    public function delete($value) {
        if ($this->model->delete(urldecode($value))) {
            Utils::json(null, 204); // 204 No Content
        } else {
            Utils::json(['error' => 'Not Found', 'message' => 'String does not exist.'], 404);
        }
    }

    /**
     * Endpoint 3: GET /strings
     */
    public function getAll($queryParams) {
        // Simple validation for query params
        $validParams = ['is_palindrome', 'min_length', 'max_length', 'word_count', 'contains_character'];
        foreach (array_keys($queryParams) as $param) {
            if (!in_array($param, $validParams)) {
                Utils::json(['error' => 'Bad Request', 'message' => "Invalid query parameter: $param"], 400);
            }
        }
        
        $allStrings = $this->model->findAll($queryParams);
        
        $response = [
            'data' => $allStrings,
            'count' => count($allStrings),
            'filters_applied' => (object)$queryParams
        ];
        Utils::json($response, 200);
    }
    
    /**
     * Endpoint 4: GET /strings/filter-by-natural-language
     */
    public function getNatural($queryParams) {
        if (!isset($queryParams['query'])) {
             Utils::json(['error' => 'Bad Request', 'message' => 'Missing "query" parameter.'], 400);
        }
        
        $query = $queryParams['query'];
        $parsedFilters = $this->model->parseNaturalLanguage($query);

        if (empty($parsedFilters)) {
             Utils::json(['error' => 'Bad Request', 'message' => 'Unable to parse natural language query.'], 400);
        }
        
        $allStrings = $this->model->findAll($parsedFilters);

        $response = [
            'data' => $allStrings,
            'count' => count($allStrings),
            'interpreted_query' => [
                'original' => $query,
                'parsed_filters' => (object)$parsedFilters
            ]
        ];
        
        Utils::json($response, 200);
    }
}