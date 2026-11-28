<?php

declare(strict_types=1);

namespace Kist\Contact\Upgrades;

use TYPO3\CMS\Core\Attribute\UpgradeWizard;
use TYPO3\CMS\Core\Upgrades\AbstractListTypeToCTypeUpdate;

/**
 * Plugins of the v12 extension "contact" (list_type) -> CTypes of kist_contact
 */
#[UpgradeWizard('kistContact_pluginMigration')]
final class PluginMigration extends AbstractListTypeToCTypeUpdate
{
    /**
     * @return array<string, string>
     */
    #[\Override]
    protected function getListTypeToCTypeMapping(): array
    {
        return [
            'contact_frontend' => 'kistcontact_frontend',
            'contact_search' => 'kistcontact_search',
        ];
    }

    #[\Override]
    public function getTitle(): string
    {
        return 'KIST: Migrate the contact plugins to the CTypes of kist_contact';
    }

    #[\Override]
    public function getDescription(): string
    {
        return 'Converts the plugins "contact_frontend" and "contact_search" (list_type) of the v12 extension "contact" '
            . 'to the CTypes "kistcontact_frontend" and "kistcontact_search", including backend group permissions.';
    }
}
