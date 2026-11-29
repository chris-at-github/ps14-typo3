<?php

declare(strict_types=1);

namespace Kist\Product\Evaluation;

/**
 * Decimal values of the charts: accepts the German notation (1.234,5) and stores a float (1234.5)
 */
final class FloatEvaluation
{
    public function evaluateFieldValue(mixed $value, string $isIn, bool &$set): float
    {
        $value = (string)$value;

        if (str_contains($value, ',')) {
            $value = (string)preg_replace('/[^\d,.-]/', '', $value);
            $value = str_replace(['.', ','], ['', '.'], $value);
        }

        return (float)$value;
    }

    /**
     * @param array{value?: mixed} $parameters
     */
    public function deevaluateFieldValue(array $parameters): float
    {
        return (float)($parameters['value'] ?? 0);
    }
}
