-- QC-039 回归后测试数据清理（指纹：created_at >= 2026-11-03，应用层表）
-- 保护：id=1 商品夹具链/fixture-app1/历史订单(<157)/框架 ims_users（uid=1 admin 不动）
DELETE FROM ims_cloud_application_version WHERE created_at >= '2026-11-03';
DELETE FROM ims_cloud_website_authorize  WHERE created_at >= '2026-11-03';
DELETE FROM ims_cloud_work_log           WHERE created_at >= '2026-11-03';
DELETE FROM ims_cloud_work_report        WHERE created_at >= '2026-11-03';
DELETE FROM ims_cloud_user_flow          WHERE created_at >= '2026-11-03';
DELETE FROM ims_cloud_goods_plan         WHERE created_at >= '2026-11-03';
DELETE FROM ims_cloud_goods_sku          WHERE created_at >= '2026-11-03';
DELETE FROM ims_cloud_goods              WHERE created_at >= '2026-11-03' AND id > 1;
DELETE FROM ims_cloud_order              WHERE created_at >= '2026-11-03';
DELETE FROM ims_cloud_website            WHERE created_at >= '2026-11-03';
DELETE FROM ims_cloud_work_order         WHERE created_at >= '2026-11-03';
DELETE FROM ims_cloud_developer          WHERE created_at >= '2026-11-03';
DELETE FROM ims_cloud_application        WHERE created_at >= '2026-11-03' AND id > 1;
DELETE FROM ims_cloud_users              WHERE created_at >= '2026-11-03';
DELETE FROM ims_mc_members               WHERE createtime >= UNIX_TIMESTAMP('2026-11-03');
-- 复核
SELECT 'cloud_users' t, COUNT(*) c FROM ims_cloud_users
UNION ALL SELECT 'cloud_order', COUNT(*) FROM ims_cloud_order
UNION ALL SELECT 'cloud_goods', COUNT(*) FROM ims_cloud_goods
UNION ALL SELECT 'cloud_goods_sku', COUNT(*) FROM ims_cloud_goods_sku
UNION ALL SELECT 'cloud_goods_plan', COUNT(*) FROM ims_cloud_goods_plan
UNION ALL SELECT 'cloud_application', COUNT(*) FROM ims_cloud_application
UNION ALL SELECT 'cloud_website', COUNT(*) FROM ims_cloud_website
UNION ALL SELECT 'cloud_work_order', COUNT(*) FROM ims_cloud_work_order
UNION ALL SELECT 'mc_members', COUNT(*) FROM ims_mc_members
UNION ALL SELECT 'testcode', COUNT(*) FROM ims_cloud_code WHERE code LIKE 'TESTCODE%';
