<?php

declare(strict_types=1);

namespace Kist\Pdf\Service;

use Kist\Pdf\Configuration\PdfConfiguration;
use Kist\Pdf\Converter\ConversionException;
use Kist\Pdf\Converter\ConverterFactory;
use Kist\Pdf\Domain\Document;
use Kist\Pdf\Domain\DocumentSource;
use Kist\Pdf\Domain\DocumentStatus;
use Kist\Pdf\Repository\DocumentRepository;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Http\StreamFactory;
use TYPO3\CMS\Core\Locking\Exception\LockAcquireWouldBlockException;
use TYPO3\CMS\Core\Locking\LockFactory;
use TYPO3\CMS\Core\Locking\LockingStrategyInterface;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Frontend\Controller\ErrorController;

/**
 * Delivers the stored PDF of a page or creates it again when the content changed. Every generation costs credits:
 * only allowed requests create PDFs (no backend login, page links to its PDF or has one), within the budget, one at a
 * time per PDF. Errors never end in HTTP 500: an outdated PDF is delivered instead, otherwise HTTP 503.
 */
final readonly class PdfService
{
    public const string PAGE_TYPE = '8080';

    // Waiting time for the client while another request creates the same PDF
    private const int RETRY_AFTER_LOCKED = 30;

    public function __construct(
        private DocumentRepository $documentRepository,
        private PdfStorage $storage,
        private FingerprintService $fingerprintService,
        private BudgetService $budgetService,
        private ConverterFactory $converterFactory,
        private LockFactory $lockFactory,
        private Context $context,
        private StreamFactory $streamFactory,
        private ErrorController $errorController,
        private LoggerInterface $logger,
    ) {}

    public function handle(ServerRequestInterface $request, ResponseInterface $pageResponse, Site $site, int $pageId, int $language): ResponseInterface
    {
        // Error pages, redirects, other formats: answer like the page
        if ($pageResponse->getStatusCode() !== 200 || !str_contains($pageResponse->getHeaderLine('Content-Type'), 'text/html')) {
            return $pageResponse;
        }

        $configuration = PdfConfiguration::forSite($site);
        $html = (string)$pageResponse->getBody();
        $fingerprint = $this->fingerprintService->fromHtml($html, $configuration->fingerprintVersion);

        if ($fingerprint === null) {
            return $this->notFound($request, 'The page has no <main> for a PDF');
        }

        $path = $request->getUri()->getPath();
        $identifier = Document::createIdentifier($pageId, $language, $path);
        $document = $this->documentRepository->findByIdentifier($identifier);
        $hasFile = $document !== null && $this->storage->has($identifier);

        if ($hasFile && $document->status === DocumentStatus::Current && $document->fingerprint === $fingerprint) {
            return $this->deliver($request, $document);
        }

        if (!$this->mayGenerate($html, $path, $document)) {
            return $hasFile ? $this->deliver($request, $document) : $this->notFound($request, 'No PDF for this page');
        }

        if ($document?->status === DocumentStatus::Failed && $document->attemptedAt > time() - $configuration->retryDelay) {
            return $this->fallback($request, $hasFile ? $document : null, $configuration->retryDelay);
        }

        if ($this->budgetService->isExceeded($configuration)) {
            $this->logger->warning('Budget of PDF generations exceeded, {path} not created', ['path' => $path]);

            return $this->fallback($request, $hasFile ? $document : null, 3600);
        }

        $locker = $this->lockFactory->createLocker('kist-pdf-' . $identifier, LockingStrategyInterface::LOCK_CAPABILITY_EXCLUSIVE | LockingStrategyInterface::LOCK_CAPABILITY_NOBLOCK);

        try {
            if (!$locker->acquire(LockingStrategyInterface::LOCK_CAPABILITY_EXCLUSIVE | LockingStrategyInterface::LOCK_CAPABILITY_NOBLOCK)) {
                return $this->fallback($request, $hasFile ? $document : null, self::RETRY_AFTER_LOCKED);
            }
        } catch (LockAcquireWouldBlockException) {
            return $this->fallback($request, $hasFile ? $document : null, self::RETRY_AFTER_LOCKED);
        }

        try {
            // Another request may have created the PDF while this one waited for the page
            $document = $this->documentRepository->findByIdentifier($identifier);

            if ($document !== null && $this->storage->has($identifier) && $document->status === DocumentStatus::Current && $document->fingerprint === $fingerprint) {
                return $this->deliver($request, $document);
            }

            $document ??= new Document($identifier, $pageId, $language, $path);

            return $this->generate($request, $document, $fingerprint, $configuration);
        } finally {
            $locker->release();
        }
    }

    private function generate(ServerRequestInterface $request, Document $document, string $fingerprint, PdfConfiguration $configuration): ResponseInterface
    {
        $hasFile = $document->uid > 0 && $this->storage->has($document->identifier);
        $url = $this->getCaptureUrl($request, $configuration);
        $start = microtime(true);

        $this->budgetService->register();
        $document->attemptedAt = time();

        try {
            $content = $this->converterFactory->create($configuration)->convert($url, $configuration->timeout);
            $error = $this->storage->validate($content, $configuration->minimumSize);

            if ($error !== '') {
                throw new ConversionException($error, 1764460201);
            }

            $this->storage->write($document->identifier, $content);
        } catch (\Throwable $exception) {
            $document->status = DocumentStatus::Failed;
            $document->message = mb_substr($exception->getMessage(), 0, 2000);
            $this->documentRepository->save($document);
            $this->logger->error('PDF of {path} not created: {message}', ['path' => $document->path, 'message' => $exception->getMessage(), 'converter' => $configuration->converter]);

            return $this->fallback($request, $hasFile ? $document : null, $configuration->retryDelay);
        }

        $document->fingerprint = $fingerprint;
        $document->status = DocumentStatus::Current;
        $document->source = DocumentSource::Generated;
        $document->fileSize = strlen($content);
        $document->generatedAt = time();
        $document->generationCount++;
        $document->message = '';
        $this->documentRepository->save($document);
        $this->logger->info('PDF of {path} created ({size} bytes, {seconds} s, {converter})', [
            'path' => $document->path,
            'size' => $document->fileSize,
            'seconds' => round(microtime(true) - $start, 1),
            'converter' => $configuration->converter,
        ]);

        return $this->deliver($request, $document);
    }

    /**
     * Only a page that links to its own PDF (element "file links", product data sheet) or already has one creates a PDF;
     * never with a backend login or in a workspace (hidden content would end up in the PDF)
     */
    private function mayGenerate(string $html, string $path, ?Document $document): bool
    {
        if ($this->context->getPropertyFromAspect('backend.user', 'isLoggedIn', false) === true
            || (int)$this->context->getPropertyFromAspect('workspace', 'id', 0) !== 0) {
            return false;
        }

        return $document !== null || $this->linksToOwnPdf($html, $path);
    }

    private function linksToOwnPdf(string $html, string $path): bool
    {
        $pattern = '~href="(?:https?://[^/"]+)?' . preg_quote($path, '~') . '\?(?:[^"]*&(?:amp;)?)?type=' . self::PAGE_TYPE . '(?:["&])~';

        return preg_match($pattern, $html) === 1;
    }

    private function getCaptureUrl(ServerRequestInterface $request, PdfConfiguration $configuration): string
    {
        $base = $configuration->captureBaseUrl !== ''
            ? $configuration->captureBaseUrl
            : $request->getUri()->getScheme() . '://' . $request->getUri()->getAuthority();

        return $base . $request->getUri()->getPath() . '?pdf=1';
    }

    private function deliver(ServerRequestInterface $request, Document $document): ResponseInterface
    {
        $content = $this->storage->read($document->identifier);
        $this->documentRepository->markDelivered($document);

        $name = basename($document->path) !== '' ? basename($document->path) : 'page';
        $canonical = $request->getUri()->getScheme() . '://' . $request->getUri()->getAuthority() . $document->path;

        return (new Response())
            ->withHeader('Content-Type', 'application/pdf')
            ->withHeader('Content-Disposition', 'attachment; filename="kist-escherich-' . $name . '.pdf"')
            ->withHeader('Content-Length', (string)strlen($content))
            ->withHeader('Link', '<' . $canonical . '>; rel="canonical"')
            ->withHeader('X-Robots-Tag', 'noindex, nofollow')
            ->withHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->withHeader('Pragma', 'no-cache')
            ->withHeader('Expires', '0')
            ->withBody($this->streamFactory->createStream($content));
    }

    /**
     * An outdated PDF is better than none; without one the client may try again later
     */
    private function fallback(ServerRequestInterface $request, ?Document $document, int $retryAfter): ResponseInterface
    {
        if ($document !== null) {
            return $this->deliver($request, $document);
        }

        return (new Response(null, 503))
            ->withHeader('Retry-After', (string)max(1, $retryAfter))
            ->withHeader('Content-Type', 'text/plain; charset=utf-8')
            ->withHeader('X-Robots-Tag', 'noindex, nofollow')
            ->withBody($this->streamFactory->createStream('The PDF is not available at the moment, please try again later.'));
    }

    private function notFound(ServerRequestInterface $request, string $reason): ResponseInterface
    {
        return $this->errorController->pageNotFoundAction($request, $reason)
            ->withHeader('X-Robots-Tag', 'noindex, nofollow');
    }
}
