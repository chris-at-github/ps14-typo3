<?php

declare(strict_types=1);

namespace Kist\Product\Upgrades;

use TYPO3\CMS\Core\Attribute\UpgradeWizard;
use TYPO3\CMS\Core\Upgrades\AbstractListTypeToCTypeUpdate;

/**
 * Plugins of the v12 extension "entity_product" (list_type) -> CTypes of kist_product
 */
#[UpgradeWizard('kistProduct_pluginMigration')]
final class PluginMigration extends AbstractListTypeToCTypeUpdate
{
    /**
     * @return array<string, string>
     */
    #[\Override]
    protected function getListTypeToCTypeMapping(): array
    {
        return [
            'entityproduct_frontend' => 'kistproduct_frontend',
            'entityproduct_teaser' => 'kistproduct_teaser',
        ];
    }

    #[\Override]
    public function getTitle(): string
    {
        return 'KIST: Migrate the product plugins to the CTypes of kist_product';
    }

    #[\Override]
    public function getDescription(): string
    {
        return 'Converts the plugins "entityproduct_frontend" and "entityproduct_teaser" (list_type) of the v12 extension '
            . '"entity_product" to the CTypes "kistproduct_frontend" and "kistproduct_teaser", including backend group '
            . 'permissions.';
    }
}
