<?php
namespace App\Models;

class StringModel {
    private $dataDir;

    public function __construct() {
        // Sets the data directory path
        $this->dataDir = __DIR__ . '/../data/';
        if (!is_dir($this->dataDir)) {
            // Creates the /data/ directory if it doesn't exist
            mkdir($this->dataDir, 0755, true);
        }
    }

    /**
     * Gets the full file path for a given hash.
     */
    private function getFilePath($hash) {
        return $this->dataDir . basename($hash) . '.json';
    }
    
    /**
     * Finds a string's data by its value.
     */
    public function findByValue($value) {
        $hash = hash('sha256', $value);
        $filePath = $this->getFilePath($hash);

        if (!file_exists($filePath)) {
            return null;
        }
        return json_decode(file_get_contents($filePath), true);
    }

    /**
     * Creates, analyzes, and saves a new string.
     * Returns an array with ['error' => ..., 'data' => ...]
     */
    public function create($value) {
        // Check if it already exists
        if ($this->findByValue($value) !== null) {
            return ['error' => 'conflict', 'data' => null];
        }

        // --- Analysis Logic ---
        $hash = hash('sha256', $value);
        $lowerValue = strtolower($value);
        $charMap = [];
        foreach (str_split($value) as $char) {
            $charMap[$char] = ($charMap[$char] ?? 0) + 1;
        }

        $data = [
            'id' => $hash,
            'value' => $value,
            'properties' => [
                'length' => strlen($value),
                'is_palindrome' => ($lowerValue === strrev($lowerValue)),
                'unique_characters' => count(array_unique(str_split($value))),
                'word_count' => str_word_count($value),
                'sha256_hash' => $hash,
                'character_frequency_map' => (object)$charMap,
            ],
            'created_at' => gmdate('Y-m-d\TH:i:s\Z')
        ];
        // --- End Analysis ---

        // Save the file
        $bytesWritten = file_put_contents($this->getFilePath($hash), json_encode($data, JSON_PRETTY_PRINT));

        // CHECK:
        if ($bytesWritten === false) {
            return ['error' => 'internal_error', 'data' => 'Could not write to data directory.'];
        }
        
        return ['error' => null, 'data' => $data];
    }
    
    /**
     * Deletes a string by its value.
     * Returns true on success, false if not found.
     */
    public function delete($value) {
        $hash = hash('sha256', $value);
        $filePath = $this->getFilePath($hash);

        if (!file_exists($filePath)) {
            return false;
        }
        return unlink($filePath);
    }

    /**
     * Finds all strings, with optional filters.
     */
    public function findAll($filters) {
        $allStrings = [];
        $files = glob($this->dataDir . '*.json');

        foreach ($files as $file) {
            $data = json_decode(file_get_contents($file), true);
            if ($this->matchesFilters($data, $filters)) {
                $allStrings[] = $data;
            }
        }
        return $allStrings;
    }

    /**
     * Helper function to check if a string's data matches filters.
     */
    private function matchesFilters($data, $filters) {
        $props = $data['properties'];
        
        if (isset($filters['is_palindrome'])) {
            if ($props['is_palindrome'] !== filter_var($filters['is_palindrome'], FILTER_VALIDATE_BOOLEAN)) return false;
        }
        if (isset($filters['min_length'])) {
            if ($props['length'] < (int)$filters['min_length']) return false;
        }
        if (isset($filters['max_length'])) {
            if ($props['length'] > (int)$filters['max_length']) return false;
        }
        if (isset($filters['word_count'])) {
            if ($props['word_count'] !== (int)$filters['word_count']) return false;
        }
        if (isset($filters['contains_character'])) {
            if (strlen($filters['contains_character']) === 1) {
                 if (strpos($data['value'], $filters['contains_character']) === false) return false;
            }
        }
        
        return true; // All filters passed
    }
    
    /**
     * Parses a natural language query into a filter array.
     */
    public function parseNaturalLanguage($query) {
        $query = strtolower($query);
        $filters = [];
        if (preg_match('/(single|one) word/', $query)) $filters['word_count'] = 1;
        if (strpos($query, 'palindrom') !== false) $filters['is_palindrome'] = 'true';
        if (preg_match('/longer than (\d+)/', $query, $m)) $filters['min_length'] = (int)$m[1] + 1;
        if (preg_match('/shorter than (\d+)/', $query, $m)) $filters['max_length'] = (int)$m[1] - 1;
        if (preg_match('/containing the letter ([a-z])/', $query, $m)) $filters['contains_character'] = $m[1];
        if (strpos($query, 'first vowel') !== false) $filters['contains_character'] = 'a';
        return $filters;
    }
}