<?php

declare(strict_types=1);

namespace Kist\Pdf\Converter;

interface ConverterInterface
{
    /**
     * Captures the page at the given URL and returns the content of the PDF
     *
     * @throws ConversionException
     */
    public function convert(string $url, int $timeout): string;
}
