# 进度日志 · [QC-007] T4 结论落地

> 追加式时间线，**最新条目写在最上方**。

---

### 2026-09-16 —— 任务完结
- 实施②③④ + 文档 + manifest 1.0.4。
- 验证：php -l 全过；迁移执行（uid 桥接 12/12、mall_goods_id nullable）；api-verify 全量
  **54 PASS / 0 FAIL**（新增"不存在码被拒"用例）；新注册用户 user_id=uid 且 remark 空；
  7 个受影响页面走查 200+模块内容。
- 归档，INDEX/ROADMAP 同步，git 提交。

### 2026-09-16 —— 任务创建
- 模板初始化，登记 INDEX.md，ROADMAP T4 置进行中（QC-007；T5-T13 预分配编号顺延+1）。
- 勘察结论：ucenter=mc_members 表（uniacid 隔离，本地 1/2 两平台 13 条）；
  register 口令算法 md5(pw.salt.authkey)；authorize 表 site_id NOT NULL/码 UNIQUE/默认 authorized；
  cloud_users 12 条全测试数据（remark 全 MD5）；框架无 doctrine/dbal；manifest 1.0.3。
