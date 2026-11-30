<?php

declare(strict_types=1);

namespace Kist\Pdf\Service;

use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Files of the PDFs in var/kist-pdf/ (shared between the releases, not public): written atomically, checked before
 * they are stored or delivered
 */
final readonly class PdfStorage
{
    public const string DIRECTORY = 'kist-pdf';

    public function getDirectory(): string
    {
        $directory = Environment::getVarPath() . '/' . self::DIRECTORY;

        if (!is_dir($directory)) {
            GeneralUtility::mkdir_deep($directory);
        }

        return $directory;
    }

    public function getPath(string $identifier): string
    {
        return $this->getDirectory() . '/' . $identifier . '.pdf';
    }

    /**
     * The file exists and starts like a PDF (cheap check before every delivery)
     */
    public function has(string $identifier): bool
    {
        $path = $this->getPath($identifier);

        if (!is_file($path) || filesize($path) === 0) {
            return false;
        }

        $handle = fopen($path, 'rb');

        if ($handle === false) {
            return false;
        }

        $header = fread($handle, 5);
        fclose($handle);

        return $header === '%PDF-';
    }

    public function read(string $identifier): string
    {
        $content = file_get_contents($this->getPath($identifier));

        if ($content === false) {
            throw new \RuntimeException('PDF ' . $identifier . ' cannot be read', 1764460101);
        }

        return $content;
    }

    /**
     * Writes into a temporary file first: a request never sees a half-written PDF
     */
    public function write(string $identifier, string $content): void
    {
        $path = $this->getPath($identifier);
        $temporaryPath = $path . '.' . bin2hex(random_bytes(4)) . '.tmp';

        if (file_put_contents($temporaryPath, $content) !== strlen($content)) {
            @unlink($temporaryPath);

            throw new \RuntimeException('PDF ' . $identifier . ' cannot be written', 1764460102);
        }

        GeneralUtility::fixPermissions($temporaryPath);

        if (!rename($temporaryPath, $path)) {
            @unlink($temporaryPath);

            throw new \RuntimeException('PDF ' . $identifier . ' cannot be moved into place', 1764460103);
        }
    }

    public function copy(string $identifier, string $sourcePath, int $modificationTime): void
    {
        $content = file_get_contents($sourcePath);

        if ($content === false) {
            throw new \RuntimeException('File ' . $sourcePath . ' cannot be read', 1764460104);
        }

        $this->write($identifier, $content);
        touch($this->getPath($identifier), $modificationTime);
    }

    public function remove(string $identifier): void
    {
        $path = $this->getPath($identifier);

        if (is_file($path)) {
            unlink($path);
        }
    }

    /**
     * Error message, empty for a valid PDF
     */
    public function validate(string $content, int $minimumSize): string
    {
        if (!str_starts_with($content, '%PDF-')) {
            return 'The file is no PDF (header missing)';
        }

        if (!str_contains(substr($content, -1024), '%%EOF')) {
            return 'The PDF is incomplete (%%EOF missing)';
        }

        if (strlen($content) < $minimumSize) {
            return sprintf('The PDF is smaller than %d bytes (%d bytes)', $minimumSize, strlen($content));
        }

        return '';
    }

    /**
     * @return list<string> identifiers of all stored files
     */
    public function getIdentifiers(): array
    {
        $identifiers = [];

        foreach (glob($this->getDirectory() . '/*.pdf') ?: [] as $file) {
            $identifiers[] = basename($file, '.pdf');
        }

        return $identifiers;
    }

    /**
     * @return list<string> temporary files of interrupted writes, older than one hour
     */
    public function getTemporaryFiles(): array
    {
        return array_values(array_filter(
            glob($this->getDirectory() . '/*.tmp') ?: [],
            static fn(string $file): bool => filemtime($file) < time() - 3600,
        ));
    }
}
