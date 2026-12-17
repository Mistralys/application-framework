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
use Application\LookupItems\BaseLookupItem;

/**
 * Interface for API methods that offer a `search` parameter backed by a
 * {@see BaseLookupItem} quick lookup; the documented syntax is
 * {@see BaseLookupItem::getSearchSyntaxDescription()}.
 *
 * Use it for a separate quick-lookup method, never as a hidden second route
 * inside a criteria-search method: for that, use {@see SearchAPIInterface}.
 * A method declares at most one of the two bricks.
 *
 * The caller scopes the lookup item (tenant, status, etc.) before handing it
 * over, and a lookup method's `totalCount` comes from the filter that
 * produces its pages, not from the lookup.
 *
 * Use the trait {@see LookupSearchAPITrait} to implement this interface.
 *
 * @package API
 * @subpackage Traits
 * @see LookupSearchAPITrait
 */
interface LookupSearchAPIInterface extends APIMethodInterface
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
     * @param string $sortOrderDescription Sentence describing the order of the results. Must not be empty.
     * @param int $maxLength Maximum accepted length; longer text is rejected with {@see self::VALIDATION_SEARCH_TOO_LONG}.
     * @return StringParameter
     * @throws APIException If the sort-order sentence is empty.
     */
    public function registerLookupSearchParam(array $fields, string $sortOrderDescription, int $maxLength = self::DEFAULT_MAX_SEARCH_LENGTH) : StringParameter;

    /**
     * The trimmed search term, or `null` for an empty or whitespace-only
     * value, an unregistered parameter and example responses.
     *
     * @return string|null
     */
    public function getSearchTerm() : ?string;

    /**
     * Runs the lookup for the search term.
     *
     * The caller must scope the lookup item first. This method deliberately
     * takes no limit: the caller limits the lookup item itself where needed.
     *
     * @param BaseLookupItem $lookup
     * @return int[] The matching IDs; empty when no term is set (the lookup item is not called).
     */
    public function applyLookupSearch(BaseLookupItem $lookup) : array;
}
