#
# Stored PDF of a page (one record per page, language and path)
#
CREATE TABLE tx_kistpdf_document (
	language int(11) DEFAULT '0' NOT NULL,
	path varchar(2048) DEFAULT '' NOT NULL,
	identifier varchar(64) DEFAULT '' NOT NULL,
	fingerprint varchar(64) DEFAULT '' NOT NULL,
	status varchar(16) DEFAULT 'current' NOT NULL,
	source varchar(16) DEFAULT 'generated' NOT NULL,
	file_size int(11) unsigned DEFAULT '0' NOT NULL,
	generated_at int(11) unsigned DEFAULT '0' NOT NULL,
	delivered_at int(11) unsigned DEFAULT '0' NOT NULL,
	attempted_at int(11) unsigned DEFAULT '0' NOT NULL,
	generation_count int(11) unsigned DEFAULT '0' NOT NULL,
	message text,

	KEY identifier (identifier, deleted)
);
