<?php

declare(strict_types=1);

namespace Kist\Product\Upgrades;

use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Upgrades\ChattyInterface;
use TYPO3\CMS\Core\Upgrades\DatabaseUpdatedPrerequisite;
use TYPO3\CMS\Core\Upgrades\UpgradeWizardInterface;

/**
 * Common base of the data takeover of the v12 extensions "entity", "entity_product" and "chart".
 * The old tables and table names are no longer in the TCA and are checked directly in the schema.
 */
abstract class AbstractMigration implements UpgradeWizardInterface, ChattyInterface
{
    protected const string PRODUCT_TABLE = 'tx_kistproduct_domain_model_product';

    /**
     * Table names of v12 => v14 (renamed by the pre SQL 0040_product_rename_to_kistproduct.sql)
     */
    protected const array TABLES = [
        'tx_entity_domain_model_entity' => self::PRODUCT_TABLE,
        'tx_entityproduct_domain_model_keyfact' => 'tx_kistproduct_domain_model_keyfact',
        'tx_chart_domain_model_chart' => 'tx_kistproduct_domain_model_chart',
        'tx_chart_domain_model_dataset' => 'tx_kistproduct_domain_model_dataset',
        'tx_chart_domain_model_value' => 'tx_kistproduct_domain_model_chartvalue',
    ];

    protected ?OutputInterface $output = null;

    public function __construct(
        protected readonly ConnectionPool $connectionPool,
    ) {}

    #[\Override]
    public function setOutput(OutputInterface $output): void
    {
        $this->output = $output;
    }

    /**
     * @return list<class-string>
     */
    #[\Override]
    public function getPrerequisites(): array
    {
        return [
            DatabaseUpdatedPrerequisite::class,
        ];
    }

    protected function tableExists(string $table): bool
    {
        return $this->connectionPool->getConnectionForTable($table)->createSchemaManager()->tablesExist([$table]);
    }

    protected function columnExists(string $table, string $column): bool
    {
        return $this->connectionPool->getConnectionForTable($table)->createSchemaManager()->introspectTableByUnquotedName($table)->hasColumn($column);
    }

    protected function getQueryBuilder(string $table): QueryBuilder
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()->removeAll();

        return $queryBuilder;
    }
}
