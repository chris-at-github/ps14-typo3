<?php

declare(strict_types=1);

namespace Kist\News\Domain\Model;

use Kist\News\Service\EventDateFormatter;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Event (news type 3): formatted date range for the cards
 */
class Event extends News
{
    #[\Override]
    public function isTypeEvent(): bool
    {
        return true;
    }

    /**
     * Date of the event split into lines ("|" in the format of the language file), e.g. ["22. - 24. Oktober 2026"]
     *
     * @return list<string>
     */
    public function getFormattedEventDate(): array
    {
        return GeneralUtility::makeInstance(EventDateFormatter::class)->format($this);
    }
}
