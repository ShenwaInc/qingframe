# 进度日志 · [SM-003] 硬伤根因分析

> 追加式时间线，最新条目在最上方。

---

### 2026-11-05 13:20 —— 任务完成
- 通读 room-meeting-1.0.3.js 布局/渲染/事件全链路 + git log -L 考古 + vue.min.js 压缩源码验证。
- 根因实证：784 行 `layoutTimer: null` 误置于 methods，Vue 2.7.16 initMethods 对非函数项赋 noop（truthy）→ updateLayout 防抖守卫永久短路 → _doUpdateLayout/rerenderGrid 从未执行。
- 症状 1 另发现 exitFocus 后 TRTC 4.15.22 stop→play 竞态（第二重缺陷）。
- 结论、验证判据、修复方向写入 TASK.md；任务归档，INDEX 登记 SM-003，待用户确认后可立 SM-004 修复。

### 2026-11-05 13:08 —— 任务创建
- 从模板初始化，登记 INDEX（SM-003）。
