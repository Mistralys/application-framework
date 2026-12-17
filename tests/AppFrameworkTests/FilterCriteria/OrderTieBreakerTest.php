<?php
/**
 * @package Application
 * @subpackage UnitTests
 */

declare(strict_types=1);

namespace AppFrameworkTests\FilterCriteria;

use Mistralys\AppFrameworkTests\TestClasses\DBHelperTestCase;
use ReflectionMethod;
use TestDriver\TestDBRecords\TestDBCollection;
use TestDriver\TestDBRecords\TestDBFilterCriteria;

/**
 * Tests {@see \Application_FilterCriteria_Database::setOrderTieBreaker()}.
 *
 * @package Application
 * @subpackage UnitTests
 */
final class OrderTieBreakerTest extends DBHelperTestCase
{
    private function createCriteria() : TestDBFilterCriteria
    {
        $criteria = TestDBCollection::getInstance()->getFilterCriteria();
        $this->assertInstanceOf(TestDBFilterCriteria::class, $criteria);

        return $criteria;
    }

    /**
     * Extracts the `ORDER BY` clause, normalized to a single line.
     */
    private function extractOrderBy(string $sql) : string
    {
        $pos = strpos($sql, 'ORDER BY');

        if($pos === false) {
            return '';
        }

        $clause = substr($sql, $pos);
        $clause = (string)preg_replace('/\s+/', ' ', $clause);

        // Cut off a trailing LIMIT, if any
        $limit = strpos($clause, ' LIMIT');
        if($limit !== false) {
            $clause = substr($clause, 0, $limit);
        }

        return trim($clause);
    }

    private function renderCountQuery(TestDBFilterCriteria $criteria) : string
    {
        $method = new ReflectionMethod($criteria, 'buildQuery');

        return (string)$method->invoke($criteria, true);
    }

    public function test_noTieBreakerLeavesOrderUntouched() : void
    {
        $criteria = $this->createCriteria();
        $criteria->setOrderBy('label', 'DESC');

        $this->assertMatchesRegularExpression(
            '/^ORDER BY [^,]+ DESC$/',
            $this->extractOrderBy($criteria->renderQuery())
        );
    }

    public function test_unaliasedColumnIsRenderedAscendingAfterPrimary() : void
    {
        $criteria = $this->createCriteria();
        $criteria->setOrderBy('label', 'DESC');
        $criteria->setOrderTieBreaker('record_id');

        $orderBy = $this->extractOrderBy($criteria->renderQuery());

        $this->assertMatchesRegularExpression('/^ORDER BY .*label.* DESC, .*record_id.* ASC$/', $orderBy);
    }

    public function test_aliasedColumnIsLeftAsIs() : void
    {
        $criteria = $this->createCriteria();
        $criteria->setOrderBy('label', 'DESC');
        $criteria->setOrderTieBreaker('records.record_id');

        $orderBy = $this->extractOrderBy($criteria->renderQuery());

        $this->assertStringEndsWith(', records.record_id ASC', $orderBy);
        $this->assertStringContainsString(' DESC, ', $orderBy);
    }

    public function test_tieBreakerRendersAloneWithoutPrimaryOrder() : void
    {
        $criteria = $this->createCriteria();
        $criteria->setOrderBy('', 'ASC');
        $criteria->setOrderTieBreaker('records.record_id');

        $this->assertSame('ORDER BY records.record_id ASC', $this->extractOrderBy($criteria->renderQuery()));
    }

    public function test_unaliasedTieBreakerAloneIsQuoted() : void
    {
        $criteria = $this->createCriteria();
        $criteria->setOrderBy('', 'ASC');
        $criteria->setOrderTieBreaker('record_id');

        $this->assertMatchesRegularExpression('/^ORDER BY .*record_id.* ASC$/', $this->extractOrderBy($criteria->renderQuery()));
        $this->assertStringNotContainsString(',', $this->extractOrderBy($criteria->renderQuery()));
    }

    public function test_countQueryHasNoOrderBy() : void
    {
        $criteria = $this->createCriteria();
        $criteria->setOrderBy('label', 'DESC');
        $criteria->setOrderTieBreaker('record_id');

        $this->assertStringNotContainsString('ORDER BY', $this->renderCountQuery($criteria));
    }

    public function test_countQueryHasNoOrderByWithTieBreakerOnly() : void
    {
        $criteria = $this->createCriteria();
        $criteria->setOrderBy('', 'ASC');
        $criteria->setOrderTieBreaker('record_id');

        $this->assertStringNotContainsString('ORDER BY', $this->renderCountQuery($criteria));
    }
}
