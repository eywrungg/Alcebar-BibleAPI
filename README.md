# Holy Scripture Explorer

A PHP web application that retrieves Bible passages from the [Bible API](https://bible-api.com/) and presents them in a simple reading interface.

## Features
- Select a Bible book, chapter, verse and translation.
- Retrieve passages using HTTP requests and JSON responses.
- Cache recent results in the PHP session to avoid repeated requests.
- Display useful feedback for invalid references or network failures.

## Technology
PHP, cURL, HTML, CSS, sessions and the public Bible API.

## Getting started
Requirements: PHP with cURL enabled and an internet connection.

From the repository directory:

```bash
php -S localhost:8000
```

Open http://localhost:8000/index.php. Alternatively, place the repository in XAMPP's `htdocs` directory, start Apache and open the corresponding local URL.

## Project structure
`index.php` contains the request handling, session cache, and page interface.

**Author:** [Charles Alcebar](https://github.com/eywrungg)
