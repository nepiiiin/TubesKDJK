<?php

date_default_timezone_set('Asia/Jakarta');

define('DATA_DIR', __DIR__ . '/data');
define('APP_PATH', '/crewlink');
define('REQUEST_TIMEOUT', 2);

// Kosongkan untuk deteksi otomatis.
define('MANUAL_ADDRESS', '');

if (!is_dir(DATA_DIR)) {
    mkdir(DATA_DIR, 0777, true);
}