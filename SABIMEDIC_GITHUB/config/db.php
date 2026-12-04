<?php
// Configuración local: crea config/db.local.php (no se sube a Git).
$localConfig = __DIR__ . '/db.local.php';
if (file_exists($localConfig)) {
    require $localConfig;
} else {
    define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
    define('DB_PORT', (int)(getenv('DB_PORT') ?: 3306));
    define('DB_USER', getenv('DB_USER') ?: 'root');
    define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
    define('DB_NAME', getenv('DB_NAME') ?: 'bdsabimedicjesus');
}
