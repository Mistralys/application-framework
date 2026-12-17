<?php

declare(strict_types=1);

namespace AppFrameworkTests\API\Traits;

use Application\API\APIManager;
use Application\API\APIMethodInterface;
use Application\API\Traits\LookupSearchAPIInterface;
use Application\API\Traits\Search\SearchParamSupport;
use Application\LookupItems\BaseLookupItem;
use Application_FilterCriteria;
use AppFrameworkTestClasses\LookupItems\TestLookupItem;
use Mistralys\AppFrameworkTests\TestClasses\APITestCase;
use TestDriver\API\TestLookupSearchMethod;

/**
 * Covers the lookup search brick ({@see LookupSearchAPIInterface}/
 * {@see \Application\API\Traits\LookupSearchAPITrait}), exercised through
 * {@see TestLookupSearchMethod}.
 */
final class LookupSearchAPITraitTest extends APITestCase
{
    protected function tearDown(): void
    {
        TestLookupSearchMethod::$maxLength = null;

        parent::tearDown();
    }

    private function createMethod() : TestLookupSearchMethod
    {
        $_REQUEST[APIMethodInterface::REQUEST_PARAM_METHOD] = TestLookupSearchMethod::METHOD_NAME;

        return new TestLookupSearchMethod(APIManager::getInstance());
    }

    private function getValidationErrorCode(TestLookupSearchMethod $method) : ?int
    {
        foreach($method->getValidationResults()->getResults() as $result) {
            if($result->isError()) {
                return $result->getCode();
            }
        }

        return null;
    }


    private function findSearchParam(TestLookupSearchMethod $method) : \Application\API\Parameters\APIParameterInterface
    {
        foreach($method->manageParams()->getParams() as $param) {
            if($param->getName() === 'search') {
                return $param;
            }
        }

        $this->fail('The search parameter is not registered.');
    }

    public function test_descriptionContainsLookupSyntaxOnly() : void
    {
        $description = $this->findSearchParam($this->createMethod())->getDescription();

        $this->assertStringContainsString(BaseLookupItem::getSearchSyntaxDescription(), $description);
        $this->assertStringNotContainsString(Application_FilterCriteria::getSearchSyntaxDescription(), $description);
        $this->assertStringContainsString('Results are sorted by label.', $description);
        $this->assertStringContainsString((string)SearchParamSupport::VALIDATION_SEARCH_TOO_LONG, $description);
    }

    public function test_exactlyMaxLengthPasses() : void
    {
        $_REQUEST[LookupSearchAPIInterface::PARAM_SEARCH] = str_repeat('a', 500);

        $method = $this->createMethod();

        $this->assertNull($this->getValidationErrorCode($method));
        $this->assertSuccessfulResponse($method);
    }

    public function test_oneOverMaxLengthFails() : void
    {
        $_REQUEST[LookupSearchAPIInterface::PARAM_SEARCH] = str_repeat('a', 501);

        $method = $this->createMethod();
        $response = $method->processReturn();

        $this->assertSame(LookupSearchAPIInterface::VALIDATION_SEARCH_TOO_LONG, $this->getValidationErrorCode($method));
        $this->assertErrorResponseCode($response, APIMethodInterface::ERROR_INVALID_REQUEST_PARAMS);
    }

    public function test_customLimitIsHonoured() : void
    {
        TestLookupSearchMethod::$maxLength = 5;
        $_REQUEST[LookupSearchAPIInterface::PARAM_SEARCH] = 'abcdef';

        $method = $this->createMethod();
        $method->processReturn();

        $this->assertSame(LookupSearchAPIInterface::VALIDATION_SEARCH_TOO_LONG, $this->getValidationErrorCode($method));
    }

    public function test_termIsTrimmedAndEmptyValuesResolveToNull() : void
    {
        $this->assertNull($this->createMethod()->getSearchTerm());

        $_REQUEST[LookupSearchAPIInterface::PARAM_SEARCH] = '   ';
        $this->assertNull($this->createMethod()->getSearchTerm());

        $_REQUEST[LookupSearchAPIInterface::PARAM_SEARCH] = '  hello ';
        $this->assertSame('hello', $this->createMethod()->getSearchTerm());
    }

    public function test_exampleModeResolvesToNull() : void
    {
        $_REQUEST[LookupSearchAPIInterface::PARAM_SEARCH] = 'hello';

        $method = $this->createMethod();
        $example = $method->getExampleJSONResponse();

        $this->assertNull($example[TestLookupSearchMethod::KEY_TERM]);
    }

    public function test_applyLookupSearchReturnsIDsForTrimmedTerm() : void
    {
        $_REQUEST[LookupSearchAPIInterface::PARAM_SEARCH] = '  hello ';

        $lookup = $this->createMock(TestLookupItem::class);
        $lookup->expects($this->once())->method('findMatchingIDs')->with(array('hello'))->willReturn(array(4, 8));

        $this->assertSame(array(4, 8), $this->createMethod()->applyLookupSearch($lookup));
    }

    public function test_applyLookupSearchWithoutTermReturnsEmptyAndSkipsLookup() : void
    {
        $lookup = $this->createMock(TestLookupItem::class);
        $lookup->expects($this->never())->method('findMatchingIDs');

        $this->assertCount(0, $this->createMethod()->applyLookupSearch($lookup));

        $_REQUEST[LookupSearchAPIInterface::PARAM_SEARCH] = '   ';

        $this->assertCount(0, $this->createMethod()->applyLookupSearch($lookup));
    }

    public function test_applyLookupSearchTakesNoLimit() : void
    {
        $method = new \ReflectionMethod(TestLookupSearchMethod::class, 'applyLookupSearch');

        $this->assertSame(1, $method->getNumberOfParameters());
    }
}
