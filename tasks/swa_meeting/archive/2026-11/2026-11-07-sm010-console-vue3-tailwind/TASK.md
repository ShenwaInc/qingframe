# SM-010 后台控制台改造（Tailwind + Vue3）

| 项 | 值 |
| --- | --- |
| 任务 ID | SM-010 |
| 状态 | 已完成（待实机回归） |
| 创建 / 完成 | 2026-11-07 / 2026-11-07 |
| 版本 | 1.8.6 → **1.9.0**（version_code 2026110601） |
| 影响面 | 后台全部页面（6 组）+ 3 张新表 + 1 个新控制器 + 全部路由入口 |

## 一、需求（用户原话）

> 后台管理界面布局改成常规的控制台 UI 界面，样式库选择 Tailwind，脚本框架改为 vue3，左侧菜单栏为：
> 1. 控制台：全局数据概览
> 2. 用户管理：用户管理、新增用户
> 3. 会议管理：视频会议、语音会议、录制管理
> 4. 套餐管理（新增功能）：套餐列表、新增套餐
> 5. 系统设置：参数设置
> 以上涉及到列表的功能都添加关键词搜索。顶部导航栏保留原内容（使用新样式）。

## 二、关键决策（已与用户确认）

| 决策点 | 结论 |
| --- | --- |
| Tailwind + Vue3 交付方式 | **直接引用框架自带资源**，零构建、零产物（服务器禁止构建前端的约束仍在） |
| 资源路径 | `public/static/tailwind/tailwind3.4.17.js`、`public/static/vue/vue.global.js`（Vue 3.5.38） |
| 录制管理 | 页面 + 数据表预留，本期不接 TRTC 云录制；界面标注「预留」 |
| 套餐管理 | 全新会议套餐体系（时长/人数/有效期/价格），与既有 credit_pack 额度体系并存 |
| 控制台指标 | 会议统计 + 用户统计 + 订单与额度 + 最近会议 + 套餐预警（全选） |
| 顶栏 | 框架顶栏属公共组件禁改 → **应用自带布局复刻原内容**（站点名/返回控制台/账户管理/更新缓存/退出/founder 菜单/全屏），换 Tailwind 样式 |

## 三、实现结构

### 布局
`views/site/console/_layout.blade.php` —— 应用自有布局，不依赖框架 `layouts.console`。
- 顶栏：高度 56px，白底，复刻原顶栏全部内容与端点（`/auth/logout`、`/console/util/cache`、`wurl('user/profile')` 等）
- 侧栏：240px 深色，5 组菜单，激活态按 `request()->segment(4)` + `opt`/`type` 计算
- 内容区：`@yield('content')` + `#pageConfig`（JSON 事件桥）+ `@yield('page_scripts')`
- 资源顺序：tailwind → vue.global → console-core → layout → 页面 JS，**全部带 `?v={{ QingRelease }}`**

### 前端约定
- `public/assets/js/console/vue3/console-core-1.0.0.js`：`MeetCore`（cfg/csrf/api/toast/confirmDialog/fmt*）
- `api()` 按 `code===0` 判成功、`code!==0` 抛 `Error(msg)`；数组参数自动展开为 `id[]`（PHP 约定）
- 每页一个 JS，命名 `<page>-1.0.0.js`；模板 `#app` 挂载 + `v-cloak`

### 页面
| 菜单 | 路由 | 模板 | JS |
| --- | --- | --- | --- |
| 控制台 | `dashboard` | dashboard.blade.php | dashboard-1.0.0.js（echarts 柱状趋势 + 预警） |
| 用户管理 | `user` | user.blade.php | user-1.0.0.js（关键词/状态/等级筛选、批量启停删、等级切换） |
| 新增用户 | `user&opt=add` | user_edit.blade.php | user-edit-1.0.0.js（含持包发放/移除） |
| 视频会议 | `log&type=video` | log.blade.php | log-1.0.0.js |
| 语音会议 | `log&type=audio` | log.blade.php | log-1.0.0.js |
| 录制管理 | `record` | record.blade.php | record-1.0.0.js |
| 套餐列表 | `package` | package.blade.php | package-1.0.0.js |
| 新增/编辑套餐 | `package&opt=add|edit` | package_edit.blade.php | package-edit-1.0.0.js |
| 参数设置 | `setting` | setting.blade.php | setting-1.0.0.js |

