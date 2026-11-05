-- QC-040 重建容器后回归测试数据清理（指纹：created_at >= 2026-11-05）
-- 基线（QC-039 收口实测）：users=1 orders=6 goods=53 sku=1 plan=1 app=1 website=0 work_order=2 mc_members=14 testcode=4
DELETE FROM ims_cloud_application_version WHERE created_at >= '2026-11-05';
DELETE FROM ims_cloud_website_authorize  WHERE created_at >= '2026-11-05';
DELETE FROM ims_cloud_work_log           WHERE created_at >= '2026-11-05';
DELETE FROM ims_cloud_work_report        WHERE created_at >= '2026-11-05';
DELETE FROM ims_cloud_user_flow          WHERE created_at >= '2026-11-05';
DELETE FROM ims_cloud_goods_plan         WHERE created_at >= '2026-11-05';
DELETE FROM ims_cloud_goods_sku          WHERE created_at >= '2026-11-05';
DELETE FROM ims_cloud_goods              WHERE created_at >= '2026-11-05' AND id > 1;
DELETE FROM ims_cloud_order              WHERE created_at >= '2026-11-05';
DELETE FROM ims_cloud_website            WHERE created_at >= '2026-11-05';
DELETE FROM ims_cloud_work_order         WHERE created_at >= '2026-11-05';
DELETE FROM ims_cloud_developer          WHERE created_at >= '2026-11-05';
DELETE FROM ims_cloud_application        WHERE created_at >= '2026-11-05' AND id > 1;
DELETE FROM ims_cloud_users              WHERE created_at >= '2026-11-05';
DELETE FROM ims_mc_members               WHERE createtime >= UNIX_TIMESTAMP('2026-11-05');
-- 复核
SELECT 'users' t, COUNT(*) c FROM ims_cloud_users
UNION ALL SELECT 'orders', COUNT(*) FROM ims_cloud_order
UNION ALL SELECT 'goods', COUNT(*) FROM ims_cloud_goods
UNION ALL SELECT 'sku', COUNT(*) FROM ims_cloud_goods_sku
UNION ALL SELECT 'plan', COUNT(*) FROM ims_cloud_goods_plan
UNION ALL SELECT 'app', COUNT(*) FROM ims_cloud_application
UNION ALL SELECT 'website', COUNT(*) FROM ims_cloud_website
UNION ALL SELECT 'work_order', COUNT(*) FROM ims_cloud_work_order
UNION ALL SELECT 'mc_members', COUNT(*) FROM ims_mc_members
UNION ALL SELECT 'testcode', COUNT(*) FROM ims_cloud_code WHERE code LIKE 'TESTCODE%';
