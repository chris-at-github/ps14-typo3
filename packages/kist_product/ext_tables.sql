#
# Products (v12: tx_entity_domain_model_entity of the extensions "entity" and "entity_product")
#
CREATE TABLE tx_kistproduct_domain_model_product (
	title varchar(255) DEFAULT '' NOT NULL,
	subtitle text,
	slug varchar(1024) DEFAULT '' NOT NULL,
	layout varchar(100) DEFAULT '' NOT NULL,
	variant_title varchar(255) DEFAULT '' NOT NULL,
	master_category int(11) DEFAULT '0' NOT NULL,
	categories int(11) unsigned DEFAULT '0' NOT NULL,
	image int(11) unsigned DEFAULT '0' NOT NULL,
	media int(11) unsigned DEFAULT '0' NOT NULL,
	media_preview int(11) unsigned DEFAULT '0' NOT NULL,
	technical_drawings int(11) unsigned DEFAULT '0' NOT NULL,
	short_description text,
	long_description text,
	technical_data text,
	system_installation_media int(11) unsigned DEFAULT '0' NOT NULL,
	system_installation_legend int(11) unsigned DEFAULT '0' NOT NULL,
	technical_features int(11) unsigned DEFAULT '0' NOT NULL,
	technical_features_description text,
	options text,
	related int(11) unsigned DEFAULT '0' NOT NULL,
	key_facts int(11) unsigned DEFAULT '0' NOT NULL,
	technology int(11) unsigned DEFAULT '0' NOT NULL,
	chart int(11) unsigned DEFAULT '0' NOT NULL,
	chart_values int(11) unsigned DEFAULT '0' NOT NULL,
	air_consumption_data text,
	air_consumption_media int(11) unsigned DEFAULT '0' NOT NULL,
	meta_description text,
	seo_title varchar(255) DEFAULT '' NOT NULL,
	canonical_url varchar(255) DEFAULT '' NOT NULL,
	no_index smallint(5) unsigned DEFAULT '0' NOT NULL,
	no_follow smallint(5) unsigned DEFAULT '0' NOT NULL,
	sitemap_change_frequency varchar(10) DEFAULT '' NOT NULL,
	sitemap_priority decimal(2,1) DEFAULT '0.5' NOT NULL,
	og_title varchar(255) DEFAULT '' NOT NULL,
	og_description text,
	og_image int(11) unsigned DEFAULT '0' NOT NULL,
	twitter_title varchar(255) DEFAULT '' NOT NULL,
	twitter_description text,
	twitter_image int(11) unsigned DEFAULT '0' NOT NULL,
	twitter_card varchar(50) DEFAULT '' NOT NULL,
	token varchar(255) DEFAULT '' NOT NULL
);

#
# Key facts: selected at products (MM) or inline at the content element "kistproduct_keyfacts" (content)
#
CREATE TABLE tx_kistproduct_domain_model_keyfact (
	title varchar(255) DEFAULT '' NOT NULL,
	description text,
	content int(11) unsigned DEFAULT '0' NOT NULL,
	token varchar(255) DEFAULT '' NOT NULL
);

#
# Technical features of a product (v12: Elements "technical_features")
#
CREATE TABLE tx_kistproduct_domain_model_feature (
	product int(11) unsigned DEFAULT '0' NOT NULL,
	title varchar(255) DEFAULT '' NOT NULL,
	description text,
	media int(11) unsigned DEFAULT '0' NOT NULL,

	KEY product (product)
);

#
# Legend of the system installation of a product (v12: Elements "system_installation_legend")
#
CREATE TABLE tx_kistproduct_domain_model_legend (
	product int(11) unsigned DEFAULT '0' NOT NULL,
	title varchar(255) DEFAULT '' NOT NULL,

	KEY product (product)
);

#
# Charts (v12: extension "chart"), their datasets and the values of a product
#
CREATE TABLE tx_kistproduct_domain_model_chart (
	title varchar(255) DEFAULT '' NOT NULL,
	alternative_title varchar(255) DEFAULT '' NOT NULL,
	description text,
	label_axis_x varchar(255) DEFAULT '' NOT NULL,
	unit_axis_x varchar(50) DEFAULT '' NOT NULL,
	data_type_axis_x varchar(50) DEFAULT '' NOT NULL,
	label_axis_y varchar(255) DEFAULT '' NOT NULL,
	unit_axis_y varchar(50) DEFAULT '' NOT NULL,
	data_type_axis_y varchar(50) DEFAULT '' NOT NULL,
	dataset_title varchar(255) DEFAULT '' NOT NULL,
	datasets int(11) unsigned DEFAULT '0' NOT NULL
);

CREATE TABLE tx_kistproduct_domain_model_dataset (
	chart int(11) unsigned DEFAULT '0' NOT NULL,
	title varchar(255) DEFAULT '' NOT NULL,
	color varchar(10) DEFAULT '' NOT NULL
);

CREATE TABLE tx_kistproduct_domain_model_chartvalue (
	product int(11) DEFAULT '0' NOT NULL,
	title varchar(255) DEFAULT '' NOT NULL,
	pi_flexform text
);

#
# Detail page of the products of a main category
#
CREATE TABLE sys_category (
	tx_kistproduct_page int(11) DEFAULT '0' NOT NULL
);

#
# Key facts of the content element "kistproduct_keyfacts"
#
CREATE TABLE tt_content (
	tx_kistproduct_keyfacts int(11) unsigned DEFAULT '0' NOT NULL
);
