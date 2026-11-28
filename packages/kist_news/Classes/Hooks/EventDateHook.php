<?php

declare(strict_types=1);

namespace Kist\News\Hooks;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;

/**
 * Copies the start date of an event to "datetime", so that the lists can sort events by their date
 */
final readonly class EventDateHook
{
    private const string TABLE = 'tx_news_domain_model_news';

    public function __construct(
        private ConnectionPool $connectionPool,
    ) {}

    /**
     * @param array<string, mixed> $fields
     */
    public function processDatamap_afterDatabaseOperations(string $status, string $table, string|int $id, array $fields, DataHandler $dataHandler): void
    {
        if ($table !== self::TABLE || empty($fields['tx_kistnews_event_startdate'])) {
            return;
        }

        $uid = $status === 'new' ? (int)($dataHandler->substNEWwithIDs[$id] ?? 0) : (int)$id;

        if ($uid === 0) {
            return;
        }

        $startDate = \DateTimeImmutable::createFromFormat('!Y-m-d', substr((string)$fields['tx_kistnews_event_startdate'], 0, 10));

        if ($startDate === false) {
            return;
        }

        $this->connectionPool->getConnectionForTable(self::TABLE)->update(
            self::TABLE,
            ['datetime' => $startDate->getTimestamp()],
            ['uid' => $uid],
            ['datetime' => Connection::PARAM_INT],
        );
    }
}
