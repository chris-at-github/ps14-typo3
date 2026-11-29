<?php

declare(strict_types=1);

namespace Kist\Product\Upgrades;

use TYPO3\CMS\Core\Attribute\UpgradeWizard;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Permissions of the backend groups for the v12 tables of "entity", "entity_product" and "chart" -> kist_product:
 * tables (tables_modify, tables_select), exclude fields (non_exclude_fields) and the CType of the key facts
 * (explicit_allowdeny). Groups that may edit the products also get the new tables of the technical features and the
 * system installation legend, with the exclude fields they had for the elements.
 */
#[UpgradeWizard('kistProduct_backendGroupMigration')]
final class BackendGroupMigration extends AbstractMigration
{
    private const string TABLE = 'be_groups';

    private const string ELEMENTS_TABLE = 'tx_foundation_domain_model_elements';

    /**
     * Fields of v12 => v14 (table of v14)
     */
    private const array FIELDS = [
        self::PRODUCT_TABLE => [
            'tx_chart_chart' => 'chart',
            'tx_chart_values' => 'chart_values',
        ],
        'tx_kistproduct_domain_model_chartvalue' => [
            'tx_entityproduct_product' => 'product',
        ],
        'sys_category' => [
            'tx_entity_page' => 'tx_kistproduct_page',
        ],
        'tt_content' => [
            'tx_entityproduct_keyfacts' => 'tx_kistproduct_keyfacts',
        ],
    ];

    /**
     * Fields of the product that are dropped (post SQL 0030_drop_product_leftovers.sql) or have no form
     */
    private const array DROPPED_PRODUCT_FIELDS = [
        'tx_extbase_type', 'parent', 'applications', 'accessories', 'accesories_description', 'files', 'teaser',
        'show_configurator', 'attributes', 'variants', 'configurator_filter_attributes',
        'configurator_result_attributes', 'grouped_attributes', 'token',
    ];

    /**
     * New tables => exclude fields taken over from the elements
     */
    private const array ELEMENT_TABLES = [
        'tx_kistproduct_domain_model_feature' => ['title', 'description', 'media', 'hidden', 'sys_language_uid', 'starttime', 'endtime'],
        'tx_kistproduct_domain_model_legend' => ['title', 'hidden', 'sys_language_uid', 'starttime', 'endtime'],
    ];

    /**
     * CType of the key facts; the plugins without content elements are dropped (empty value)
     */
    private const array CTYPES = [
        'tt_content:CType:entityproduct_keyfacts' => 'tt_content:CType:kistproduct_keyfacts',
        'tt_content:list_type:entity_frontend' => '',
        'tt_content:list_type:entityproduct_keyfact' => '',
    ];

    #[\Override]
    public function getTitle(): string
    {
        return 'KIST: Migrate the backend group permissions of the product tables';
    }

    #[\Override]
    public function getDescription(): string
    {
        return 'Renames the v12 tables and fields of "entity", "entity_product" and "chart" in the tables, exclude '
            . 'fields and CTypes of the backend groups, removes dropped tables and fields and adds the tables of the '
            . 'technical features and the system installation legend.';
    }

    #[\Override]
    public function updateNecessary(): bool
    {
        foreach ($this->getGroups() as $group) {
            if ($this->migrate($group) !== []) {
                return true;
            }
        }

        return false;
    }

