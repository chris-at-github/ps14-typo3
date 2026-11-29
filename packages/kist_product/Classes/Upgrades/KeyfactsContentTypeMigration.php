<?php

declare(strict_types=1);

namespace Kist\Product\Upgrades;

use TYPO3\CMS\Core\Attribute\UpgradeWizard;

/**
 * CType "entityproduct_keyfacts" of the v12 extension "entity_product" -> "kistproduct_keyfacts"
 * (the permissions of the backend groups are changed by kistProduct_backendGroupMigration)
 */
#[UpgradeWizard('kistProduct_keyfactsContentTypeMigration')]
final class KeyfactsContentTypeMigration extends AbstractMigration
{
    private const string OLD_CTYPE = 'entityproduct_keyfacts';

    private const string NEW_CTYPE = 'kistproduct_keyfacts';

    #[\Override]
    public function getTitle(): string
    {
        return 'KIST: Migrate the CType "entityproduct_keyfacts" to "kistproduct_keyfacts"';
    }

    #[\Override]
    public function getDescription(): string
    {
        return 'Renames the CType of the key facts content elements of the v12 extension "entity_product".';
    }

    #[\Override]
    public function updateNecessary(): bool
    {
        $queryBuilder = $this->getQueryBuilder('tt_content');

        return (int)$queryBuilder
            ->count('uid')
            ->from('tt_content')
            ->where($queryBuilder->expr()->eq('CType', $queryBuilder->createNamedParameter(self::OLD_CTYPE)))
            ->executeQuery()
            ->fetchOne() > 0;
    }

    #[\Override]
    public function executeUpdate(): bool
    {
        $queryBuilder = $this->getQueryBuilder('tt_content');
        $count = $queryBuilder
            ->update('tt_content')
            ->set('CType', self::NEW_CTYPE)
            ->where($queryBuilder->expr()->eq('CType', $queryBuilder->createNamedParameter(self::OLD_CTYPE)))
            ->executeStatement();

        $this->output?->writeln(sprintf('Migrated %d content elements.', $count));

        return true;
    }
}
