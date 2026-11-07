# swa_meeting 测试工具

## room-meeting-sim-test.js
会议页 JS 逻辑仿真（Vue 2 initMethods 语义 + TRTC 单容器播放语义 + 极简 DOM）。
用法：`node room-meeting-sim-test.js <room-meeting-X.js 路径>`

## room-meeting-template-test.js
会议页 Blade 模板 → 粗渲染 HTML → 真实 vue.min.js 编译。
能抓住「Vue 表达式语法错误被生产版 createFunction 吞掉 → render 变空函数 → 整页黑屏」
这类致命但静默的问题（如 `:class="{empty-cell: x}"` 未加引号的连字符键）。
用法：`node room-meeting-template-test.js`（需先在任意目录 `npm i jsdom`，
脚本固定从 /tmp/node_modules 解析；如需共享建议放进项目 node_modules 后改 require 路径）。

## console-log-page-test.js
后台控制台「会议管理」列表页行为测试（真实 Blade 模板 + 真实 vue.global.js + 真实 MeetCore）。
用 fetch 桩模拟 opt=json / admins / update，断言：
新增会议自动拉取创始人并默认选中、未选创始人拦截保存、保存 payload 必带 `row[uid]`
（`swa_meet_room.uid` NOT NULL，缺它 insert 直接报错）、编辑时不改归属。
用法：`node console-log-page-test.js`（jsdom 从 /tmp/wbtest/node_modules 或全局解析）。

## 教训：Vue 生产版的模板编译错误会被吞掉并降级为空 render——页面表现为
「完全黑屏但 mounted 钩子照常执行（TRTC 授权弹窗照弹）」，
必须检查 render 函数长度/内容，不能只看编译是否抛错。
