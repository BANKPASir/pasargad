<?php
/**
 * router.php - used only by the local PHP server (run.bat).
 * The built-in PHP server ignores .htaccess, so this blocks users.json instead.
 */
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if (basename((string)$path) === 'users.json') {
    http_response_code(403);
    echo 'Forbidden';
    return true;
}

return false; // serve the requested file / run the PHP file normally
