<?php
/**
 * @package Application
 * @subpackage AppSettings
 */

declare(strict_types=1);

namespace Application\AppSettings\Admin;

/**
 * Outcome of a processed {@see AppSettingsEditForm} submission:
 * which setting was written, and whether it replaced an existing one.
 *
 * @package Application
 * @subpackage AppSettings
 */
final class AppSettingsEditResult
{
    private string $key;
    private bool $overwritten;

    public function __construct(string $key, bool $overwritten)
    {
        $this->key = $key;
        $this->overwritten = $overwritten;
    }

    /**
     * The (trimmed) key of the setting that was written.
     */
    public function getKey() : string
    {
        return $this->key;
    }

    /**
     * Whether the write replaced an already existing setting
     * (`true`), or added a new one (`false`).
     */
    public function isOverwritten() : bool
    {
        return $this->overwritten;
    }
}
