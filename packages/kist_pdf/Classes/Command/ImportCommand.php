<?php

declare(strict_types=1);

namespace Kist\Pdf\Command;

use Kist\Pdf\Configuration\PdfConfiguration;
use Kist\Pdf\Import\ImportService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Site\SiteFinder;

/**
 * Takes over the PDFs of TYPO3 v12. Source: a directory with the PDF files (`pdf/`, file name = v12 cache key) and
 * optionally `hashes.tsv` (rows of the table cache_ps14_pdf_hash: identifier, content).
 */
#[AsCommand(name: 'kist:pdf:import', description: 'Takes over the PDFs of TYPO3 v12 (ps14_kist_pdf) without creating them again')]
final class ImportCommand extends Command
{
    public function __construct(
        private readonly ImportService $importService,
        private readonly SiteFinder $siteFinder,
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function configure(): void
    {
        $this
            ->addOption('source', null, InputOption::VALUE_REQUIRED, 'Directory of the export (pdf/, hashes.tsv)')
            ->addOption('site', null, InputOption::VALUE_REQUIRED, 'Identifier of the site (default: the first site)')
            ->addOption('host', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Hosts of the v12 cache keys, preferred first', ['www.kist-escherich.com'])
            ->addOption('scheme', null, InputOption::VALUE_REQUIRED, 'Scheme of the v12 cache keys', 'https')
            ->addOption('base-url', null, InputOption::VALUE_REQUIRED, 'Base URL of the v14 site for the fingerprint (default: KIST_PDF_CAPTURE_BASE_URL, then the site base)')
            ->addOption('check-hash', null, InputOption::VALUE_REQUIRED, 'Base URL of the live v12 site: compares the stored v12 hashes (pages are fetched without type=8080)')
            ->addOption('accept-changed', null, InputOption::VALUE_NONE, 'Take over every PDF as current, also when the page changed since (state of v12 as is, no generation)')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Report only, nothing is written')
            ->addOption('force', null, InputOption::VALUE_NONE, 'Replace PDFs that already exist in v14');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $source = rtrim((string)$input->getOption('source'), '/');

        if ($source === '' || !is_dir($source . '/pdf')) {
            $io->error('The source needs a directory "pdf/" with the PDF files of v12');

            return Command::FAILURE;
        }

        $site = $input->getOption('site') !== null
            ? $this->siteFinder->getSiteByIdentifier((string)$input->getOption('site'))
            : array_values($this->siteFinder->getAllSites())[0];
        $configuration = PdfConfiguration::forSite($site);
        $baseUrl = rtrim((string)($input->getOption('base-url') ?? ($configuration->captureBaseUrl ?: (string)$site->getBase())), '/');
        $legacyBaseUrl = $input->getOption('check-hash') !== null ? rtrim((string)$input->getOption('check-hash'), '/') : null;

        $rows = $this->importService->import(
            site: $site,
            sourceDirectory: $source . '/pdf',
            hosts: array_values(array_map('strval', (array)$input->getOption('host'))),
            scheme: (string)$input->getOption('scheme'),
            hashes: $this->readHashes($source . '/hashes.tsv'),
            baseUrl: $baseUrl,
            legacyBaseUrl: $legacyBaseUrl,
            fingerprintVersion: $configuration->fingerprintVersion,
            dryRun: (bool)$input->getOption('dry-run'),
            force: (bool)$input->getOption('force'),
            acceptChanged: (bool)$input->getOption('accept-changed'),
            // Basic auth only for the own capture base, never for another base URL or the v12 hash check
            baseHeaders: $baseUrl === $configuration->captureBaseUrl ? $configuration->getCaptureHeaders() : [],
        );

        $report = $this->writeReport($rows);
        $summary = [];

        foreach ($rows as $row) {
            $result = (string)$row['result'];
            $summary[$result] = ($summary[$result] ?? 0) + 1;
        }

        ksort($summary);
        $io->title(($input->getOption('dry-run') ? 'Dry run: ' : '') . 'Import of the v12 PDFs (' . count($rows) . ' files)');
        $io->table(['Result', 'Files'], array_map(null, array_keys($summary), array_values($summary)));
        $io->writeln('Fingerprint from ' . $baseUrl . ($legacyBaseUrl !== null ? ', hash check against ' . $legacyBaseUrl : ', no hash check'));
        $io->success('Report: ' . $report);

        return Command::SUCCESS;
    }

    /**
     * @return array<string, string> v12 hash by cache key (content of the cache row: serialized string)
     */
    private function readHashes(string $file): array
    {
        $hashes = [];

        foreach (is_file($file) ? (array)file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [] as $line) {
            [$key, $content] = array_pad(explode("\t", (string)$line, 2), 2, '');

            if (preg_match('/[0-9a-f]{32}/', $content, $matches) === 1) {
                $hashes[trim($key)] = $matches[0];
            }
        }

        return $hashes;
    }

    /**
     * @param list<array<string, int|string>> $rows
     */
    private function writeReport(array $rows): string
    {
        $file = Environment::getVarPath() . '/log/kist-pdf-import-' . date('Ymd-His') . '.csv';
        $handle = fopen($file, 'w');

        if ($handle === false) {
            return '(not written)';
        }

        fputcsv($handle, array_keys($rows[0] ?? ['result' => '']), ',', '"', '');

        foreach ($rows as $row) {
            fputcsv($handle, array_values($row), ',', '"', '');
        }

        fclose($handle);

        return $file;
    }
}
