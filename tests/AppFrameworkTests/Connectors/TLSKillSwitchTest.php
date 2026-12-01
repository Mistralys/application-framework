<?php
/**
 * @package Application Tests
 * @subpackage Connectors
 */

declare(strict_types=1);

namespace AppFrameworkTests\Connectors;

use Application\AppFactory;
use Application\AppSettings\AppSettingDef;
use Application\AppSettings\AppSettingsRegistry;
use Application\Driver\DriverSettings;
use Application_Driver;
use AppFrameworkTestClasses\ApplicationTestCase;
use Connectors\Connector\StubConnector;
use Connectors\Request\AppConfigTLSDefaults;
use Connectors\Request\KillSwitchTLSDefaults;
use Connectors\Request\TLSSettings;
use RuntimeException;
use TestDriver\Connectors\RecordingRequest;
use TestDriver\Connectors\StaticTLSDefaults;

/**
 * @see KillSwitchTLSDefaults
 */
class TLSKillSwitchTest extends ApplicationTestCase
{
    private const string SETTING = KillSwitchTLSDefaults::APP_SETTING_DISABLE_VERIFICATION;

    protected function setUp() : void
    {
        parent::setUp();

        $this->deleteSetting();
    }

    protected function tearDown() : void
    {
        $this->deleteSetting();

        parent::tearDown();
    }

    public function test_switchUnset_followsInner() : void
    {
        $on = new KillSwitchTLSDefaults(new StaticTLSDefaults(true));
        $this->assertTrue($on->isVerifyEnabled());
        $this->assertSame(TLSSettings::SOURCE_APP, $on->getVerifySource());

        $off = new KillSwitchTLSDefaults(new StaticTLSDefaults(false));
        $this->assertFalse($off->isVerifyEnabled());
    }

    public function test_switchOn_disablesVerification() : void
    {
        $this->setSwitch(true);

        $defaults = new KillSwitchTLSDefaults(new StaticTLSDefaults(true));

        $this->assertFalse($defaults->isVerifyEnabled());
        $this->assertSame(TLSSettings::SOURCE_KILL_SWITCH, $defaults->getVerifySource());
        $this->assertSame('runtime kill switch', TLSSettings::SOURCE_KILL_SWITCH);
    }

    public function test_switchOn_innerAlreadyDisabled() : void
    {
        $this->setSwitch(true);

        $defaults = new KillSwitchTLSDefaults(new StaticTLSDefaults(false));

        $this->assertFalse($defaults->isVerifyEnabled());
        $this->assertSame(TLSSettings::SOURCE_APP, $defaults->getVerifySource());
    }

    public function test_switchOff_doesNotEnable() : void
    {
        $this->setSwitch(false);

        $defaults = new KillSwitchTLSDefaults(new StaticTLSDefaults(false));
        $this->assertFalse($defaults->isVerifyEnabled());

        $defaults = new KillSwitchTLSDefaults(new StaticTLSDefaults(true));
        $this->assertTrue($defaults->isVerifyEnabled());
    }

    public function test_switchOn_caFileUnchanged() : void
    {
        $this->setSwitch(true);

        $inner = new StaticTLSDefaults(true, '/path/to/ca.pem');
        $defaults = new KillSwitchTLSDefaults($inner);

        $this->assertSame($inner, $defaults->getInner());
        $this->assertSame('/path/to/ca.pem', $defaults->getCAFile());
        $this->assertSame($inner->getCAFileSource(), $defaults->getCAFileSource());
    }

    public function test_requestOverrideWinsOverSwitch() : void
    {
        $this->setSwitch(true);

        $settings = new TLSSettings(true, null, new KillSwitchTLSDefaults(new StaticTLSDefaults(true)));

        $this->assertTrue($settings->isVerificationEnabled());
        $this->assertSame(TLSSettings::SOURCE_REQUEST, $settings->getVerifySource());
    }

    public function test_hashData_changesWithSwitch() : void
    {
        $this->setSwitch(false);
        $off = (new TLSSettings(null, null, new KillSwitchTLSDefaults(new StaticTLSDefaults(true))))->getHashData();

        $this->setSwitch(true);
        $on = (new TLSSettings(null, null, new KillSwitchTLSDefaults(new StaticTLSDefaults(true))))->getHashData();

        $this->assertNotSame($off, $on);
        $this->assertFalse($on[TLSSettings::KEY_VERIFY]);
    }

