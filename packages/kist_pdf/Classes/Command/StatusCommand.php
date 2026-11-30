<?php

declare(strict_types=1);

namespace Kist\Pdf\Command;

use Kist\Pdf\Repository\DocumentRepository;
use Kist\Pdf\Service\BudgetService;
use Kist\Pdf\Service\PdfStorage;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'kist:pdf:status', description: 'Shows the stored PDFs and the generations of the current hour, day and month')]
final class StatusCommand extends Command
{
    public function __construct(
        private readonly DocumentRepository $documentRepository,
        private readonly PdfStorage $storage,
        private readonly BudgetService $budgetService,
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $active = $this->documentRepository->findActiveIdentifiers();
        $files = $this->storage->getIdentifiers();
        $size = array_sum(array_map(fn(string $identifier): int => (int)filesize($this->storage->getPath($identifier)), $files));
        $counts = $this->budgetService->getCounts();

        $io->title('PDFs (' . $this->storage->getDirectory() . ')');
        $io->table(['Status', 'PDFs'], array_map(null, array_keys($this->documentRepository->countByStatus()), array_values($this->documentRepository->countByStatus())));
        $io->definitionList(
            ['Files' => count($files) . ' (' . round($size / 1024 / 1024, 1) . ' MB)'],
            ['Records without file' => count(array_diff($active, $files))],
            ['Files without record' => count(array_diff($files, $active))],
            ['Generations this hour' => $counts['hourCount']],
            ['Generations today' => $counts['dayCount']],
            ['Generations this month' => $counts['monthCount']],
        );

        return Command::SUCCESS;
    }
}
