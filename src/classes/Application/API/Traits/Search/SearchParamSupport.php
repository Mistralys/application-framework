<?php
/**
 * @package API
 * @subpackage Traits
 */

declare(strict_types=1);

namespace Application\API\Traits\Search;

use Application\API\APIException;
use Application\API\Parameters\APIParameterInterface;
use Application\API\Parameters\Type\StringParameter;
use AppUtils\OperationResult;

/**
 * Shared, stateless support for the two API search bricks
 * ({@see \Application\API\Traits\SearchAPIInterface} and
 * {@see \Application\API\Traits\LookupSearchAPIInterface}): builds the
 * `search` parameter and resolves its term.
 *
 * This is a static class rather than a trait on purpose, so that no API
 * trait has to compose another API trait.
 *
 * @package API
 * @subpackage Traits
 */
final class SearchParamSupport
{
    public const string PARAM_SEARCH = 'search';
    public const int DEFAULT_MAX_SEARCH_LENGTH = 500;

    /**
     * The submitted search text is longer than the configured maximum length.
     */
    public const int VALIDATION_SEARCH_TOO_LONG = 9990801;

    private function __construct()
    {
    }

    /**
     * Creates the `search` parameter with a description composed from the
     * syntax text of the implementing class, the searched fields, the
     * consumer's sort-order sentence, the length limit and the validation code.
     *
     * Not registered with any method: the calling brick does that.
     *
     * @param string $syntaxDescription The syntax text of the implementing class (`getSearchSyntaxDescription()`).
     * @param string[] $fields Human-readable names of the searched fields.
     * @param string $sortOrderDescription Consumer-supplied sentence describing the order of the results; the brick cannot know it.
     * @param int $maxLength Maximum number of characters accepted.
     * @return StringParameter
     * @throws APIException {@see APIException::ERROR_INTERNAL} If the sort-order sentence is empty.
     */
    public static function createParam(string $syntaxDescription, array $fields, string $sortOrderDescription, int $maxLength = self::DEFAULT_MAX_SEARCH_LENGTH) : StringParameter
    {
        $sortOrderDescription = trim($sortOrderDescription);

        if($sortOrderDescription === '')
        {
            throw new APIException(
                'Empty sort order description for the search parameter',
                'Every method using a search brick must describe the order of its results.',
                APIException::ERROR_INTERNAL
            );
        }

        $param = new StringParameter(self::PARAM_SEARCH, t('Search'));

        $param
            ->setDescription(
                '%1$s',
                sprintf(
                    'Searches the following fields: %1$s. %2$s %3$s '.
                    'The search text may be at most %4$d characters long; a longer text is rejected with the validation code %5$d.',
                    implode(', ', $fields),
                    trim($syntaxDescription),
                    $sortOrderDescription,
                    $maxLength,
                    self::VALIDATION_SEARCH_TOO_LONG
                )
            )
            ->validateByCallback(static function (int|float|bool|string|array|null $value, OperationResult $result, APIParameterInterface $param) use ($maxLength) : void
            {
                if(is_string($value) && mb_strlen($value) > $maxLength)
                {
                    $result->makeError(
                        sprintf(
                            'The [%s] parameter must not be longer than %d characters.',
                            $param->getName(),
                            $maxLength
                        ),
                        self::VALIDATION_SEARCH_TOO_LONG
                    );
                }
            });

        return $param;
    }

    /**
     * Resolves the trimmed search term.
     *
     * @param StringParameter|null $param
     * @param bool $exampleMode An example response is not a response to a request, so no term applies.
     * @return string|null `null` for an unregistered parameter, example mode, and empty or whitespace-only values.
     */
    public static function resolveTerm(?StringParameter $param, bool $exampleMode) : ?string
    {
        if($param === null || $exampleMode)
        {
            return null;
        }

        $term = trim($param->getValue() ?? '');

        if($term === '')
        {
            return null;
        }

        return $term;
    }
}
