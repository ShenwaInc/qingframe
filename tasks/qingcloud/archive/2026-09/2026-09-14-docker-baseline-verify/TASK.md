# [QC-005] 本地 Docker 基线验证（T2）

- **任务ID**：QC-005（ROADMAP 槽位 T2，P0，依赖 T1/QC-004 已完成）
- **状态**：已完成 <!-- 待开始 / 进行中 / 已完成 / 已搁置 / 已取消 -->
- **创建日期**：2026-09-14
- **完成日期**：2026-09-14
- **关联任务**：QC-004（T1 修复，本任务含其登录态验收）；T3① 订单口径决策已被远程 f00c9d9 落地

## 背景与目标

G9 缺口：本地 Docker 环境未全链路验证。T2 目标：
1. `devtools/api-verify.php` 改连 localhost:3307（宿主机映射端口）全量重跑；
2. 后台 31 菜单逐项登录态走查（含 T1 五项修复验收）。

**开工时新发现**：远程 origin/dev-main 领先本地 1 提交 `f00c9d9`（订单双表合并——
T3① 决策已落地：cloud_user_order 并入 cloud_order、新建 cloud_user_flow、删 CloudUserOrder 模型、
2 个新迁移）。本地 42a322d（T1 修复）未推送，二者 1/1 分叉。基线验证必须先同步代码与数据库。

## 范围

- **涉及**：`addons/qingcloud/devtools/api-verify.php`（改连接端口，属验证脚本）；
  任务文档；数据库迁移执行（应用自身迁移目录）；必要时 Docker 容器内 artisan 命令
- **不涉及**：框架文件修改；菜单功能开发（走查发现的新缺口只登记不开发）

## 需求要点 / 实施方案

1. dev-fei rebase 到 origin/dev-main（42a322d 未推送，rebase 安全；冲突预计仅 SalesController）。
2. 数据库对齐：检查 migrations 表与实际表结构，执行 `php artisan migrate --path=addons/qingcloud/database/migrations`。
3. api-verify.php 数据库连接改 localhost:3307（脚本本连容器内 3306），全量重跑并记录 PASS/FAIL。
4. 后台登录：安全入口 TcVXTaTI → 重置/构造管理账号密码（bcrypt("pw-{salt}-{authkey}")，开发库）→ curl 带 session。
5. 31 菜单逐项请求：HTTP 200 + 关键内容核验；T1 五项重点验收（secretKey/team/system/application/download/sales/invoice）。
6. 走查结果回写 ROADMAP 菜单表（若有判定变化）。

## 验收标准

- [x] dev-fei = origin/dev-main + T1 提交（rebase 无冲突：f00c9d9 → 0014b6b → 82ac3d8，线性历史）
- [x] 数据库结构与最新迁移一致（000001 订单合并 + 000002 flow 表已执行，cloud_user_order 已删）
- [x] api-verify.php 全量重跑：**53 PASS / 0 FAIL**（与远程基线 f00c9d9 提交时结论一致）
- [x] 31 菜单登录态走查：**PASS=31 FAIL=0**（每项 200 + 页面含模块内容 x31~56，非外壳假阳性）
- [x] T1 五项登录态+内容级验收通过（下载记录/SecretKey/部门/发票/参数 页面关键文案与 tab 链接确认）
- [x] 任务文档完结归档，ROADMAP/INDEX 同步

## 关联文档

- [ROADMAP.md](../../ROADMAP.md)（T2 槽位）
- [QC-004 TASK](../2026-09-14-fix-404-menus/TASK.md)（T1 修复，本任务验收对象）

## 结果摘要（完结时填写）

- **基线同步**：dev-fei rebase 到 origin/dev-main（f00c9d9 订单双表合并，T3① 已落地），
  本地 T1 修改变为 0014b6b；容器内执行迁移 000001/000002，数据库与代码对齐。
- **api-verify.php**：改造 DB 连接（.env 路径自动探测：QC_ENV → Docker 容器 → Windows 宿主 → 线上；
  DSN 增加 port；新增 --db-host/--db-port 覆盖参数），容器内全量重跑 **53 PASS / 0 FAIL**。
  按用户指令该脚本已移出版本控制（.gitignore + git rm --cached，提交 82ac3d8），本地保留。
- **后台登录链路打通**（本地环境首次验证）：安全入口 /TcVXTaTI → 登录页取 CSRF token →
  POST /auth/login（注意带 auth 前缀）。admin 密码已重置为开发用密码（原哈希备份于本任务目录
  admin_pw_backup.txt：b1962efbb1bc7c52bb32d9fa2c92903429dd7b50，恢复方法见 PROBLEMS P-03）。
- **平台上下文**：模块路由需 session 内有 uniacid（否则 ModuleController 走 moduleAccount 平台选择页，
  返回 200 造成"假阳性"）；先 GET /console/account/1 checkout 后一切正常。
  注：ims_uni_account_modules 无 qingcloud 绑定记录（仅 swa_education@2），但 ims_modules 已注册
  （v1.0.3），checkout 任一平台后模块可访问——本地环境特性，不影响使用。
- **31 菜单走查**：PASS=31 FAIL=0（200 + 模块内容校验）；T1 五项内容级抽验全过。
- **本任务无应用代码入库**（api-verify.php 改动随移出版本控制不入库；.gitignore 提交 82ac3d8）。
