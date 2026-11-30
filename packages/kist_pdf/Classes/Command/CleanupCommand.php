<?php

declare(strict_types=1);

namespace Kist\Pdf\Command;

use Kist\Pdf\Repository\DocumentRepository;
use Kist\Pdf\Service\PdfStorage;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Removes the files of PDFs deleted in the backend (list module, MCP), PDFs of deleted pages and temporary files of
 * interrupted writes. Run it daily (scheduler or cron).
 */
#[AsCommand(name: 'kist:pdf:cleanup', description: 'Removes files of deleted PDFs, PDFs of deleted pages and temporary files')]
final class CleanupCommand extends Command
{
    public function __construct(
        private readonly DocumentRepository $documentRepository,
        private readonly PdfStorage $storage,
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Report only');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool)$input->getOption('dry-run');
        $orphans = $this->documentRepository->findOrphans();

        foreach ($orphans as $document) {
            $io->writeln('PDF of a deleted page: ' . $document->path);

            if (!$dryRun) {
                $this->documentRepository->delete($document);
            }
        }

        $active = $this->documentRepository->findActiveIdentifiers();
        $files = array_values(array_diff($this->storage->getIdentifiers(), $active));

        foreach ($files as $identifier) {
            if (!$dryRun) {
                $this->storage->remove($identifier);
            }
        }

        $temporaryFiles = $this->storage->getTemporaryFiles();

        foreach ($temporaryFiles as $file) {
            if (!$dryRun) {
                unlink($file);
            }
        }

        $io->success(sprintf(
            '%s%d PDF(s) of deleted pages, %d file(s) without record, %d temporary file(s)',
            $dryRun ? '[dry run] ' : '',
            count($orphans),
            count($files),
            count($temporaryFiles),
        ));

        return Command::SUCCESS;
    }
}