### 后端
- 新增 `app/Controllers/web/ConsoleManageController.php`：`dashboard` / `record` / `package`
- `MeetingWebController::log()` 增 `opt=json`（type/status/keyword + 分页）、`user()` 增 `opt=json` 与持包四接口
- `site.php` 增 `doWebDashboard` / `doWebRecord` / `doWebPackage`，`doWebIndex` 改跳 dashboard
- 迁移：`swa_meet_record`、`swa_meet_package`、`swa_meet_user_package`（均 `hasTable` 幂等）

## 四、踩坑与根治

### 1. `@error` 是 Blade 内置指令（差点整页 500）
模板写 `<img @error="onAvatarError">` 时，Blade 把 `@error` 编译成 `if ($__bag->has(...)) :`，
缺 `@enderror` → 编译产物 IF 不闭合 → PHP 语法错误，页面直接挂。
**⇒ Vue 事件名与 Blade 指令同名时必须写 `v-on:error`**。同类高危：`@disabled` `@checked`
`@selected` `@required` `@readonly` `@class` `@json` `@props` `@env` `@auth` `@can` `@lang`。

### 2. 静态资源必须带版本参数
框架约定 `assets('/static/...')?v={{ QingRelease }}`。缺参数会导致浏览器/CDN 长期缓存旧 JS，
改了代码看不到效果（与会议页「文件名带版本」同源问题）。

### 3. Vue 生产版模板错误是静默降级（SM-008 教训延续）
`{{ }}` 会被 Blade 吃掉 → 所有 Vue 插值一律 `v-text` / `v-html`。

## 五、新增回归工具

| 工具 | 用途 |
| --- | --- |
| `tasks/swa_meeting/tools/blade-compile-check.php` | 真实 BladeCompiler 编译每个模板 + 源级指令冲突预检 + 编译产物 `php -l`。抓「编译产物为空 / 残留未编译指令 / 未闭合 IF」 |
| `tasks/swa_meeting/tools/console-contract-check.js` | 三段契约：A 模板绑定根标识符必须在页面 JS 中定义；B 前端 `opt` 必须有后端分支；C 页面 JS 的 `cfg.<key>` 必须由模板 page_json 输出 |

运行方式：
```bash
php tasks/swa_meeting/tools/blade-compile-check.php addons/swa_meeting/views/site/console
node tasks/swa_meeting/tools/console-contract-check.js --verbose
```

## 六、验证结果（2026-11-07）

- Blade 编译：**10/10 通过**（0 警告 0 失败）
- 契约检查：**23/23 通过**（绑定 8 页 347 个标识符；opt 7 文件；cfg 键 8 页）
- `php -l`：site.php / 两个控制器 / 3 个迁移 全部通过
- `node --check`：10 个 console JS 全部通过
- **未做真机运行验证**：本机无 MySQL/Docker，DB_HOST 指向容器服务名，无法起服务；SQL 字段已逐一比对历史迁移（`meeting_type`/`room_no`/`mobile`/`viptime`/`credit`/`gift_credit` 均由后续 add-column 迁移提供）

## 七、已知边界 / 后续

1. **录制管理无真实数据源**：需对接 TRTC 云录制（开通服务、COS 存储、录制回调），另开任务。
2. **套餐体系未接入支付**：`swa_meet_user_package.source=buy` 预留，购买流程与 `swa_meet_order` 未打通。
3. **会议时长额度未扣减**：开会议程中不消耗套餐分钟数，需在会议开始/结束时记账。
4. 旧的 layui 视图（`views/site/log.blade.php`、`user.blade.php`、`setting.blade.php` 等）保留未删，已无路由指向。
5. `views/site/console/` 下有 10 个 `XX*` 临时残留文件（perl 批量替换产生），未被 git 跟踪，需手工删除。
