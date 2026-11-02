# [QC-022] dev-fei 分支合并到 dev-main（第二次：QC-021 门户 API 成果并入主干）

- **任务ID**：QC-022
- **状态**：已完成
- **创建日期**：2026-10-22
- **完成日期**：2026-10-22
- **关联任务**：QC-021（dev-fei 上 6 个新提交即本次合并内容）；QC-020（上一次合并先例）

## 背景与目标

用户指令：「qingcloud 分支 dev-fei 合并到 dev-main」。QC-021 门户客户端 API 诉求
（S-01 账户安全、S-02a/S-02b 支付订单、S-03/S-04 市场排序统计、categories 补口、
B-5 回归收口文档）共 6 个提交均在 `dev-fei`（5aefad7 → ebd2084），需并入 `dev-main`。

合并前状态：
- `dev-fei` @ ebd2084，与 `origin/dev-fei` 同步，工作区干净。
- `dev-main` @ f5bcbb1（QC-020 合并提交，已被推送至 `origin/dev-main`），自上次合并后无新提交。
- merge-base 为 4dde909（QC-019 收尾提交），dev-fei 领先 6 个提交，dev-main 领先 5 个
  （90a3cf4/7b5e426/860c172/1b83f47/f5bcbb1，均为上次合并已消化内容，无新改动面）。

## 范围

- **涉及**：`addons/qingcloud/` 仓库 git 分支操作（本地合并，不涉框架主仓库）
- **不涉及**：任何代码内容的主动修改（纯 git merge）；未推送远程

## 结果

- 合并提交 `b9e70f7` "Merge branch 'dev-fei' into dev-main"，ort 策略，**无冲突**，
  5 个文件 +558/-19：
  - `docs/…/开放接口文档.md`（API 文档 v1.0.5→v1.0.8 增量）
  - `app/Controllers/api/AccountController.php`（+292：updateProfile/changePassword/orderPay/applyRefund/pay）
  - `app/Controllers/api/ApplicationController.php`（+27：categories/stats/sort）
  - `app/Services/ApplicationService.php`（+15/-4）
  - `site.php`（+20/-0：票据路由等）
- 合并后验证：`git log dev-main..dev-fei` 为空（主干已含全部提交）；工作区干净；
  `devtools/api-verify.php`（123 用例版，被忽略不入库）切分支前后均存在且未变动。
- 语法验证：合并引入的 4 个 PHP 文件经 `qingframe-php` 容器 `php -l` 全部通过。
- 合并后已切回 `dev-fei`（工作分支约定）。
- **未推送远程**（`origin/dev-main` 仍指向 f5bcbb1），待用户确认后推送。

## 验收标准

- [x] `dev-main` 包含 dev-fei 全部 6 个新提交（QC-021 B-1~B-5 + categories）
- [x] 合并无冲突，工作区干净
- [x] 4 个 PHP 文件容器内语法检查通过；api-verify.php 完好
- [ ] 远程 `origin/dev-main` 同步（待用户确认推送）

## 关联文档

- [tasks/qingcloud/INDEX.md](../../../INDEX.md)
- QC-021 归档：[2026-10-20-portal-api-demands](../2026-10-20-portal-api-demands/TASK.md)
- QC-020 先例：[2026-10-12-merge-devfei-to-devmain](../2026-10-12-merge-devfei-to-devmain/TASK.md)
