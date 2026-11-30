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
 * Deletes single PDFs: the next request of the page creates the PDF again (if the page links to it)
 */
#[AsCommand(name: 'kist:pdf:delete', description: 'Deletes the stored PDFs of a page (record and file)')]
final class DeleteCommand extends Command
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
        $this
            ->addOption('page', null, InputOption::VALUE_REQUIRED, 'Uid of the page')
            ->addOption('language', null, InputOption::VALUE_REQUIRED, 'Language uid (default: all languages)')
            ->addOption('path', null, InputOption::VALUE_REQUIRED, 'Path of the PDF, e.g. /de/produkte/…/taifun-clean-015')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Show the PDFs only');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if ($input->getOption('page') === null && $input->getOption('path') === null) {
            $io->error('Give a page (--page) or a path (--path)');

            return Command::FAILURE;
        }

        $documents = $this->documentRepository->findAll(
            $input->getOption('page') !== null ? (int)$input->getOption('page') : null,
            $input->getOption('language') !== null ? (int)$input->getOption('language') : null,
            $input->getOption('path') !== null ? (string)$input->getOption('path') : null,
        );

        foreach ($documents as $document) {
            if (!$input->getOption('dry-run')) {
                $this->documentRepository->delete($document);
                $this->storage->remove($document->identifier);
            }

            $io->writeln(($input->getOption('dry-run') ? '[dry run] ' : '') . 'Deleted: ' . $document->path . ' (page ' . $document->pageId . ', language ' . $document->language . ')');
        }

        $io->success(count($documents) . ' PDF(s)');

        return Command::SUCCESS;
    }
}
