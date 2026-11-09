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

## console-package-record-page-test.js
套餐「开通记录」页行为测试（真实模板 + 真实 Vue3 + 真实 MeetCore，fetch 桩返回四种状态各一条）。
覆盖：首屏加载与默认口径、统计卡数值渲染、表格状态四态文案、点卡切换口径、
近期到期天数切换、调整弹窗回填（日期/额度）、opt=update 参数、作废/删除请求参数。
用法：`node console-package-record-page-test.js`。

## console-boost-pages-test.js
加量包三页行为测试（加量包列表 / 购买记录 / 使用记录，真实模板 + 真实 Vue3 + 真实 MeetCore）。
fetch 桩覆盖：首屏加载与统计卡渲染、口径切换与关键词搜索、上架下架与删除请求参数、
发放弹窗三段联动（搜用户 → 选加量包 → 选充入套餐）与 `opt=grant` payload、
作废/恢复、使用记录 uid 深链过滤。
用法：`node console-boost-pages-test.js`。

## console-user-pages-test.js
会员管理三场景行为测试（列表页 / 编辑页 / 新增页，真实 Blade 模板 + 真实 `vue.global.js` + 真实 MeetCore）。
重点覆盖「界面上能点但实际没生效」这类问题：列表的筛选/行内改等级与状态/批量操作的
`id[]`、`ids[]` 数组形态；编辑页保存 payload 必须含 `row[mobile]`（SM-016 修复点）、
`row[viptime]` 必须是秒级时间戳；`status` 以字符串返回时开关与下拉仍要判断正确；
持包发放/移除；新增页缺手机与邮箱被拦截、不带 id。
用法：`node console-user-pages-test.js`。

## console-setting-page-test.js
后台「参数设置 → 数据结构自检」行为测试（同样真实模板 + 真实 Vue3 + 真实 MeetCore）。
用 fetch 桩模拟 `opt=schema_check` 返回缺失项、`opt=schema_repair` 返回修复结果，断言：
缺项提示条渲染、点【立即修复】走二次确认、发起 POST `opt=schema_repair`、
修复后自动复检、提示条消失；并回归【保存设置】仍提交 `row[mode]`。
用法：`node console-setting-page-test.js`。

## console-route-check.php
控制台路由白名单反射检查：`site::ConsoleRequest` 的 `$consoleActions` 目标类/方法是否
存在且 public、方法参数是否可满足；布局菜单入口是否登记、manifest permissions 是否覆盖。
后台报「Method not found」时先跑这个。用法：`php console-route-check.php`。

## console-contract-check.js
控制台页面契约检查：模板绑定 ↔ JS data/methods、前端 opt 动作 ↔ 后端 action 分支、
`cfg.<key>` ↔ 模板 `page_json` 键。用法：`node console-contract-check.js`。

## 教训：Vue 生产版的模板编译错误会被吞掉并降级为空 render——页面表现为
「完全黑屏但 mounted 钩子照常执行（TRTC 授权弹窗照弹）」，
必须检查 render 函数长度/内容，不能只看编译是否抛错。
