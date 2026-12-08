<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Halaman utama
if ($path === '/' || $path === '') {
    require __DIR__ . '/index.php';
    return true;
}

// Blokir file dan folder sensitif
if (preg_match('#^/(config|database|tests)(/|$)#', $path)
    || preg_match('#\.(sql|toml|env|md|yml|yaml)$#i', $path)) {
    http_response_code(403);
    echo 'Forbidden';
    return true;
}

// Selain itu, layani file seperti biasa
return false;
