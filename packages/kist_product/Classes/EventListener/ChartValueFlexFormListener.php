<?php

declare(strict_types=1);

namespace Kist\Product\EventListener;

use Kist\Product\Domain\Model\ChartValue;
use Kist\Product\Evaluation\FloatEvaluation;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Configuration\Event\AfterFlexFormDataStructureIdentifierInitializedEvent;
use TYPO3\CMS\Core\Configuration\Event\BeforeFlexFormDataStructureParsedEvent;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;

/**
 * Builds the data structure of a chart value (tx_kistproduct_domain_model_chartvalue.pi_flexform) per chart: one field
 * for the x axis and one field per dataset of the chart of the product ("dataset<uid>"). Sheet and x axis field
 * (options, valueAxisX) are those of v12; the dataset fields were renamed by kistProduct_chartValueFieldMigration.
 */
final readonly class ChartValueFlexFormListener
{
    private const string TABLE = 'tx_kistproduct_domain_model_chartvalue';
    private const string FIELD = 'pi_flexform';
    private const string IDENTIFIER_TYPE = 'kistproduct-chart-value';

    public function __construct(
        private ConnectionPool $connectionPool,
    ) {}

    #[AsEventListener(identifier: 'kistproduct/chart-value-flexform-identifier')]
    public function setIdentifier(AfterFlexFormDataStructureIdentifierInitializedEvent $event): void
    {
        if ($event->getTableName() !== self::TABLE || $event->getFieldName() !== self::FIELD) {
            return;
        }

        $event->setIdentifier([
            'type' => self::IDENTIFIER_TYPE,
            'tableName' => self::TABLE,
            'fieldName' => self::FIELD,
            'chart' => $this->getChartUid($event->getRow()),
        ]);
    }

    #[AsEventListener(identifier: 'kistproduct/chart-value-flexform-data-structure')]
    public function setDataStructure(BeforeFlexFormDataStructureParsedEvent $event): void
    {
        $identifier = $event->getIdentifier();

        if (($identifier['type'] ?? '') !== self::IDENTIFIER_TYPE) {
            return;
        }

        $event->setDataStructure($this->getDataStructure((int)($identifier['chart'] ?? 0)));
    }

    /**
     * @param array<string, mixed> $row
     */
    private function getChartUid(array $row): int
    {
        // FormEngine passes relations of new inline records as array or as "table_uid" string
        $product = $row['product'] ?? 0;
        $productUid = is_array($product) ? (int)reset($product) : (int)preg_replace('/^\D+_/', '', (string)$product);

        if ($productUid <= 0) {
            return 0;
        }

        $record = BackendUtility::getRecord('tx_kistproduct_domain_model_product', $productUid, 'chart');

        return (int)($record['chart'] ?? 0);
    }

    /**
     * @return array<string, mixed>
     */
    private function getDataStructure(int $chartUid): array
    {
        $elements = [];
        $chart = $chartUid > 0
            ? BackendUtility::getRecord('tx_kistproduct_domain_model_chart', $chartUid, 'label_axis_x, data_type_axis_x, data_type_axis_y')
            : null;

        if (is_array($chart)) {
            $elements['valueAxisX'] = [
                'label' => (string)$chart['label_axis_x'],
                'config' => $this->getFieldConfiguration((string)$chart['data_type_axis_x']),
            ];

            foreach ($this->getDatasets($chartUid) as $dataset) {
                $elements[ChartValue::DATASET_FIELD_PREFIX . $dataset['uid']] = [
                    'label' => (string)$dataset['title'],
                    'config' => $this->getFieldConfiguration((string)$chart['data_type_axis_y']),
                ];
            }
        }

        return [
            'sheets' => [
                'options' => [
                    'ROOT' => [
                        'type' => 'array',
                        'el' => $elements,
                    ],
                ],
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getDatasets(int $chartUid): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('tx_kistproduct_domain_model_dataset');
        $queryBuilder->getRestrictions()->removeAll()->add(new DeletedRestriction());

        return $queryBuilder
            ->select('uid', 'title')
            ->from('tx_kistproduct_domain_model_dataset')
            ->where(
                $queryBuilder->expr()->eq('chart', $queryBuilder->createNamedParameter($chartUid, Connection::PARAM_INT)),
            )
            ->orderBy('sorting')
            ->executeQuery()
            ->fetchAllAssociative();
    }

    /**
     * @return array<string, mixed>
     */
    private function getFieldConfiguration(string $dataType): array
    {
        return match ($dataType) {
            'int' => ['type' => 'number', 'size' => 40],
            'float' => ['type' => 'input', 'size' => 40, 'eval' => FloatEvaluation::class],
            default => ['type' => 'input', 'size' => 40, 'eval' => 'trim'],
        };
    }
}
