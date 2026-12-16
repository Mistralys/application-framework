<?php

declare(strict_types=1);

namespace AppFrameworkTests\Application;

use Application\AppFactory;
use Application\Application;
use Application_Messagelogs;
use DBHelper;
use PHPUnit\Framework\TestCase;

final class MessagelogsTest extends TestCase
{
    public function test_addLog()
    {
        DBHelper::startTransaction();
        
        $log = AppFactory::createMessageLog()->addInfo('My message', 'category');

        $user = Application::getUser();
        
        $this->assertEquals('My message', $log->getMessage());
        $this->assertEquals('category', $log->getCategory());
        $this->assertTrue($log->isInfo());
        $this->assertSame((int)$user->getID(), $log->getUserID());
        
        DBHelper::rollbackTransaction();
    }

    public function test_sameDateOrderedByIDDescending() : void
    {
        DBHelper::startTransaction();

        try {
            $ids = $this->createEntriesWithIdenticalDate(3);

            $criteria = AppFactory::createMessageLog()->getFilterCriteria();
            $criteria->selectCategory('tie-category');
            $criteria->setOrderBy('date', 'DESC');

            $this->assertSame(array_reverse($ids), $criteria->getIDs());
        } finally {
            DBHelper::rollbackTransaction();
        }
    }

    public function test_sameDateOrderedByIDAscending() : void
    {
        DBHelper::startTransaction();

        try {
            $ids = $this->createEntriesWithIdenticalDate(3);

            $criteria = AppFactory::createMessageLog()->getFilterCriteria();
            $criteria->selectCategory('tie-category');
            $criteria->setOrderBy('date', 'ASC');

            $this->assertSame($ids, $criteria->getIDs());
        } finally {
            DBHelper::rollbackTransaction();
        }
    }

    public function test_sameDateOrdering_ignoresPreExistingUnrelatedRow() : void
    {
        DBHelper::startTransaction();

        try {
            // A foreign row that exists before the tie entries are created.
            $foreign = AppFactory::createMessageLog()->addInfo('Foreign entry', 'foreign-category');

            $ids = $this->createEntriesWithIdenticalDate(3);

            $criteria = AppFactory::createMessageLog()->getFilterCriteria();
            $criteria->selectCategory('tie-category');
            $criteria->setOrderBy('date', 'DESC');

            $result = $criteria->getIDs();

            $this->assertSame(array_reverse($ids), $result);
            $this->assertNotContains($foreign->getID(), $result);
        } finally {
            DBHelper::rollbackTransaction();
        }
    }

    public function test_orderByPrimaryKeyHasNoDuplicateTieBreaker() : void
    {
        $criteria = AppFactory::createMessageLog()->getFilterCriteria();
        $criteria->setOrderBy(Application_Messagelogs::PRIMARY_NAME, 'ASC');

        $sql = $criteria->renderQuery();

        $this->assertSame(1, preg_match('/ORDER BY\s+([^\r\n]+)/', $sql, $matches), $sql);
        $this->assertSame(1, substr_count($matches[1], 'log_id'), $sql);
    }

    /**
     * Creates log entries and forces them to one identical date.
     *
     * @param int $count
     * @return int[] The log IDs in creation order.
     */
    private function createEntriesWithIdenticalDate(int $count) : array
    {
        $log = AppFactory::createMessageLog();
        $ids = array();

        for($i = 0; $i < $count; $i++) {
            $ids[] = $log->addInfo('Tie entry '.$i, 'tie-category')->getID();
        }

        // Only the rows created here: the table may hold foreign rows.
        DBHelper::update(
            'UPDATE `'.Application_Messagelogs::TABLE_NAME.'` SET `date`=:date WHERE `log_id` IN ('.implode(',', array_map('intval', $ids)).')',
            array('date' => '2026-01-01 12:00:00')
        );

        return $ids;
    }
}
