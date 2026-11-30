<?php

declare(strict_types=1);

namespace Kist\Pdf\Converter;

use Kist\Pdf\Configuration\PdfConfiguration;

final readonly class ConverterFactory
{
    public function create(PdfConfiguration $configuration): ConverterInterface
    {
        return match ($configuration->converter) {
            PdfConfiguration::CONVERTER_CLOUDCONVERT => new CloudConvertConverter($configuration->apiKey, $configuration->getCaptureHeaders()),
            default => new DummyConverter(),
        };
    }
}
