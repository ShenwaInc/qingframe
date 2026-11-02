# 进度日志 · [QC-005] 本地 Docker 基线验证（T2）

> 追加式时间线，**最新条目写在最上方**。

---

### 2026-09-14 —— 任务完结
- 基线同步：dev-fei rebase 到 origin/dev-main（无冲突，0014b6b）；迁移 000001/000002 已执行。
- api-verify.php：DB 连接改造（env 探测+port+覆盖参数），容器内全量 53 PASS / 0 FAIL。
- 用户指令插曲：api-verify.php 移出版本控制（.gitignore + rm --cached，提交 82ac3d8），本地保留。
- 后台登录链路打通：安全入口 → CSRF token → /auth/login；admin 密码重置（原哈希已备份）。
- 平台上下文：checkout /console/account/1 后 31 菜单走查 PASS=31 FAIL=0（200+模块内容双条件）；
  T1 五项内容级抽验通过。
- 临时凭据与脚本已清理；应用仓库工作区干净。归档，INDEX/ROADMAP 同步。

### 2026-09-14 —— 任务创建
- 模板初始化，登记 INDEX.md，ROADMAP T2 置进行中。
- 开工勘察：api-verify.php 位于 devtools/（424 行）；MySQL 容器映射宿主机 3307 ✓；
  发现远程 origin/dev-main 领先 1 提交 f00c9d9（订单双表合并 + 2 迁移），本地 42a322d 未推送，1/1 分叉——
  基线验证前需先同步代码与数据库。
