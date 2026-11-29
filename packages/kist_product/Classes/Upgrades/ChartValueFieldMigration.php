<?php

declare(strict_types=1);

namespace Kist\Product\Upgrades;

use Kist\Product\Domain\Model\ChartValue;
use TYPO3\CMS\Core\Attribute\UpgradeWizard;

/**
 * FlexForm fields of the chart values: v12 uses the dataset uid as field name ("1"), which TYPO3 v14 rejects
 * (field names must be strings). The fields get the prefix of ChartValue::DATASET_FIELD_PREFIX ("dataset1").
 */
#[UpgradeWizard('kistProduct_chartValueFieldMigration')]
final class ChartValueFieldMigration extends AbstractMigration
{
    private const string TABLE = 'tx_kistproduct_domain_model_chartvalue';
    private const string PATTERN = '/<field index="(\d+)">/';

    #[\Override]
    public function getTitle(): string
    {
        return 'KIST: Migrate the FlexForm fields of the chart values';
    }

    #[\Override]
    public function getDescription(): string
    {
        return 'Renames the numeric FlexForm fields of the chart values (dataset uid, e.g. "1") to "'
            . ChartValue::DATASET_FIELD_PREFIX . '<uid>", as TYPO3 v14 accepts only non-numeric field names.';
    }

    #[\Override]
    public function updateNecessary(): bool
    {
        return $this->getRecords() !== [];
    }

    #[\Override]
    public function executeUpdate(): bool
    {
        $connection = $this->connectionPool->getConnectionForTable(self::TABLE);
        $records = $this->getRecords();

        foreach ($records as $uid => $flexForm) {
            $connection->update(
                self::TABLE,
                ['pi_flexform' => preg_replace(self::PATTERN, '<field index="' . ChartValue::DATASET_FIELD_PREFIX . '$1">', $flexForm)],
                ['uid' => $uid],
            );
        }

        $this->output?->writeln(sprintf('%s: %d chart values migrated', self::TABLE, count($records)));

        return true;
    }

    /**
     * Chart values with numeric field names (also deleted ones, so that a restored record keeps working)
     *
     * @return array<int, string> pi_flexform by uid
     */
    private function getRecords(): array
    {
        $queryBuilder = $this->getQueryBuilder(self::TABLE);
        $result = $queryBuilder
            ->select('uid', 'pi_flexform')
            ->from(self::TABLE)
            ->where($queryBuilder->expr()->like('pi_flexform', $queryBuilder->createNamedParameter('%<field index="%')))
            ->executeQuery();

        $records = [];

        while ($row = $result->fetchAssociative()) {
            if (preg_match(self::PATTERN, (string)$row['pi_flexform']) === 1) {
                $records[(int)$row['uid']] = (string)$row['pi_flexform'];
            }
        }

        return $records;
    }
}
