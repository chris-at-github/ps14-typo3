<?php

declare(strict_types=1);

namespace Kist\Pdf\Domain;

enum DocumentSource: string
{
    case Generated = 'generated';

    // Taken over from TYPO3 v12 (kist:pdf:import)
    case Imported = 'imported';
}
