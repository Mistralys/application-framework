<?php
/**
 * @package Application
 * @subpackage Composer
 */

declare(strict_types=1);

namespace Application\Composer\RepositorySync;

use Application\Exception\ApplicationException;

/**
 * Exception thrown by the {@see RepositorySync} when the Composer
 * files cannot be read, or the consumer's file cannot be rewritten.
 *
 * @package Application
 * @subpackage Composer
 */
class RepositorySyncException extends ApplicationException
{
    public const int ERROR_FILE_NOT_FOUND = 9990601;
    public const int ERROR_INVALID_COMPOSER_FILE = 9990602;
    public const int ERROR_FORMATTING_NOT_REPRODUCIBLE = 9990603;
    public const int ERROR_CANNOT_WRITE_FILE = 9990604;
}
