<?php

declare(strict_types=1);

namespace Kist\Pdf\Configuration;

use TYPO3\CMS\Core\Site\Entity\Site;

/**
 * Settings of the page as PDF: limits from the site settings (set kist/pdf), access data from the environment (.env)
 */
final readonly class PdfConfiguration
{
    public const string CONVERTER_CLOUDCONVERT = 'cloudconvert';
    public const string CONVERTER_DUMMY = 'dummy';

    public function __construct(
        public string $converter,
        public string $apiKey,
        public string $captureBaseUrl,
        public string $captureAuth,
        public int $budgetPerHour,
        public int $budgetPerDay,
        public int $timeout,
        public int $minimumSize,
        public int $retryDelay,
        public int $fingerprintVersion,
    ) {}

    /**
     * Real generations only with KIST_PDF_CONVERTER=cloudconvert: every generation costs credits, locally and without
     * the variable the dummy converter answers
     */
    public static function forSite(?Site $site): self
    {
        $settings = $site?->getSettings();

        return new self(
            converter: self::getEnvironment('KIST_PDF_CONVERTER') === self::CONVERTER_CLOUDCONVERT ? self::CONVERTER_CLOUDCONVERT : self::CONVERTER_DUMMY,
            apiKey: self::getEnvironment('KIST_PDF_CLOUDCONVERT_API_KEY'),
            captureBaseUrl: rtrim(self::getEnvironment('KIST_PDF_CAPTURE_BASE_URL'), '/'),
            captureAuth: self::getEnvironment('KIST_PDF_CAPTURE_AUTH'),
            budgetPerHour: (int)($settings?->get('kistPdf.budgetPerHour') ?? 20),
            budgetPerDay: (int)($settings?->get('kistPdf.budgetPerDay') ?? 100),
            timeout: max(10, (int)($settings?->get('kistPdf.timeout') ?? 60)),
            minimumSize: max(1, (int)($settings?->get('kistPdf.minimumSize') ?? 10240)),
            retryDelay: max(0, (int)($settings?->get('kistPdf.retryDelay') ?? 3600)),
            fingerprintVersion: (int)($settings?->get('kistPdf.fingerprintVersion') ?? 1),
        );
    }

    /**
     * Basic auth of the own site (staging) as header, never in the URL: CloudConvert and the import send it with
     * every request to the capture base, the URL stays free of credentials (logs, messages)
     *
     * @return array<string, string>
     */
    public function getCaptureHeaders(): array
    {
        return $this->captureAuth !== '' ? ['Authorization' => 'Basic ' . base64_encode($this->captureAuth)] : [];
    }

    private static function getEnvironment(string $name): string
    {
        $value = getenv($name);

        return is_string($value) ? trim($value) : '';
    }
}
