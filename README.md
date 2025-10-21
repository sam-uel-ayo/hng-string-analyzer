# HNG Stage 1 Task: String Analyzer Service

## Overview

This project is a solution for the **HNG Stage 1 Backend task**. It's a complete RESTful API built with **vanilla PHP** that analyzes strings, computes their properties, and stores the results.

The API is built using a standard MVC-like pattern (Model-View-Controller) with a single entry point (`index.php`) acting as a router. It uses a simple, high-performance file-based storage system (one JSON file per string) and has no external dependencies.

---

## Features

* **RESTful Endpoints:** Implements all 5 required endpoints:
    * `POST /strings`: Analyzes and creates a new string entry.
    * `GET /strings/{string_value}`: Retrieves a specific string's analysis.
    * `GET /strings`: Retrieves all strings with advanced filtering.
    * `GET /strings/filter-by-natural-language`: Parses natural language queries into filters.
    * `DELETE /strings/{string_value}`: Deletes a specific string.
* **Dynamic Analysis:** Computes length, palindrome status, word count, unique characters, SHA256 hash, and a character frequency map.
* **File-Based Storage:** Uses the `app/data/` directory as a simple, no-SQL "database," storing each string's analysis in a separate JSON file for fast lookups and no race conditions.
* **Clean Architecture:**
    * **Single Entry Point:** All requests are handled by `index.php`.
    * **Routing:** A simple router in `index.php` maps URLs to `StringController` methods.
    * **Separation of Concerns:**
        * `StringController` handles HTTP requests and validation.
        * `StringModel` handles all business logic and data storage.
        * `Utils` provides a helper for standardized JSON responses.

---

## Requirements

* PHP 7.4 or higher
* A web server (Apache with `mod_rewrite` enabled, or Nginx)
* The `app/data/` directory must be writable by the web server user.

---

## Folder Structure

The project is organized to separate routing, request logic (controllers), and business logic (models).

```

/public\_html/
├── .htaccess                 \# Apache rewrite rules to route all requests to index.php
├── index.php                 \# Main router / entry point
└── app/
├── controllers/
│   └── StringController.php  \# Handles all request/response logic
├── models/
│   └── StringModel.php       \# Handles all data analysis and file storage
├── data/                   \# (Ignored by Git) Where JSON files are stored
└── utils.php               \# Helper class for sending JSON responses

````

---

## Installation and Setup

Follow these steps to get the project running on your server.

### Step 1: Clone the Repository

```bash
git clone <your-repository-url>
cd public_html
````

### Step 2: Set Directory Permissions

This is the **most important step**. The API needs to write files to the `app/data/` directory. You must make this directory and give ownership to your web server's user.

```bash
# 1. Create the data directory
mkdir app/data

# 2. Find your web server user (e.g., www-data, serveruser, nobody)
# (If you don't know it, create a temp test.php file with <?php echo exec('whoami'); ?>)
#
# 3. Give that user ownership
# Replace 'serveruser' with your actual server user
chown serveruser:serveruser app/data

# 4. Set permissions
chmod 755 app/data
```

### Step 3: Test the API

Your API should now be live at your domain. You can test it with `curl`.

#### Test 1: Create a string

```bash
curl -X POST '[https://hng-analyzer.samayo.com.ng/strings](https://hng-analyzer.samayo.com.ng/strings)' \
-H 'Content-Type: application/json' \
-d '{"value": "A man, a plan, a canal: Panama"}'
```

#### Test 2: Try to create it again (should fail)

```bash
curl -X POST '[https://hng-analyzer.samayo.com.ng/strings](https://hng-analyzer.samayo.com.ng/strings)' \
-H 'Content-Type: application/json' \
-d '{"value": "A man, a plan, a canal: Panama"}'
```

#### Test 3: Get the string

```bash
# Note the URL encoding for spaces and special characters
curl '[https://hng-analyzer.samayo.com.ng/strings/A%20man%2C%20a%20plan%2C%20a%20canal%3A%20Panama](https://hng-analyzer.samayo.com.ng/strings/A%20man%2C%20a%20plan%2C%20a%20canal%3A%20Panama)'
```

-----

## API Response Examples

### ✅ `POST /strings` - Success (201 Created)

```json
{
    "id": "f29094396b14616c68a01f01c86e2c8d52367f0160b24fed51d93410c5185675",
    "value": "A man, a plan, a canal: Panama",
    "properties": {
        "length": 30,
        "is_palindrome": true,
        "unique_characters": 10,
        "word_count": 7,
        "sha256_hash": "f29094396b14616c68a01f01c86e2c8d52367f0160b24fed51d93410c5185675",
        "character_frequency_map": {
            "A": 1,
            " ": 6,
            "m": 1,
            "a": 5,
            "n": 3,
            ",": 2,
            "p": 1,
            "l": 1,
            "c": 1,
            ":": 1,
            "P": 1
        }
    },
    "created_at": "2025-10-21T14:30:00Z"
}
```

### ✅ `GET /strings?is_palindrome=true` - Success (200 OK)

```json
{
    "data": [
        {
            "id": "f29094396b14616c68a01f01c86e2c8d52367f0160b24fed51d93410c5185675",
            "value": "A man, a plan, a canal: Panama",
            "properties": { ... },
            "created_at": "2025-10-21T14:30:00Z"
        }
    ],
    "count": 1,
    "filters_applied": {
        "is_palindrome": "true"
    }
}
```

### ⚠️ `POST /strings` - Error (409 Conflict)

```json
{
    "error": "Conflict",
    "message": "String already exists."
}
```

### ⚠️ `GET /strings/nonexistent` - Error (404 Not Found)

```json
{
    "error": "Not Found",
    "message": "String does not exist."
}
```

-----

## How the System Works

1.  **Request Routing:**
    The `.htaccess` file rewrites all requests (e.g., `/strings/hello`) to `index.php`.
    `index.php` acts as the main router. It parses the URL and HTTP method.

2.  **Controller:**
    The router instantiates `StringController` and calls the correct method (e.g., `get("hello")`, `create()`, `delete("hello")`).

3.  **Model:**
    The `StringController` method calls the `StringModel` to do the actual work (e.g., `findByValue()`, `create()`). The model analyzes the string, reads from, or writes to a JSON file in the `app/data/` directory.

4.  **Response:**
    The controller gets the data (or error) from the model and uses the `Utils::json()` helper to send the final, standardized JSON response with the correct HTTP status code.

-----

## Troubleshooting

| Issue | Possible Cause | Solution |
| :--- | :--- | :--- |
| **404 Not Found** for all routes | `.htaccess` not read / `mod_rewrite` disabled | Ensure your Apache configuration (e.g., `apache2.conf`) has `AllowOverride All` for your site directory. |
| **`POST` works but `GET` is 404** | File permissions error | The `app/data/` directory is not writable by your web server user. |
| `"Could not write to data directory."` | File permissions error | Run `chown [user]:[group] app/data` (e.g., `chown hngan1625:hngan1625 app/data`). |
| **`DELETE` works but shows a 404** | Bug in `Utils::json` | This was a known bug. Ensure `Utils::json` uses `exit;` for `statusCode === 204`. |

-----

## Submission Information

**Full Name:** samuel Ayomide
**Email:** [samayo.dev@gmail.com](mailto:samayo.dev@gmail.com)
**Stack:** PHP

```
```