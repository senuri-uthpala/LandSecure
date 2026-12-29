<?php
// Setup checker. Delete this file after installation.
require 'config/config.php';
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Open this on the server PC only.'); }
header('Content-Type: text/plain; charset=utf-8');
echo 'PHP ' . PHP_VERSION . (PHP_VERSION_ID >= 80000 ? " OK\n" : " - PHP 8.0 or newer is required\n");
foreach (['pdo_mysql', 'mbstring', 'openssl', 'zip', 'SimpleXML', 'fileinfo'] as $x) echo "$x: " . (extension_loaded($x) ? 'OK' : 'MISSING') . "\n";
echo 'storage folder writable: ' . (is_writable(__DIR__ . '/storage') ? 'OK' : 'NO') . "\n";
try {
    $p = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    echo 'database: OK (' . $p->query('SELECT COUNT(*) FROM ds_divisions')->fetchColumn() . " DS divisions)\n";
} catch (Exception $e) { echo "database: FAILED - import database/landsecure.sql and check config/config.php\n"; }
