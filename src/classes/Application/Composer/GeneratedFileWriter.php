<?php
/**
 * @package Application
 * @subpackage Composer
 */

declare(strict_types=1);

namespace Application\Composer;

use AppUtils\FileHelper\FileInfo;

/**
 * Writes generated documentation files, leaving them untouched when
 * only their "generated on" timestamp line would change.
 *
 * The timestamp in a generated file states when its **content** was last
 * updated. Rewriting it on every run would produce meaningless diffs and
 * dirty the working tree without any real change.
 *
 * The freshness marker `.context/generated-at.txt` is intentionally not
 * written with this class: it records when the generator last ran, so it
 * must be rewritten on every run.
 *
 * @package Application
 * @subpackage Composer
 */
final class GeneratedFileWriter
{
    /**
     * Matches the timestamp lines embedded in generated Markdown files,
     * e.g. `> Generated: 2026-12-11T13:31:18Z` and
     * `> Auto-generated on 2026-12-11 14:31:18. Do not edit manually.`
     */
    private const TIMESTAMP_LINE_PATTERN = '/^> (?:Generated: |Auto-generated on ).*$/m';

    /**
     * Writes the content to the target file, unless the file exists and
     * differs from the new content only in its timestamp lines.
     *
     * @param string $path Absolute path to the target file.
     * @param string $content The newly generated content.
     * @return bool True if the file was written, false if it was left untouched.
     */
    public static function write(string $path, string $content) : bool
    {
        $file = FileInfo::factory($path);

        if($file->exists() && self::isUnchanged($file->getContents(), $content)) {
            return false;
        }

        $file->putContents($content);

        return true;
    }

    /**
     * Whether two versions of a generated document are identical
     * once their timestamp lines are disregarded.
     */
    public static function isUnchanged(string $existing, string $new) : bool
    {
        return self::normalize($existing) === self::normalize($new);
    }

    private static function normalize(string $content) : string
    {
        return (string)preg_replace(self::TIMESTAMP_LINE_PATTERN, '', $content);
    }
}
