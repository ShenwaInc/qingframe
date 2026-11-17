# 进度日志 · [QC-040] 本地 Docker 环境：mysql 初始化挂载改目录式

> 追加式时间线，**最新条目写在最上方**。

---

### 2026-11-05 —— 完成收口
- **回归**：容器重建后 api-verify `--base=http://nginx` 首轮 112/11（已第三次备案的「重启后首跑冷启动瞬态」，前例 MT-05 期 20 FAIL、QC-039 期 11 FAIL）→ 复跑 **123 PASS / 0 FAIL**；数据基线在跑回归前已独立核对无损。
- **数据卫生**：按 `created_at >= '2026-11-05'` 指纹清理两轮回归产物，复核与基线全等（users=1/orders=6/goods=53/sku=1/plan=1/app=1/website=0/work_order=2/mc_members=14/testcode=4）；cleanup.sql 留档本任务目录。
- **gitignore 验证**：`docker/mysql-init/test-dump.sql` 被忽略 ✓、`.gitkeep` 走否定规则可入库 ✓。
- 框架仓库工作树：`M .gitignore`、`M docker-compose.yml`、`?? docker/mysql-init/`（仅 .gitkeep）——**未提交**，待用户决定是否入库（AGENTS 1.4 框架提交需单独授权）。

### 2026-11-05 —— 改动实施
- `docker-compose.yml` mysql volumes：`./dev5_qingruyun_2026-09-08_04-17-33_mysql_data_VN0r6.sql:/docker-entrypoint-initdb.d/01-init.sql:ro` → **`./docker/mysql-init:/docker-entrypoint-initdb.d:ro`**（注释同步更新，说明「dump 放入即被自动导入、目录恒存在」）
- `docker-compose.yml` healthcheck start_period 注释：去除「386MB」表述，改为「大 dump 导入窗口预留（目录为空时数秒即 healthy）」
- 新建 `docker/mysql-init/.gitkeep`；`.gitignore` 追加 `/docker/mysql-init/*` + `!/docker/mysql-init/.gitkeep`
- 删除框架根目录占位文件 `dev5_qingruyun_2026-09-08_04-17-33_mysql_data_VN0r6.sql`（QC-039 临时产物，192 字节）
- `docker compose config` 校验通过 → `docker compose up -d mysql` 重建：挂载确认为目录式、数据卷原封、容器 healthy

### 2026-11-05 —— 任务创建
- 用户明确授权去除对已删 dump（386MB，用户本人有意删除、从未进过 git 历史）的文件级 bind-mount 并重建容器（QC-039 P-05 占位续命方案的根治版）。
- 立项登记 INDEX.md（QC-040）。
