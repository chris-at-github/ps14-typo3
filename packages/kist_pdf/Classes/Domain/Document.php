<?php

declare(strict_types=1);

namespace Kist\Pdf\Domain;

/**
 * Stored PDF of a page: one record per page, language and path (table tx_kistpdf_document)
 */
final class Document
{
    public function __construct(
        public readonly string $identifier,
        public readonly int $pageId,
        public readonly int $language,
        public readonly string $path,
        public int $uid = 0,
        public string $fingerprint = '',
        public DocumentStatus $status = DocumentStatus::Stale,
        public DocumentSource $source = DocumentSource::Generated,
        public int $fileSize = 0,
        public int $generatedAt = 0,
        public int $deliveredAt = 0,
        public int $attemptedAt = 0,
        public int $generationCount = 0,
        public string $message = '',
    ) {}

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            identifier: (string)$row['identifier'],
            pageId: (int)$row['pid'],
            language: (int)$row['language'],
            path: (string)$row['path'],
            uid: (int)$row['uid'],
            fingerprint: (string)$row['fingerprint'],
            status: DocumentStatus::tryFrom((string)$row['status']) ?? DocumentStatus::Stale,
            source: DocumentSource::tryFrom((string)$row['source']) ?? DocumentSource::Generated,
            fileSize: (int)$row['file_size'],
            generatedAt: (int)$row['generated_at'],
            deliveredAt: (int)$row['delivered_at'],
            attemptedAt: (int)$row['attempted_at'],
            generationCount: (int)$row['generation_count'],
            message: (string)($row['message'] ?? ''),
        );
    }

    /**
     * Stable identifier of the PDF, independent of the host (staging, production, domain changes)
     */
    public static function createIdentifier(int $pageId, int $language, string $path): string
    {
        return hash('sha256', $pageId . '|' . $language . '|' . $path);
    }

    /**
     * @return array<string, int|string>
     */
    public function toRow(): array
    {
        return [
            'pid' => $this->pageId,
            'language' => $this->language,
            'path' => $this->path,
            'identifier' => $this->identifier,
            'fingerprint' => $this->fingerprint,
            'status' => $this->status->value,
            'source' => $this->source->value,
            'file_size' => $this->fileSize,
            'generated_at' => $this->generatedAt,
            'delivered_at' => $this->deliveredAt,
            'attempted_at' => $this->attemptedAt,
            'generation_count' => $this->generationCount,
            'message' => $this->message,
        ];
    }
}
