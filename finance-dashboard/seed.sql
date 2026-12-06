USE finance_dashboard;

INSERT INTO categories (name, type, color, budget_amount) VALUES
  ('Gaji', 'income', '#16a979', NULL),
  ('Freelance', 'income', '#3b82f6', NULL),
  ('Investasi', 'income', '#8b5cf6', NULL),
  ('Makanan', 'expense', '#f97372', 2000000),
  ('Transportasi', 'expense', '#f59e0b', 1000000),
  ('Belanja', 'expense', '#ec4899', 1500000),
  ('Tagihan', 'expense', '#6366f1', 1200000),
  ('Hiburan', 'expense', '#14b8a6', 750000)
ON DUPLICATE KEY UPDATE color = VALUES(color), budget_amount = VALUES(budget_amount);

INSERT INTO savings (name, target_amount, saved_amount, target_date, color) VALUES
  ('Dana darurat', 20000000, 8500000, DATE_ADD(CURDATE(), INTERVAL 8 MONTH), '#6366f1'),
  ('Liburan akhir tahun', 10000000, 4200000, DATE_ADD(CURDATE(), INTERVAL 5 MONTH), '#f59e0b'),
  ('Laptop baru', 15000000, 6300000, DATE_ADD(CURDATE(), INTERVAL 3 MONTH), '#16a979');

INSERT INTO transactions (category_id, type, description, amount, transaction_date)
SELECT id, 'income', 'Gaji bulanan', 12500000, CURDATE()
FROM categories WHERE name = 'Gaji' AND type = 'income' LIMIT 1;

INSERT INTO transactions (category_id, type, description, amount, transaction_date)
SELECT id, 'income', 'Proyek desain freelance', 2500000, DATE_SUB(CURDATE(), INTERVAL 3 DAY)
FROM categories WHERE name = 'Freelance' AND type = 'income' LIMIT 1;

INSERT INTO transactions (category_id, type, description, amount, transaction_date)
SELECT id, 'expense', 'Belanja kebutuhan mingguan', 425000, DATE_SUB(CURDATE(), INTERVAL 1 DAY)
FROM categories WHERE name = 'Belanja' AND type = 'expense' LIMIT 1;

INSERT INTO transactions (category_id, type, description, amount, transaction_date)
SELECT id, 'expense', 'Makan siang', 85000, DATE_SUB(CURDATE(), INTERVAL 2 DAY)
FROM categories WHERE name = 'Makanan' AND type = 'expense' LIMIT 1;

INSERT INTO transactions (category_id, type, description, amount, transaction_date)
SELECT id, 'expense', 'Tagihan internet', 350000, DATE_SUB(CURDATE(), INTERVAL 4 DAY)
FROM categories WHERE name = 'Tagihan' AND type = 'expense' LIMIT 1;
