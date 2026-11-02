# [QC-020] dev-fei 分支合并到 dev-main

- **任务ID**：QC-020
- **状态**：已完成
- **创建日期**：2026-10-12
- **完成日期**：2026-10-12
- **关联任务**：QC-019（dev-fei 上 MT-01~06 提交即本次合并内容）

## 背景与目标

用户指令：「qingcloud 仓库 分支dev-fei 合并到 dev-main」。QC-019 多租户审计修复（MT-01~06）
均提交在 `dev-fei`（4dde909），需并入 `dev-main`。合并时 `dev-main` 已领先 4 个提交
（90a3cf4 chmod、7b5e426 APP-05 下载记录审计、860c172 SYS-03 日志写端、1b83f47 devtools 忽略名单），
两分支自 839ef64 分叉，44 个文件双方均有改动。

## 范围

- **涉及**：`addons/qingcloud/` 仓库 git 分支操作（本地合并，不涉框架主仓库）
- **不涉及**：任何代码内容的主动修改（纯 git merge）；未推送远程

## 需求要点 / 实施方案

- 合并前预检：`git log` 双向差异 + 双方改动文件交集（44 个）评估冲突面。
- **遇到阻塞**：`dev-main` 上 `chmod` 提交（90a3cf4）将 205 个文件标为 100755，
  Windows/NTFS 不报告执行位，导致工作区恒显脏、merge 直接拒绝
  （报错 "Index was not unstashed. Merge with strategy ort failed."）。
- **解法**：对该仓库设置 `git config core.filemode false`（本地配置，不产生提交），
  工作区恢复干净后合并一次通过。

## 结果

- 合并提交 `f5bcbb1` "Merge branch 'dev-fei' into dev-main"，无冲突，47 文件（+665/-404）。
- 语法验证：合并引入的 29 个非视图 PHP 文件经 `qingframe-php`（PHP 7.4）容器 `php -l` 全部通过。
- **未推送远程**（`origin/dev-main` 仍指向 1b83f47），待用户确认后推送。

## 验收标准

- [x] `dev-main` 包含 dev-fei 全部 6 个提交（MT-01~06）
- [x] 合并无冲突，双方改动（APP-05/SYS-03 vs MT 系列）自动合并
- [x] 合并后工作区干净，29 个 PHP 文件语法检查通过
- [ ] 远程 `origin/dev-main` 同步（待用户确认推送）

## 关联文档

- [tasks/qingcloud/INDEX.md](../../INDEX.md)
- QC-019 归档：[archive/2026-10/2026-10-08-multitenant-audit-fix](../../archive/2026-10/2026-10-08-multitenant-audit-fix/TASK.md)
