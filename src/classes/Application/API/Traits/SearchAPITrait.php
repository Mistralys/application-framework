<?php
/**
 * @package API
 * @subpackage Traits
 */

declare(strict_types=1);

namespace Application\API\Traits;

use Application\API\Parameters\Type\StringParameter;
use Application\API\Traits\Search\SearchParamSupport;
use Application_FilterCriteria;

/**
 * Trait used to implement the interface {@see SearchAPIInterface}.
 *
 * @package API
 * @subpackage Traits
 * @see SearchAPIInterface
 */
trait SearchAPITrait
{
    private ?StringParameter $searchParam = null;

    public function registerSearchParam(array $fields, string $sortOrderDescription, int $maxLength = SearchParamSupport::DEFAULT_MAX_SEARCH_LENGTH) : StringParameter
    {
        $this->searchParam = SearchParamSupport::createParam(
            Application_FilterCriteria::getSearchSyntaxDescription(),
            $fields,
            $sortOrderDescription,
            $maxLength
        );

        $this->manageParams()->registerParam($this->searchParam);

        return $this->searchParam;
    }

    public function getSearchTerm() : ?string
    {
        return SearchParamSupport::resolveTerm(
            $this->searchParam,
            $this instanceof JSONResponseWithExampleInterface && $this->isExampleResponse()
        );
    }

    public function applySearch(Application_FilterCriteria $criteria) : self
    {
        $term = $this->getSearchTerm();

        if($term !== null) {
            $criteria->setSearch($term);
        }

        return $this;
    }
}
