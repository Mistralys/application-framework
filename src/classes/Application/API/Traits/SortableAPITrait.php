<?php
/**
 * @package API
 * @subpackage Traits
 */

declare(strict_types=1);

namespace Application\API\Traits;

use Application\API\APIException;
use Application\API\Parameters\APIParameterInterface;
use Application\API\Parameters\Type\StringParameter;
use Application_FilterCriteria_Database;
use AppUtils\OperationResult;
use DBHelper_StatementBuilder;

/**
 * Trait used to implement the interface {@see SortableAPIInterface}.
 *
 * @package API
 * @subpackage Traits
 * @see SortableAPIInterface
 */
trait SortableAPITrait
{
    private ?StringParameter $sortByParam = null;
    private ?StringParameter $sortDirParam = null;
    private string $sortDefaultOption = '';

    /**
     * @var array<string,string>
     */
    private array $sortOptions = array();

    /**
     * Registers the sort parameters.
     *
     * Option names must be strings: an integer key (which PHP also makes
     * of a numeric-string name like `'1'`) is rejected with the sort
     * configuration exception.
     *
     * @param array<int|string,string> $options Option name => default direction (integer keys are rejected).
     * @param string $defaultOption
     * @return $this
     * @throws APIException {@see SortableAPIInterface::ERROR_INVALID_SORT_CONFIGURATION}
     */
    public function registerSortParams(array $options, string $defaultOption) : self
    {
        $directions = array(SortableAPIInterface::SORT_DIR_ASC, SortableAPIInterface::SORT_DIR_DESC);

        if(empty($options)) {
            throw $this->createSortConfigurationException('No sort options', 'At least one sort option is required.');
        }

        foreach($options as $option => $direction)
        {
            if(!is_string($option)) {
                throw $this->createSortConfigurationException(
                    'Invalid sort option name',
                    sprintf('The sort option name [%s] must be a string; numeric names such as `1` are turned into integer keys by PHP.', $option)
                );
            }

            if(!in_array($direction, $directions, true)) {
                throw $this->createSortConfigurationException(
                    'Invalid default sort direction',
                    sprintf('The default direction [%s] of the sort option [%s] must be one of: %s.', $direction, $option, implode(', ', $directions))
                );
            }
        }

        if(!isset($options[$defaultOption])) {
            throw $this->createSortConfigurationException(
                'Unknown default sort option',
                sprintf('The default sort option [%s] is not among the options: %s.', $defaultOption, implode(', ', array_keys($options)))
            );
        }

        $this->sortOptions = $options;
        $this->sortDefaultOption = $defaultOption;

        $optionNames = array_map('strval', array_keys($options));
        $optionList = array();
        foreach($options as $option => $direction) {
            $optionList[] = sprintf('%s (%s)', $option, $direction);
        }

        $this->sortByParam = new StringParameter(SortableAPIInterface::PARAM_SORT_BY, t('Sort by'));
        $this->sortByParam
            ->setDescription(
                '%1$s',
                sprintf(
                    'The field to sort by, with its default direction in brackets: %1$s. Defaults to `%2$s`. '.
                    'An unknown value is rejected with the validation code %3$d.',
                    implode(', ', $optionList),
                    $defaultOption,
                    SortableAPIInterface::VALIDATION_INVALID_SORT_BY
                )
            )
            ->validateByCallback(static function (int|float|bool|string|array|null $value, OperationResult $result, APIParameterInterface $param) use ($optionNames) : void
            {
                if($value !== null && $value !== '' && !in_array($value, $optionNames, true))
                {
                    $result->makeError(
                        sprintf(
                            'The [%s] parameter must be one of: %s.',
                            $param->getName(),
                            implode(', ', $optionNames)
                        ),
                        SortableAPIInterface::VALIDATION_INVALID_SORT_BY
                    );
                }
            });

        $this->manageParams()->registerParam($this->sortByParam);

        $this->sortDirParam = new StringParameter(SortableAPIInterface::PARAM_SORT_DIR, t('Sort direction'));
        $this->sortDirParam
            ->setDescription(
                '%1$s',
                sprintf(
                    'The sort direction: `%1$s` or `%2$s`. Optional; if omitted, the default direction of the chosen `%3$s` option applies. '.
                    'An unknown value is rejected with the validation code %4$d.',
                    SortableAPIInterface::SORT_DIR_ASC,
                    SortableAPIInterface::SORT_DIR_DESC,
                    SortableAPIInterface::PARAM_SORT_BY,
                    SortableAPIInterface::VALIDATION_INVALID_SORT_DIR
                )
            )
            ->validateByCallback(static function (int|float|bool|string|array|null $value, OperationResult $result, APIParameterInterface $param) use ($directions) : void
            {
                if($value !== null && $value !== '' && !in_array($value, $directions, true))
                {
                    $result->makeError(
                        sprintf(
                            'The [%s] parameter must be one of: %s.',
                            $param->getName(),
                            implode(', ', $directions)
                        ),
                        SortableAPIInterface::VALIDATION_INVALID_SORT_DIR
                    );
                }
            });

        $this->manageParams()->registerParam($this->sortDirParam);

        return $this;
    }

    public function getSortBy() : string
    {
        if($this->isSortExampleMode()) {
            return $this->sortDefaultOption;
        }

        $value = $this->sortByParam?->getValue();

        if(is_string($value) && isset($this->sortOptions[$value])) {
            return $value;
        }

        return $this->sortDefaultOption;
    }

    public function getSortDir() : string
    {
        if(!$this->isSortExampleMode())
        {
            $value = $this->sortDirParam?->getValue();

            if($value === SortableAPIInterface::SORT_DIR_ASC || $value === SortableAPIInterface::SORT_DIR_DESC) {
                return $value;
            }
        }

        return $this->sortOptions[$this->getSortBy()] ?? SortableAPIInterface::SORT_DIR_ASC;
    }

    public function applySort(Application_FilterCriteria_Database $criteria, array $columns, string|DBHelper_StatementBuilder $tieBreaker) : self
    {
        $sortBy = $this->getSortBy();

        if(!isset($columns[$sortBy])) {
            throw $this->createSortConfigurationException(
                'No column for the sort option',
                sprintf('The sort option [%s] has no matching column. Columns given for: %s.', $sortBy, implode(', ', array_map('strval', array_keys($columns))))
            );
        }

        $criteria->setOrderBy($columns[$sortBy], strtoupper($this->getSortDir()));
        $criteria->setOrderTieBreaker($tieBreaker);

        return $this;
    }

    private function isSortExampleMode() : bool
    {
        return $this instanceof JSONResponseWithExampleInterface && $this->isExampleResponse();
    }

    private function createSortConfigurationException(string $message, string $details) : APIException
    {
        return new APIException(
            $message,
            $details,
            SortableAPIInterface::ERROR_INVALID_SORT_CONFIGURATION
        );
    }
}
