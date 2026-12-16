<?php
/**
 * @package Application Tests
 * @subpackage Composer
 */

declare(strict_types=1);

namespace AppFrameworkTests\Composer\RequestCacheKeys;

use Application\Composer\RequestCacheKeys\RequestCacheKeysGenerator;
use AppFrameworkTestClasses\ApplicationTestCase;
use AppUtils\FileHelper\FolderInfo;

/**
 * Guards the generated cache hash properties of the framework's
 * request classes: a request class that was added or changed
 * without running `composer build` fails here.
 *
 * @package Application Tests
 * @subpackage Composer
 */
final class RequestCacheKeysDriftTest extends ApplicationTestCase
{
    public function test_generatedPropertiesAreUpToDate() : void
    {
        $root = __DIR__.'/../../../..';

        $generator = new RequestCacheKeysGenerator(array(
            FolderInfo::factory($root.'/src/classes'),
            FolderInfo::factory($root.'/tests/application/assets/classes'),
            FolderInfo::factory($root.'/tests/AppFrameworkTestClasses')
        ));

        $this->assertSame(
            array(),
            $generator->findOutdated(),
            'The cache hash properties of these request classes are outdated. Run `composer build`.'
        );
    }
}
