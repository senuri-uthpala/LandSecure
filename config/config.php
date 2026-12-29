<?php
// Database settings (WAMP / XAMPP default values)
define('DB_HOST', getenv('LS_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('LS_DB_PORT') ?: '3306');
define('DB_NAME', getenv('LS_DB_NAME') ?: 'landsecure_db');
define('DB_USER', getenv('LS_DB_USER') ?: 'root');
define('DB_PASS', getenv('LS_DB_PASS') ?: '');

// NIC / phone encryption key. Change BEFORE the first real use; never change it afterwards.
define('APP_KEY', 'change-this-to-a-long-random-secret-key');

// Public users can log in at any time. Only each OBJECTION is limited:
// it stays visible for this many days after it was submitted, then it is archived (never deleted).
define('OBJECTION_DAYS', 14);
define('DEFAULT_LANG', 'si');       // si | ta | en
define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024);

date_default_timezone_set('Asia/Colombo');
