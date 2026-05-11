<?php
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if (preg_match('#^/api/#', $uri)) {
    $file = __DIR__ . $uri;
    if (file_exists($file)) {
        return false;
    }
    http_response_code(404);
    echo json_encode(['error' => 'API endpoint not found']);
    return true;
}

if ($uri === '/') {
    $file = __DIR__ . '/public/login.html';
} else {
    $file = __DIR__ . '/public' . $uri;
}

if (file_exists($file)) {
    return false;
}

http_response_code(404);
echo 'Page not found';
return true;
