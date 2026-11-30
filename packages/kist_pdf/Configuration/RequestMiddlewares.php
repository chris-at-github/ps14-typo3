<?php

declare(strict_types=1);

use Kist\Pdf\Middleware\PdfMiddleware;

return [
    'frontend' => [
        // Needs the routing (page, language, page type) and replaces the page type before the rendering is prepared
        'kist/pdf/delivery' => [
            'target' => PdfMiddleware::class,
            'after' => [
                'typo3/cms-frontend/page-argument-validator',
            ],
            'before' => [
                'typo3/cms-frontend/prepare-tsfe-rendering',
            ],
        ],
    ],
];
