<?php
/**
 * @package Application
 * @subpackage Lookup Items
 */

declare(strict_types=1);

namespace Application\LookupItems;

use Application_LookupItems_Result;
use AppUtils\Interfaces\StringableInterface;
use DBHelper;
use UI\AdminURLs\AdminURLInterface;
use UI_Exception;

/**
 * Base abstract class for a data type in the item lookup dialog.
 *
 * @package Application
 * @subpackage Lookup Items
 */
abstract class BaseLookupItem
{
    abstract public function getFieldLabel() : string;

    /**
     * @return string
     */
    abstract public function getFieldDescription() : string;

    protected string $id;

    /**
     * @var Application_LookupItems_Result[]
     */
    protected array $results = array();

    public function getID() : string
    {
        return getClassTypeName($this);
    }

    /**
     * @return array<string,string>
     */
    public function toArray() : array
    {
        return array(
            'id' => $this->getID(),
            'field_label' => $this->getFieldLabel(),
            'field_description' => $this->getFieldDescription()
        );
    }

    /**
     * @param string|number|StringableInterface $label
     * @param string|AdminURLInterface $url
     * @return void
     * @throws UI_Exception
     */
    protected function addResult($label, $url) : void
    {
        $result = new Application_LookupItems_Result($this, $label, $url);
        $this->results[] = $result;
    }

    /**
     * @return Application_LookupItems_Result[]
     */
    public function getResults() : array
    {
        return $this->results;
    }

    /**
     * Retrieves a javascript statement to open the lookup
     * dialog for this item, with optional preset search
     * terms.
     *
     * The value must be a JS statement that evaluates to
     * a search terms string. Examples:
     *
     * <pre>
     * getJSSearch("'search terms'");
     * getJSSearch("$('#elementID').val()");
     * </pre>
     *
     * @param string $valueStatement
     * @return string
     */
    public function getJSSearch(string $valueStatement) : string
    {
        return sprintf(
            "Driver.DialogLookup('%s:' + %s);",
            $this->getID(),
            $valueStatement
        );
    }

    /**
     * @return string[]
     */
    abstract protected function getSearchColumns() : array;
    abstract protected function idExists(int $id) : bool;
    abstract protected function getByID(int $id) : object;
    abstract protected function renderLabel(object $record) : string;
    abstract protected function getURL(object $record) : string;
    abstract protected function getQuerySQL() : string;
    abstract protected function getPrimaryName() : string;

    /**
     * Finds IDs of matching records without rendering UI labels or URLs.
     * Intended for use by API method classes that need the lookup system's
     * fast single-table queries as a performance alternative to filter criteria.
     *
     * If {@see self::setLimit()} has been called, the result is capped accordingly:
     * the SQL LIMIT is applied per-query (performance optimization), and the global
     * cap is enforced via array_slice() after deduplication.
     *
     * If {@see self::addWhere()} has been called, the constraint is applied to
     * every SQL query.
     *
     * @param array<int,string|int> $terms
     * @return int[]
     */
    public function findMatchingIDs(array $terms) : array
    {
        $ids = array();

        foreach($terms as $name)
        {
            $name = trim((string)$name);

            if(is_numeric($name) && $this->idExists((int)$name))
            {
                $ids[] = (int)$name;
            }
            else
            {
                array_push($ids, ...$this->findMatchesBySearch((string)$name));
            }
        }

        $ids = array_unique($ids);

        if($this->limit > 0)
        {
            $ids = array_slice($ids, 0, $this->limit);
        }

        return array_values($ids);
    }

    public function findMatches($terms): void
    {
        $ids = $this->findMatchingIDs($terms);

        foreach($ids as $id)
        {
            $record = $this->getByID($id);

            $this->addResult(
                $this->renderLabel($record),
                $this->getURL($record)
            );
        }
    }

    /**
     * @var string[]
     */
    private array $where = array();

    private int $limit = 0;

    /**
     * Caps the number of IDs returned by {@see self::findMatchingIDs()}.
     * When greater than zero, the SQL query per search term is also
     * limited (per-query performance optimization), and the global
     * result count is capped after deduplication.
     *
     * A value of 0 means no limit (default).
     *
     * @param int $limit
     * @return $this
     */
    public function setLimit(int $limit) : self
    {
        $this->limit = $limit;
        return $this;
    }

    /**
     * Adds a custom WHERE statement to the query.
     * If multiple statements are added, they are joined
     * with AND.
     *
     * @param string $statement
     * @return $this
     */
    public function addWhere(string $statement) : self
    {
        $this->where[] = $statement;
        return $this;
    }

    private function renderWhere() : string
    {
        return implode(' AND ', $this->where);
    }

    private function findMatchesBySearch(string $name) : array
    {
        $split = self::splitSearchTerm($name, $this->getSearchColumns());

        $this->addWhere($split['where']);

        $query = str_replace(
            '{WHERE}',
            $this->renderWhere(),
            $this->getQuerySQL()
        );

        if($this->limit > 0)
        {
            $query .= ' LIMIT '.$this->limit;
        }

        return DBHelper::fetchAllKeyInt(
            $this->getPrimaryName(),
            $query,
            $split['variables']
        );
    }

    /**
     * Describes the search syntax of {@see self::findMatchingIDs()} in plain
     * text suitable for API documentation and agent consumption.
     *
     * The text must be kept in step with {@see self::findMatchingIDs()}
     * and {@see self::splitSearchTerm()}.
     *
     * @return string
     */
    public static function getSearchSyntaxDescription() : string
    {
        return
            'The search text is trimmed. '.
            'If the text is purely numeric and is the ID of an existing record, only that record is returned. '.
            'Otherwise the text is split into words at spaces, and every word must occur within the same searchable field '.
            'of a record (a substring match, case-insensitive depending on the database collation). '.
            'AND, OR, NOT and double quotes have no special meaning: they are searched for as ordinary text. '.
            'There is no minimum word length. '.
            'Results are not ranked by relevance.';
    }

    /**
     * @param string $name
     * @param string[] $searchFields
     * @return array{variables:array<string,string>, where:string}
     */
    public static function splitSearchTerm(string $name, array $searchFields) : array
    {
        $parts = explode(' ', $name);

        $variables = array();
        $likes = array();
        foreach($parts as $idx => $part) {
            $name = 'part'.($idx+1);
            $variables[$name] = '%'.$part.'%';
            $likes[] = 'LIKE :'.$name;
        }

        $wheres = array();
        foreach($searchFields as $field)
        {
            $fieldWheres = array();
            foreach($likes as $like) {
                $fieldWheres[] = sprintf(
                    '%s %s',
                    $field,
                    $like
                );
            }

            $wheres[] = sprintf(
                '(%s)'.PHP_EOL,
                implode(' AND ', $fieldWheres)
            );
        }

        return array(
            'variables' => $variables,
            'where' => "(".implode(' OR '.PHP_EOL, $wheres).")"
        );
    }
}
