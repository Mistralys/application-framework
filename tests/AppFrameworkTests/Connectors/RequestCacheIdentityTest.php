<?php
/**
 * @package Application Tests
 * @subpackage Connectors
 */

declare(strict_types=1);

namespace AppFrameworkTests\Connectors;

use AppFrameworkTestClasses\ApplicationTestCase;
use AppFrameworkTestClasses\Connectors\IdentityBaseRedeclaringRequest;
use AppFrameworkTestClasses\Connectors\IdentityChoice;
use AppFrameworkTestClasses\Connectors\IdentityExcludedRequest;
use AppFrameworkTestClasses\Connectors\IdentityHashSource;
use AppFrameworkTestClasses\Connectors\IdentityObjectRequest;
use AppFrameworkTestClasses\Connectors\IdentityPropertyRequest;
use AppFrameworkTestClasses\Connectors\IdentityRedeclaringRequest;
use Connectors\Connector\ConnectorException;
use Connectors\Connector\StubConnector;
use Connectors\ConnectorsException;
use Connectors\Request\Attributes\ExcludeFromCacheHash;
use Connectors\Request\BaseRequest;
use Connectors\Request\CacheHashSourceInterface;
use Connectors\Request\HTTPMethod;
use Connectors\Request\MethodRequest;
use Connectors\Request\RequestCacheIdentity;
use Connectors\Request\URLRequest;
use stdClass;
use TestDriver\Connectors\RecordingRequest;
use TestDriver\Connectors\StaticTLSDefaults;

/**
 * Tests the cache identity that {@see BaseRequest::getCacheHash()}
 * derives by reflection via {@see RequestCacheIdentity}.
 *
 * @package Application Tests
 * @subpackage Connectors
 */
final class RequestCacheIdentityTest extends ApplicationTestCase
{
    private const string URL = 'https://mistralys.eu/api/identity';

    public function test_identicalFreshRequestsShareHash() : void
    {
        $this->assertSame($this->createRequest()->getCacheHash(), $this->createRequest()->getCacheHash());
    }

    /**
     * @return array<string,array{0:callable(RecordingRequest):mixed}>
     */
    public static function provideIdentitySetters() : array
    {
        return array(
            'method' => array(static fn(RecordingRequest $r) => $r->setHTTPMethod(HTTPMethod::PUT)),
            'body' => array(static fn(RecordingRequest $r) => $r->setBody('content')),
            'get data' => array(static fn(RecordingRequest $r) => $r->setGETData('a', 'b')),
            'post data' => array(static fn(RecordingRequest $r) => $r->setPOSTData('a', 'b')),
            'header' => array(static fn(RecordingRequest $r) => $r->setHeader('X-Test', 'value')),
            'auth' => array(static fn(RecordingRequest $r) => $r->useAuth('user', 'secret')),
            'proxy' => array(static fn(RecordingRequest $r) => $r->useProxy('proxy.local', '8080', 'user', 'secret')),
            'timeout' => array(static fn(RecordingRequest $r) => $r->setTimeout(77)),
            'expected codes' => array(static fn(RecordingRequest $r) => $r->setExpectedResponseCodes(418)),
            'tls override' => array(static fn(RecordingRequest $r) => $r->setTLSVerification(false)),
            'live in simulation' => array(static fn(RecordingRequest $r) => $r->setLiveInSimulation()),
            'adapter' => array(static fn(RecordingRequest $r) => $r->setAdapter(BaseRequest::ADAPTER_SOCKETS)),
        );
    }

