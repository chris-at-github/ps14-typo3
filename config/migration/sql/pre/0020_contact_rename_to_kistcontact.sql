-- Pre (before the schema update): the v12 extension "contact" becomes kist_contact (step 2.5). Table and fields
-- are renamed to the prefix tx_kistcontact_ so that the schema update does not create empty ones and the
-- 108,039 postal code areas are kept. tt_address.tx_contact_product_line is not taken over (post SQL).
-- Idempotent: IF EXISTS (MariaDB).
RENAME TABLE IF EXISTS tx_contact_domain_model_location TO tx_kistcontact_domain_model_location;
ALTER TABLE tt_address
	RENAME COLUMN IF EXISTS tx_contact_locations TO tx_kistcontact_locations,
	RENAME COLUMN IF EXISTS tx_contact_continent TO tx_kistcontact_continent,
	RENAME COLUMN IF EXISTS tx_contact_country TO tx_kistcontact_country;
ALTER TABLE sys_category
	RENAME COLUMN IF EXISTS tx_contact_zip_regex TO tx_kistcontact_zip_regex,
	RENAME COLUMN IF EXISTS tx_contact_country_description TO tx_kistcontact_country_description;
