<?php
/**
 * @package API
 * @subpackage Traits
 */

declare(strict_types=1);

namespace Application\API\Traits;

use Application\API\APIException;
use Application\API\APIMethodInterface;
use Application\API\Parameters\Type\StringParameter;
use Application\API\Traits\Search\SearchParamSupport;
use Application_FilterCriteria;

/**
 * Interface for API list methods that offer a `search` parameter backed by
 * {@see Application_FilterCriteria::setSearch()}; the documented syntax is
 * {@see Application_FilterCriteria::getSearchSyntaxDescription()}.
 *
 * For a quick lookup backed by a `BaseLookupItem`, use the sibling brick
 * {@see LookupSearchAPIInterface} instead. A method declares at most one of
 * the two bricks, so the documented syntax is always the one that runs.
 *
 * Use the trait {@see SearchAPITrait} to implement this interface.
 *
 * @package API
 * @subpackage Traits
 * @see SearchAPITrait
 */
interface SearchAPIInterface extends APIMethodInterface
{
    public const string PARAM_SEARCH = SearchParamSupport::PARAM_SEARCH;
    public const int DEFAULT_MAX_SEARCH_LENGTH = SearchParamSupport::DEFAULT_MAX_SEARCH_LENGTH;
    public const int VALIDATION_SEARCH_TOO_LONG = SearchParamSupport::VALIDATION_SEARCH_TOO_LONG;

    /**
     * Registers the `search` parameter.
     *
     * The returned parameter is the one registered: a consumer appends notes
     * to its description through it instead of replacing the description.
     *
     * @param string[] $fields Human-readable names of the searched fields.
     * @param string $sortOrderDescription Sentence describing the order of the results, e.g. "Results are sorted by label." Must not be empty.
     * @param int $maxLength Maximum accepted length; longer text is rejected with {@see self::VALIDATION_SEARCH_TOO_LONG}.
     * @return StringParameter
     * @throws APIException If the sort-order sentence is empty.
     */
    public function registerSearchParam(array $fields, string $sortOrderDescription, int $maxLength = self::DEFAULT_MAX_SEARCH_LENGTH) : StringParameter;

    /**
     * The trimmed search term, or `null` for an empty or whitespace-only
     * value, an unregistered parameter and example responses.
     *
     * @return string|null
     */
    public function getSearchTerm() : ?string;

    /**
     * Applies the search term to the criteria, only when one is set.
     *
     * @param Application_FilterCriteria $criteria
     * @return $this
     */
    public function applySearch(Application_FilterCriteria $criteria) : self;
}
