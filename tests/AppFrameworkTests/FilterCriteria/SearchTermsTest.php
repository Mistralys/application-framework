<?php
/**
 * @package Application
 * @subpackage UnitTests
 */

declare(strict_types=1);

namespace AppFrameworkTests\FilterCriteria;

use Mistralys\AppFrameworkTests\TestClasses\DBHelperTestCase;
use TestDriver\TestDBRecords\TestDBCollection;
use TestDriver\TestDBRecords\TestDBFilterCriteria;

/**
 * Tests the search term parsing of {@see \Application_FilterCriteria::getSearchTerms()}
 * and the resulting database matching.
 *
 * @package Application
 * @subpackage UnitTests
 */
final class SearchTermsTest extends DBHelperTestCase
{
    private function createCriteria(string $search) : TestDBFilterCriteria
    {
        $criteria = TestDBCollection::getInstance()->getFilterCriteria();
        $this->assertInstanceOf(TestDBFilterCriteria::class, $criteria);
        $criteria->setSearch($search);

        return $criteria;
    }

    /**
     * @return string[]
     */
    private function terms(string $search) : array
    {
        return $this->createCriteria($search)->getSearchTerms();
    }

    // region: getSearchTerms

    public function test_surroundingWhitespaceIsTrimmed() : void
    {
        $this->assertSame(array('alpha'), $this->terms('   alpha  '));
    }

    public function test_twoWords() : void
    {
        $this->assertSame(array('alpha', 'beta'), $this->terms('alpha beta'));
    }

    public function test_orConnector() : void
    {
        $this->assertSame(array('alpha', 'OR', 'beta'), $this->terms('alpha OR beta'));
    }

    public function test_andConnector() : void
    {
        $this->assertSame(array('alpha', 'AND', 'beta'), $this->terms('alpha AND beta'));
    }

    public function test_lowerCaseConnectorIsAWord() : void
    {
        $this->assertSame(array('alpha', 'or', 'beta'), $this->terms('alpha or beta'));
    }

    public function test_oneCharacterWordIsDropped() : void
    {
        $this->assertSame(array('alpha', 'beta'), $this->terms('alpha x beta'));
    }

    public function test_onePhrase() : void
    {
        $this->assertSame(array('annual report'), $this->terms('"annual report"'));
    }

    public function test_twoPhrases() : void
    {
        $this->assertSame(
            array('annual report', 'quarterly review'),
            $this->terms('"annual report" "quarterly review"')
        );
    }

    public function test_phraseNextToPlainWord() : void
    {
        $this->assertSame(
            array('alpha', 'annual report', 'beta'),
            $this->terms('alpha "annual report" beta')
        );
    }

    public function test_emptySearchYieldsNoTerms() : void
    {
        $this->assertSame(array(), $this->terms('   '));
    }

    // endregion

    // region: database matching

    public function test_matchingIsCaseInsensitive() : void
    {
        $token = 'cimatch'.uniqid();
        $this->createTestDBRecord('Zeta '.$token, 'zeta-ci-'.$token);

        $this->assertSame(1, $this->createCriteria(strtoupper($token))->countItems());
    }

    public function test_notExcludesRecords() : void
    {
        $token = 'notmatch'.uniqid();
        $this->createTestDBRecord('Keep '.$token, 'keep-'.$token);
        $this->createTestDBRecord('Drop '.$token, 'drop-'.$token);

        $this->assertSame(2, $this->createCriteria($token)->countItems());
        $this->assertSame(1, $this->createCriteria($token.' NOT Drop')->countItems());
    }

    public function test_leadingConnectorIsIgnored() : void
    {
        $token = 'leadmatch'.uniqid();
        $this->createTestDBRecord('Lead '.$token, 'lead-'.$token);

        $this->assertSame(1, $this->createCriteria('OR '.$token)->countItems());
    }

    public function test_percentAndUnderscoreMatchLiterally() : void
    {
        $token = 'wild'.uniqid();
        $percent = $this->createTestDBRecord('Pct '.$token.' 100% sure', 'pct-'.$token);
        $plain = $this->createTestDBRecord('Pct '.$token.' 100 sure', 'plain-'.$token);
        $underscore = $this->createTestDBRecord('Und '.$token.' a_b', 'und-'.$token);
        $other = $this->createTestDBRecord('Und '.$token.' axb', 'other-'.$token);

        $this->assertSame(array($percent->getID()), array_map('intval', $this->createCriteria('"100% sure" '.$token)->getIDs()));
        $this->assertSame(array($underscore->getID()), array_map('intval', $this->createCriteria('a_b '.$token)->getIDs()));
        $this->assertSame(1, $this->createCriteria('0% '.$token)->countItems());
        $this->assertNotNull($plain);
        $this->assertNotNull($other);
    }

    public function test_backslashMatchesLiterally() : void
    {
        $token = 'back'.uniqid();
        $this->createTestDBRecord('Path '.$token.' a\\b', 'path-'.$token);
        $this->createTestDBRecord('Path '.$token.' ab', 'nopath-'.$token);

        $this->assertSame(1, $this->createCriteria('"a\\b" '.$token)->countItems());
    }

    // endregion

    public function test_syntaxDescriptionIsNotEmpty() : void
    {
        $this->assertStringContainsString('NOT', \Application_FilterCriteria::getSearchSyntaxDescription());
    }
}
