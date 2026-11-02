# PROGRESS — QC-038 dev-main 合入 dev-fei + 合并后回归

> 最新在最上。登记人：Agent（2026-11-02）

## 2026-11-02 15:3x 合并后回归全绿 + 数据卫生清零，任务收口

- **环境同步**：合并带入 12 个新迁移（2026_10_24_000001~000007 + 2026_10_25_000001~000005；
  此前 diffstat 误读为 14——其中 2 条为 2026_09_28 文件的 0 变更改名条目）。
  容器内 `ModuleService::upgrade("qingcloud","local")` 返回 true：ims_modules.version
  1.0.8 → **1.12.0**，新增表 ims_cloud_application_patch / ims_cloud_user_bundle、
  cloud_website.site_hash / cloud_order.return_url 等列实勘到位；upgrade.php 内
  `[backfill] cloud_application_version file_count/package_size updated: 0`（0 行存量，正常）；
  `CacheService::flush()` 已执行。
- **语法扫描**：合并区间 PHP 文件 224 个（`git diff ebd2084..badffeb --name-only -- '*.php'`）
  容器内批量 `php -l` **224 PASS / 0 FAIL**。
- **api-verify 回归**：`--base=http://nginx` 容器内直跑 **123 PASS / 0 FAIL，首轮即绿**
  （含 G15b payNotify 签名支付、G19/G20 orderPay/applyRefund 归属、G21 白名单外 401），
  基线不回退，QC-022~QC-037 新代码对既有端点零波及。
- **数据卫生**：按 MT-07 备案手动级联清理，两轮：
  1. 号段+日期指纹（137/138/139 前缀 AND created_at≥2026-10-20）：65 用户（user_id 228~298 段
     缺口 234/256~258/274/290 等不属指纹集，保护生效）+ 级联 mc_members 65 / 站点 42 / 工单 25 +
     log 45 + report 22 / 应用 20 + 版本 20 / 授权 3（site_id 2 + application_id 1）/ 订单 28 /
     流水 20 / 开发者 20 / 下载 2 / 密钥 2 / 卡密 TESTCODE 4 / verify 商品 72-92 三层 21×3 /
     user_log 134。
  2. 窗口指纹补充（created_at 2026-10-20~23，不限号段）：QC-021 时期手工联调残留 8 用户
     （226/227/234/256/257/258/274/290，130~136/159 号段 + 6 笔 ORD2026102x 待支付订单）+ 从表。
- **终态复核**：cloud_users=1（09-07 dump 原生 testerA/13900001111）、orders=6（T6 期 3 +
  T8/T14 期 3 历史开发数据，保留）、apps=1（id=1 夹具）、sites=0、TESTCODE=0、
  商品夹具链 id=1 完好、z_tmp 暂存表已 DROP。
- 归档至 `archive/2026-11/2026-11-02-merge-devmain-to-devfei/`。

## 2026-11-02 15:0x 环境准备：发现迁移未执行，立项 QC-038

- 建任务目录并登记 INDEX.md（编号核对：dev-wbd 提交已占用 QC-023~QC-037，顺延 QC-038）。
- 实勘发现：本地 ims_modules.version=1.0.8、分发域新表全缺、`migrations` 表不存在
  （实际为 **ims_migrations**，表前缀生效）——合并带入的迁移全部待执行。
  回归前必须先升级，否则新代码一跑即因缺表缺列报错。
- 新迁移守卫实勘：12 个新迁移全部带 hasColumn/hasTable 守卫（含 SHOW INDEX 守卫），
  upgrade.php 合并区间未变更，升级路径安全。