    public function test_settingResolvedOncePerInstance() : void
    {
        $defaults = new KillSwitchTLSDefaults(new StaticTLSDefaults(true));
        $this->assertTrue($defaults->isVerifyEnabled());

        $this->setSwitch(true);

        // The same instance keeps its first answer
        $this->assertTrue($defaults->isVerifyEnabled());
        $this->assertSame(TLSSettings::SOURCE_APP, $defaults->getVerifySource());

        // A new instance sees the change
        $this->assertFalse((new KillSwitchTLSDefaults(new StaticTLSDefaults(true)))->isVerifyEnabled());

        // The store is read at most once per instance
        $counting = $this->createCountingSettings();
        $defaults = new KillSwitchTLSDefaults(new StaticTLSDefaults(true), $counting);
        $defaults->isVerifyEnabled();
        $defaults->isVerifyEnabled();
        $defaults->getVerifySource();

        $this->assertSame(1, $counting->existsCalls);
    }

    public function test_settingIsRegistered() : void
    {
        $registry = AppSettingsRegistry::getInstance();

        $this->assertTrue($registry->idExists(self::SETTING));
        $this->assertSame(AppSettingDef::SETTING_TYPE_BOOLEAN, $registry->getByID(self::SETTING)->getType());
    }

    public function test_unavailableSettings_fallBackToInner() : void
    {
        $logger = AppFactory::createLogger();
        $wasEnabled = $logger->isLoggingEnabled();
        $logger->setLoggingEnabled(true);

        try {
            $logger->clearLog();

            $throwing = new class() extends DriverSettings {
                public function __construct() {}

                public function exists(string $name) : bool
                {
                    throw new RuntimeException('Store unavailable');
                }
            };

            $enabled = new KillSwitchTLSDefaults(new StaticTLSDefaults(true), $throwing);
            $disabled = new KillSwitchTLSDefaults(new StaticTLSDefaults(false), $throwing);

            $this->assertTrue($enabled->isVerifyEnabled());
            $this->assertFalse($disabled->isVerifyEnabled());
            $this->assertSame(TLSSettings::SOURCE_APP, $enabled->getVerifySource());

            $log = implode("\n", $logger->getLog());
        } finally {
            $logger->setLoggingEnabled($wasEnabled);
        }

        $this->assertStringContainsString('Store unavailable', $log);
    }

    public function test_baseRequestWiresKillSwitchOverAppConfig() : void
    {
        $request = new RecordingRequest(new StubConnector(), 'https://example.com/test');
        $defaults = $request->getTLSSettings()->getDefaults();

        $this->assertInstanceOf(KillSwitchTLSDefaults::class, $defaults);
        $this->assertInstanceOf(AppConfigTLSDefaults::class, $defaults->getInner());
        $this->assertInstanceOf(AppConfigTLSDefaults::class, (new TLSSettings())->getDefaults());
    }

    public function test_requestHonoursSwitch_endToEnd() : void
    {
        $this->setSwitch(true);

        $logger = AppFactory::createLogger();
        $wasEnabled = $logger->isLoggingEnabled();
        $logger->setLoggingEnabled(true);

        try {
            $logger->clearLog();

            // Created after enabling logging: the request caches the logging state.
            $request = new RecordingRequest(new StubConnector(), 'https://example.com/test');
            $request->getData();

            $log = implode("\n", $logger->getLog());
        } finally {
            $logger->setLoggingEnabled($wasEnabled);
        }

        $config = $request->getRecordedRequest()?->getConfig();
        $this->assertNotNull($config);

        $inner = new AppConfigTLSDefaults();
        if($inner->isVerifyEnabled()) {
            $this->assertSame(TLSSettings::SOURCE_KILL_SWITCH, $request->getTLSSettings()->getVerifySource());
        }

        $this->assertFalse($config['ssl_verify_peer']);
        $this->assertFalse($config['ssl_verify_host']);
        $this->assertStringContainsString($request->getTLSSettings()->describe(), $log);
        $this->assertStringContainsString(TLSSettings::WARNING_VERIFICATION_DISABLED, $log);
    }

    private function setSwitch(bool $on) : void
    {
        Application_Driver::getInstance()->getSettings()->setBool(self::SETTING, $on);
    }

    private function deleteSetting() : void
    {
        Application_Driver::getInstance()->getSettings()->delete(self::SETTING);
    }

    private function createCountingSettings() : CountingDriverSettings
    {
        return new CountingDriverSettings(Application_Driver::getInstance()->getSettings());
    }
}

/**
 * Delegating settings that count the `exists()` reads.
 */
class CountingDriverSettings extends DriverSettings
{
    public int $existsCalls = 0;
    private DriverSettings $real;

    public function __construct(DriverSettings $real)
    {
        $this->real = $real;
    }

    public function exists(string $name) : bool
    {
        $this->existsCalls++;
        return $this->real->exists($name);
    }

    public function getBool(string $name, bool $default = false) : bool
    {
        return $this->real->getBool($name, $default);
    }
}
