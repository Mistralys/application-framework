<?php

declare(strict_types=1);

namespace AppFrameworkTests\ConfigSettings;

use Application\ConfigSettings\AppConfig;
use AppFrameworkTestClasses\ApplicationTestCase;

final class ConnectorsTLSSettingsTest extends ApplicationTestCase
{
    public function test_defaults() : void
    {
        $this->assertTrue(AppConfig::isConnectorsTLSVerifyEnabled());
        $this->assertSame('', AppConfig::getConnectorsTLSCAFile());
    }
}
