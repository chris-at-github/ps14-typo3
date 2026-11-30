<?php

declare(strict_types=1);

namespace Kist\Pdf\Import;

use Kist\Pdf\Domain\Document;
use Kist\Pdf\Domain\DocumentSource;
use Kist\Pdf\Domain\DocumentStatus;
use Kist\Pdf\Repository\DocumentRepository;
use Kist\Pdf\Service\FingerprintService;
use Kist\Pdf\Service\PageFetcher;
use Kist\Pdf\Service\PdfStorage;
use TYPO3\CMS\Core\Site\Entity\Site;

/**
 * Takes over the PDFs of TYPO3 v12 (ps14_kist_pdf) without creating them again:
 * 1. maps the files (`md5('pdf-' . scheme . host . path)`) to the URLs of the site,
 * 2. checks whether a PDF is current: last change of the page not newer than the file (main check, offline) and,
 *    optionally, the stored v12 hash against the live page,
 * 3. stores it with the fingerprint of the v14 page — current PDFs are delivered as they are, outdated ones are created
 *    again on their next request. With "accept changed" every PDF counts as current (state of v12 taken over as is).
 */
final readonly class ImportService
{
    public function __construct(
        private CandidateProvider $candidateProvider,
        private LastChangeService $lastChangeService,
        private DocumentRepository $documentRepository,
        private PdfStorage $storage,
        private FingerprintService $fingerprintService,
        private PageFetcher $pageFetcher,
    ) {}

    /**
     * @param list<string> $hosts hosts of the v12 cache keys, the first one wins if a URL has files of several hosts
     * @param array<string, string> $hashes v12 hash by cache key (table cache_ps14_pdf_hash)
     * @param array<string, string> $baseHeaders headers for the v14 pages (basic auth of staging)
     * @return list<array<string, int|string>> one row per file of the source
     */
    public function import(
        Site $site,
        string $sourceDirectory,
        array $hosts,
        string $scheme,
        array $hashes,
        string $baseUrl,
        ?string $legacyBaseUrl,
        int $fingerprintVersion,
        bool $dryRun,
        bool $force,
        bool $acceptChanged = false,
        array $baseHeaders = [],
    ): array {
        $files = $this->getFiles($sourceDirectory);
        $candidates = $this->mapCandidates($this->candidateProvider->get($site), $hosts, $scheme);
        $imported = [];
        $rows = [];

        foreach ($candidates as $key => [$candidate, $host]) {
            if (!isset($files[$key]) || isset($imported[$candidate->path])) {
                continue;
            }

            $imported[$candidate->path] = true;
            $rows[$key] = $this->importFile($candidate, $host, $key, $files[$key], $hashes[$key] ?? null, $baseUrl, $legacyBaseUrl, $fingerprintVersion, $dryRun, $force, $acceptChanged, $baseHeaders);
        }

        foreach ($files as $key => $file) {
            $rows[$key] ??= [
                'key' => $key,
                'host' => '',
                'path' => '',
                'page' => 0,
                'language' => 0,
                'file_time' => date('c', (int)filemtime($file)),
                'last_change' => '',
                'date_check' => '',
                'hash_check' => '',
                // A mapped file without row: its URL already has the file of a preferred host
                'result' => isset($candidates[$key]) ? 'duplicate (other host)' : 'unmapped',
            ];
        }

        return array_values($rows);
    }

    /**
     * @param array<string, string> $baseHeaders
     * @return array<string, int|string>
     */
    private function importFile(
        Candidate $candidate,
        string $host,
        string $key,
        string $file,
        ?string $hash,
        string $baseUrl,
        ?string $legacyBaseUrl,
        int $fingerprintVersion,
        bool $dryRun,
        bool $force,
        bool $acceptChanged,
        array $baseHeaders,
    ): array {
        $fileTime = (int)filemtime($file);
        $lastChange = $this->lastChangeService->get($candidate);
        $dateCheck = $lastChange > 0 && $lastChange <= $fileTime;
        $hashCheck = $hash !== null && $legacyBaseUrl !== null ? $this->checkHash($legacyBaseUrl . $candidate->path, $hash) : null;
        $row = [
            'key' => $key,
            'host' => $host,
            'path' => $candidate->path,
            'page' => $candidate->pageId,
            'language' => $candidate->language,
            'file_time' => date('c', $fileTime),
            'last_change' => $lastChange > 0 ? date('c', $lastChange) : '',
            'date_check' => $dateCheck ? 'current' : 'changed',
            'hash_check' => $hashCheck === null ? '' : ($hashCheck ? 'current' : 'changed'),
            'result' => '',
        ];

        $identifier = Document::createIdentifier($candidate->pageId, $candidate->language, $candidate->path);
        $existing = $this->documentRepository->findByIdentifier($identifier);

        if ($existing !== null && !$force) {
            return ['result' => 'skipped (exists)'] + $row;
        }

        $content = (string)file_get_contents($file);
        $error = $this->storage->validate($content, 1);

        if ($error !== '') {
            return ['result' => 'skipped (' . $error . ')'] + $row;
        }

        $page = $this->pageFetcher->fetch($baseUrl . $candidate->path, $baseHeaders);
        $fingerprint = $page['status'] === 200 ? $this->fingerprintService->fromHtml($page['html'], $fingerprintVersion) : null;
        $unchanged = $dateCheck && $hashCheck !== false;
        // Accepted as is: the PDF of v12 counts as current although the page changed since (saves the generation)
        $status = ($unchanged || $acceptChanged) && $fingerprint !== null ? DocumentStatus::Current : DocumentStatus::Stale;
        $row['result'] = 'imported (' . $status->value . (!$unchanged && $status === DocumentStatus::Current ? ', accepted as is' : '')
            . ($fingerprint === null ? ', v14 page HTTP ' . $page['status'] : '') . ')';

        if ($dryRun) {
            return $row;
        }

        $document = $existing ?? new Document($identifier, $candidate->pageId, $candidate->language, $candidate->path);
        $document->fingerprint = $fingerprint ?? '';
        $document->status = $status;
        $document->source = DocumentSource::Imported;
        $document->fileSize = strlen($content);
        $document->generatedAt = $fileTime;
        $document->message = 'Imported from TYPO3 v12 (' . $host . '), last change of the page ' . ($row['last_change'] ?: 'unknown')
            . (!$unchanged && $status === DocumentStatus::Current ? ', accepted as is although the page changed' : '');

        $this->storage->copy($identifier, $file, $fileTime);
        $this->documentRepository->save($document);

        return $row;
    }

    /**
     * Same hash as v12: the PDF belongs to the current live page. The page is fetched without `type=8080`.
     */
    private function checkHash(string $url, string $hash): bool
    {
        $page = $this->pageFetcher->fetch($url);

        return $page['status'] === 200 && $this->fingerprintService->getLegacyHash($page['html']) === $hash;
    }

    /**
     * @param list<Candidate> $candidates
     * @param list<string> $hosts
     * @return array<string, array{Candidate, string}> candidate and host by v12 cache key
     */
    private function mapCandidates(array $candidates, array $hosts, string $scheme): array
    {
        $map = [];

        foreach ($hosts as $host) {
            foreach ($candidates as $candidate) {
                $map[md5('pdf-' . $scheme . $host . $candidate->path)] = [$candidate, $host];
            }
        }

        return $map;
    }

    /**
     * @return array<string, string> path by v12 cache key
     */
    private function getFiles(string $directory): array
    {
        $files = [];

        foreach (glob(rtrim($directory, '/') . '/*.pdf') ?: [] as $file) {
            $files[basename($file, '.pdf')] = $file;
        }

        return $files;
    }
}
