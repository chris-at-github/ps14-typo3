<?php

declare(strict_types=1);

namespace Kist\Product\Upgrades;

use TYPO3\CMS\Core\Attribute\UpgradeWizard;

/**
 * Heading level of the product titles in the teaser: v12 reads "settings.titleType" from the FlexForm (stored by an
 * older version of the plugin, no longer in its form). v14 uses the foundation field "tx_foundation_elements_header".
 */
#[UpgradeWizard('kistProduct_teaserTitleTypeMigration')]
final class TeaserTitleTypeMigration extends AbstractMigration
{
    private const string TABLE = 'tt_content';
    private const string CONTENT_TYPE = 'kistproduct_teaser';
    private const string LIST_TYPE = 'entityproduct_teaser';
    private const string PATTERN = '/\s*<field index="settings\.titleType">\s*<value index="vDEF">([^<]*)<\/value>\s*<\/field>/';

    #[\Override]
    public function getTitle(): string
    {
        return 'KIST: Migrate the heading level of the product teasers';
    }

    #[\Override]
    public function getDescription(): string
    {
        return 'Moves "settings.titleType" of the FlexForm of the product teasers to the field '
            . '"tx_foundation_elements_header" and removes it from the FlexForm.';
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
            preg_match(self::PATTERN, $flexForm, $matches);
            $fields = ['pi_flexform' => preg_replace(self::PATTERN, '', $flexForm)];
            $titleType = (int)($matches[1] ?? 0);

            // 0 is the default of both fields (no heading)
            if ($titleType >= 1 && $titleType <= 5) {
                $fields['tx_foundation_elements_header'] = (string)$titleType;
            }

            $connection->update(self::TABLE, $fields, ['uid' => $uid]);
        }

        $this->output?->writeln(sprintf('%s: %d product teasers migrated', self::TABLE, count($records)));

        return true;
    }

    /**
     * @return array<int, string> pi_flexform by uid
     */
    private function getRecords(): array
    {
        $queryBuilder = $this->getQueryBuilder(self::TABLE);
        $contentType = $queryBuilder->expr()->eq('CType', $queryBuilder->createNamedParameter(self::CONTENT_TYPE));

        // The wizards run in no fixed order: also the plugins that kistProduct_pluginMigration has not converted yet
        if ($this->columnExists(self::TABLE, 'list_type')) {
            $contentType = $queryBuilder->expr()->or(
                $contentType,
                $queryBuilder->expr()->and(
                    $queryBuilder->expr()->eq('CType', $queryBuilder->createNamedParameter('list')),
                    $queryBuilder->expr()->eq('list_type', $queryBuilder->createNamedParameter(self::LIST_TYPE)),
                ),
            );
        }

        $result = $queryBuilder
            ->select('uid', 'pi_flexform')
            ->from(self::TABLE)
            ->where(
                $contentType,
                $queryBuilder->expr()->like('pi_flexform', $queryBuilder->createNamedParameter('%settings.titleType%')),
            )
            ->executeQuery();

        $records = [];

        while ($row = $result->fetchAssociative()) {
            $records[(int)$row['uid']] = (string)$row['pi_flexform'];
        }

        return $records;
    }
}
