<?php

declare(strict_types=1);

namespace Kist\News\Service;

use Kist\News\Domain\Model\News;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Localization\DateFormatter;
use TYPO3\CMS\Core\Localization\Locale;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;

/**
 * Date of an event as in v12: single date, day range, date range, time or time range. The formats come from the
 * language file (placeholders :startday, :endday, :startmonth, :startyear, :startdate, :enddate, :starttime,
 * :endtime; "|" splits the output into lines).
 */
final readonly class EventDateFormatter
{
    /**
     * @return list<string>
     */
    public function format(News $event): array
    {
        $start = $event->getEventStartdate();

        if ($start === null) {
            return [''];
        }

        $locale = $this->getLocale();
        $dateFormatter = new DateFormatter();
        $datePattern = $this->translate('date.format.date');
        $end = $event->getEventEnddate();
        $components = [
            ':startday' => $start->format('d'),
            ':startmonth' => $dateFormatter->format($start, 'MMMM', $locale),
            ':startyear' => $start->format('Y'),
            ':startdate' => $dateFormatter->format($start, $datePattern, $locale),
            ':endday' => '',
            ':enddate' => '',
            ':starttime' => '',
            ':endtime' => '',
        ];
        $format = $this->translate('date.date');

        if ($end !== null) {
            $components[':endday'] = $end->format('d');
            $components[':enddate'] = $dateFormatter->format($end, $datePattern, $locale);

            // Same month: "22. - 24. Oktober 2026", otherwise "22. Oktober 2026 - 24. November 2026"
            $format = $start->format('mY') === $end->format('mY')
                ? $this->translate('date.day-range')
                : $this->translate('date.date-range');
        } elseif ($event->getEventStarttime() !== null) {
            $timeFormat = $this->translate('date.format.time');
            $components[':starttime'] = $event->getEventStarttime()->format($timeFormat);

            if ($event->getEventEndtime() !== null) {
                $components[':endtime'] = $event->getEventEndtime()->format($timeFormat);
                $format = $this->translate('date.time-range');
            } else {
                $format = $this->translate('date.time');
            }
        }

        return explode('|', strtr($format, $components));
    }

    private function translate(string $key): string
    {
        return (string)LocalizationUtility::translate($key, 'KistNews');
    }

    private function getLocale(): Locale|string
    {
        $request = $GLOBALS['TYPO3_REQUEST'] ?? null;
        $language = $request instanceof ServerRequestInterface ? $request->getAttribute('language') : null;

        return $language instanceof SiteLanguage ? $language->getLocale() : 'de-DE';
    }
}
