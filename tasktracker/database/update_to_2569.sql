-- ================================================================
-- อัปเดตปีงบประมาณเป็น 2569
-- ================================================================

-- 1. ปีงบประมาณปัจจุบันใน settings
UPDATE `settings` SET `setting_value` = '2569' WHERE `setting_key` = 'current_fiscal_year';

-- 2. โครงการทั้งหมด
UPDATE `projects` SET `fiscal_year` = 2569 WHERE `is_deleted` = 0;

-- 3. budget_items
UPDATE `budget_items` SET `fiscal_year` = 2569;

-- 4. ตรวจสอบผล
SELECT 'settings' as tbl, setting_value as fiscal_year FROM settings WHERE setting_key = 'current_fiscal_year'
UNION ALL
SELECT 'projects', COUNT(*) FROM projects WHERE fiscal_year = 2569 AND is_deleted = 0
UNION ALL
SELECT 'budget_items', COUNT(*) FROM budget_items WHERE fiscal_year = 2569;
