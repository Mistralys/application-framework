<?php
/**
 * @package API
 * @subpackage Traits
 */

declare(strict_types=1);

namespace Application\API\Traits;

use Application\API\Parameters\Type\StringParameter;
use Application\API\Traits\Search\SearchParamSupport;
use Application\LookupItems\BaseLookupItem;

/**
 * Trait used to implement the interface {@see LookupSearchAPIInterface}.
 *
 * @package API
 * @subpackage Traits
 * @see LookupSearchAPIInterface
 */
trait LookupSearchAPITrait
{
    private ?StringParameter $lookupSearchParam = null;

    public function registerLookupSearchParam(array $fields, string $sortOrderDescription, int $maxLength = SearchParamSupport::DEFAULT_MAX_SEARCH_LENGTH) : StringParameter
    {
        $this->lookupSearchParam = SearchParamSupport::createParam(
            BaseLookupItem::getSearchSyntaxDescription(),
            $fields,
            $sortOrderDescription,
            $maxLength
        );

        $this->manageParams()->registerParam($this->lookupSearchParam);

        return $this->lookupSearchParam;
    }

    public function getSearchTerm() : ?string
    {
        return SearchParamSupport::resolveTerm(
            $this->lookupSearchParam,
            $this instanceof JSONResponseWithExampleInterface && $this->isExampleResponse()
        );
    }

    /**
     * Runs the quick lookup for the search term.
     *
     * The caller scopes the lookup item first (tenant, status, ...). No limit
     * is taken here on purpose: the caller limits the lookup item itself
     * where it needs to.
     *
     * @param BaseLookupItem $lookup
     * @return int[]
     */
    public function applyLookupSearch(BaseLookupItem $lookup) : array
    {
        $term = $this->getSearchTerm();

        if($term === null) {
            return array();
        }

        return $lookup->findMatchingIDs(array($term));
    }
}
