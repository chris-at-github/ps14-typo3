<?php

declare(strict_types=1);

namespace Kist\Pdf\Repository;

use Kist\Pdf\Domain\Document;
use Kist\Pdf\Domain\DocumentStatus;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;

final readonly class DocumentRepository
{
    public const string TABLE = 'tx_kistpdf_document';

    public function __construct(
        private ConnectionPool $connectionPool,
    ) {}

    public function findByIdentifier(string $identifier): ?Document
    {
        $queryBuilder = $this->getQueryBuilder();
        $row = $queryBuilder
            ->select('*')
            ->from(self::TABLE)
            ->where(
                $queryBuilder->expr()->eq('identifier', $queryBuilder->createNamedParameter($identifier)),
                $queryBuilder->expr()->eq('deleted', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
            )
            ->orderBy('uid', 'DESC')
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchAssociative();

        return $row !== false ? Document::fromRow($row) : null;
    }

    /**
     * @return list<Document>
     */
    public function findAll(?int $pageId = null, ?int $language = null, ?string $path = null): array
    {
        $queryBuilder = $this->getQueryBuilder();
        $queryBuilder
            ->select('*')
            ->from(self::TABLE)
            ->where($queryBuilder->expr()->eq('deleted', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)))
            ->orderBy('pid')
            ->addOrderBy('language')
            ->addOrderBy('path');

        if ($pageId !== null) {
            $queryBuilder->andWhere($queryBuilder->expr()->eq('pid', $queryBuilder->createNamedParameter($pageId, Connection::PARAM_INT)));
        }

        if ($language !== null) {
            $queryBuilder->andWhere($queryBuilder->expr()->eq('language', $queryBuilder->createNamedParameter($language, Connection::PARAM_INT)));
        }

        if ($path !== null) {
            $queryBuilder->andWhere($queryBuilder->expr()->eq('path', $queryBuilder->createNamedParameter($path)));
        }

        return array_map(Document::fromRow(...), $queryBuilder->executeQuery()->fetchAllAssociative());
    }

    /**
     * Identifiers of all PDFs that are not deleted (their files are kept by the cleanup)
     *
     * @return list<string>
     */
    public function findActiveIdentifiers(): array
    {
        $queryBuilder = $this->getQueryBuilder();

        return array_map('strval', $queryBuilder
            ->select('identifier')
            ->from(self::TABLE)
            ->where($queryBuilder->expr()->eq('deleted', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)))
            ->executeQuery()
            ->fetchFirstColumn());
    }

    /**
     * PDFs whose page no longer exists or is deleted
     *
     * @return list<Document>
     */
    public function findOrphans(): array
    {
        $queryBuilder = $this->getQueryBuilder();
        $rows = $queryBuilder
            ->select('document.*')
            ->from(self::TABLE, 'document')
            ->leftJoin('document', 'pages', 'page', (string)$queryBuilder->expr()->and(
                $queryBuilder->expr()->eq('page.uid', $queryBuilder->quoteIdentifier('document.pid')),
                $queryBuilder->expr()->eq('page.deleted', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
            ))
            ->where(
                $queryBuilder->expr()->eq('document.deleted', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)),
                $queryBuilder->expr()->isNull('page.uid'),
            )
            ->executeQuery()
            ->fetchAllAssociative();

        return array_map(Document::fromRow(...), $rows);
    }

    /**
     * @return array<string, int> number of PDFs per status
     */
    public function countByStatus(): array
    {
        $queryBuilder = $this->getQueryBuilder();
        $rows = $queryBuilder
            ->select('status')
            ->addSelectLiteral('COUNT(*) AS ' . $queryBuilder->quoteIdentifier('count'))
            ->from(self::TABLE)
            ->where($queryBuilder->expr()->eq('deleted', $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)))
            ->groupBy('status')
            ->executeQuery()
            ->fetchAllAssociative();

        $counts = [];

        foreach ($rows as $row) {
            $counts[(string)$row['status']] = (int)$row['count'];
        }

        return $counts;
    }

    public function save(Document $document): Document
    {
        $connection = $this->connectionPool->getConnectionForTable(self::TABLE);
        $row = $document->toRow() + ['tstamp' => time()];

        if ($document->uid > 0) {
            $connection->update(self::TABLE, $row, ['uid' => $document->uid]);

            return $document;
        }

        $connection->insert(self::TABLE, $row + ['crdate' => time()]);
        $document->uid = (int)$connection->lastInsertId();

        return $document;
    }

    public function markDelivered(Document $document): void
    {
        $this->connectionPool->getConnectionForTable(self::TABLE)
            ->update(self::TABLE, ['delivered_at' => time()], ['uid' => $document->uid]);
    }

    public function delete(Document $document): void
    {
        $this->connectionPool->getConnectionForTable(self::TABLE)
            ->update(self::TABLE, ['deleted' => 1, 'tstamp' => time()], ['uid' => $document->uid]);
    }

    /**
     * Marks the PDFs as outdated: they are created again on their next request
     *
     * @param list<Document> $documents
     */
    public function invalidate(array $documents): void
    {
        $connection = $this->connectionPool->getConnectionForTable(self::TABLE);

        foreach ($documents as $document) {
            $connection->update(self::TABLE, ['status' => DocumentStatus::Stale->value, 'tstamp' => time()], ['uid' => $document->uid]);
        }
    }

    private function getQueryBuilder(): QueryBuilder
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $queryBuilder->getRestrictions()->removeAll();

        return $queryBuilder;
    }
}
