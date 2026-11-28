<?php

declare(strict_types=1);

use GeorgRinger\News\Domain\Model\News as BaseNews;
use Kist\News\Domain\Model\Event;
use Kist\News\Domain\Model\News;

return [
    BaseNews::class => [
        'subclasses' => [
            0 => News::class,
            3 => Event::class,
        ],
    ],
    News::class => [
        'tableName' => 'tx_news_domain_model_news',
        'recordType' => 0,
        'properties' => [
            'noDetail' => ['fieldName' => 'tx_kistnews_no_detail'],
            'location' => ['fieldName' => 'tx_kistnews_location'],
            'eventStartdate' => ['fieldName' => 'tx_kistnews_event_startdate'],
            'eventEnddate' => ['fieldName' => 'tx_kistnews_event_enddate'],
            'eventStarttime' => ['fieldName' => 'tx_kistnews_event_starttime'],
            'eventEndtime' => ['fieldName' => 'tx_kistnews_event_endtime'],
            'layout' => ['fieldName' => 'tx_kistnews_layout'],
        ],
    ],
    Event::class => [
        'tableName' => 'tx_news_domain_model_news',
        'recordType' => 3,
        'properties' => [
            'noDetail' => ['fieldName' => 'tx_kistnews_no_detail'],
            'location' => ['fieldName' => 'tx_kistnews_location'],
            'eventStartdate' => ['fieldName' => 'tx_kistnews_event_startdate'],
            'eventEnddate' => ['fieldName' => 'tx_kistnews_event_enddate'],
            'eventStarttime' => ['fieldName' => 'tx_kistnews_event_starttime'],
            'eventEndtime' => ['fieldName' => 'tx_kistnews_event_endtime'],
            'layout' => ['fieldName' => 'tx_kistnews_layout'],
        ],
    ],
];
