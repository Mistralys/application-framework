<?php
/**
 * @package Application Tests
 * @subpackage Connectors
 */

declare(strict_types=1);

namespace AppFrameworkTests\Connectors;

use AppFrameworkTestClasses\ApplicationTestCase;
use Connectors\Connector\ConnectorException;
use Connectors\Connector\StubConnector;
use Connectors\Request\BaseRequest;
use Connectors\Request\TLSSettings;
use HTTP_Request2;

/**
 * @see TLSSettings
 */
class TLSSettingsTest extends ApplicationTestCase
{
    public function test_defaults_verifyEnabledNoCAFile() : void
    {
        $settings = new TLSSettings();
        $request = $this->createHTTPRequest();

        $settings->applyTo($request, new StubConnector());

        $this->assertTrue($settings->isVerificationEnabled());
        $this->assertNull($settings->getCAFile());
        $this->assertSame(TLSSettings::SOURCE_APP, $settings->getSource());
        $this->assertTrue($request->getConfig('ssl_verify_peer'));
        $this->assertTrue($request->getConfig('ssl_verify_host'));
        $this->assertEmpty($request->getConfig('ssl_cafile'));
    }

    public function test_requestOverride_disablesAndReenables() : void
    {
        $settings = new TLSSettings();

        $settings->setVerify(false);
        $this->assertFalse($settings->isVerificationEnabled());
        $this->assertSame(TLSSettings::SOURCE_REQUEST, $settings->getSource());

        $request = $this->createHTTPRequest();
        $settings->applyTo($request, new StubConnector());
        $this->assertFalse($request->getConfig('ssl_verify_peer'));
        $this->assertFalse($request->getConfig('ssl_verify_host'));

        $settings->setVerify(true);
        $this->assertTrue($settings->isVerificationEnabled());

        $settings->setVerify(null);
        $this->assertTrue($settings->isVerificationEnabled());
        $this->assertSame(TLSSettings::SOURCE_APP, $settings->getSource());
    }

    public function test_caFile_missing_throws339010() : void
    {
        $settings = new TLSSettings(null, __DIR__ . '/does-not-exist.pem');

        try {
            $settings->applyTo($this->createHTTPRequest(), new StubConnector());
            $this->fail('Expected a ConnectorException.');
        } catch (ConnectorException $e) {
            $this->assertSame(339010, $e->getCode());
            $this->assertSame(BaseRequest::ERROR_TLS_CA_FILE_NOT_FOUND, $e->getCode());
        }
    }

    public function test_caFile_existing_appliedAsSslCafile() : void
    {
        $settings = new TLSSettings(null, __FILE__);
        $request = $this->createHTTPRequest();

        $settings->applyTo($request, new StubConnector());

        $this->assertSame(__FILE__, $request->getConfig('ssl_cafile'));
    }

    public function test_hashData_differsByVerifyAndCAFile() : void
    {
        $on = (new TLSSettings(true))->getHashData();
        $off = (new TLSSettings(false))->getHashData();
        $withFile = (new TLSSettings(true, '/some/ca.pem'))->getHashData();

        $this->assertNotSame($on, $off);
        $this->assertNotSame($on, $withFile);
        $this->assertSame($on, (new TLSSettings(true))->getHashData());
    }

    public function test_toArrayFromArray_roundTrip() : void
    {
        $settings = new TLSSettings(false, '/some/ca.pem');
        $restored = TLSSettings::fromArray($settings->toArray());

        $this->assertFalse($restored->getVerifyOverride());
        $this->assertSame('/some/ca.pem', $restored->getCAFileOverride());

        $empty = TLSSettings::fromArray((new TLSSettings())->toArray());
        $this->assertNull($empty->getVerifyOverride());
        $this->assertNull($empty->getCAFileOverride());
        $this->assertNull(TLSSettings::fromArray(array())->getVerifyOverride());
    }

    private function createHTTPRequest() : HTTP_Request2
    {
        return new HTTP_Request2('http://localhost/');
    }
}
