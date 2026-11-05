# swa_meeting 应用 · 任务管理机制

> 本目录是 `addons/swa_meeting/` 应用的开发任务管理中心。凡涉及 swa_meeting 的开发、修复、调整任务，
> 均须在此创建任务目录并留痕（纯问答/分析且无后续跟进的除外）。机制对 Agent 的强制要求已写入
> 根目录《[AGENTS.md](../../AGENTS.md)》第四节。

## 目录结构

```
tasks/swa_meeting/
├─ README.md                # 本文件：机制说明
├─ INDEX.md                 # 开发总索引（应用速览 + 任务登记表，先看这里）
├─ templates/               # 三套任务文档模板（复制后填写）
│  ├─ TASK.md               # 任务卡：目标/范围/方案/验收标准/结果摘要
│  ├─ PROGRESS.md           # 进度日志：追加式时间线
│  └─ PROBLEMS.md           # 问题记录：现象/原因/解决/遗留
├─ active/                  # 进行中（含待开始）的任务，每任务一个目录
│  └─ YYYY-MM-DD-<英文slug>/
│     ├─ TASK.md
│     ├─ PROGRESS.md
│     └─ PROBLEMS.md
├─ tools/                   # 可复用的辅助脚本（如 room-meeting-sim-test.js 会议页 JS 仿真测试）
└─ archive/                 # 已完结任务按月归档：archive/YYYY-MM/<原目录名>/
```

## 任务生命周期

```
新建 ──► 进行中 ──► 已完成（归档 archive/YYYY-MM/）
              ├──► 已搁置（保留在 active/，注明原因与恢复条件）
              └──► 已取消（同上，注明原因）
```

## 操作要点

1. **任务开始**：先读 [INDEX.md](INDEX.md) 恢复应用上下文；新任务从 `templates/` 复制三文档到
   `active/YYYY-MM-DD-<slug>/`，分配递增任务 ID（`SM-XXX`，S=swa_meeting）并在 INDEX.md 登记。
2. **任务过程**：进展追加 PROGRESS.md（最新在最上）；问题记 PROBLEMS.md（编号 P-01 起）；
   方案/验收变更同步 TASK.md。随手更新，不结业补写；会话中断时在 PROGRESS.md 记录「中断点」。
3. **任务完结**：TASK.md 填结果摘要并核对验收标准，目录移入 `archive/<完结年月>/`，INDEX.md 同步。
4. git 提交在应用仓库 `addons/swa_meeting/` 内执行（分支 `dev-main`），本目录属框架主仓库的
   Agent 工作区文件，允许自由维护。

## 与其它应用的关系

- 本机制与 `tasks/qingcloud/` 完全同构，任务 ID 前缀区分（`SM-` vs `QC-`）。
- 跨应用/框架级任务不在本目录登记（qingcloud 案例参见其 INDEX 的合并类任务）。
