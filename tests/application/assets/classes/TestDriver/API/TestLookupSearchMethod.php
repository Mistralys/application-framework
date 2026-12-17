<?php
/**
 * @package TestDriver
 * @subpackage API
 */

declare(strict_types=1);

namespace TestDriver\API;

use Application\API\BaseMethods\BaseAPIMethod;
use Application\API\Groups\APIGroupInterface;
use Application\API\Traits\JSONResponseTrait;
use Application\API\Traits\JSONResponseWithExampleInterface;
use Application\API\Traits\JSONResponseWithExampleTrait;
use Application\API\Traits\LookupSearchAPIInterface;
use Application\API\Traits\LookupSearchAPITrait;
use Application\API\Traits\RequestRequestInterface;
use Application\API\Traits\RequestRequestTrait;
use application\assets\classes\TestDriver\APIClasses\TestDriverAPIGroup;
use AppUtils\ArrayDataCollection;

/**
 * Test stub for the {@see LookupSearchAPIInterface}/{@see LookupSearchAPITrait} search brick:
 * registers the `search` parameter and echoes the resolved search term.
 *
 * @package TestDriver
 * @subpackage API
 *
 * @see \AppFrameworkTests\API\Traits\LookupSearchAPITraitTest
 */
class TestLookupSearchMethod
    extends BaseAPIMethod
    implements
    RequestRequestInterface,
    LookupSearchAPIInterface,
    JSONResponseWithExampleInterface
{
    use RequestRequestTrait;
    use LookupSearchAPITrait;
    use JSONResponseTrait;
    use JSONResponseWithExampleTrait;

    public const string METHOD_NAME = 'TestLookupSearchMethod';
    public const string KEY_TERM = 'term';

    /**
     * Overrides the maximum search length for the next created instance;
     * `null` uses the brick default. Tests must reset it.
     */
    public static ?int $maxLength = null;

    /**
     * Overrides the sort-order sentence for the next created instance.
     */
    public static string $sortOrder = 'Results are sorted by label.';

    public function getMethodName(): string
    {
        return self::METHOD_NAME;
    }

    public function getDescription(): string
    {
        return 'Test API method stub for the search brick LookupSearchAPIInterface/LookupSearchAPITrait.';
    }

    public function getRelatedMethodNames(): array
    {
        return array();
    }

    public function getVersions(): array
    {
        return array('1.0');
    }

    public function getCurrentVersion(): string
    {
        return '1.0';
    }

    public function getGroup(): APIGroupInterface
    {
        return TestDriverAPIGroup::create();
    }

    protected function init(): void
    {
        $this->registerLookupSearchParam(
            array('label', 'alias'),
            self::$sortOrder,
            self::$maxLength ?? LookupSearchAPIInterface::DEFAULT_MAX_SEARCH_LENGTH
        );
    }

    protected function collectRequestData(string $version): void
    {
    }

    protected function collectResponseData(ArrayDataCollection $response, string $version): void
    {
        $response->setKey(self::KEY_TERM, $this->getSearchTerm());
    }

    public function getChangelog(): array
    {
        return array();
    }

    public function getResponseKeyDescriptions(): array
    {
        return array();
    }
}
