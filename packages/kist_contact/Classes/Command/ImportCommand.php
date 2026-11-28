<?php

declare(strict_types=1);

namespace Kist\Contact\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Resource\Exception\FolderDoesNotExistException;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\ResourceFactory;

/**
 * Imports the postal code areas of the contact persons from CSV files (columns "Anrede", "Vorname", "Nachname",
 * "Telefon", "E-Mail", "Land", "PLZ"). Contact persons are found by e-mail address or created; every row adds a
 * postal code area. Existing postal code areas are kept (as in v12).
 */
#[AsCommand(name: 'contact:import', description: 'Imports the postal code areas of the contact persons from CSV files')]
final class ImportCommand extends Command
{
    private const string TABLE_CONTACT = 'tt_address';

    private const string TABLE_LOCATION = 'tx_kistcontact_domain_model_location';

    private const string TABLE_CATEGORY = 'sys_category';

    /**
     * @var array<string, int>
     */
    private array $contacts = [];

    /**
     * @var array<string, int|null>
     */
    private array $countries = [];

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly ResourceFactory $resourceFactory,
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function configure(): void
    {
        $this
            ->addOption('folder', null, InputOption::VALUE_REQUIRED, 'Folder with the CSV files (combined identifier)', '1:/import/contact/')
            ->addOption('contact-pid', null, InputOption::VALUE_REQUIRED, 'Storage folder of the contact persons', '115')
            ->addOption('location-pid', null, InputOption::VALUE_REQUIRED, 'Storage folder of the postal code areas', '492')
            ->addOption('country-parent', null, InputOption::VALUE_REQUIRED, 'Parent category of the countries', '12')
            ->addOption('product-line', null, InputOption::VALUE_REQUIRED, 'Product line category of the postal code areas', '203')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Only count the rows, do not write anything');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title((string)$this->getDescription());

        $dryRun = (bool)$input->getOption('dry-run');
        $options = [
            'contactPid' => (int)$input->getOption('contact-pid'),
            'locationPid' => (int)$input->getOption('location-pid'),
            'countryParent' => (int)$input->getOption('country-parent'),
            'productLine' => (int)$input->getOption('product-line'),
        ];

        try {
            $folder = $this->resourceFactory->getFolderObjectFromCombinedIdentifier((string)$input->getOption('folder'));
        } catch (FolderDoesNotExistException) {
            $io->error(sprintf('Folder "%s" does not exist.', (string)$input->getOption('folder')));

            return Command::FAILURE;
        }

        $files = array_filter($folder->getFiles(), static fn(File $file): bool => $file->getExtension() === 'csv');

        if ($files === []) {
            $io->warning('No CSV files found.');

            return Command::SUCCESS;
        }

        foreach ($files as $file) {
            $result = $this->importFile($file, $options, $dryRun);
            $io->writeln(sprintf(
                '%s: %d rows, %d postal code areas, %d new contact persons, %d skipped%s',
                $file->getName(),
                $result['rows'],
                $result['locations'],
                $result['contacts'],
                $result['skipped'],
                $dryRun ? ' (dry run)' : '',
            ));
        }

        return Command::SUCCESS;
    }

