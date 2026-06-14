-- TecDoc Q1 2019 — PostgreSQL schema
-- Converted from the original MySQL db.sql

CREATE TABLE suppliers (
  id SERIAL,
  "internalID" INT,
  "MatchCode" VARCHAR(255),
  "NbrOfArticles" INT,
  "HasNewVersionArticles" BOOLEAN,
  "Description" TEXT
);

CREATE TABLE manufacturers (
  id SERIAL,
  "Matchcode" VARCHAR(255),
  "IsVGL" BOOLEAN,
  "Description" VARCHAR(255),
  "IsPassengerCar" BOOLEAN,
  "IsCommercialVehicle" BOOLEAN,
  "IsEngine" BOOLEAN,
  "IsMotorbike" BOOLEAN,
  "IsAxle" BOOLEAN,
  "IsTransporter" BOOLEAN,
  "IsCVManufacturerID" BOOLEAN,
  "CanBeDisplayed" BOOLEAN
);

CREATE TABLE models (
  id SERIAL,
  "ManufacturerId" INT,
  "From" DATE,
  "To" DATE,
  "Description" TEXT,
  "CanBeDisplayed" BOOLEAN,
  "IsPassengerCar" BOOLEAN,
  "IsCommercialVehicle" BOOLEAN,
  "IsEngine" BOOLEAN,
  "IsMotorbike" BOOLEAN,
  "IsAxle" BOOLEAN,
  "IsTransporter" BOOLEAN,
  "IsCVManufacturerID" BOOLEAN,
  "HasLink" BOOLEAN,
  "IsValidForCurrentCountry" BOOLEAN
);

CREATE TABLE passengercars (
  id SERIAL,
  "InternalID" INT,
  "Model" INT,
  "ManufacturerMatchcode" VARCHAR(255),
  "ManufacturerId" INT,
  "From" DATE,
  "To" DATE,
  "Description" TEXT,
  "FullDescription" VARCHAR(255),
  "CanBeDisplayed" BOOLEAN
);

CREATE TABLE engines (
  id SERIAL,
  "InternalID" INT,
  "manufacturer" INT,
  "SalesDescription" TEXT,
  "HasLinkitem" BOOLEAN,
  "Description" TEXT,
  "From" DATE,
  "To" DATE,
  "CanBeDisplayed" BOOLEAN
);

CREATE TABLE products (
  ID SERIAL,
  "internalID" INT,
  "NormalizedDescription" VARCHAR(255),
  "AssemblyGroupDescription" VARCHAR(255),
  "UsageDescription" VARCHAR(255),
  "Description" VARCHAR(255)
);

CREATE TABLE search_trees (
  tree_id SMALLINT,
  node_id INT,
  parent_node_id INT,
  "Description" VARCHAR(255)
);

CREATE TABLE articles (
  id SERIAL,
  "DataSupplierArticleNumber" VARCHAR(255),
  "Supplier" INT,
  "CurrentProduct" INT,
  "NormalizedDescription" TEXT,
  "HasLinkitems" BOOLEAN,
  "HasPassengerCar" BOOLEAN,
  "HasCommercialVehicle" BOOLEAN,
  "HasMotorbike" BOOLEAN,
  "HasEngine" BOOLEAN,
  "HasAxle" BOOLEAN,
  "HasCVManuID" BOOLEAN,
  "LotSize1" INT,
  "LotSize2" INT,
  "FlagMaterialCertification" BOOLEAN,
  "FlagSelfServicePacking" BOOLEAN,
  "FlagRemanufactured" BOOLEAN,
  "FlagAccessory" BOOLEAN,
  "IsPseudoArticle" BOOLEAN,
  "IsValid" BOOLEAN,
  "Description" TEXT,
  "ArticleStateAttributeGroup" VARCHAR(255),
  "ArticleStateAttributeType" VARCHAR(255),
  "ArticleStateDisplayTitle" VARCHAR(255),
  "ArticleStateDisplayValue" VARCHAR(255),
  "PackingUnit" INT,
  "QuantityPerPackingUnit" INT
);

CREATE TABLE article_oe_numbers (
  "article_id" INT,
  "OENbr" VARCHAR(255),
  "IsAdditive" BOOLEAN,
  "Manufacturer" INT,
  "ReferenceInformation" TEXT
);

CREATE TABLE articles_linkages (
  item_type SMALLINT,
  item INT,
  "product" INT,
  "supplier" INT,
  article VARCHAR(30),
  "universal" BOOLEAN,
  linkages_attributes TEXT
);

CREATE TABLE tree_node_products (
  "itemId" INT,
  tree_id SMALLINT,
  parent_node_id INT,
  node_id INT,
  "product_id" INT,
  valid_state INT
);

