<?php

declare(strict_types=1);

namespace AppFrameworkTests\API\Traits;

use Application\API\APIException;
use Application\API\APIManager;
use Application\API\APIMethodInterface;
use Application\API\Parameters\APIParameterInterface;
use Application\API\Traits\SortableAPIInterface;
use Mistralys\AppFrameworkTests\TestClasses\APITestCase;
use TestDriver\API\TestSortableMethod;
use TestDriver\TestDBRecords\TestDBCollection;

/**
 * Covers the sort brick ({@see SortableAPIInterface}/
 * {@see \Application\API\Traits\SortableAPITrait}), exercised
 * through {@see TestSortableMethod}.
 */
final class SortableAPITraitTest extends APITestCase
{
    protected function tearDown(): void
    {
        TestSortableMethod::$options = array(
            'label' => SortableAPIInterface::SORT_DIR_ASC,
            'modified' => SortableAPIInterface::SORT_DIR_DESC
        );
        TestSortableMethod::$defaultOption = 'label';

        unset(
            $_REQUEST[SortableAPIInterface::PARAM_SORT_BY],
            $_REQUEST[SortableAPIInterface::PARAM_SORT_DIR]
        );

        parent::tearDown();
    }

    private function createMethod() : TestSortableMethod
    {
        $_REQUEST[APIMethodInterface::REQUEST_PARAM_METHOD] = TestSortableMethod::METHOD_NAME;

        return new TestSortableMethod(APIManager::getInstance());
    }

    private function getValidationErrorCode(TestSortableMethod $method) : ?int
    {
        foreach($method->getValidationResults()->getResults() as $result) {
            if($result->isError()) {
                return $result->getCode();
            }
        }

        return null;
    }

    private function findParam(TestSortableMethod $method, string $name) : APIParameterInterface
    {
        foreach($method->manageParams()->getParams() as $param) {
            if($param->getName() === $name) {
                return $param;
            }
        }

        $this->fail('Parameter not registered: '.$name);
    }

    // region: Registration and effective values

    public function test_defaultsApplyWhenNothingIsSent() : void
    {
        $method = $this->createMethod();

        $this->assertSame('label', $method->getSortBy());
        $this->assertSame(SortableAPIInterface::SORT_DIR_ASC, $method->getSortDir());
        $this->assertNull($this->getValidationErrorCode($method));
    }

    public function test_sortByUsesDefaultDirectionOfOption() : void
    {
        $_REQUEST[SortableAPIInterface::PARAM_SORT_BY] = 'modified';

        $method = $this->createMethod();

        $this->assertSame('modified', $method->getSortBy());
        $this->assertSame(SortableAPIInterface::SORT_DIR_DESC, $method->getSortDir());
    }

    public function test_sortDirOverridesDefaultDirection() : void
    {
        $_REQUEST[SortableAPIInterface::PARAM_SORT_BY] = 'modified';
        $_REQUEST[SortableAPIInterface::PARAM_SORT_DIR] = SortableAPIInterface::SORT_DIR_ASC;

        $method = $this->createMethod();

        $this->assertSame('modified', $method->getSortBy());
        $this->assertSame(SortableAPIInterface::SORT_DIR_ASC, $method->getSortDir());
        $this->assertNull($this->getValidationErrorCode($method));
    }

    public function test_customDefaultOption() : void
    {
        TestSortableMethod::$defaultOption = 'modified';

        $method = $this->createMethod();

        $this->assertSame('modified', $method->getSortBy());
        $this->assertSame(SortableAPIInterface::SORT_DIR_DESC, $method->getSortDir());
    }

    public function test_descriptionsListOptionsAndDefaults() : void
    {
        $description = $this->findParam($this->createMethod(), SortableAPIInterface::PARAM_SORT_BY)->getDescription();

        $this->assertStringContainsString('label (asc)', $description);
        $this->assertStringContainsString('modified (desc)', $description);
        $this->assertStringContainsString('`label`', $description);
        $this->assertStringContainsString((string)SortableAPIInterface::VALIDATION_INVALID_SORT_BY, $description);

        $dirDescription = $this->findParam($this->createMethod(), SortableAPIInterface::PARAM_SORT_DIR)->getDescription();

        $this->assertStringContainsString((string)SortableAPIInterface::VALIDATION_INVALID_SORT_DIR, $dirDescription);
    }

    public function test_exampleModeUsesDefaults() : void
    {
        $_REQUEST[SortableAPIInterface::PARAM_SORT_BY] = 'modified';
        $_REQUEST[SortableAPIInterface::PARAM_SORT_DIR] = SortableAPIInterface::SORT_DIR_ASC;

        $example = $this->createMethod()->getExampleJSONResponse();

        $this->assertSame('label', $example[TestSortableMethod::KEY_SORT_BY]);
        $this->assertSame(SortableAPIInterface::SORT_DIR_ASC, $example[TestSortableMethod::KEY_SORT_DIR]);
    }

    // endregion

    // region: Validation

