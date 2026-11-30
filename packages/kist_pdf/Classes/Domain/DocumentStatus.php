<?php

declare(strict_types=1);

namespace Kist\Pdf\Domain;

enum DocumentStatus: string
{
    // The PDF belongs to the current content of the page
    case Current = 'current';

    // The content changed or the PDF was invalidated: created again on the next request, delivered until then
    case Stale = 'stale';

    // The last generation failed: retried after the waiting time
    case Failed = 'failed';
}
