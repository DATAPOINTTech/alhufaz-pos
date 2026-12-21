-- Run once after 20261217_admin_payments_reconciliation.sql.
-- Adds admin-maintained unit purchase cost and the products shown in the supplied catalogue image.

ALTER TABLE products
  ADD COLUMN purchase_price DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER price;

INSERT INTO products
  (category_id, sku_barcode, name, unit, price, purchase_price, stock_qty)
SELECT category_id, sku_barcode, name, 'KG', 0.00, 0.00, 0.00
FROM (
  SELECT (SELECT id FROM categories WHERE name = 'Animal feed') AS category_id,
         'UAP-BK-40' AS sku_barcode, 'Banola Khali 40 KG' AS name
  UNION ALL SELECT (SELECT id FROM categories WHERE name = 'Bran & by-products'),
         'UAP-CH-32', 'Choker 32 KG'
  UNION ALL SELECT (SELECT id FROM categories WHERE name = 'Bran & by-products'),
         'UAP-CH-34', 'Choker 34 KG'
  UNION ALL SELECT (SELECT id FROM categories WHERE name = 'Flour & meal'),
         'UAP-DAL-40', 'Dalya 40 KG'
  UNION ALL SELECT (SELECT id FROM categories WHERE name = 'Other'),
         'UAP-HILAL-26', 'Hilal 26'
  UNION ALL SELECT (SELECT id FROM categories WHERE name = 'Animal feed'),
         'UAP-KB-FEED', 'K.B Feed'
  UNION ALL SELECT (SELECT id FROM categories WHERE name = 'Animal feed'),
         'UAP-MAKAI-GULOTAN', 'Makai Gulotan'
) AS image_products
WHERE NOT EXISTS (
  SELECT 1 FROM products existing WHERE existing.sku_barcode = image_products.sku_barcode
);