    public function test_unknownSortByIsRejected() : void
    {
        $_REQUEST[SortableAPIInterface::PARAM_SORT_BY] = 'nonsense';

        $method = $this->createMethod();
        $response = $method->processReturn();

        $this->assertSame(SortableAPIInterface::VALIDATION_INVALID_SORT_BY, $this->getValidationErrorCode($method));
        $this->assertErrorResponseCode($response, APIMethodInterface::ERROR_INVALID_REQUEST_PARAMS);
    }

    public function test_unknownSortDirIsRejected() : void
    {
        $_REQUEST[SortableAPIInterface::PARAM_SORT_DIR] = 'sideways';

        $method = $this->createMethod();
        $response = $method->processReturn();

        $this->assertSame(SortableAPIInterface::VALIDATION_INVALID_SORT_DIR, $this->getValidationErrorCode($method));
        $this->assertErrorResponseCode($response, APIMethodInterface::ERROR_INVALID_REQUEST_PARAMS);
    }

    public function test_validationCodesAreDistinct() : void
    {
        $this->assertNotSame(SortableAPIInterface::VALIDATION_INVALID_SORT_BY, SortableAPIInterface::VALIDATION_INVALID_SORT_DIR);
        $this->assertNotSame(SortableAPIInterface::VALIDATION_INVALID_SORT_BY, SortableAPIInterface::ERROR_INVALID_SORT_CONFIGURATION);
    }

    // endregion

    // region: Configuration errors

    public function test_unknownDefaultOptionThrows() : void
    {
        TestSortableMethod::$defaultOption = 'missing';

        $this->expectException(APIException::class);
        $this->expectExceptionCode(SortableAPIInterface::ERROR_INVALID_SORT_CONFIGURATION);

        $this->createMethod();
    }

    public function test_invalidDefaultDirectionThrows() : void
    {
        TestSortableMethod::$options = array('label' => 'up');

        $this->expectException(APIException::class);
        $this->expectExceptionCode(SortableAPIInterface::ERROR_INVALID_SORT_CONFIGURATION);

        $this->createMethod();
    }

    public function test_numericOptionNameThrows() : void
    {
        TestSortableMethod::$options = array('1' => SortableAPIInterface::SORT_DIR_ASC);
        TestSortableMethod::$defaultOption = '1';

        $this->expectException(APIException::class);
        $this->expectExceptionCode(SortableAPIInterface::ERROR_INVALID_SORT_CONFIGURATION);

        $this->createMethod();
    }

    public function test_emptyOptionsThrow() : void
    {
        TestSortableMethod::$options = array();

        $this->expectException(APIException::class);
        $this->expectExceptionCode(SortableAPIInterface::ERROR_INVALID_SORT_CONFIGURATION);

        $this->createMethod();
    }

    // endregion

    // region: applySort()

    private function createCriteria() : \Application_FilterCriteria_Database
    {
        $criteria = TestDBCollection::getInstance()->getFilterCriteria();
        $this->assertInstanceOf(\Application_FilterCriteria_Database::class, $criteria);

        return $criteria;
    }

    private function extractOrderBy(string $sql) : string
    {
        $pos = strpos($sql, 'ORDER BY');
        $this->assertNotFalse($pos);

        return trim((string)preg_replace('/\s+/', ' ', substr($sql, $pos)));
    }

    public function test_applySortSetsPrimaryOrderAndTieBreaker() : void
    {
        $_REQUEST[SortableAPIInterface::PARAM_SORT_BY] = 'modified';

        $criteria = $this->createCriteria();

        $this->createMethod()->applySort(
            $criteria,
            array('label' => 'label', 'modified' => 'records.modified'),
            'records.record_id'
        );

        $this->assertStringContainsString(
            'ORDER BY records.modified DESC, records.record_id ASC',
            $this->extractOrderBy($criteria->renderQuery())
        );
    }

    public function test_applySortHonoursDirectionOverride() : void
    {
        $_REQUEST[SortableAPIInterface::PARAM_SORT_BY] = 'modified';
        $_REQUEST[SortableAPIInterface::PARAM_SORT_DIR] = SortableAPIInterface::SORT_DIR_ASC;

        $criteria = $this->createCriteria();

        $this->createMethod()->applySort(
            $criteria,
            array('label' => 'label', 'modified' => 'records.modified'),
            'records.record_id'
        );

        $this->assertStringContainsString(
            'ORDER BY records.modified ASC, records.record_id ASC',
            $this->extractOrderBy($criteria->renderQuery())
        );
    }

    public function test_applySortWithoutMatchingColumnThrows() : void
    {
        $_REQUEST[SortableAPIInterface::PARAM_SORT_BY] = 'modified';

        $this->expectException(APIException::class);
        $this->expectExceptionCode(SortableAPIInterface::ERROR_INVALID_SORT_CONFIGURATION);

        $this->createMethod()->applySort($this->createCriteria(), array('label' => 'label'), 'records.record_id');
    }

    // endregion
}
