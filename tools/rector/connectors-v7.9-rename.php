<?php
/**
 * Rector config that renames the legacy Connectors classes to their
 * namespaced equivalents (Application Framework version 7.9).
 *
 * The class map lives in {@see connectors-v7.9-class-map.php}. No paths
 * are configured here: pass them on the command line.
 *
 * Consumer invocation:
 *
 * ```
 * vendor/bin/rector process <paths> --config vendor/mistralys/application_framework/tools/rector/connectors-v7.9-rename.php
 * ```
 *
 * @package Application
 * @subpackage Connectors
 */

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Renaming\Rector\Name\RenameClassRector;

/** @var array<string,string> $classMap */
$classMap = require __DIR__ . '/connectors-v7.9-class-map.php';

return RectorConfig::configure()
    ->withConfiguredRule(RenameClassRector::class, $classMap);
