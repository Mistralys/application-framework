<?php
/**
 * @package Application Tests
 * @subpackage Connectors
 */

declare(strict_types=1);

namespace AppFrameworkTests\Connectors;

use AppFrameworkTestClasses\ApplicationTestCase;
use Connectors\Request\Adapter\CurlAdapter;
use HTTP_Request2_Adapter_Curl;
use ReflectionClass;
use ReflectionMethod;

/**
 * Structural guard for the upstream members that the
 * {@see CurlAdapter} workaround depends on. A `pear/http_request2`
 * update that renames or removes them would silently disable the
 * workaround and bring back the PATCH/DELETE hang and the PUT
 * chunked/Content-Length defects.
 *
 * @see CurlAdapter
 */
class CurlAdapterUpstreamContractTest extends ApplicationTestCase
{
    private const HINT =
        'The CurlAdapter workaround (Connectors\Request\Adapter\CurlAdapter) is no longer effective. '
        . 'See the "HTTP Adapters" section of src/classes/Connectors/README.md and run '
        . '"composer test-group -- live-http".';

    public function test_baseAdapterOffersCreateCurlHandleHook() : void
    {
        $base = new ReflectionClass(HTTP_Request2_Adapter_Curl::class);

        $this->assertTrue($base->hasMethod('createCurlHandle'), 'Upstream hook createCurlHandle() is gone. ' . self::HINT);

        $method = $base->getMethod('createCurlHandle');

        $this->assertTrue($method->isProtected(), 'Upstream createCurlHandle() is no longer protected. ' . self::HINT);
        $this->assertSame(0, $method->getNumberOfRequiredParameters(), 'Upstream createCurlHandle() now requires parameters. ' . self::HINT);
    }

    public function test_curlAdapterOverridesHook() : void
    {
        $method = new ReflectionMethod(CurlAdapter::class, 'createCurlHandle');

        $this->assertSame(CurlAdapter::class, $method->getDeclaringClass()->getName(), 'CurlAdapter no longer overrides createCurlHandle(). ' . self::HINT);
    }

    public function test_baseAdapterOffersContentLengthAndRequest() : void
    {
        $base = new ReflectionClass(HTTP_Request2_Adapter_Curl::class);

        foreach (array('contentLength', 'request') as $name) {
            $this->assertTrue($base->hasProperty($name), sprintf('Upstream property $%s is gone. %s', $name, self::HINT));
            $this->assertTrue($base->getProperty($name)->isProtected(), sprintf('Upstream property $%s is no longer protected. %s', $name, self::HINT));
        }
    }
}
