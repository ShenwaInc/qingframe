# [QC-040] 本地 Docker 环境：mysql 初始化挂载改目录式，移除对已删 dump 的文件级 bind-mount

- **任务ID**：QC-040
- **状态**：已完成
- **创建日期**：2026-11-05
- **完成日期**：2026-11-05
- **关联任务**：QC-039（P-05 mysql 挂载占位修复的前置事实）、QC-038（环境同步）

## 背景与目标

QC-039 期间确认：mysql 容器在 docker-compose.yml 中以**文件级 bind-mount** 钉死 `dev5_qingruyun_2026-09-08_04-17-33_mysql_data_VN0r6.sql`（386MB 初始化 dump）。用户已**有意删除**该 dump（大文件不入仓库，且从未进过 git 历史），导致容器启动失败，当时以根目录占位文件临时续命（QC-039 P-05）。2026-11-05 用户明确授权根治：**去除对该文件的挂载，重建容器**。

目标：mysql 容器不再依赖任何具体 dump 文件即可启动；未来重新初始化只需把新 dump 放入 `docker/mysql-init/` 目录（该目录不入仓库）。

## 范围（框架修改清单——用户已明确授权）

1. `docker-compose.yml`：mysql 服务 volumes 由文件挂载改为目录挂载 `./docker/mysql-init:/docker-entrypoint-initdb.d:ro`；同步 healthcheck start_period 注释
2. `docker/mysql-init/.gitkeep`：新建（保目录入库，内容不入）
3. `.gitignore`：新增 `docker/mysql-init/*` + `!.gitkeep` 例外
4. 删除框架根目录占位文件 `dev5_qingruyun_2026-09-08_04-17-33_mysql_data_VN0r6.sql`（192 字节，QC-039 临时产物）
- **不涉及**：数据卷（named volume 与容器重建解耦，数据无损）、addons/、其它框架文件

## 方案要点

- mysql 镜像对非空 datadir 跳过 `/docker-entrypoint-initdb.d/`——目录挂载为空时无副作用；目录永远存在，容器永不因缺文件而启动失败
- `docker compose up -d mysql` 重建容器（volumes 配置变更触发 recreate）

## 验收标准

- [x] 占位文件已删除、compose 中不再出现该文件名
- [x] mysql 容器重建后 healthy（挂载确认为 `./docker/mysql-init` 目录式）
- [x] 数据完好：users=1 / orders=6 / apps=1 / goods=53 / id=1 夹具链（sku=plan=1）与 QC-038 基线全等（重建后即时核对）
- [x] api-verify `--base=http://nginx` 123 PASS / 0 FAIL（首轮 112/11 为已三次备案的重启冷启动瞬态，复跑即绿）
- [x] `docker/mysql-init/` 被 .gitignore 覆盖（check-ignore 实测：test-dump.sql 命中忽略、.gitkeep 走否定规则入库）

## 结果摘要

mysql 初始化挂载已由「钉死单个 dump 文件」改为「目录挂载 `./docker/mysql-init/`」。占位文件已删除；容器重建后 healthy，数据基线与 QC-038/QC-039 收口终态全等；api-verify 123 PASS。今后：数据卷为空的新环境首次启动时，把 dump 放进 `docker/mysql-init/` 即自动导入（目录不入仓库）；目录为空时容器数秒即 healthy，不再依赖任何具体文件。框架仓库改动（docker-compose.yml/.gitignore/docker/mysql-init/.gitkeep）**未提交**，待用户决定。

## 关联文档

- QC-039 归档 P-05（占位文件修复记录）、`tasks/qingcloud/README.md`
- Docker 官方 mysql 镜像 initdb 语义（/docker-entrypoint-initdb.d 仅空 datadir 首启执行）