    /**
     * @param array{contactPid: int, locationPid: int, countryParent: int, productLine: int} $options
     * @return array{rows: int, locations: int, contacts: int, skipped: int}
     */
    private function importFile(File $file, array $options, bool $dryRun): array
    {
        $result = ['rows' => 0, 'locations' => 0, 'contacts' => 0, 'skipped' => 0];
        $index = [];
        $connection = $this->connectionPool->getConnectionForTable(self::TABLE_LOCATION);
        $lines = preg_split('/\r\n|\r|\n/', $file->getContents()) ?: [];

        foreach ($lines as $lineNumber => $line) {
            if (trim($line) === '') {
                continue;
            }

            $data = array_map('trim', str_getcsv($this->convertEncoding($line), ',', '"', ''));

            // Header row: column names -> position
            if ($index === []) {
                foreach ($data as $position => $name) {
                    $index[mb_strtolower($name)] = $position;
                }

                continue;
            }

            $row = static fn(string $column): string => (string)($data[$index[$column] ?? -1] ?? '');
            $result['rows']++;

            $email = $row('e-mail');
            $country = $this->findCountry($row('land'), $options['countryParent']);
            $contact = $this->findContact($email, $options['contactPid']);

            if ($contact === null && $email !== '') {
                $contact = $dryRun ? 0 : $this->createContact($row, $options['contactPid']);
                $this->contacts[$email] = $contact;
                $result['contacts']++;
            }

            if ($contact === null || $country === null) {
                $result['skipped']++;

                continue;
            }

            if (!$dryRun) {
                $connection->insert(self::TABLE_LOCATION, [
                    'pid' => $options['locationPid'],
                    'tstamp' => time(),
                    'crdate' => time(),
                    'sorting' => $lineNumber,
                    'zip' => $row('plz'),
                    'contact' => $contact,
                    'country' => $country,
                    'product_line' => $options['productLine'],
                ]);
            }

            $result['locations']++;
        }

        return $result;
    }

    private function findContact(string $email, int $pid): ?int
    {
        if ($email === '') {
            return null;
        }

        if (!array_key_exists($email, $this->contacts)) {
            $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE_CONTACT);
            $uid = $queryBuilder
                ->select('uid')
                ->from(self::TABLE_CONTACT)
                ->where(
                    $queryBuilder->expr()->eq('email', $queryBuilder->createNamedParameter($email)),
                    $queryBuilder->expr()->eq('pid', $queryBuilder->createNamedParameter($pid, Connection::PARAM_INT)),
                    $queryBuilder->expr()->in('sys_language_uid', $queryBuilder->createNamedParameter([0, -1], Connection::PARAM_INT_ARRAY)),
                )
                ->executeQuery()
                ->fetchOne();

            if ($uid === false) {
                return null;
            }

            $this->contacts[$email] = (int)$uid;
        }

        return $this->contacts[$email];
    }

    private function findCountry(string $title, int $parent): ?int
    {
        if ($title === '') {
            return null;
        }

        if (!array_key_exists($title, $this->countries)) {
            $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE_CATEGORY);
            $uid = $queryBuilder
                ->select('uid')
                ->from(self::TABLE_CATEGORY)
                ->where(
                    $queryBuilder->expr()->eq('title', $queryBuilder->createNamedParameter($title)),
                    $queryBuilder->expr()->eq('parent', $queryBuilder->createNamedParameter($parent, Connection::PARAM_INT)),
                )
                ->executeQuery()
                ->fetchOne();

            $this->countries[$title] = $uid !== false ? (int)$uid : null;
        }

        return $this->countries[$title];
    }

    /**
     * @param \Closure(string): string $row
     */
    private function createContact(\Closure $row, int $pid): int
    {
        $gender = match ($row('anrede')) {
            'Herr' => 'm',
            'Frau' => 'f',
            default => '',
        };

        $connection = $this->connectionPool->getConnectionForTable(self::TABLE_CONTACT);
        $connection->insert(self::TABLE_CONTACT, [
            'pid' => $pid,
            'tstamp' => time(),
            'crdate' => time(),
            'sorting' => 999,
            'record_type' => 'contact',
            'gender' => $gender,
            'name' => trim($row('vorname') . ' ' . $row('nachname')),
            'first_name' => $row('vorname'),
            'last_name' => $row('nachname'),
            'phone' => $row('telefon'),
            'email' => $row('e-mail'),
        ]);

        return (int)$connection->lastInsertId();
    }

    /**
     * The CSV files come from Excel: UTF-8, otherwise Windows-1250 or ISO-8859-2 (as in v12)
     *
     * @see https://stackoverflow.com/a/45097576
     */
    private function convertEncoding(string $value): string
    {
        if (mb_check_encoding($value, 'UTF-8')) {
            return $value;
        }

        if (preg_match('#[\x7F-\x9F\xBC]#', $value) === 1) {
            return (string)iconv('WINDOWS-1250', 'UTF-8', $value);
        }

        return (string)iconv('ISO-8859-2', 'UTF-8', $value);
    }
}
