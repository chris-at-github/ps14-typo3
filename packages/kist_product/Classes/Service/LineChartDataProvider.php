<?php

declare(strict_types=1);

namespace Kist\Product\Service;

use Kist\Product\Domain\Model\Chart;
use Kist\Product\Domain\Model\ChartValue;
use TYPO3\CMS\Core\Service\FlexFormService;

/**
 * Prepares a chart and the values of a product for Chart.js (xna.settings.charts[…].data, see modules/chart.js)
 */
final readonly class LineChartDataProvider
{
    public function __construct(
        private FlexFormService $flexFormService,
    ) {}

    /**
     * @param iterable<ChartValue> $values
     * @return array{object: Chart, configuration: array<string, mixed>}
     */
    public function provide(Chart $chart, iterable $values): array
    {
        // array_values: an ObjectStorage keeps its hash keys, the labels would become a JSON object instead of a list
        $values = array_map(
            fn(ChartValue $value): array => $this->flexFormService->convertFlexFormContentToArray($value->getPiFlexform()),
            array_values([...$values]),
        );

        return [
            'object' => $chart,
            'configuration' => [
                'axis' => [
                    'x' => [
                        'label' => $chart->getLabelAxisX(),
                        'unit' => $chart->getUnitAxisX(),
                    ],
                    'y' => [
                        'label' => $chart->getLabelAxisY(),
                        'unit' => $chart->getUnitAxisY(),
                    ],
                ],
                'labels' => array_map(static fn(array $value): mixed => $value['valueAxisX'] ?? null, $values),
                'datasets' => $this->getDatasets($chart, $values),
            ],
        ];
    }

    /**
     * @param list<array<string|int, mixed>> $values
     * @return list<array<string, mixed>>
     */
    private function getDatasets(Chart $chart, array $values): array
    {
        $datasets = [];

        foreach ($chart->getDatasets() as $dataset) {
            // The values are stored per uid of the dataset in the default language
            $field = ChartValue::DATASET_FIELD_PREFIX . $dataset->getUid();
            $data = [];

            foreach ($values as $value) {
                if (isset($value[$field])) {
                    $data[] = round((float)$value[$field], 2);
                }
            }

            $datasets[] = [
                'label' => $dataset->getTitle(),
                'data' => $data,
                'fill' => false,
                'radius' => 0,
                'borderWidth' => 1.5,
                'borderColor' => $dataset->getColor(),
                'backgroundColor' => $dataset->getColor(),
            ];
        }

        return $datasets;
    }
}
