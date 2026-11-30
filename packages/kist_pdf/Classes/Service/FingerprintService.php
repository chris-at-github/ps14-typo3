<?php

declare(strict_types=1);

namespace Kist\Pdf\Service;

/**
 * Fingerprint of the content of the `<main>`: visible text, images (original file and alternative text), link targets,
 * headings and tables in document order — without classes, ids, scripts and SVGs. A new markup with the same content
 * keeps the fingerprint, so no new PDF is created (every generation costs credits).
 */
final readonly class FingerprintService
{
    // Elements whose content never shows up in the PDF or changes with every request
    private const array SKIPPED_ELEMENTS = ['script', 'style', 'svg', 'noscript', 'template', 'iframe', 'input', 'select', 'textarea'];

    private const array HEADINGS = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'];

    public function fromHtml(string $html, int $version = 1): ?string
    {
        $tokens = $this->getTokens($html);

        return $tokens !== null ? hash('sha256', 'v' . $version . "\n" . implode("\n", $tokens)) : null;
    }

    /**
     * @return list<string>|null null without `<main>`
     */
    public function getTokens(string $html): ?array
    {
        $main = $this->getMain($html);

        if ($main === null) {
            return null;
        }

        $tokens = [];
        $this->collect($main, $tokens);

        return $tokens;
    }

    /**
     * Hash of TYPO3 v12 (ps14_kist_pdf): md5 of the `<main>` content with normalised whitespace
     */
    public function getLegacyHash(string $html): string
    {
        $main = '';

        if (preg_match('/<main\b[^>]*>(.*?)<\/main>/is', $html, $matches) === 1) {
            $main = (string)preg_replace('/\s+/', ' ', trim($matches[1]));
        }

        return md5($main);
    }

    private function getMain(string $html): ?\DOMElement
    {
        if (preg_match('/<main\b[^>]*>.*?<\/main>/is', $html, $matches) !== 1) {
            return null;
        }

        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><html><body>' . $matches[0] . '</body></html>', LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $main = $document->getElementsByTagName('main')->item(0);

        return $main instanceof \DOMElement ? $main : null;
    }

    /**
     * @param list<string> $tokens
     */
    private function collect(\DOMNode $node, array &$tokens): void
    {
        foreach ($node->childNodes as $child) {
            if ($child instanceof \DOMText) {
                $text = $this->normalizeText($child->textContent);

                if ($text !== '') {
                    $tokens[] = 't:' . $text;
                }

                continue;
            }

            if (!$child instanceof \DOMElement) {
                continue;
            }

            $name = strtolower($child->tagName);

            if (in_array($name, self::SKIPPED_ELEMENTS, true) || $child->getAttribute('aria-hidden') === 'true') {
                continue;
            }

            match (true) {
                in_array($name, self::HEADINGS, true) => $tokens[] = 'h:' . $name,
                $name === 'tr' => $tokens[] = 'tr',
                $name === 'td', $name === 'th' => $tokens[] = 'td',
                $name === 'img' => $this->addImage($child, $tokens),
                $name === 'video' => $tokens[] = 'video:' . $this->getFileName($child->getAttribute('src')),
                $name === 'a' && $child->hasAttribute('href') => $tokens[] = 'a:' . $this->normalizeLink($child),
                default => null,
            };

            $this->collect($child, $tokens);
        }
    }

    /**
     * @param list<string> $tokens
     */
    private function addImage(\DOMElement $image, array &$tokens): void
    {
        $source = $image->getAttribute('data-src') ?: $image->getAttribute('src');

        if ($source === '' || str_starts_with($source, 'data:')) {
            return;
        }

        $tokens[] = 'img:' . $this->getFileName($source) . '|' . $this->normalizeText($image->getAttribute('alt'));
    }

    /**
     * Name of the original file: processed images (`_processed_/…/csm_<name>_<hash>.<ext>`) change their name with every
     * new size or crop
     */
    private function getFileName(string $source): string
    {
        $path = (string)parse_url($source, PHP_URL_PATH);
        $name = rawurldecode(basename($path));

        if (str_contains($path, '/_processed_/') && str_starts_with($name, 'csm_')) {
            $name = (string)preg_replace('/^csm_(.+)_[0-9a-f]{10}(\.[a-z0-9]+)$/i', '$1$2', $name);
        }

        return $name;
    }

    private function normalizeLink(\DOMElement $link): string
    {
        $href = $link->getAttribute('href');

        // Protected e-mail addresses: v12 "javascript:linkTo_UnCryptMailto(…)", v14 "#" with data-mailto-token
        if (str_starts_with($href, 'javascript:') || $link->hasAttribute('data-mailto-token')) {
            return 'protected-mailto';
        }

        $parts = parse_url(html_entity_decode($href));

        if ($parts === false) {
            return $href;
        }

        $query = [];
        parse_str($parts['query'] ?? '', $query);
        unset($query['cHash']);
        ksort($query);

        return ($parts['scheme'] ?? '') === 'mailto' || ($parts['scheme'] ?? '') === 'tel'
            ? $parts['scheme'] . ':' . ($parts['path'] ?? '')
            : ($parts['path'] ?? '') . ($query !== [] ? '?' . http_build_query($query) : '') . (isset($parts['fragment']) ? '#' . $parts['fragment'] : '');
    }

    private function normalizeText(string $text): string
    {
        return trim((string)preg_replace('/[\s\x{00A0}\x{200B}]+/u', ' ', $text));
    }
}
