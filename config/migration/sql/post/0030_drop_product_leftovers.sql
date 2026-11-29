-- Post (after the wizards): leftovers of the v12 extensions "entity", "entity_product" and "chart" (step 2.4) that
-- kist_product does not take over: variants, attributes and configurator (no data, disabled in v12), backup tables
-- and fields without data or function (type field, parent, applications, accessories, files, teaser, content of
-- the chart values).
-- Idempotent: IF EXISTS (MariaDB).
DROP TABLE IF EXISTS tx_entityproduct_domain_model_attribute;
DROP TABLE IF EXISTS tx_entityproduct_domain_model_attributeoption;
DROP TABLE IF EXISTS tx_entityproduct_domain_model_attributevalue;
DROP TABLE IF EXISTS tx_entityproduct_domain_model_variant;
DROP TABLE IF EXISTS tx_entityproduct_product_accessories_mm;
DROP TABLE IF EXISTS tx_entityproduct_product_applications_mm;
DROP TABLE IF EXISTS tx_entityproduct_product_attribute_mm;
DROP TABLE IF EXISTS tx_entityproduct_product_configuratorfilter_attribute_mm;
DROP TABLE IF EXISTS tx_entityproduct_product_configuratorresult_attribute_mm;
DROP TABLE IF EXISTS tx_entityproduct_product_grouped_attribute_mm;
DROP TABLE IF EXISTS tx_entity_domain_model_entity_250226;
DROP TABLE IF EXISTS tx_entity_domain_model_entity_250303;
DROP TABLE IF EXISTS tx_chart_domain_model_value_220718;
ALTER TABLE tx_kistproduct_domain_model_product
	DROP COLUMN IF EXISTS tx_extbase_type,
	DROP COLUMN IF EXISTS parent,
	DROP COLUMN IF EXISTS applications,
	DROP COLUMN IF EXISTS accessories,
	DROP COLUMN IF EXISTS accesories_description,
	DROP COLUMN IF EXISTS files,
	DROP COLUMN IF EXISTS teaser,
	DROP COLUMN IF EXISTS show_configurator,
	DROP COLUMN IF EXISTS attributes,
	DROP COLUMN IF EXISTS variants,
	DROP COLUMN IF EXISTS configurator_filter_attributes,
	DROP COLUMN IF EXISTS configurator_result_attributes,
	DROP COLUMN IF EXISTS grouped_attributes;
ALTER TABLE tx_kistproduct_domain_model_chartvalue
	DROP COLUMN IF EXISTS content;
-- Image of the air consumption chart, saved by JavaScript in v12 (no longer needed)
ALTER TABLE tx_kistproduct_domain_model_product
	DROP COLUMN IF EXISTS air_consumption_fallback;
