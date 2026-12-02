<?php

declare(strict_types=1);

namespace Ps14\Site\Upgrades;

use TYPO3\CMS\Core\Attribute\UpgradeWizard;
use TYPO3\CMS\Core\Database\Connection;

/**
 * File storage "HTML [xo]" of v12: points to typo3conf/ext/xo/Resources/Private/Html, which does not exist in
 * v14 (Composer mode, XO extension dropped). Every request logs "Failed initializing storage". Its 6 HTML files
 * are not referenced anywhere.
 *
 * Removes the files (incl. metadata and processed files), marks the file mount and the storage as deleted.
 * Skips a storage whose files are still referenced.
 */
#[UpgradeWizard('ps14Site_xoStorageMigration')]
final class XoStorageMigration extends AbstractMigration
{
    private const string BASE_PATH = 'typo3conf/ext/xo/';

    #[\Override]
    public function getTitle(): string
    {
        return 'KIST: Remove the file storage of the dropped XO extension';
    }

    #[\Override]
    public function getDescription(): string
    {
        return 'Deletes the unreferenced files of the storage "' . self::BASE_PATH . '…" and marks its file mount and the storage as deleted.';
    }

    #[\Override]
    public function updateNecessary(): bool
    {
        return $this->getStorageUids() !== [];
    }

    #[\Override]
    public function executeUpdate(): bool
    {
        foreach ($this->getStorageUids() as $storageUid) {
            $fileUids = $this->getFileUids($storageUid);
            $this->deleteIn('sys_file_metadata', 'file', $fileUids);
            $this->deleteIn('sys_file_processedfile', 'storage', [$storageUid]);
            $this->deleteIn('sys_file', 'uid', $fileUids);

            $this->connectionPool->getConnectionForTable('sys_filemounts')
                ->update('sys_filemounts', ['deleted' => 1], ['base' => $storageUid]);
            $this->connectionPool->getConnectionForTable('sys_file_storage')
                ->update('sys_file_storage', ['deleted' => 1, 'is_online' => 0], ['uid' => $storageUid]);

            $this->output?->writeln(sprintf('Storage [%d]: %d file(s) removed, storage and file mounts deleted', $storageUid, count($fileUids)));
        }

        return true;
    }

    /**
     * @return list<int> active storages below typo3conf/ext/xo/ whose files are not referenced
     */
    private function getStorageUids(): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('sys_file_storage');
        $queryBuilder->getRestrictions()->removeAll();
        $uids = $queryBuilder
            ->select('uid')
            ->from('sys_file_storage')
            ->where(
                $queryBuilder->expr()->eq('deleted', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
                $queryBuilder->expr()->like(
                    'configuration',
                    $queryBuilder->createNamedParameter('%' . $queryBuilder->escapeLikeWildcards(self::BASE_PATH) . '%'),
                ),
            )
            ->executeQuery()
            ->fetchFirstColumn();

        return array_values(array_filter(
            array_map(intval(...), $uids),
            fn(int $storageUid): bool => !$this->hasReferences($storageUid),
        ));
    }

    private function hasReferences(int $storageUid): bool
    {
        $fileUids = $this->getFileUids($storageUid);

        if ($fileUids === []) {
            return false;
        }

        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('sys_file_reference');
        $queryBuilder->getRestrictions()->removeAll();

        return (int)$queryBuilder
            ->count('uid')
            ->from('sys_file_reference')
            ->where(
                $queryBuilder->expr()->eq('deleted', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
                $queryBuilder->expr()->in('uid_local', $queryBuilder->createNamedParameter($fileUids, Connection::PARAM_INT_ARRAY)),
            )
            ->executeQuery()
            ->fetchOne() > 0;
    }

    /**
     * @return list<int>
     */
    private function getFileUids(int $storageUid): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('sys_file');
        $queryBuilder->getRestrictions()->removeAll();

        return array_map(intval(...), $queryBuilder
            ->select('uid')
            ->from('sys_file')
            ->where($queryBuilder->expr()->eq('storage', $queryBuilder->createNamedParameter($storageUid, Connection::PARAM_INT)))
            ->executeQuery()
            ->fetchFirstColumn());
    }

    /**
     * @param list<int> $values
     */
    private function deleteIn(string $table, string $field, array $values): void
    {
        if ($values === []) {
            return;
        }

        $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
        $queryBuilder
            ->delete($table)
            ->where($queryBuilder->expr()->in($field, $queryBuilder->createNamedParameter($values, Connection::PARAM_INT_ARRAY)))
            ->executeStatement();
    }
}
