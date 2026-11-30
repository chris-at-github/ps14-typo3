<?php

declare(strict_types=1);

namespace Kist\Pdf\Command;

use Kist\Pdf\Configuration\PdfConfiguration;
use Kist\Pdf\Service\FingerprintService;
use Kist\Pdf\Service\PageFetcher;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Diagnosis: fingerprint of a page and, with a second URL, the differences of their content (e.g. v12 against v14)
 */
#[AsCommand(name: 'kist:pdf:fingerprint', description: 'Shows the fingerprint of a page and compares it with a second one')]
final class FingerprintCommand extends Command
{
    public function __construct(
        private readonly FingerprintService $fingerprintService,
        private readonly PageFetcher $pageFetcher,
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function configure(): void
    {
        $this
            ->addArgument('url', InputArgument::REQUIRED, 'URL of the page (never with type=8080)')
            ->addArgument('compare', InputArgument::OPTIONAL, 'URL of a second page')
            ->addOption('tokens', null, InputOption::VALUE_NONE, 'Show the content tokens');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $first = $this->getTokens((string)$input->getArgument('url'));

        if ($first === null) {
            $io->error('No <main> in ' . $input->getArgument('url'));

            return Command::FAILURE;
        }

        $io->writeln('Fingerprint: ' . hash('sha256', "v1\n" . implode("\n", $first)) . ' (' . count($first) . ' tokens, version 1)');

        if ($input->getOption('tokens')) {
            $io->listing($first);
        }

        if ($input->getArgument('compare') === null) {
            return Command::SUCCESS;
        }

        $second = $this->getTokens((string)$input->getArgument('compare'));

        if ($second === null) {
            $io->error('No <main> in ' . $input->getArgument('compare'));

            return Command::FAILURE;
        }

        if ($first === $second) {
            $io->success('Same content');

            return Command::SUCCESS;
        }

        $io->warning('Different content');
        $io->section('Only in the first page');
        $io->listing(array_values(array_diff($first, $second)) ?: ['(order differs only)']);
        $io->section('Only in the second page');
        $io->listing(array_values(array_diff($second, $first)) ?: ['(order differs only)']);

        return Command::FAILURE;
    }

    /**
     * @return list<string>|null
     */
    private function getTokens(string $url): ?array
    {
        $configuration = PdfConfiguration::forSite(null);
        // Basic auth only for the own capture base (staging)
        $headers = $configuration->captureBaseUrl !== '' && str_starts_with($url, $configuration->captureBaseUrl . '/')
            ? $configuration->getCaptureHeaders()
            : [];
        $page = $this->pageFetcher->fetch($url, $headers);

        return $page['status'] === 200 ? $this->fingerprintService->getTokens($page['html']) : null;
    }
}
