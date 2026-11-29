<?php

declare(strict_types=1);

namespace Kist\Product\Upgrades;

use TYPO3\CMS\Core\Attribute\UpgradeWizard;
use TYPO3\CMS\Core\Database\Connection;

/**
 * The categories of a product are taken from the default language ("l10n_mode" "exclude"). v12 maintained them per
 * language, so translations may differ: they get the categories of their original.
 */
#[UpgradeWizard('kistProduct_categoryTranslationMigration')]
final class CategoryTranslationMigration extends AbstractMigration
{
    private const string MM_TABLE = 'sys_category_record_mm';
    private const string FIELD = 'categories';

    #[\Override]
    public function getTitle(): string
    {
        return 'KIST: Take over the categories of the products from the default language';
    }

    #[\Override]
    public function getDescription(): string
    {
        return 'Sets the categories of translated products to the categories of their original.';
    }

    #[\Override]
    public function updateNecessary(): bool
    {
        return $this->getDifferingTranslations() !== [];
    }

    #[\Override]
    public function executeUpdate(): bool
    {
        $mmConnection = $this->connectionPool->getConnectionForTable(self::MM_TABLE);
        $productConnection = $this->connectionPool->getConnectionForTable(self::PRODUCT_TABLE);
        $translations = $this->getDifferingTranslations();

        foreach ($translations as $translation => $original) {
            $relations = $this->getRelations($original);

            $mmConnection->delete(self::MM_TABLE, [
                'uid_foreign' => $translation,
                'tablenames' => self::PRODUCT_TABLE,
                'fieldname' => self::FIELD,
            ]);

            foreach ($relations as $relation) {
                $mmConnection->insert(self::MM_TABLE, [
                    'uid_local' => (int)$relation['uid_local'],
                    'uid_foreign' => $translation,
                    'tablenames' => self::PRODUCT_TABLE,
                    'fieldname' => self::FIELD,
                    'sorting' => (int)$relation['sorting'],
                    'sorting_foreign' => (int)$relation['sorting_foreign'],
                ]);
            }

            $productConnection->update(self::PRODUCT_TABLE, [self::FIELD => count($relations)], ['uid' => $translation]);
        }

        $this->output?->writeln(sprintf('%s: categories of %d translations taken over', self::PRODUCT_TABLE, count($translations)));

        return true;
    }

    /**
     * @return array<int, int> uid of the original by uid of the translation
     */
    private function getDifferingTranslations(): array
    {
        $queryBuilder = $this->getQueryBuilder(self::PRODUCT_TABLE);
        $rows = $queryBuilder
            ->select('uid', 'l10n_parent')
            ->from(self::PRODUCT_TABLE)
            ->where(
                $queryBuilder->expr()->gt('sys_language_uid', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
                $queryBuilder->expr()->gt('l10n_parent', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('deleted', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
            )
            ->executeQuery()
            ->fetchAllAssociative();

        $translations = [];

        foreach ($rows as $row) {
            $translation = (int)$row['uid'];
            $original = (int)$row['l10n_parent'];

            if ($this->getCategories($translation) !== $this->getCategories($original)) {
                $translations[$translation] = $original;
            }
        }

        return $translations;
    }

    /**
     * @return list<int>
     */
    private function getCategories(int $product): array
    {
        return array_map(static fn(array $relation): int => (int)$relation['uid_local'], $this->getRelations($product));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getRelations(int $product): array
    {
        $queryBuilder = $this->getQueryBuilder(self::MM_TABLE);

        return $queryBuilder
            ->select('uid_local', 'sorting', 'sorting_foreign')
            ->from(self::MM_TABLE)
            ->where(
                $queryBuilder->expr()->eq('uid_foreign', $queryBuilder->createNamedParameter($product, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('tablenames', $queryBuilder->createNamedParameter(self::PRODUCT_TABLE)),
                $queryBuilder->expr()->eq('fieldname', $queryBuilder->createNamedParameter(self::FIELD)),
            )
            ->orderBy('sorting_foreign')
            ->addOrderBy('uid_local')
            ->executeQuery()
            ->fetchAllAssociative();
    }
}
