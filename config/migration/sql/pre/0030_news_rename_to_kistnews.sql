-- Pre (before the schema update): the fields of the v12 extension ps14_kist_news become fields of kist_news
-- (step 2.6). Renamed to the prefix tx_kistnews_ so that the schema update does not create empty ones.
-- Idempotent: IF EXISTS (MariaDB).
ALTER TABLE tx_news_domain_model_news
	RENAME COLUMN IF EXISTS tx_kist_news_no_detail TO tx_kistnews_no_detail,
	RENAME COLUMN IF EXISTS tx_kist_news_location TO tx_kistnews_location,
	RENAME COLUMN IF EXISTS tx_kist_news_event_startdate TO tx_kistnews_event_startdate,
	RENAME COLUMN IF EXISTS tx_kist_news_event_enddate TO tx_kistnews_event_enddate,
	RENAME COLUMN IF EXISTS tx_kist_news_event_starttime TO tx_kistnews_event_starttime,
	RENAME COLUMN IF EXISTS tx_kist_news_event_endtime TO tx_kistnews_event_endtime,
	RENAME COLUMN IF EXISTS tx_kist_news_layout TO tx_kistnews_layout;
