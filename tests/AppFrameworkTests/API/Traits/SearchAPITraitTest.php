<?php

declare(strict_types=1);

namespace AppFrameworkTests\API\Traits;

use Application\API\APIException;
use Application\API\APIManager;
use Application\API\APIMethodInterface;
use Application\API\Traits\LookupSearchAPIInterface;
use Application\API\Traits\Search\SearchParamSupport;
use Application\API\Traits\SearchAPIInterface;
use Application_FilterCriteria;
use Mistralys\AppFrameworkTests\TestClasses\APITestCase;
use Application\LookupItems\BaseLookupItem;
use TestDriver\API\TestLookupSearchMethod;
use TestDriver\API\TestSearchMethod;

/**
 * Covers the criteria search brick ({@see SearchAPIInterface}/
 * {@see \Application\API\Traits\SearchAPITrait}) and the shared
 * {@see SearchParamSupport}, exercised through {@see TestSearchMethod}.
 */
final class SearchAPITraitTest extends APITestCase
{
    protected function tearDown(): void
    {
        TestSearchMethod::$maxLength = null;
        TestSearchMethod::$sortOrder = 'Results are sorted by label.';

        parent::tearDown();
    }

    private function createMethod() : TestSearchMethod
    {
        $_REQUEST[APIMethodInterface::REQUEST_PARAM_METHOD] = TestSearchMethod::METHOD_NAME;

        return new TestSearchMethod(APIManager::getInstance());
    }

    private function getValidationErrorCode(TestSearchMethod $method) : ?int
    {
        foreach($method->getValidationResults()->getResults() as $result) {
            if($result->isError()) {
                return $result->getCode();
            }
        }

        return null;
    }

    private function getSearchDescription(TestSearchMethod $method) : string
    {
        return $this->findSearchParam($method)->getDescription();
    }


    private function findSearchParam(TestSearchMethod $method) : \Application\API\Parameters\APIParameterInterface
    {
        foreach($method->manageParams()->getParams() as $param) {
            if($param->getName() === 'search') {
                return $param;
            }
        }

        $this->fail('The search parameter is not registered.');
    }

    // region: Description

    public function test_descriptionIsComposedFromAllParts() : void
    {
        $description = $this->getSearchDescription($this->createMethod());

        $syntax = Application_FilterCriteria::getSearchSyntaxDescription();

        $this->assertStringContainsString($syntax, $description);
        $this->assertStringContainsString('label, alias', $description);
        $this->assertStringContainsString('500', $description);
        $this->assertStringContainsString((string)SearchParamSupport::VALIDATION_SEARCH_TOO_LONG, $description);
        $this->assertGreaterThan(
            strpos($description, $syntax),
            strpos($description, 'Results are sorted by label.'),
            'The sort order sentence must follow the syntax text.'
        );
    }

    public function test_descriptionHasNoLookupSyntax() : void
    {
        $description = $this->getSearchDescription($this->createMethod());

        $this->assertStringNotContainsString(BaseLookupItem::getSearchSyntaxDescription(), $description);
    }

    public function test_emptySortOrderThrows() : void
    {
        TestSearchMethod::$sortOrder = '  ';

        $this->expectException(APIException::class);

        $this->createMethod();
    }

    public function test_codeAliasesMatchSupportClass() : void
    {
        $this->assertSame(SearchParamSupport::VALIDATION_SEARCH_TOO_LONG, SearchAPIInterface::VALIDATION_SEARCH_TOO_LONG);
        $this->assertSame(SearchParamSupport::VALIDATION_SEARCH_TOO_LONG, LookupSearchAPIInterface::VALIDATION_SEARCH_TOO_LONG);
        $this->assertSame(SearchParamSupport::PARAM_SEARCH, SearchAPIInterface::PARAM_SEARCH);
        $this->assertSame(500, SearchParamSupport::DEFAULT_MAX_SEARCH_LENGTH);
    }

    // endregion

    // region: Length limit

    public function test_exactlyMaxLengthPasses() : void
    {
        $_REQUEST[SearchAPIInterface::PARAM_SEARCH] = str_repeat('a', 500);

        $method = $this->createMethod();

        $this->assertNull($this->getValidationErrorCode($method));
        $this->assertSuccessfulResponse($method);
    }

    public function test_oneOverMaxLengthFails() : void
    {
        $_REQUEST[SearchAPIInterface::PARAM_SEARCH] = str_repeat('a', 501);

        $method = $this->createMethod();
        $response = $method->processReturn();

        $this->assertSame(SearchAPIInterface::VALIDATION_SEARCH_TOO_LONG, $this->getValidationErrorCode($method));
        $this->assertErrorResponseCode($response, APIMethodInterface::ERROR_INVALID_REQUEST_PARAMS);
    }

    public function test_customLimitIsHonoured() : void
    {
        TestSearchMethod::$maxLength = 5;
        $_REQUEST[SearchAPIInterface::PARAM_SEARCH] = 'abcdef';

        $method = $this->createMethod();
        $method->processReturn();

        $this->assertSame(SearchAPIInterface::VALIDATION_SEARCH_TOO_LONG, $this->getValidationErrorCode($method));
    }

    // endregion

    // region: Term resolution

    public function test_termIsTrimmed() : void
    {
        $_REQUEST[SearchAPIInterface::PARAM_SEARCH] = '  hello world  ';

        $this->assertSame('hello world', $this->createMethod()->getSearchTerm());
    }

    public function test_emptyAndWhitespaceTermsResolveToNull() : void
    {
        $this->assertNull($this->createMethod()->getSearchTerm());

        $_REQUEST[SearchAPIInterface::PARAM_SEARCH] = '';
        $this->assertNull($this->createMethod()->getSearchTerm());

        $_REQUEST[SearchAPIInterface::PARAM_SEARCH] = '   ';
        $this->assertNull($this->createMethod()->getSearchTerm());
    }

    public function test_exampleModeResolvesToNull() : void
    {
        $_REQUEST[SearchAPIInterface::PARAM_SEARCH] = 'hello';

        $method = $this->createMethod();
        $this->assertSame('hello', $method->getSearchTerm());

        $example = $method->getExampleJSONResponse();

        $this->assertNull($example[TestSearchMethod::KEY_TERM]);
    }

    // endregion

    // region: applySearch()

    public function test_applySearchSetsTermOnCriteria() : void
    {
        $_REQUEST[SearchAPIInterface::PARAM_SEARCH] = ' hello ';

        $criteria = $this->createMock(Application_FilterCriteria::class);
        $criteria->expects($this->once())->method('setSearch')->with('hello');

        $this->createMethod()->applySearch($criteria);
    }

    public function test_applySearchWithoutTermDoesNothing() : void
    {
        $_REQUEST[SearchAPIInterface::PARAM_SEARCH] = '   ';

        $criteria = $this->createMock(Application_FilterCriteria::class);
        $criteria->expects($this->never())->method('setSearch');

        $this->createMethod()->applySearch($criteria);
    }

    // endregion

    // region: Brick separation

    public function test_lookupBrickHasNoApplySearch() : void
    {
        $this->assertFalse(method_exists(TestLookupSearchMethod::class, 'applySearch'));
        $this->assertFalse(method_exists(TestSearchMethod::class, 'applyLookupSearch'));
    }

    // endregion
}
