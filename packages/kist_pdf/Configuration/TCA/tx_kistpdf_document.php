<?php

declare(strict_types=1);

$languageFile = 'LLL:EXT:kist_pdf/Resources/Private/Language/locallang_tca.xlf:';

$readOnly = static fn(string $field, array $config): array => [
    'label' => $languageFile . 'document.' . $field,
    'config' => ['readOnly' => true] + $config,
];

// Created and updated by the extension only; editors see the PDF of a page in the list module and may delete it
return [
    'ctrl' => [
        'title' => $languageFile . 'document',
        'label' => 'path',
        'label_alt' => 'status',
        'label_alt_force' => true,
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'delete' => 'deleted',
        'default_sortby' => 'path',
        'searchFields' => 'path',
        'hideAtCopy' => true,
        'typeicon_classes' => [
            'default' => 'mimetypes-pdf',
        ],
        'security' => [
            'ignorePageTypeRestriction' => true,
        ],
    ],
    'columns' => [
        'path' => $readOnly('path', ['type' => 'input']),
        'language' => $readOnly('language', ['type' => 'number']),
        'status' => $readOnly('status', [
            'type' => 'select',
            'renderType' => 'selectSingle',
            'items' => [
                ['label' => $languageFile . 'document.status.current', 'value' => 'current'],
                ['label' => $languageFile . 'document.status.stale', 'value' => 'stale'],
                ['label' => $languageFile . 'document.status.failed', 'value' => 'failed'],
            ],
        ]),
        'source' => $readOnly('source', [
            'type' => 'select',
            'renderType' => 'selectSingle',
            'items' => [
                ['label' => $languageFile . 'document.source.generated', 'value' => 'generated'],
                ['label' => $languageFile . 'document.source.imported', 'value' => 'imported'],
            ],
        ]),
        'file_size' => $readOnly('file-size', ['type' => 'number']),
        'generated_at' => $readOnly('generated-at', ['type' => 'datetime']),
        'delivered_at' => $readOnly('delivered-at', ['type' => 'datetime']),
        'attempted_at' => $readOnly('attempted-at', ['type' => 'datetime']),
        'generation_count' => $readOnly('generation-count', ['type' => 'number']),
        'message' => $readOnly('message', ['type' => 'text', 'rows' => 3]),
        'identifier' => $readOnly('identifier', ['type' => 'input']),
        'fingerprint' => $readOnly('fingerprint', ['type' => 'input']),
    ],
    'types' => [
        '0' => [
            'showitem' => 'path, language, status, source, --palette--;;dates, generation_count, file_size, message,
                --div--;' . $languageFile . 'document.tab.technical, identifier, fingerprint',
        ],
    ],
    'palettes' => [
        'dates' => [
            'showitem' => 'generated_at, delivered_at, attempted_at',
        ],
    ],
];
