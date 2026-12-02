<?php

declare(strict_types=1);

namespace Application\AppSettings;

use AppUtils\Interfaces\StringPrimaryRecordInterface;

class AppSettingDef implements StringPrimaryRecordInterface
{
    public const string SETTING_TYPE_STRING = 'string';
    public const string SETTING_TYPE_BOOLEAN = 'boolean';
    public const string SETTING_TYPE_INTEGER = 'integer';
    public const string SETTING_TYPE_FLOAT = 'float';

    private string $name;
    private string $type;
    private string $description;
    private bool $warnWhenEnabled;

    public function __construct(string $name, string $type, string $description = '', bool $warnWhenEnabled = false)
    {
        $this->name = $name;
        $this->type = $type;
        $this->description = $description;
        $this->warnWhenEnabled = $warnWhenEnabled;
    }

    public function getID(): string
    {
        return $this->getName();
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getType(): string
    {
        return $this->type;
    }

    /**
     * Whether changing this setting to `true` through the
     * {@see AppSettingWriter} is logged as a warning. Meaningful
     * for boolean settings only.
     *
     * @return bool
     */
    public function isWarnWhenEnabled(): bool
    {
        return $this->warnWhenEnabled;
    }

    public function getDescription(): string
    {
        return $this->description;
    }
}