    #[\Override]
    public function executeUpdate(): bool
    {
        $connection = $this->connectionPool->getConnectionForTable(self::TABLE);
        $count = 0;

        foreach ($this->getGroups() as $group) {
            $changes = $this->migrate($group);

            if ($changes !== []) {
                $connection->update(self::TABLE, $changes, ['uid' => (int)$group['uid']]);
                $count++;
            }
        }

        $this->output?->writeln(sprintf('Migrated %d backend groups.', $count));

        return true;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getGroups(): array
    {
        return $this->getQueryBuilder(self::TABLE)
            ->select('uid', 'tables_modify', 'tables_select', 'non_exclude_fields', 'explicit_allowdeny')
            ->from(self::TABLE)
            ->executeQuery()
            ->fetchAllAssociative();
    }

    /**
     * Changed columns of a group (empty if nothing changes)
     *
     * @param array<string, mixed> $group
     * @return array<string, string>
     */
    private function migrate(array $group): array
    {
        $current = implode(',', [$group['tables_modify'], $group['tables_select'], $group['non_exclude_fields'], $group['explicit_allowdeny']]);

        // Only groups with v12 permissions of the product tables (other groups keep their notation)
        if (!str_contains($current, 'tx_entity') && !str_contains($current, 'tx_chart_') && !str_contains($current, 'entityproduct_keyfact') && !str_contains($current, 'entity_frontend')) {
            return [];
        }

        $values = [
            'tables_modify' => $this->migrateTables((string)$group['tables_modify']),
            'tables_select' => $this->migrateTables((string)$group['tables_select']),
            'non_exclude_fields' => $this->migrateExcludeFields((string)$group['non_exclude_fields']),
            'explicit_allowdeny' => $this->migrateList((string)$group['explicit_allowdeny'], static fn(string $item): string => self::CTYPES[$item] ?? $item),
        ];

        return array_filter($values, static fn(string $value, string $column): bool => $value !== (string)$group[$column], ARRAY_FILTER_USE_BOTH);
    }

    private function migrateTables(string $list): string
    {
        $tables = GeneralUtility::trimExplode(',', $list, true);
        $migrated = [];

        foreach ($tables as $table) {
            $table = self::TABLES[$table] ?? $table;

            // Dropped tables of v12 (variants, attributes, configurator)
            if (str_starts_with($table, 'tx_entityproduct_') || str_starts_with($table, 'tx_entity_') || str_starts_with($table, 'tx_chart_')) {
                continue;
            }

            $migrated[] = $table;

            if ($table === self::PRODUCT_TABLE) {
                array_push($migrated, ...array_keys(self::ELEMENT_TABLES));
            }
        }

        return implode(',', array_values(array_unique($migrated)));
    }

    private function migrateExcludeFields(string $list): string
    {
        $items = GeneralUtility::trimExplode(',', $list, true);
        $migrated = [];
        $elementFields = [];

        foreach ($items as $item) {
            [$table, $field] = array_pad(explode(':', $item, 2), 2, '');
            $table = self::TABLES[$table] ?? $table;
            $field = self::FIELDS[$table][$field] ?? $field;

            if ($table === self::ELEMENTS_TABLE) {
                $elementFields[] = $field;
            }

            if ($table === self::PRODUCT_TABLE && in_array($field, self::DROPPED_PRODUCT_FIELDS, true)) {
                continue;
            }

            if (str_starts_with($table, 'tx_entityproduct_') || str_starts_with($table, 'tx_entity_') || str_starts_with($table, 'tx_chart_')) {
                continue;
            }

            $migrated[] = $table . ':' . $field;
        }

        // Exclude fields of the technical features and the legend: as for the elements, if the group may edit products
        $hasProduct = array_filter($migrated, static fn(string $item): bool => str_starts_with($item, self::PRODUCT_TABLE . ':')) !== [];

        if ($hasProduct) {
            foreach (self::ELEMENT_TABLES as $table => $fields) {
                foreach (array_intersect($fields, $elementFields) as $field) {
                    $migrated[] = $table . ':' . $field;
                }
            }
        }

        return implode(',', array_values(array_unique($migrated)));
    }

    /**
     * @param callable(string): string $callback
     */
    private function migrateList(string $list, callable $callback): string
    {
        $items = GeneralUtility::trimExplode(',', $list, true);

        return implode(',', array_values(array_unique(array_filter(array_map($callback, $items)))));
    }
}
