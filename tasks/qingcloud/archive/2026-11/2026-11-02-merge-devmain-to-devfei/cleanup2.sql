-- QC-038 补充清理：QC-021 时期（2026-10-20~22 窗口）非号段命中的手工联调残留用户及其从表
DROP TABLE IF EXISTS z2_u;
CREATE TABLE z2_u AS SELECT user_id, uid FROM ims_cloud_users WHERE created_at >= '2026-10-20' AND created_at < '2026-10-23';
DELETE FROM ims_cloud_order WHERE user_id IN (SELECT user_id FROM z2_u);
DELETE FROM ims_cloud_user_flow WHERE user_id IN (SELECT user_id FROM z2_u);
DELETE FROM ims_cloud_user_log WHERE user_id IN (SELECT user_id FROM z2_u);
DELETE FROM ims_mc_members WHERE uid IN (SELECT uid FROM z2_u WHERE uid IS NOT NULL AND uid > 0);
DELETE FROM ims_cloud_users WHERE user_id IN (SELECT user_id FROM z2_u);
DROP TABLE z2_u;
