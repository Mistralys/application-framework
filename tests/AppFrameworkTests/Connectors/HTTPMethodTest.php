<?php
/**
 * @package Application Tests
 * @subpackage Connectors
 */

declare(strict_types=1);

namespace AppFrameworkTests\Connectors;

use AppFrameworkTestClasses\ApplicationTestCase;
use Connectors\Request\HTTPMethod;
use Connectors_ResponseCode;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @package Application Tests
 * @subpackage Connectors
 */
final class HTTPMethodTest extends ApplicationTestCase
{
    public function test_getAll() : void
    {
        $this->assertSame(
            array(
                HTTPMethod::GET,
                HTTPMethod::POST,
                HTTPMethod::PUT,
                HTTPMethod::PATCH,
                HTTPMethod::DELETE
            ),
            HTTPMethod::getAll()
        );
    }

    public function test_isSupported() : void
    {
        foreach(HTTPMethod::getAll() as $method) {
            $this->assertTrue(HTTPMethod::isSupported($method), sprintf('Method [%s] should be supported.', $method));
        }

        $this->assertFalse(HTTPMethod::isSupported('TRACE'));
        $this->assertFalse(HTTPMethod::isSupported(''));
    }

    /**
     * @return array<int,array{0:string,1:bool}>
     */
    public static function provideAllowsBody() : array
    {
        return array(
            array(HTTPMethod::GET, false),
            array(HTTPMethod::POST, true),
            array(HTTPMethod::PUT, true),
            array(HTTPMethod::PATCH, true),
            array(HTTPMethod::DELETE, true)
        );
    }

    #[DataProvider('provideAllowsBody')]
    public function test_allowsBody(string $method, bool $expected) : void
    {
        $this->assertSame($expected, HTTPMethod::allowsBody($method));
    }

    public function test_allowsBody_unknownMethod() : void
    {
        $this->assertFalse(HTTPMethod::allowsBody('UNKNOWN'));
    }

    /**
     * @return array<int,array{0:string,1:int[]}>
     */
    public static function provideDefaultSuccessCodes() : array
    {
        return array(
            array(
                HTTPMethod::GET,
                array(
                    Connectors_ResponseCode::HTTP_OK
                )
            ),
            array(
                HTTPMethod::POST,
                array(
                    Connectors_ResponseCode::HTTP_OK,
                    Connectors_ResponseCode::HTTP_CREATED,
                    Connectors_ResponseCode::HTTP_ACCEPTED
                )
            ),
            array(
                HTTPMethod::PUT,
                array(
                    Connectors_ResponseCode::HTTP_OK,
                    Connectors_ResponseCode::HTTP_CREATED,
                    Connectors_ResponseCode::HTTP_ACCEPTED,
                    Connectors_ResponseCode::HTTP_NO_CONTENT
                )
            ),
            array(
                HTTPMethod::PATCH,
                array(
                    Connectors_ResponseCode::HTTP_OK,
                    Connectors_ResponseCode::HTTP_ACCEPTED,
                    Connectors_ResponseCode::HTTP_NO_CONTENT
                )
            ),
            array(
                HTTPMethod::DELETE,
                array(
                    Connectors_ResponseCode::HTTP_OK,
                    Connectors_ResponseCode::HTTP_NO_CONTENT
                )
            )
        );
    }

    /**
     * @param int[] $expected
     */
    #[DataProvider('provideDefaultSuccessCodes')]
    public function test_getDefaultSuccessCodes(string $method, array $expected) : void
    {
        $this->assertSame($expected, HTTPMethod::getDefaultSuccessCodes($method));
    }
}
