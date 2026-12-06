-- Menambahkan anggaran bulanan ke tabel categories.
-- Jalankan sekali dari folder finance-dashboard:
--   mysql -u root finance_dashboard < migrations/001_add_category_budget.sql
-- Skrip ini aman dijalankan ulang: kolom tidak ditambahkan dua kali.

USE finance_dashboard;

SET @column_exists = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'categories'
    AND COLUMN_NAME = 'budget_amount'
);

SET @statement = IF(
  @column_exists = 0,
  'ALTER TABLE categories ADD COLUMN budget_amount DECIMAL(15, 2) UNSIGNED NULL DEFAULT NULL AFTER color',
  'SELECT ''Kolom budget_amount sudah tersedia.'' AS info'
);

PREPARE migration_statement FROM @statement;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;
