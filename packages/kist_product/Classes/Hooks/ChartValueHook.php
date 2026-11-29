<?php

declare(strict_types=1);

namespace Kist\Product\Hooks;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Service\FlexFormService;

/**
 * Chart values: the value of the x axis becomes the title (label of the inline record), and the values of the default
 * language are copied to its translations (the values do not depend on the language)
 */
final readonly class ChartValueHook
{
    private const string TABLE = 'tx_kistproduct_domain_model_chartvalue';

    public function __construct(
        private ConnectionPool $connectionPool,
        private FlexFormService $flexFormService,
    ) {}

    /**
     * @param array<string, mixed> $fields
     */
    public function processDatamap_afterDatabaseOperations(string $status, string $table, string|int $id, array $fields, DataHandler $dataHandler): void
    {
        if ($table !== self::TABLE || !is_string($fields['pi_flexform'] ?? null)) {
            return;
        }

        $uid = $status === 'new' ? (int)($dataHandler->substNEWwithIDs[$id] ?? 0) : (int)$id;
        $connection = $this->connectionPool->getConnectionForTable(self::TABLE);
        $record = $connection->select(['sys_language_uid'], self::TABLE, ['uid' => $uid])->fetchAssociative();

        // Translations are controlled by the record of the default language
        if ($uid === 0 || $record === false || (int)$record['sys_language_uid'] !== 0) {
            return;
        }

        $title = (string)($this->flexFormService->convertFlexFormContentToArray($fields['pi_flexform'])['valueAxisX'] ?? '');

        if ($title === '') {
            return;
        }

        $connection->update(self::TABLE, ['title' => $title], ['uid' => $uid]);
        $connection->update(
            self::TABLE,
            ['title' => $title, 'pi_flexform' => $fields['pi_flexform']],
            ['l10n_parent' => $uid],
            ['l10n_parent' => Connection::PARAM_INT],
        );
    }
}