    /**
     * @param callable(RecordingRequest):mixed $setter
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('provideIdentitySetters')]
    public function test_eachIdentitySetterChangesHash(callable $setter) : void
    {
        $request = $this->createRequest();
        $before = $request->getCacheHash();

        $setter($request);

        $this->assertNotSame($before, $request->getCacheHash());
    }

    public function test_runtimeStateDoesNotChangeHash() : void
    {
        $request = $this->createRequest();
        $before = $request->getCacheHash();

        $request->getData();

        $this->assertSame($before, $request->getCacheHash());
        $this->assertSame($before, $this->createRequest()->getCacheHash());
    }

    public function test_killSwitchStateChangesHash() : void
    {
        $enabled = $this->createRequest(new StaticTLSDefaults(true));
        $disabled = $this->createRequest(new StaticTLSDefaults(false));

        $this->assertNotSame($enabled->getCacheHash(), $disabled->getCacheHash());
    }

    public function test_subclassPropertyIsIncludedByDefault() : void
    {
        $a = new IdentityPropertyRequest(new StubConnector(), self::URL);
        $b = new IdentityPropertyRequest(new StubConnector(), self::URL);
        $this->assertSame($a->getCacheHash(), $b->getCacheHash());

        $b->extra = 'changed';

        $this->assertNotSame($a->getCacheHash(), $b->getCacheHash());
    }

    public function test_parentPrivatePropertiesAreIncluded() : void
    {
        // BaseRequest::$adapter and ::$liveInSimulation are private to the parent class.
        $a = new IdentityPropertyRequest(new StubConnector(), self::URL);
        $b = new IdentityPropertyRequest(new StubConnector(), self::URL);

        $b->setAdapter(BaseRequest::ADAPTER_SOCKETS);

        $this->assertNotSame($a->getCacheHash(), $b->getCacheHash());
    }

    public function test_excludedPropertyIsIgnored() : void
    {
        $a = new IdentityExcludedRequest(new StubConnector(), self::URL);
        $b = new IdentityExcludedRequest(new StubConnector(), self::URL);
        $b->runtime = 'changed';

        $this->assertSame($a->getCacheHash(), $b->getCacheHash());
    }

    public function test_redeclaredExcludedPropertyStaysExcluded() : void
    {
        $a = new IdentityRedeclaringRequest(new StubConnector(), self::URL);
        $b = new IdentityRedeclaringRequest(new StubConnector(), self::URL);
        $b->setNote('changed');

        $this->assertSame($a->getCacheHash(), $b->getCacheHash());
    }

    public function test_equivalentExpectedCodesShareHash() : void
    {
        $default = $this->createRequest();
        $override = $this->createRequest();

        $override->setExpectedResponseCodes(...$default->getExpectedResponseCodes());

        $this->assertSame($default->getCacheHash(), $override->getCacheHash());
    }

    public function test_methodRequestNameAffectsHash() : void
    {
        $a = new MethodRequest(new StubConnector(), self::URL, 'first');
        $b = new MethodRequest(new StubConnector(), self::URL, 'second');
        $c = new MethodRequest(new StubConnector(), self::URL, 'first');

        $this->assertNotSame($a->getCacheHash(), $b->getCacheHash());
        $this->assertSame($a->getCacheHash(), $c->getCacheHash());
    }

    public function test_connectorClassAffectsHash() : void
    {
        $a = new URLRequest(new StubConnector(), self::URL);
        $b = new URLRequest(new class extends StubConnector {}, self::URL);

        $this->assertNotSame($a->getCacheHash(), $b->getCacheHash());
    }

    public function test_unhashableObjectPropertyThrows() : void
    {
        $request = new IdentityObjectRequest(new StubConnector(), self::URL);
        $request->thing = new stdClass();

        $this->assertUnhashable($request, 'thing');
    }

    public function test_objectInsideArrayPropertyThrows() : void
    {
        $request = new IdentityObjectRequest(new StubConnector(), self::URL);
        $request->things = array('nested' => array(new stdClass()));

        $this->assertUnhashable($request, 'things');
    }

    public function test_hashSourcePropertyContributesItsData() : void
    {
        $a = new IdentityObjectRequest(new StubConnector(), self::URL);
        $a->source = new IdentityHashSource('one');

        $b = new IdentityObjectRequest(new StubConnector(), self::URL);
        $b->source = new IdentityHashSource('one');

        $c = new IdentityObjectRequest(new StubConnector(), self::URL);
        $c->source = new IdentityHashSource('two');

        $this->assertSame($a->getCacheHash(), $b->getCacheHash());
        $this->assertNotSame($a->getCacheHash(), $c->getCacheHash());
    }

    public function test_enumPropertyContributesCase() : void
    {
        $a = new IdentityObjectRequest(new StubConnector(), self::URL);
        $a->choice = IdentityChoice::First;

        $b = new IdentityObjectRequest(new StubConnector(), self::URL);
        $b->choice = IdentityChoice::Second;

        $c = new IdentityObjectRequest(new StubConnector(), self::URL);
        $c->choice = IdentityChoice::First;

        $this->assertNotSame($a->getCacheHash(), $b->getCacheHash());
        $this->assertSame($a->getCacheHash(), $c->getCacheHash());
    }

    public function test_classWithoutOwnGeneratedPropertiesFails() : void
    {
        $request = new IdentityStaleRequest(new StubConnector(), self::URL);

        $this->expectExceptionCode(RequestCacheIdentity::ERROR_CACHE_KEYS_MISSING);

        $request->getCacheHash();
    }

    public function test_anonymousClassFails() : void
    {
        $request = new class(new StubConnector(), self::URL) extends URLRequest {};

        $this->expectExceptionCode(RequestCacheIdentity::ERROR_CACHE_KEYS_MISSING);

        $request->getCacheHash();
    }

    private function assertUnhashable(BaseRequest $request, string $property) : void
    {
        try {
            $request->getCacheHash();
        } catch (ConnectorsException $e) {
            $this->assertNotInstanceOf(ConnectorException::class, $e);
            $this->assertSame(RequestCacheIdentity::ERROR_UNHASHABLE_PROPERTY, $e->getCode());
            $this->assertSame(339013, $e->getCode());
            $this->assertStringContainsString(IdentityObjectRequest::class.'::'.$property, $e->getMessage());
            $this->assertStringContainsString(ExcludeFromCacheHash::class, $e->getMessage());
            $this->assertStringContainsString(CacheHashSourceInterface::class, $e->getMessage());
            return;
        }

        $this->fail('Expected a ConnectorsException for the unhashable property.');
    }

    private function createRequest(?StaticTLSDefaults $defaults = null) : RecordingRequest
    {
        return new RecordingRequest(new StubConnector(), self::URL, array(), array(), null, $defaults);
    }
}

/**
 * Inherits the generated constants of {@see URLRequest} without having
 * its own: it lives outside the folders that `composer build` processes.
 */
class IdentityStaleRequest extends URLRequest
{
    public string $extra = '';
}
