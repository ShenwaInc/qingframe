# [QC-038] dev-main 分支合入 dev-fei（方向反转：同步 dev-wbd QC-022~QC-037 成果）+ 合并后回归

- **任务ID**：QC-038
- **状态**：已完成
- **创建日期**：2026-11-02
- **完成日期**：2026-11-02
- **关联任务**：QC-022（上一次合并先例，方向相反）；QC-016（容器内模块升级先例）；dev-wbd 成果 QC-023~QC-037（提交在 dev-main，本仓库任务系统未登记）

## 背景与目标

用户指令：「qingcloud dev-main分支合并到dev-fei」，随后「按建议执行」合并后回归。

合并前状态（2026-11-02）：
- `dev-fei` @ ebd2084（QC-021 B-5 收口），与 `origin/dev-fei` 同步，工作区干净，**无自有提交**（领先 dev-main 为 0）。
- `dev-main` @ badffeb（MR #283：dev-wbd → dev-main），领先 dev-fei 约 36 提交：QC-022 增量分发落地
  （指纹方案C/盗版闸门/迁移）→ QC-023~QC-037（卡密/站点激活/签名/域名验证/限流/订单履约/批量导入 v1.12.0）及 MR #282/#283。
- 因此合并为**纯 fast-forward**（ebd2084 → badffeb），无冲突无合并提交。

## 范围

- **涉及**：`addons/qingcloud/` 仓库 git 分支操作；本地环境同步（执行合并带入的 14 个迁移 + 模块升级至 1.12.0，属授权环境维护）；合并后回归（php -l 扫描 + api-verify 123 用例基线）。
- **不涉及**：任何业务代码内容修改；未推送远程（dev-fei ahead 29，推送由用户完成）。

## 结果

- **合并**（用户指令「qingcloud dev-main分支合并到dev-fei」）：dev-fei 自 ebd2084 **fast-forward
  至 dev-main=badffeb**（dev-fei 领先 0 无自有提交，纯快进无冲突无合并提交），+29 提交涵盖
  dev-wbd 成果：QC-022 增量分发落地（指纹方案C/盗版闸门/迁移）、QC-023~QC-037（卡密/站点
  激活/签名/域名验证/限流/订单履约/批量导入 v1.12.0）及 MR #282/#283。工作区干净，
  devtools/api-verify.php 完好。**未推送远程**（origin/dev-fei 仍=ebd2084，ahead 29，推送由用户完成）。
- **本地环境同步**（回归前置）：12 个新迁移经容器内 `ModuleService::upgrade("qingcloud","local")`
  执行成功，ims_modules.version 1.0.8 → **1.12.0**；新表 cloud_application_patch/cloud_user_bundle
  与 site_hash/return_url 等新列实勘到位；CacheService::flush() 已清。
- **回归**（用户指令「按建议执行」）：合并区间 224 个 PHP 文件容器内 php -l **224 PASS / 0 FAIL**；
  api-verify 123 用例 **123 PASS / 0 FAIL 首轮即绿**，基线不回退，新代码对既有端点零波及。
- **数据卫生**：两轮指纹清理（号段+日期 65 用户级联 / 窗口 8 用户 QC-021 残留补清），终态
  users=1（dump 原生）/orders=6（历史开发数据）/apps=1（id=1 夹具）/sites=0，夹具链完好。
- 过程问题与教训见 PROBLEMS.md（迁移记录表实为 ims_migrations、键名实勘、窗口指纹兜底等）。

## 验收标准

- [x] dev-fei 快进至 dev-main=badffeb，`git log dev-main..dev-fei` 为空，工作区干净
- [x] devtools/api-verify.php（123 用例版，不入库）切分支前后完好
- [x] 本地环境同步：12 个新迁移执行成功、模块版本升至 1.12.0
- [x] 合并引入 PHP 文件（224 个）容器内 php -l 扫描通过
- [x] api-verify 123 用例回归全绿（基线不回退）
- [x] 回归测试数据按指纹清理（含 QC-021 欠账补清），夹具链完好
- [ ] 远程 `origin/dev-fei` 同步（待用户确认推送，ahead 29）

## 关联文档

- [tasks/qingcloud/INDEX.md](../../../INDEX.md)
- QC-022 先例：[archive/2026-10/2026-10-22-merge-devfei-to-devmain](../archive/2026-10/2026-10-22-merge-devfei-to-devmain/TASK.md)
- QC-016 先例：[archive/2026-09/2026-09-29-docker-module-upgrade](../archive/2026-09/2026-09-29-docker-module-upgrade/TASK.md)
