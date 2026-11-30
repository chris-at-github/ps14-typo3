<?php

declare(strict_types=1);

namespace Kist\Pdf\Upgrades;

use Kist\Pdf\Repository\DocumentRepository;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Attribute\UpgradeWizard;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Upgrades\ChattyInterface;
use TYPO3\CMS\Core\Upgrades\DatabaseUpdatedPrerequisite;
use TYPO3\CMS\Core\Upgrades\UpgradeWizardInterface;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Editors who may change content or products may see and delete the PDFs of the pages (list module): the table of
 * the PDFs is added to "tables_select" and "tables_modify" of these backend groups
 */
#[UpgradeWizard('kistPdf_backendGroupPermissionMigration')]
final class BackendGroupPermissionMigration implements UpgradeWizardInterface, ChattyInterface
{
    private const string TABLE = 'be_groups';

    // Groups that may modify one of these tables get the permission. The v12 name of the product table counts too:
    // upgrade:run asks all wizards before the table names of kist_product are migrated in the same run.
    private const array SOURCE_TABLES = ['tt_content', 'tx_kistproduct_domain_model_product', 'tx_entity_domain_model_entity'];

    private ?OutputInterface $output = null;

    public function __construct(
        private readonly ConnectionPool $connectionPool,
    ) {}

    #[\Override]
    public function getTitle(): string
    {
        return 'KIST: Allow editors to see and delete the PDFs of the pages';
    }

    #[\Override]
    public function getDescription(): string
    {
        return 'Adds the table "' . DocumentRepository::TABLE . '" to the table permissions of the backend groups that may '
            . 'modify content elements or products.';
    }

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

    #[\Override]
    public function updateNecessary(): bool
    {
        return $this->getGroups() !== [];
    }

    #[\Override]
    public function executeUpdate(): bool
    {
        $connection = $this->connectionPool->getConnectionForTable(self::TABLE);
        $groups = $this->getGroups();

        foreach ($groups as $uid => $group) {
            $connection->update(self::TABLE, [
                'tables_select' => $this->addTable((string)$group['tables_select']),
                'tables_modify' => $this->addTable((string)$group['tables_modify']),
            ], ['uid' => $uid]);
            $this->output?->writeln(sprintf('%s [%d] "%s": PDFs allowed', self::TABLE, $uid, $group['title']));
        }

        return true;
    }

    /**
     * @return array<int, array<string, mixed>> groups that modify content or products but not the PDFs yet
     */
    private function getGroups(): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $queryBuilder->getRestrictions()->removeAll();
        $rows = $queryBuilder
            ->select('uid', 'title', 'tables_select', 'tables_modify')
            ->from(self::TABLE)
            ->where($queryBuilder->expr()->eq('deleted', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)))
            ->executeQuery()
            ->fetchAllAssociative();

        $groups = [];

        foreach ($rows as $row) {
            $modify = GeneralUtility::trimExplode(',', (string)$row['tables_modify'], true);
            $select = GeneralUtility::trimExplode(',', (string)$row['tables_select'], true);

            if (array_intersect(self::SOURCE_TABLES, $modify) !== []
                && (!in_array(DocumentRepository::TABLE, $modify, true) || !in_array(DocumentRepository::TABLE, $select, true))) {
                $groups[(int)$row['uid']] = $row;
            }
        }

        return $groups;
    }

    private function addTable(string $list): string
    {
        $tables = GeneralUtility::trimExplode(',', $list, true);

        if (!in_array(DocumentRepository::TABLE, $tables, true)) {
            $tables[] = DocumentRepository::TABLE;
        }

        return implode(',', $tables);
    }
}
