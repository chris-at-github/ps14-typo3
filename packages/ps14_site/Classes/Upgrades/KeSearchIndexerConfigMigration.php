<?php

declare(strict_types=1);

namespace Ps14\Site\Upgrades;

use TYPO3\CMS\Core\Attribute\UpgradeWizard;

/**
 * ke_search indexer configurations: the downloads are the core element "uploads" (view of ps14_downloads) with the
 * files in "media" since step 2.1 — v12 indexed the CType "ps14_downloads" and the field "tx_foundation_file"
 */
#[UpgradeWizard('ps14Site_keSearchIndexerConfigMigration')]
final class KeSearchIndexerConfigMigration extends AbstractMigration
{
    private const string TABLE = 'tx_kesearch_indexerconfig';

    /**
     * Values of v12 => v14 per list field
     */
    private const array REPLACEMENTS = [
        'contenttypes' => ['ps14_downloads' => 'uploads'],
        'file_reference_fields' => ['tx_foundation_file' => 'media'],
    ];

    #[\Override]
    public function getTitle(): string
    {
        return 'KIST: Migrate the content types and file fields of the ke_search indexer configurations';
    }

    #[\Override]
    public function getDescription(): string
    {
        return 'Replaces "ps14_downloads" by "uploads" and "tx_foundation_file" by "media" in the indexer configurations.';
    }

    #[\Override]
    public function updateNecessary(): bool
    {
        return $this->tableExists(self::TABLE) && $this->getChanges() !== [];
    }

    #[\Override]
    public function executeUpdate(): bool
    {
        $connection = $this->connectionPool->getConnectionForTable(self::TABLE);

        foreach ($this->getChanges() as $uid => $values) {
            $connection->update(self::TABLE, $values, ['uid' => $uid]);
            $this->output?->writeln(sprintf('%s:%d %s', self::TABLE, $uid, json_encode($values)));
        }

        return true;
    }

    /**
     * @return array<int, array<string, string>> new values by uid
     */
    private function getChanges(): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $queryBuilder->getRestrictions()->removeAll();
        $rows = $queryBuilder
            ->select('uid', ...array_keys(self::REPLACEMENTS))
            ->from(self::TABLE)
            ->executeQuery()
            ->fetchAllAssociative();

        $changes = [];

        foreach ($rows as $row) {
            foreach (self::REPLACEMENTS as $field => $replacements) {
                $values = array_map('trim', explode(',', (string)$row[$field]));
                $migrated = array_values(array_unique(array_map(static fn(string $value): string => $replacements[$value] ?? $value, $values)));

                if ($migrated !== $values) {
                    $changes[(int)$row['uid']][$field] = implode(',', $migrated);
                }
            }
        }

        return $changes;
    }
}