CREATE TABLE items_atributes (
  "item_id" INT,
  "AttributeGroup" VARCHAR(255),
  "AttributeType" VARCHAR(255),
  "DisplayTitle" VARCHAR(255),
  "DisplayValue" VARCHAR(255),
  "IsPassengerCar" BOOLEAN,
  "IsCommercialVehicle" BOOLEAN,
  "IsEngine" BOOLEAN,
  "IsMotorbike" BOOLEAN,
  "IsAxle" BOOLEAN,
  "IsTransporter" BOOLEAN,
  "IsCVManufacturerID" BOOLEAN,
  "HasLink" BOOLEAN,
  "IsValidForCurrentCountry" BOOLEAN,
  "ParentLinkitem" INT,
  "LinkitemType" VARCHAR(255),
  "CanBeDisplayed" BOOLEAN
);

CREATE TABLE article_attributes (
  "article_id" INT,
  "attribute_id" SMALLINT,
  "AttributeInformationType" VARCHAR(255),
  "DisplayTitle" VARCHAR(255),
  "DisplayValue" VARCHAR(255),
  "ShowImmediately" BOOLEAN,
  "AttributeType" VARCHAR(255)
);

CREATE TABLE article_cross_list (
  "article_id" INT,
  "supplier" INT,
  "Article" VARCHAR(255)
);

CREATE TABLE article_utility_numbers (
  "article_id" INT,
  "UtilityNo" TEXT,
  "ShowImmediately" BOOLEAN
);

CREATE TABLE article_ea_numbers (
  "article_id" INT,
  "EAN" VARCHAR(255)
);

CREATE TABLE article_informations (
  "article_id" INT,
  "InformationText" TEXT,
  "ShowImmediately" BOOLEAN,
  "InformationType" VARCHAR(255),
  "InformationTypeKey" INT
);

CREATE TABLE article_mediainformation (
  "article_id" INT,
  "DocumentType" VARCHAR(255),
  "AdditionalDescription" TEXT,
  "ShowImmediately" BOOLEAN,
  "TecdocHyperlinkName" VARCHAR(255),
  "TopmotiveHyperlinkName" VARCHAR(255),
  "NormedDescriptionID" INT,
  "DocumentName" VARCHAR(255),
  "PictureName" VARCHAR(255),
  "Description" TEXT
);

CREATE TABLE article_parts_list (
  "article_id" INT,
  "Article" VARCHAR(255),
  "Supplier" INT,
  "SequenceID" INT,
  "Quantity" NUMERIC(10,2)
);

CREATE TABLE article_accessory_lists (
  "article_id" INT,
  "Article" VARCHAR(255),
  "Supplier" INT,
  "Quantity" NUMERIC(10,2),
  "Description" TEXT
);

CREATE TABLE article_accessory_list_parents (
  "article_id" INT,
  "ArticleParentNbr" VARCHAR(255),
  "Supplier" INT
);

CREATE TABLE article_replace_numbers (
  "article_id" INT,
  "ReplaceNbr" VARCHAR(255),
  "Supplier" INT
);

CREATE TABLE article_new_numbers (
  "article_id" INT,
  "NewNbr" VARCHAR(255),
  "Supplier" INT
);

CREATE TABLE article_parts_list_parents (
  "article_id" INT,
  "ArticleParentNbr" VARCHAR(255),
  "Supplier" INT
);

CREATE TABLE countries (
  "CountryCode" VARCHAR(255),
  "CurrencyCode" VARCHAR(255),
  "IsGroup" BOOLEAN,
  "IsoCode2" VARCHAR(255),
  "IsoCode3" VARCHAR(255),
  "IsoCodeNo" INT,
  "Description" TEXT
);

-- Performance indexes
CREATE INDEX idx_manufacturers_id ON manufacturers(id);
CREATE INDEX idx_models_manufacturer ON models("ManufacturerId");
CREATE INDEX idx_passengercars_model ON passengercars("Model");
CREATE INDEX idx_passengercars_internal ON passengercars("InternalID");
CREATE INDEX idx_articles_supplier_number ON articles("Supplier", "DataSupplierArticleNumber");
CREATE INDEX idx_articles_valid ON articles("IsValid");
CREATE INDEX idx_articles_product ON articles("CurrentProduct");
CREATE INDEX idx_articles_linkages_item ON articles_linkages("item");
CREATE INDEX idx_articles_linkages_product ON articles_linkages("product");
CREATE INDEX idx_articles_linkages_supplier ON articles_linkages("supplier");
CREATE INDEX idx_tree_node_products_item ON tree_node_products("itemId");
CREATE INDEX idx_tree_node_products_tree ON tree_node_products(tree_id);
CREATE INDEX idx_article_oe_numbers_manufacturer ON article_oe_numbers("Manufacturer", "OENbr");
CREATE INDEX idx_items_atributes_pcid ON items_atributes("item_id");
CREATE INDEX idx_search_trees_tree_node ON search_trees(tree_id, node_id);
CREATE INDEX idx_suppliers_international ON suppliers("internalID");
