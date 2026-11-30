<?php

declare(strict_types=1);

namespace Kist\Pdf\Service;

use Kist\Pdf\Configuration\PdfConfiguration;
use TYPO3\CMS\Core\Registry;

/**
 * Counts the generations per hour, day and month (sys_registry): every generation costs credits
 */
final readonly class BudgetService
{
    private const string NAMESPACE = 'kist_pdf';
    private const string KEY = 'budget';

    public function __construct(
        private Registry $registry,
    ) {}

    public function isExceeded(PdfConfiguration $configuration): bool
    {
        $counts = $this->getCounts();

        return $counts['hourCount'] >= $configuration->budgetPerHour || $counts['dayCount'] >= $configuration->budgetPerDay;
    }

    public function register(): void
    {
        $counts = $this->getCounts();
        $counts['hourCount']++;
        $counts['dayCount']++;
        $counts['monthCount']++;

        $this->registry->set(self::NAMESPACE, self::KEY, $counts);
    }

    /**
     * @return array{hour: string, hourCount: int, day: string, dayCount: int, month: string, monthCount: int}
     */
    public function getCounts(): array
    {
        $stored = $this->registry->get(self::NAMESPACE, self::KEY, []);
        $stored = is_array($stored) ? $stored : [];
        $hour = date('YmdH');
        $day = date('Ymd');
        $month = date('Ym');

        return [
            'hour' => $hour,
            'hourCount' => ($stored['hour'] ?? '') === $hour ? (int)($stored['hourCount'] ?? 0) : 0,
            'day' => $day,
            'dayCount' => ($stored['day'] ?? '') === $day ? (int)($stored['dayCount'] ?? 0) : 0,
            'month' => $month,
            'monthCount' => ($stored['month'] ?? '') === $month ? (int)($stored['monthCount'] ?? 0) : 0,
        ];
    }
}
