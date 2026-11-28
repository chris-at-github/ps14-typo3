-- Post (after the wizards): leftovers of the v12 extension "contact" (step 2.5) that kist_contact does not take
-- over: backup tables of former imports and tt_address.tx_contact_product_line (neither in the v12 TCA nor SQL).
-- Idempotent: IF EXISTS (MariaDB).
DROP TABLE IF EXISTS tx_contact_domain_model_location_221117;
DROP TABLE IF EXISTS tx_contact_domain_model_location_250417;
DROP TABLE IF EXISTS tx_contact_domain_model_location_260224;
ALTER TABLE tt_address DROP COLUMN IF EXISTS tx_contact_product_line;
