<?php
/**
 * @package Application
 * @subpackage UnitTests
 */

declare(strict_types=1);

namespace AppFrameworkTests\FilterCriteria;

use Mistralys\AppFrameworkTests\TestClasses\DBHelperTestCase;
use ReflectionMethod;
use ReflectionProperty;
use TestDriver\TestDBRecords\TestDBCollection;
use TestDriver\TestDBRecords\TestDBFilterCriteria;

/**
 * Tests {@see \Application_FilterCriteria::setLimit()} and the
 * resulting `LIMIT` clause.
 *
 * @package Application
 * @subpackage UnitTests
 */
final class LimitTest extends DBHelperTestCase
{
    private function createCriteria() : TestDBFilterCriteria
    {
        $criteria = TestDBCollection::getInstance()->getFilterCriteria();
        $this->assertInstanceOf(TestDBFilterCriteria::class, $criteria);

        return $criteria;
    }

    private function renderQuery(TestDBFilterCriteria $criteria, bool $count) : string
    {
        $method = new ReflectionMethod($criteria, 'buildQuery');

        return (string)$method->invoke($criteria, $count);
    }

    private function readProperty(TestDBFilterCriteria $criteria, string $name) : int
    {
        $property = new ReflectionProperty($criteria, $name);

        return (int)$property->getValue($criteria);
    }

    public function test_limitAndOffset() : void
    {
        $criteria = $this->createCriteria();
        $criteria->setLimit(10, 20);

        $this->assertStringContainsString('LIMIT 20,10', $this->renderQuery($criteria, false));
    }

    public function test_limitWithoutOffset() : void
    {
        $criteria = $this->createCriteria();
        $criteria->setLimit(10);

        $this->assertStringContainsString('LIMIT 0,10', $this->renderQuery($criteria, false));
    }

    public function test_countQueryHasNoLimit() : void
    {
        $criteria = $this->createCriteria();
        $criteria->setLimit(10, 20);

        $this->assertStringNotContainsString('LIMIT', $this->renderQuery($criteria, true));
    }

    public function test_propertiesHoldPageSizeAndStart() : void
    {
        $criteria = $this->createCriteria();
        $criteria->setLimit(10, 20);

        $this->assertSame(10, $this->readProperty($criteria, 'limit'));
        $this->assertSame(20, $this->readProperty($criteria, 'offset'));
    }
}
