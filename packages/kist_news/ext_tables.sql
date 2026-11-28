#
# tx_news_domain_model_news: event type (3), card layout and detail page
#
CREATE TABLE tx_news_domain_model_news (
	tx_kistnews_no_detail smallint(1) unsigned DEFAULT '0' NOT NULL,
	tx_kistnews_location text,
	tx_kistnews_event_startdate date DEFAULT NULL,
	tx_kistnews_event_enddate date DEFAULT NULL,
	tx_kistnews_event_starttime time DEFAULT NULL,
	tx_kistnews_event_endtime time DEFAULT NULL,
	tx_kistnews_layout varchar(255) DEFAULT '' NOT NULL
);
