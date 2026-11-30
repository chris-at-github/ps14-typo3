<?php

declare(strict_types=1);

namespace Kist\Pdf\Command;

use Kist\Pdf\Repository\DocumentRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Marks PDFs as outdated, e.g. after a change of the PDF layout: they stay available and are created again on their
 * next request. Nothing is generated here.
 */
#[AsCommand(name: 'kist:pdf:invalidate', description: 'Marks PDFs as outdated: created again on their next request')]
final class InvalidateCommand extends Command
{
    public function __construct(
        private readonly DocumentRepository $documentRepository,
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function configure(): void
    {
        $this
            ->addOption('page', null, InputOption::VALUE_REQUIRED, 'Uid of the page')
            ->addOption('language', null, InputOption::VALUE_REQUIRED, 'Language uid (default: all languages)')
            ->addOption('path', null, InputOption::VALUE_REQUIRED, 'Path of the PDF')
            ->addOption('all', null, InputOption::VALUE_NONE, 'All PDFs');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $all = (bool)$input->getOption('all');

        if (!$all && $input->getOption('page') === null && $input->getOption('path') === null) {
            $io->error('Give a page (--page), a path (--path) or --all');

            return Command::FAILURE;
        }

        $documents = $this->documentRepository->findAll(
            !$all && $input->getOption('page') !== null ? (int)$input->getOption('page') : null,
            !$all && $input->getOption('language') !== null ? (int)$input->getOption('language') : null,
            !$all && $input->getOption('path') !== null ? (string)$input->getOption('path') : null,
        );

        $this->documentRepository->invalidate($documents);
        $io->success(count($documents) . ' PDF(s) marked as outdated');

        return Command::SUCCESS;
    }
}
