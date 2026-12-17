<?php
/**
 * @package Application
 * @subpackage UnitTests
 */

declare(strict_types=1);

namespace AppFrameworkTests\LookupItems;

use Application\LookupItems\BaseLookupItem;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the behaviour promised by {@see BaseLookupItem::getSearchSyntaxDescription()}
 * through {@see BaseLookupItem::splitSearchTerm()}.
 *
 * @package Application
 * @subpackage UnitTests
 */
final class LookupSearchSyntaxTest extends TestCase
{
    private function normalize(string $where) : string
    {
        return trim((string)preg_replace('/\s+/', ' ', $where));
    }

    public function test_everyWordMustOccurWithinOneField() : void
    {
        $split = BaseLookupItem::splitSearchTerm('alpha beta', array('f1', 'f2'));

        $this->assertSame(
            array('part1' => '%alpha%', 'part2' => '%beta%'),
            $split['variables']
        );

        // One AND group per field, the fields OR-ed.
        $this->assertSame(
            '((f1 LIKE :part1 AND f1 LIKE :part2) OR (f2 LIKE :part1 AND f2 LIKE :part2) )',
            $this->normalize($split['where'])
        );
    }

    public function test_connectorsAndQuotesAreOrdinaryValues() : void
    {
        $split = BaseLookupItem::splitSearchTerm('AND OR NOT "quoted"', array('f1'));

        $this->assertSame(
            array(
                'part1' => '%AND%',
                'part2' => '%OR%',
                'part3' => '%NOT%',
                'part4' => '%"quoted"%'
            ),
            $split['variables']
        );

        $this->assertSame(
            '((f1 LIKE :part1 AND f1 LIKE :part2 AND f1 LIKE :part3 AND f1 LIKE :part4) )',
            $this->normalize($split['where'])
        );
    }

    public function test_oneCharacterWordIsKept() : void
    {
        $split = BaseLookupItem::splitSearchTerm('a bc', array('f1'));

        $this->assertSame(array('part1' => '%a%', 'part2' => '%bc%'), $split['variables']);
    }

    public function test_descriptionStatesTheContract() : void
    {
        $text = BaseLookupItem::getSearchSyntaxDescription();

        $this->assertStringContainsString('trimmed', $text);
        $this->assertStringContainsString('numeric', $text);
        $this->assertStringContainsString('no special meaning', $text);
    }
}
