<?php

declare(strict_types=1);

/**
 * CAS test configuration constant stubs.
 *
 * Stands in for `tests/application/config/test-cas-config.php`
 * when that local file is absent, so PHPStan can analyse the CAS
 * session class without it. Each constant is guarded with
 * `defined()`, so the real definitions win when the local file exists.
 *
 * Must be loaded after `tests/bootstrap.php`, which includes the
 * local config file; loaded earlier, the stubs would collide with
 * the real constants.
 */

if(!defined('TESTS_CAS_FIELD_EMAIL')) {
    define('TESTS_CAS_FIELD_EMAIL', '');
}

if(!defined('TESTS_CAS_FIELD_FIRST_NAME')) {
    define('TESTS_CAS_FIELD_FIRST_NAME', '');
}

if(!defined('TESTS_CAS_FIELD_LAST_NAME')) {
    define('TESTS_CAS_FIELD_LAST_NAME', '');
}

if(!defined('TESTS_CAS_FIELD_FOREIGN_ID')) {
    define('TESTS_CAS_FIELD_FOREIGN_ID', '');
}
