<?php

declare(strict_types=1);

namespace Kist\Contact\Upgrades;

use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Attribute\UpgradeWizard;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Upgrades\ChattyInterface;
use TYPO3\CMS\Core\Upgrades\DatabaseUpdatedPrerequisite;
use TYPO3\CMS\Core\Upgrades\UpgradeWizardInterface;

/**
 * tt_address.record_type of v12 (Extbase class names) -> type values of kist_contact ("contact", "0")
 */
#[UpgradeWizard('kistContact_recordTypeMigration')]
final class RecordTypeMigration implements UpgradeWizardInterface, ChattyInterface
{
    private const string TABLE = 'tt_address';

    private const string CONTACT_CLASS = 'Ps\\Contact\\Domain\\Model\\Contact';

    private ?OutputInterface $output = null;

    public function __construct(
        private readonly ConnectionPool $connectionPool,
    ) {}

    #[\Override]
    public function setOutput(OutputInterface $output): void
    {
        $this->output = $output;
    }

    #[\Override]
    public function getTitle(): string
    {
        return 'KIST: Migrate "tt_address.record_type" to the type values of kist_contact';
    }

    #[\Override]
    public function getDescription(): string
    {
        return 'Sets the record type of the contact persons (Ps\\Contact\\Domain\\Model\\Contact) to "contact" '
            . 'and of all other addresses (e.g. Ps14\\Foundation\\Domain\\Model\\Address) to "0".';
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
        $queryBuilder = $this->getQueryBuilder();

        return (int)$queryBuilder
            ->count('uid')
            ->from(self::TABLE)
            ->where(
                $queryBuilder->expr()->notIn(
                    'record_type',
                    $queryBuilder->createNamedParameter(['0', 'contact'], Connection::PARAM_STR_ARRAY),
                ),
            )
            ->executeQuery()
            ->fetchOne() > 0;
    }

    #[\Override]
    public function executeUpdate(): bool
    {
        $queryBuilder = $this->getQueryBuilder();
        $contacts = $queryBuilder
            ->update(self::TABLE)
            ->set('record_type', 'contact')
            ->where($queryBuilder->expr()->eq('record_type', $queryBuilder->createNamedParameter(self::CONTACT_CLASS)))
            ->executeStatement();

        $queryBuilder = $this->getQueryBuilder();
        $addresses = $queryBuilder
            ->update(self::TABLE)
            ->set('record_type', '0')
            ->where(
                $queryBuilder->expr()->notIn(
                    'record_type',
                    $queryBuilder->createNamedParameter(['0', 'contact'], Connection::PARAM_STR_ARRAY),
                ),
            )
            ->executeStatement();

        $this->output?->writeln(sprintf('Migrated %d contact persons and %d addresses.', $contacts, $addresses));

        return true;
    }

    private function getQueryBuilder(): QueryBuilder
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $queryBuilder->getRestrictions()->removeAll();

        return $queryBuilder;
    }
}
