<?php

declare(strict_types=1);

namespace Kist\News\Domain\Model;

use GeorgRinger\News\Domain\Model\NewsDefault;

/**
 * News of KIST (type 0) with card layout, location and event dates
 */
class News extends NewsDefault
{
    protected bool $noDetail = false;

    protected string $location = '';

    protected ?\DateTime $eventStartdate = null;

    protected ?\DateTime $eventEnddate = null;

    protected ?\DateTime $eventStarttime = null;

    protected ?\DateTime $eventEndtime = null;

    protected string $layout = '';

    public function isTypeEvent(): bool
    {
        return false;
    }

    public function isNoDetail(): bool
    {
        return $this->noDetail;
    }

    public function setNoDetail(bool $noDetail): void
    {
        $this->noDetail = $noDetail;
    }

    public function getLocation(): string
    {
        return $this->location;
    }

    public function setLocation(string $location): void
    {
        $this->location = $location;
    }

    public function getEventStartdate(): ?\DateTime
    {
        return $this->eventStartdate;
    }

    public function setEventStartdate(?\DateTime $eventStartdate): void
    {
        $this->eventStartdate = $eventStartdate;
    }

    public function getEventEnddate(): ?\DateTime
    {
        return $this->eventEnddate;
    }

    public function setEventEnddate(?\DateTime $eventEnddate): void
    {
        $this->eventEnddate = $eventEnddate;
    }

    public function getEventStarttime(): ?\DateTime
    {
        return $this->eventStarttime;
    }

    public function setEventStarttime(?\DateTime $eventStarttime): void
    {
        $this->eventStarttime = $eventStarttime;
    }

    public function getEventEndtime(): ?\DateTime
    {
        return $this->eventEndtime;
    }

    public function setEventEndtime(?\DateTime $eventEndtime): void
    {
        $this->eventEndtime = $eventEndtime;
    }

    public function getLayout(): string
    {
        return $this->layout;
    }

    public function setLayout(string $layout): void
    {
        $this->layout = $layout;
    }
}
