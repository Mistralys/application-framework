<?php
/**
 * @package API
 * @subpackage Traits
 */

declare(strict_types=1);

namespace Application\API\Traits;

use Application\API\APIException;
use Application\API\APIMethodInterface;
use Application_FilterCriteria_Database;
use DBHelper_StatementBuilder;

/**
 * Interface for API list methods that let the client choose the sort
 * order through the `sortBy` and `sortDir` parameters.
 *
 * The method declares the sortable options, each with its default
 * direction. `sortBy` selects the option; `sortDir` optionally overrides
 * the option's default direction. {@see self::applySort()} sets the primary
 * order on the criteria together with a tie-breaker
 * ({@see Application_FilterCriteria_Database::setOrderTieBreaker()}), so
 * paging through non-unique sort keys stays deterministic.
 *
 * Use the trait {@see SortableAPITrait} to implement this interface.
 *
 * @package API
 * @subpackage Traits
 * @see SortableAPITrait
 */
interface SortableAPIInterface extends APIMethodInterface
{
    public const string PARAM_SORT_BY = 'sortBy';
    public const string PARAM_SORT_DIR = 'sortDir';

    public const string SORT_DIR_ASC = 'asc';
    public const string SORT_DIR_DESC = 'desc';

    /**
     * The `sortBy` value is not one of the registered options.
     */
    public const int VALIDATION_INVALID_SORT_BY = 9991301;

    /**
     * The `sortDir` value is neither `asc` nor `desc`.
     */
    public const int VALIDATION_INVALID_SORT_DIR = 9991302;

    /**
     * Programming error: invalid sort configuration, e.g. an unknown
     * default option, an invalid default direction, or a sort option
     * without a matching column.
     */
    public const int ERROR_INVALID_SORT_CONFIGURATION = 9991303;

    /**
     * Registers the `sortBy` and `sortDir` parameters.
     *
     * @param array<int|string,string> $options The sortable options as `option => default direction` ({@see self::SORT_DIR_ASC} or {@see self::SORT_DIR_DESC}).
     * @param string $defaultOption The option used when `sortBy` is omitted. Must be one of the options.
     * @return $this
     * @throws APIException {@see self::ERROR_INVALID_SORT_CONFIGURATION} If the options are empty or invalid, or the default option is unknown.
     */
    public function registerSortParams(array $options, string $defaultOption) : self;

    /**
     * The effective sort option: the requested one, or the default
     * option. Always the default option for example responses.
     *
     * @return string
     */
    public function getSortBy() : string;

    /**
     * The effective sort direction, {@see self::SORT_DIR_ASC} or
     * {@see self::SORT_DIR_DESC}: the requested one, or the default
     * direction of the effective sort option.
     *
     * @return string
     */
    public function getSortDir() : string;

    /**
     * Sets the primary order and the tie-breaker on the criteria.
     *
     * @param Application_FilterCriteria_Database $criteria
     * @param array<string,string|DBHelper_StatementBuilder> $columns Sort option => column to order by. Must contain the effective sort option.
     * @param string|DBHelper_StatementBuilder $tieBreaker Unique column for a deterministic order; see {@see Application_FilterCriteria_Database::setOrderTieBreaker()} for the grouping requirements.
     * @return $this
     * @throws APIException {@see self::ERROR_INVALID_SORT_CONFIGURATION} If there is no column for the effective sort option.
     */
    public function applySort(Application_FilterCriteria_Database $criteria, array $columns, string|DBHelper_StatementBuilder $tieBreaker) : self;
}
