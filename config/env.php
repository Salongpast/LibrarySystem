<?php
$path = __DIR__ . '/../.env';

if (is_file($path)) {
    $env = parse_ini_file($path, false, INI_SCANNER_RAW);

    foreach ($env as $key => $value) {
        if (getenv($key) === false) {
            putenv("$key=$value");
        }
    }
}