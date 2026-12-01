<?php

declare(strict_types=1);

namespace Ps14\Site\Upgrades;

use Doctrine\DBAL\Types\Types;
use TYPO3\CMS\Core\Attribute\UpgradeWizard;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;

/**
 * Cache warmup with ps14_crawler instead of warming (P26): removes the v12 warming tasks and adds the tasks
 * crawler:run (every minute) and crawler:sync (daily at 03:15).
 *
 * Waits until the core wizard schedulerDatabaseStorageMigration has converted the v12 tasks — before that the
 * warming tasks have no tasktype yet. Runs once; tasks deleted later on purpose are not added again.
 */
#[UpgradeWizard('ps14Site_crawlerSchedulerTasksMigration')]
final class CrawlerSchedulerTasksMigration extends AbstractMigration
{
    private const string TABLE = 'tx_scheduler_task';
    private const string OBSOLETE_TASKTYPE = 'warming:cachewarmup';

    /**
     * tasktype => description, parameters, cron command
     */
    private const array TASKS = [
        'crawler:run' => [
            'description' => 'Crawler: fetch due URLs (cache warmup)',
            'parameters' => [
                'commandIdentifier' => 'crawler:run',
                'arguments' => [],
                'options' => ['limit' => true, 'concurrency' => false, 'max-time' => true, 'site' => false],
                'optionValues' => ['limit' => '100', 'concurrency' => '', 'max-time' => '50', 'site' => ''],
            ],
            'cronCmd' => '* * * * *',
        ],
        'crawler:sync' => [
            'description' => 'Crawler: synchronize URLs with the sitemaps',
            'parameters' => [
                'commandIdentifier' => 'crawler:sync',
                'arguments' => [],
                'options' => ['site' => false, 'language' => false],
                'optionValues' => ['site' => '', 'language' => ''],
            ],
            'cronCmd' => '15 3 * * *',
        ],
    ];

    #[\Override]
    public function getTitle(): string
    {
        return 'KIST: Replace the warming tasks by the scheduler tasks of ps14_crawler';
    }

    #[\Override]
    public function getDescription(): string
    {
        return 'Deletes the tasks "warming:cachewarmup" and adds "crawler:run" (every minute) and "crawler:sync" (daily at 03:15).';
    }

    #[\Override]
    public function updateNecessary(): bool
    {
        if (!$this->columnExists(self::TABLE, 'tasktype') || $this->countUnconvertedTasks() > 0) {
            return false;
        }

        return $this->countTasks(self::OBSOLETE_TASKTYPE) > 0 || $this->getMissingTasks() !== [];
    }

    #[\Override]
    public function executeUpdate(): bool
    {
        $connection = $this->connectionPool->getConnectionForTable(self::TABLE);
        $deleted = $connection->delete(self::TABLE, ['tasktype' => self::OBSOLETE_TASKTYPE]);
        $this->output?->writeln(sprintf('%d task(s) "%s" deleted', $deleted, self::OBSOLETE_TASKTYPE));
        $now = time();

        foreach ($this->getMissingTasks() as $tasktype) {
            $task = self::TASKS[$tasktype];
            $connection->insert(self::TABLE, [
                'crdate' => $now,
                'disable' => 0,
                'deleted' => 0,
                'description' => $task['description'],
                'nextexecution' => $this->getNextExecution($task['cronCmd'], $now),
                'task_group' => 0,
                'pid' => 0,
                'tasktype' => $tasktype,
                // json columns: Doctrine encodes the arrays
                'parameters' => $task['parameters'],
                'execution_details' => [
                    'start' => $now,
                    'end' => 0,
                    'interval' => 0,
                    'multiple' => false,
                    'cronCmd' => $task['cronCmd'],
                    'isNewSingleExecution' => false,
                ],
            ], [
                'parameters' => Types::JSON,
                'execution_details' => Types::JSON,
            ]);
            $this->output?->writeln(sprintf('Task "%s" added (%s)', $tasktype, $task['cronCmd']));
        }

        return true;
    }

    /**
     * @return list<string> tasktypes of self::TASKS without an active task
     */
    private function getMissingTasks(): array
    {
        return array_values(array_filter(
            array_keys(self::TASKS),
            fn(string $tasktype): bool => $this->countTasks($tasktype) === 0,
        ));
    }

    private function countTasks(string $tasktype): int
    {
        $queryBuilder = $this->getQueryBuilder();

        return (int)$queryBuilder
            ->count('uid')
            ->from(self::TABLE)
            ->where(
                $queryBuilder->expr()->eq('tasktype', $queryBuilder->createNamedParameter($tasktype)),
                $queryBuilder->expr()->eq('deleted', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
            )
            ->executeQuery()
            ->fetchOne();
    }

    /**
     * v12 tasks still stored only serialized (no tasktype yet)
     */
    private function countUnconvertedTasks(): int
    {
        $queryBuilder = $this->getQueryBuilder();

        return (int)$queryBuilder
            ->count('uid')
            ->from(self::TABLE)
            ->where(
                $queryBuilder->expr()->eq('deleted', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
                $queryBuilder->expr()->or(
                    $queryBuilder->expr()->isNull('tasktype'),
                    $queryBuilder->expr()->eq('tasktype', $queryBuilder->createNamedParameter('')),
                ),
            )
            ->executeQuery()
            ->fetchOne();
    }

    /**
     * Next minute for "* * * * *", otherwise the next 03:15
     */
    private function getNextExecution(string $cronCmd, int $now): int
    {
        if ($cronCmd === '* * * * *') {
            return $now - $now % 60 + 60;
        }

        $next = (new \DateTimeImmutable('@' . $now))->setTimezone(new \DateTimeZone(date_default_timezone_get()))->setTime(3, 15);

        return ($next->getTimestamp() > $now ? $next : $next->modify('+1 day'))->getTimestamp();
    }

    private function getQueryBuilder(): QueryBuilder
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $queryBuilder->getRestrictions()->removeAll();

        return $queryBuilder;
    }
}
