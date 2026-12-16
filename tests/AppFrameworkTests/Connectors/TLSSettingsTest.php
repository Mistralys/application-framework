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
use Connectors\Request\AppConfigTLSDefaults;
use Connectors\Request\TLSSettings;
use TestDriver\Connectors\StaticTLSDefaults;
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
        $this->assertSame(TLSSettings::SOURCE_APP, $settings->getVerifySource());
        $this->assertTrue($request->getConfig('ssl_verify_peer'));
        $this->assertTrue($request->getConfig('ssl_verify_host'));
        $this->assertEmpty($request->getConfig('ssl_cafile'));
    }

    public function test_requestOverride_disablesAndReenables() : void
    {
        $settings = new TLSSettings();

        $settings->setVerify(false);
        $this->assertFalse($settings->isVerificationEnabled());
        $this->assertSame(TLSSettings::SOURCE_REQUEST, $settings->getVerifySource());

        $request = $this->createHTTPRequest();
        $settings->applyTo($request, new StubConnector());
        $this->assertFalse($request->getConfig('ssl_verify_peer'));
        $this->assertFalse($request->getConfig('ssl_verify_host'));

        $settings->setVerify(true);
        $this->assertTrue($settings->isVerificationEnabled());

        $settings->setVerify(null);
        $this->assertTrue($settings->isVerificationEnabled());
        $this->assertSame(TLSSettings::SOURCE_APP, $settings->getVerifySource());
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

    public function test_caFile_missing_ignoredWhenVerificationDisabled() : void
    {
        $settings = new TLSSettings(false, __DIR__ . '/does-not-exist.pem');
        $request = $this->createHTTPRequest();

        $settings->applyTo($request, new StubConnector());

        $this->assertFalse($request->getConfig('ssl_verify_peer'));
        $this->assertNotSame(__DIR__ . '/does-not-exist.pem', $request->getConfig('ssl_cafile'));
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

    public function test_defaults_appSettingDisabled() : void
    {
        $settings = new TLSSettings(null, null, new StaticTLSDefaults(false));
        $request = $this->createHTTPRequest();

        $settings->applyTo($request, new StubConnector());

        $this->assertFalse($settings->isVerificationEnabled());
        $this->assertSame(TLSSettings::SOURCE_APP, $settings->getVerifySource());
        $this->assertFalse($request->getConfig('ssl_verify_peer'));
        $this->assertFalse($request->getConfig('ssl_verify_host'));
    }

    public function test_defaults_appCAFile() : void
    {
        $settings = new TLSSettings(null, null, new StaticTLSDefaults(true, __FILE__));
        $request = $this->createHTTPRequest();

        $settings->applyTo($request, new StubConnector());

        $this->assertSame(__FILE__, $settings->getCAFile());
        $this->assertSame(TLSSettings::SOURCE_APP, $settings->getCAFileSource());
        $this->assertSame(__FILE__, $request->getConfig('ssl_cafile'));
    }

    public function test_caFileSource_requestOverride() : void
    {
        $settings = new TLSSettings(null, '/some/ca.pem', new StaticTLSDefaults(true, '/other.pem'));

        $this->assertSame(TLSSettings::SOURCE_REQUEST, $settings->getCAFileSource());
        $this->assertSame(TLSSettings::SOURCE_APP, $settings->getVerifySource());
        $this->assertSame('/some/ca.pem', $settings->getCAFile());
    }

    public function test_describe_reportsValuesAndSources() : void
    {
        $settings = new TLSSettings(null, '/some/ca.pem', new StaticTLSDefaults(true, ''));

        $this->assertSame(
            'TLS verification: [true] (source: app setting), CA file: [/some/ca.pem] (source: request override).',
            $settings->describe()
        );

        $settings = new TLSSettings(false, null, new StaticTLSDefaults(true, ''));

        $this->assertSame(
            'TLS verification: [false] (source: request override), CA file: [none] (source: app setting).',
            $settings->describe()
        );
    }

    public function test_sources_delegateToDefaults() : void
    {
        $defaults = new class extends StaticTLSDefaults {
            public function getVerifySource() : string { return 'custom verify'; }
            public function getCAFileSource() : string { return 'custom ca'; }
        };

        $settings = new TLSSettings(null, null, $defaults);

        $this->assertSame('custom verify', $settings->getVerifySource());
        $this->assertSame('custom ca', $settings->getCAFileSource());

        $settings->setVerify(true)->setCAFile('/x.pem');

        $this->assertSame(TLSSettings::SOURCE_REQUEST, $settings->getVerifySource());
        $this->assertSame(TLSSettings::SOURCE_REQUEST, $settings->getCAFileSource());
    }

    public function test_defaultsImplementationIsAppConfig() : void
    {
        $this->assertInstanceOf(AppConfigTLSDefaults::class, (new TLSSettings())->getDefaults());
    }

    public function test_hashData_followsDefaults() : void
    {
        $a = (new TLSSettings(null, null, new StaticTLSDefaults(true)))->getHashData();
        $b = (new TLSSettings(null, null, new StaticTLSDefaults(false)))->getHashData();
        $c = (new TLSSettings(null, null, new StaticTLSDefaults(true, '/ca.pem')))->getHashData();

        $this->assertNotSame($a, $b);
        $this->assertNotSame($a, $c);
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
