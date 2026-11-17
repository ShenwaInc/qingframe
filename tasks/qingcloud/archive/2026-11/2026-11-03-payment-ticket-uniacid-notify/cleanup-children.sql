-- 子表盘点 + 框架用户身份确认
SELECT 'fw_user_min_uid' k, MIN(uid) v FROM ims_users WHERE joindate >= '2026-11-03'
UNION ALL SELECT 'fw_user_uids', GROUP_CONCAT(uid) FROM ims_users WHERE joindate >= '2026-11-03'
UNION ALL SELECT 'app_version', COUNT(*) FROM ims_cloud_application_version WHERE created_at >= '2026-11-03'
UNION ALL SELECT 'site_authorize', COUNT(*) FROM ims_cloud_website_authorize WHERE created_at >= '2026-11-03'
UNION ALL SELECT 'user_bundle', COUNT(*) FROM ims_cloud_user_bundle WHERE created_at >= '2026-11-03'
UNION ALL SELECT 'work_log', COUNT(*) FROM ims_cloud_work_log WHERE created_at >= '2026-11-03'
UNION ALL SELECT 'work_report', COUNT(*) FROM ims_cloud_work_report WHERE created_at >= '2026-11-03'
UNION ALL SELECT 'website_today_ids', GROUP_CONCAT(id) FROM ims_cloud_website WHERE created_at >= '2026-11-03'
UNION ALL SELECT 'order_today_ids', GROUP_CONCAT(id) FROM ims_cloud_order WHERE created_at >= '2026-11-03';
