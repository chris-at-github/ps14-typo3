#
# tt_address: type field (0 = address, contact = contact person) and relations of the contact persons
#
CREATE TABLE tt_address (
	record_type varchar(100) DEFAULT '0' NOT NULL,
	tx_kistcontact_locations int(10) unsigned DEFAULT '0' NOT NULL,
	tx_kistcontact_continent int(10) unsigned DEFAULT '0' NOT NULL,
	tx_kistcontact_country int(10) unsigned DEFAULT '0' NOT NULL
);

#
# Postal code areas of a contact person (search by country and postal code)
#
CREATE TABLE tx_kistcontact_domain_model_location (
	zip varchar(255) DEFAULT '' NOT NULL,
	contact int(10) unsigned DEFAULT '0' NOT NULL,
	country int(10) unsigned DEFAULT '0' NOT NULL,
	product_line int(10) unsigned DEFAULT '0' NOT NULL,

	KEY search (country, zip),
	KEY contact (contact)
);

#
# sys_category: postal code check and description of the countries
#
CREATE TABLE sys_category (
	tx_kistcontact_zip_regex varchar(255) DEFAULT '' NOT NULL,
	tx_kistcontact_country_description text
);
