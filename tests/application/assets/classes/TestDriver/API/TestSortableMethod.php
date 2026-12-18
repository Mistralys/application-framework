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
use Application\API\Traits\RequestRequestInterface;
use Application\API\Traits\RequestRequestTrait;
use Application\API\Traits\SortableAPIInterface;
use Application\API\Traits\SortableAPITrait;
use application\assets\classes\TestDriver\APIClasses\TestDriverAPIGroup;
use AppUtils\ArrayDataCollection;

/**
 * Test stub for the {@see SortableAPIInterface}/{@see SortableAPITrait} sort brick:
 * registers the sort parameters and echoes the effective sort option and direction.
 *
 * @package TestDriver
 * @subpackage API
 *
 * @see \AppFrameworkTests\API\Traits\SortableAPITraitTest
 */
class TestSortableMethod
    extends BaseAPIMethod
    implements
    RequestRequestInterface,
    SortableAPIInterface,
    JSONResponseWithExampleInterface
{
    use RequestRequestTrait;
    use SortableAPITrait;
    use JSONResponseTrait;
    use JSONResponseWithExampleTrait;

    public const string METHOD_NAME = 'TestSortableMethod';
    public const string KEY_SORT_BY = 'sortBy';
    public const string KEY_SORT_DIR = 'sortDir';

    /**
     * Sort options for the next created instance. Tests must reset it.
     *
     * @var array<int|string,string>
     */
    public static array $options = array(
        'label' => SortableAPIInterface::SORT_DIR_ASC,
        'modified' => SortableAPIInterface::SORT_DIR_DESC
    );

    /**
     * Default option for the next created instance. Tests must reset it.
     */
    public static string $defaultOption = 'label';

    public function getMethodName(): string
    {
        return self::METHOD_NAME;
    }

    public function getDescription(): string
    {
        return 'Test API method stub for the sort brick SortableAPIInterface/SortableAPITrait.';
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
        $this->registerSortParams(self::$options, self::$defaultOption);
    }

    protected function collectRequestData(string $version): void
    {
    }

    protected function collectResponseData(ArrayDataCollection $response, string $version): void
    {
        $response->setKey(self::KEY_SORT_BY, $this->getSortBy());
        $response->setKey(self::KEY_SORT_DIR, $this->getSortDir());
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
