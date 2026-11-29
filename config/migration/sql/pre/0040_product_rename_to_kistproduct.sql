-- Pre (before the schema update): the v12 extensions "entity", "entity_product" and "chart" become kist_product
-- (step 2.4). Tables and fields are renamed to the prefix tx_kistproduct_ so that the schema update does not create
-- empty ones and the products, key facts and chart values are kept. References to the old table names
-- (sys_file_reference, sys_category_record_mm, be_groups) are changed by wizards.
-- Idempotent: IF EXISTS (MariaDB).
RENAME TABLE IF EXISTS tx_entity_domain_model_entity TO tx_kistproduct_domain_model_product;
RENAME TABLE IF EXISTS tx_entityproduct_domain_model_keyfact TO tx_kistproduct_domain_model_keyfact;
RENAME TABLE IF EXISTS tx_chart_domain_model_chart TO tx_kistproduct_domain_model_chart;
RENAME TABLE IF EXISTS tx_chart_domain_model_dataset TO tx_kistproduct_domain_model_dataset;
RENAME TABLE IF EXISTS tx_chart_domain_model_value TO tx_kistproduct_domain_model_chartvalue;
RENAME TABLE IF EXISTS tx_entity_entity_entity_mm TO tx_kistproduct_product_related_mm;
RENAME TABLE IF EXISTS tx_entityproduct_product_keyfact_mm TO tx_kistproduct_product_keyfact_mm;
ALTER TABLE tx_kistproduct_domain_model_product
	RENAME COLUMN IF EXISTS tx_chart_chart TO chart,
	RENAME COLUMN IF EXISTS tx_chart_values TO chart_values;
ALTER TABLE tx_kistproduct_domain_model_chartvalue
	RENAME COLUMN IF EXISTS tx_entityproduct_product TO product;
ALTER TABLE sys_category
	RENAME COLUMN IF EXISTS tx_entity_page TO tx_kistproduct_page;
ALTER TABLE tt_content
	RENAME COLUMN IF EXISTS tx_entityproduct_keyfacts TO tx_kistproduct_keyfacts;
