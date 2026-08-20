<?php
// Motor de base de datos: 'sqlite' | 'mysql'
// Copia este archivo como db_config.php y ajusta los valores.
define('DB_DRIVER', 'sqlite');

// ── MySQL / MariaDB ──────────────────────────────────────────
define('DB_HOST',    'localhost');
define('DB_PORT',    3306);
define('DB_NAME',    'bellup');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');

// ── SQLite ───────────────────────────────────────────────────
define('DB_SQLITE_PATH', __DIR__ . '/comanda.db');
