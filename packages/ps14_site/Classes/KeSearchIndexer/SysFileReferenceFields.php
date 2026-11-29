<?php

declare(strict_types=1);

namespace Ps14\Site\KeSearchIndexer;

use Tpwd\KeSearch\Indexer\Types\File;
use TYPO3\CMS\Core\Resource\FileReference;

/**
 * ke_search: title and description of the file reference are used for files indexed from content elements (hook
 * modifyFileIndexEntryFromContentIndexer)
 */
final class SysFileReferenceFields
{
    /**
     * @param array<string, mixed> $ttContent
     * @param array<string, mixed> $additionalFields
     */
    public function modifyFileIndexEntryFromContentIndexer(mixed $fileObject, string &$content, File $fileIndexerObject, ?string $feGroups, array $ttContent, int|string $storagePid, string &$title, string &$tags, string $abstract, array $additionalFields): void
    {
        if (!$fileObject instanceof FileReference) {
            return;
        }

        $properties = $fileObject->getProperties();
        $referenceTitle = strip_tags((string)($properties['title'] ?? ''));
        $description = strip_tags((string)($properties['description'] ?? ''));

        if ($referenceTitle !== '') {
            $title = $referenceTitle;
        }

        if ($description !== '' && !str_contains($content, $description)) {
            $content .= ' ' . $description;
        }
    }
}
