<?php

declare(strict_types=1);

namespace Kist\Product\Upgrades;

use Doctrine\DBAL\ArrayParameterType;
use TYPO3\CMS\Core\Attribute\UpgradeWizard;

/**
 * File references and category relations of the renamed product tables: "tablenames" of v12 -> v14
 * (e.g. tx_entity_domain_model_entity -> tx_kistproduct_domain_model_product)
 */
#[UpgradeWizard('kistProduct_tableNameMigration')]
final class TableNameMigration extends AbstractMigration
{
    /**
     * Relation tables with a column "tablenames"
     */
    private const array RELATION_TABLES = [
        'sys_file_reference',
        'sys_category_record_mm',
    ];

    #[\Override]
    public function getTitle(): string
    {
        return 'KIST: Migrate the table names of the product file references and categories';
    }

    #[\Override]
    public function getDescription(): string
    {
        return 'Sets "tablenames" of sys_file_reference and sys_category_record_mm from the v12 tables of '
            . '"entity", "entity_product" and "chart" to the tables of kist_product.';
    }

    #[\Override]
    public function updateNecessary(): bool
    {
        foreach (self::RELATION_TABLES as $relationTable) {
            $queryBuilder = $this->getQueryBuilder($relationTable);
            $count = (int)$queryBuilder
                ->count('*')
                ->from($relationTable)
                ->where(
                    $queryBuilder->expr()->in(
                        'tablenames',
                        $queryBuilder->createNamedParameter(array_keys(self::TABLES), ArrayParameterType::STRING),
                    ),
                )
                ->executeQuery()
                ->fetchOne();

            if ($count > 0) {
                return true;
            }
        }

        return false;
    }

    #[\Override]
    public function executeUpdate(): bool
    {
        foreach (self::RELATION_TABLES as $relationTable) {
            foreach (self::TABLES as $oldTable => $newTable) {
                $queryBuilder = $this->getQueryBuilder($relationTable);
                $count = $queryBuilder
                    ->update($relationTable)
                    ->set('tablenames', $newTable)
                    ->where($queryBuilder->expr()->eq('tablenames', $queryBuilder->createNamedParameter($oldTable)))
                    ->executeStatement();

                if ($count > 0) {
                    $this->output?->writeln(sprintf('%s: %d rows %s -> %s', $relationTable, $count, $oldTable, $newTable));
                }
            }
        }

        return true;
    }
}
