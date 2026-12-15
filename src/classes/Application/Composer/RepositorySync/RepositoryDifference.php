<?php
/**
 * @package Application
 * @subpackage Composer
 */

declare(strict_types=1);

namespace Application\Composer\RepositorySync;

/**
 * Describes one way in which a consumer's `repositories` entry
 * deviates from the framework's: either it is missing, or the
 * consumer's definition differs from the framework's.
 *
 * @package Application
 * @subpackage Composer
 * @see RepositorySync
 */
final class RepositoryDifference
{
    public const string TYPE_MISSING = 'missing';
    public const string TYPE_CHANGED = 'changed';

    private string $type;
    private string $key;

    /**
     * @var array<string, mixed>
     */
    private array $frameworkDefinition;

    /**
     * @var array<string, mixed>|null
     */
    private ?array $consumerDefinition;

    /**
     * @param string $type One of the `TYPE_*` constants.
     * @param string $key Human-readable identity of the repository, e.g. `package zenorocha/clipboardjs`.
     * @param array<string, mixed> $frameworkDefinition
     * @param array<string, mixed>|null $consumerDefinition `null` when the consumer has no such entry.
     */
    public function __construct(string $type, string $key, array $frameworkDefinition, ?array $consumerDefinition)
    {
        $this->type = $type;
        $this->key = $key;
        $this->frameworkDefinition = $frameworkDefinition;
        $this->consumerDefinition = $consumerDefinition;
    }

    public function getType() : string
    {
        return $this->type;
    }

    public function isMissing() : bool
    {
        return $this->type === self::TYPE_MISSING;
    }

    public function getKey() : string
    {
        return $this->key;
    }

    /**
     * @return array<string, mixed>
     */
    public function getFrameworkDefinition() : array
    {
        return $this->frameworkDefinition;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getConsumerDefinition() : ?array
    {
        return $this->consumerDefinition;
    }

    /**
     * One-line summary, for build messages.
     *
     * @return string
     */
    public function getSummary() : string
    {
        if($this->isMissing()) {
            return sprintf('Missing repository entry: %s.', $this->key);
        }

        return sprintf('Repository entry differs from the framework\'s: %s.', $this->key);
    }

    /**
     * Multi-line description including the definitions, for the sync report.
     *
     * @return string
     */
    public function getDetails() : string
    {
        $lines = array($this->getSummary());

        if($this->consumerDefinition !== null) {
            $lines[] = '  Current:  '.RepositorySync::encodeInline($this->consumerDefinition);
        }

        $lines[] = '  Framework: '.RepositorySync::encodeInline($this->frameworkDefinition);

        return implode(PHP_EOL, $lines);
    }
}
