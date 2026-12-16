<?php
/**
 * @package AppFrameworkTests
 * @subpackage Connectors
 */

declare(strict_types=1);

namespace AppFrameworkTests\Connectors;

use Connectors\MediaType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Connectors\MediaType
 */
final class MediaTypeTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function essenceProvider() : array
    {
        return array(
            'plain' => array('application/json', 'application/json'),
            'parameters stripped' => array('application/json; charset=utf-8', 'application/json'),
            'multiple parameters' => array('multipart/form-data; boundary=x; charset=utf-8', 'multipart/form-data'),
            'lowercased' => array('Application/JSON', 'application/json'),
            'trimmed' => array('  application/json  ;charset=utf-8', 'application/json'),
            'empty' => array('', ''),
            'whitespace only' => array('   ', ''),
            'parameters only' => array('; charset=utf-8', ''),
        );
    }

    #[DataProvider('essenceProvider')]
    public function test_essence(string $contentType, string $expected) : void
    {
        $this->assertSame($expected, MediaType::essence($contentType));
    }
}
