<?php

declare(strict_types=1);

namespace Kist\Contact\ViewHelpers\Format;

use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/**
 * Host of a URL without scheme, "www." and path, e.g. "https://www.example.com/de/" -> "example.com"
 */
final class HostViewHelper extends AbstractViewHelper
{
    #[\Override]
    public function initializeArguments(): void
    {
        $this->registerArgument('uri', 'string', 'URL to shorten');
    }

    #[\Override]
    public function getContentArgumentName(): string
    {
        return 'uri';
    }

    #[\Override]
    public function render(): string
    {
        $uri = trim((string)$this->renderChildren());
        $host = parse_url(str_contains($uri, '://') ? $uri : 'https://' . $uri, PHP_URL_HOST);

        if (!is_string($host) || $host === '') {
            return $uri;
        }

        return (string)preg_replace('/^www\./i', '', $host);
    }
}
