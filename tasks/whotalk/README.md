# whotalk 应用 · 任务管理机制

> 本目录是 `addons/whotalk/` 应用的开发任务管理中心。凡涉及 whotalk 的开发、修复、调整任务，
> 均须在此创建任务目录并留痕（纯问答/分析且无后续跟进的除外）。机制对 Agent 的强制要求见
> 根目录《[AGENTS.md](../../AGENTS.md)》第四节。

## 目录结构

```
tasks/whotalk/
├─ README.md                # 本文件：机制说明
├─ INDEX.md                 # 任务总索引（先看这里）
├─ active/                  # 进行中任务：active/YYYY-MM-DD-<slug>/{TASK,PROGRESS,PROBLEMS}.md
└─ archive/                 # 已完结任务：archive/YYYY-MM/{原目录名}/
```

## 规范

- **任务 ID**：`WT-<三位递增序号>`，创建时在 INDEX.md 顺延分配，不复用已取消任务的编号。
- **目录命名**：`YYYY-MM-DD-<短横线分隔的英文slug>`，创建日期，全局唯一。
- **追加不覆盖**：PROGRESS / PROBLEMS 为追加式日志，最新条目写在最上方。
- **完结**：TASK.md 填「结果摘要」并逐项核对验收标准，目录移入 `archive/YYYY-MM/`，INDEX.md 同步。
