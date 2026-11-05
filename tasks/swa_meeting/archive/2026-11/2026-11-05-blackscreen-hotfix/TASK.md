# SM-008 · 黑屏热修（1.8.5）

## 现象
SM-007 上线后会议页完全黑屏（TRTC 授权弹窗照常、声音正常），语音会议同样黑屏
（语音/视频会议统一渲染 room_meeting.blade.php，voice 独立视图早已弃用）。

## 根因
SM-007 在宫格模板写的 `:class="{clickable: true, empty-cell: cell.empty, speaking: ...}"`，
`empty-cell` 连字符键未加引号 → 不是合法 JS。Vue 生产版 createFunction 以 try/catch
包裹 new Function，语法错误被**静默吞掉**，render 函数降级为空函数 → 整页渲染为空；
mounted 钩子照常执行，故 TRTC 授权/进房一切"正常"，极具迷惑性。

## 修复
`empty-cell` → `'empty-cell'`（一行）。全视图排查无其它同类隐患。

## 验证（新增回归工具）
tools/room-meeting-template-test.js：Blade → 粗渲染 → jsdom 真实 DOM + 真实 vue.min.js
编译整页模板（单根包裹），并检查 render 函数长度防"空 render 假通过"：
- 坏版本 render = 19 字符空函数（复现黑屏）
- 修复后 render = 20531 字符
- JS 未动（1.0.7），仿真 26/26 仍通过

## 教训
1. Vue 生产版模板表达式语法错误是**静默降级**，控制台无报错，页面表现为
   黑屏但生命周期正常 —— 必须检查编译产物而非只看不抛错。
2. 此前"假 DOM + 只看异常"的模板测试存在假阳性，已升级为 jsdom + render 长度断言。
