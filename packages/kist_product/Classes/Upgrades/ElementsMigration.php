<?php

declare(strict_types=1);

namespace Kist\Product\Upgrades;

use Doctrine\DBAL\ArrayParameterType;
use TYPO3\CMS\Core\Attribute\UpgradeWizard;

/**
 * Elements of the products (tx_foundation_domain_model_elements, ps14_foundation 2.x) -> own inline tables:
 * "technical_features" -> tx_kistproduct_domain_model_feature, "system_installation_legend" ->
 * tx_kistproduct_domain_model_legend. The records keep the uid of the element, so translations (l10n_parent) and
 * file references (sys_file_reference.uid_foreign) stay valid.
 */
#[UpgradeWizard('kistProduct_elementsMigration')]
final class ElementsMigration extends AbstractMigration
{
    private const string SOURCE_TABLE = 'tx_foundation_domain_model_elements';

    /**
     * Inline field of the product (= foreign_field of the element) => target table, fields new => old, file fields
     */
    private const array TARGETS = [
        'technical_features' => [
            'table' => 'tx_kistproduct_domain_model_feature',
            'fields' => [
                'title' => 'title',
                'description' => 'description',
                'media' => 'media',
            ],
            'files' => ['media'],
        ],
        'system_installation_legend' => [
            'table' => 'tx_kistproduct_domain_model_legend',
            'fields' => [
                'title' => 'title',
            ],
            'files' => [],
        ],
    ];

    #[\Override]
    public function getTitle(): string
    {
        return 'KIST: Migrate the technical features and the system installation legend of the products';
    }

    #[\Override]
    public function getDescription(): string
    {
        return 'Copies the elements "technical_features" and "system_installation_legend" of the products into '
            . 'the tables tx_kistproduct_domain_model_feature and tx_kistproduct_domain_model_legend (same uids), '
            . 'moves their file references and updates the counters of the products.';
    }

    #[\Override]
    public function updateNecessary(): bool
    {
        if (!$this->isAvailable()) {
            return false;
        }

        foreach (self::TARGETS as $field => $target) {
            if ($this->getPendingElements($field, $target['table']) !== []) {
                return true;
            }
        }

        return false;
    }

    #[\Override]
    public function executeUpdate(): bool
    {
        foreach (self::TARGETS as $field => $target) {
            $elements = $this->getPendingElements($field, $target['table']);
            $connection = $this->connectionPool->getConnectionForTable($target['table']);
            $productUids = [];

            foreach ($elements as $element) {
                $row = [
                    'uid' => (int)$element['uid'],
                    'pid' => (int)$element['pid'],
                    'tstamp' => (int)$element['tstamp'],
                    'crdate' => (int)$element['crdate'],
                    'hidden' => (int)$element['hidden'],
                    'starttime' => (int)$element['starttime'],
                    'endtime' => (int)$element['endtime'],
                    'sorting' => (int)$element['sorting'],
                    'sys_language_uid' => (int)$element['sys_language_uid'],
                    'l10n_parent' => (int)$element['l10n_parent'],
                    'product' => (int)$element['foreign_uid'],
                ];

                foreach ($target['fields'] as $targetField => $sourceField) {
                    $row[$targetField] = $element[$sourceField] ?? '';
                }

                $connection->insert($target['table'], $row);
                $productUids[(int)$element['foreign_uid']] = true;
            }

            $files = $this->moveFileReferences($target['table'], $target['files']);
            $this->updateCounters($field, $target['table'], array_keys($productUids));

            $this->output?->writeln(sprintf(
                '%s: migrated %d elements of %d products, moved %d file references.',
                $field,
                count($elements),
                count($productUids),
                $files,
            ));
        }

        return true;
    }

    private function isAvailable(): bool
    {
        if (!$this->tableExists(self::SOURCE_TABLE) || !$this->tableExists(self::PRODUCT_TABLE)) {
            return false;
        }

        // Columns of the join and the conditions: a database without the v12 structure has the table only
        foreach (['foreign_uid', 'foreign_field', 'deleted'] as $column) {
            if (!$this->columnExists(self::SOURCE_TABLE, $column)) {
                return false;
            }
        }

        foreach (self::TARGETS as $target) {
            if (!$this->tableExists($target['table'])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Not deleted elements of not deleted products that have not been migrated yet
     *
     * @return list<array<string, mixed>>
     */
    private function getPendingElements(string $field, string $targetTable): array
    {
        $queryBuilder = $this->getQueryBuilder(self::SOURCE_TABLE);
        $queryBuilder
            ->select('e.*')
            ->from(self::SOURCE_TABLE, 'e')
            ->join('e', self::PRODUCT_TABLE, 'p', $queryBuilder->expr()->eq('p.uid', $queryBuilder->quoteIdentifier('e.foreign_uid')))
            ->where(
                $queryBuilder->expr()->eq('e.foreign_field', $queryBuilder->createNamedParameter($field)),
                $queryBuilder->expr()->eq('e.deleted', 0),
                $queryBuilder->expr()->eq('p.deleted', 0),
            )
            ->orderBy('e.uid');

        $migratedUids = $this->getMigratedUids($targetTable);

        if ($migratedUids !== []) {
            $queryBuilder->andWhere(
                $queryBuilder->expr()->notIn('e.uid', $queryBuilder->createNamedParameter($migratedUids, ArrayParameterType::INTEGER)),
            );
        }

        return $queryBuilder->executeQuery()->fetchAllAssociative();
    }

    /**
     * @return list<int>
     */
    private function getMigratedUids(string $targetTable): array
    {
        $queryBuilder = $this->getQueryBuilder($targetTable);

        return array_map('intval', $queryBuilder->select('uid')->from($targetTable)->executeQuery()->fetchFirstColumn());
    }

    /**
     * File references of the migrated elements -> target table (the field names stay the same)
     *
     * @param list<string> $fileFields
     */
    private function moveFileReferences(string $targetTable, array $fileFields): int
    {
        $uids = $this->getMigratedUids($targetTable);

        if ($uids === [] || $fileFields === []) {
            return 0;
        }

        $queryBuilder = $this->getQueryBuilder('sys_file_reference');

        return (int)$queryBuilder
            ->update('sys_file_reference')
            ->set('tablenames', $targetTable)
            ->where(
                $queryBuilder->expr()->eq('tablenames', $queryBuilder->createNamedParameter(self::SOURCE_TABLE)),
                $queryBuilder->expr()->in('fieldname', $queryBuilder->createNamedParameter($fileFields, ArrayParameterType::STRING)),
                $queryBuilder->expr()->in('uid_foreign', $queryBuilder->createNamedParameter($uids, ArrayParameterType::INTEGER)),
            )
            ->executeStatement();
    }

    /**
     * Counter of the inline field at the product (number of not deleted records)
     *
     * @param list<int> $productUids
     */
    private function updateCounters(string $field, string $targetTable, array $productUids): void
    {
        $connection = $this->connectionPool->getConnectionForTable(self::PRODUCT_TABLE);

        foreach ($productUids as $productUid) {
            $queryBuilder = $this->getQueryBuilder($targetTable);
            $count = (int)$queryBuilder
                ->count('uid')
                ->from($targetTable)
                ->where(
                    $queryBuilder->expr()->eq('product', $queryBuilder->createNamedParameter($productUid)),
                    $queryBuilder->expr()->eq('deleted', 0),
                )
                ->executeQuery()
                ->fetchOne();

            $connection->update(self::PRODUCT_TABLE, [$field => $count], ['uid' => $productUid]);
        }
    }
}
