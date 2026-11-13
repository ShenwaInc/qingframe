# swa_meeting 开发总索引

> **所有 swa_meeting 任务开始前必读本文件**，恢复上下文后再动手。任务登记表在文末，
> 每次任务新建/状态变更时同步更新。状态：待开始 / 进行中 / 已完成 / 已搁置 / 已取消。

---

## 一、应用速览

| 项 | 值 |
| --- | --- |
| 应用名称 | 网络视频会议系统 |
| 标识（identity） | `swa_meeting` |
| 当前版本 | 1.13.1（version_code 2026111301）—— SM-022 订单在线支付对接 payment（下单/收银台/回调履约/原路退款+兜底） |
| 类型 | business 内置应用（module_type=1） |
| 开发商 | 神蛙科技（gxit.org） |
| 代码位置 | `/Users/shenwa/dev/qingframe/addons/swa_meeting/`（独立 git 仓库） |
| 远程仓库 | `https://e.coding.net/shenwa/qingframe-apps/swa_meeting.git` |
| 开发分支 | `dev-main`（master 由用户手动合并；`dev-openclaw` 为历史迁移分支） |
| 依赖微服务 | ucenter（用户） |
| 核心依赖 | 腾讯云 TRTC 实时音视频（Web SDK 4.15.22）、微信公众号 OAuth/JS-SDK |
| 产品定位 | 纯 Web 端轻量会议 SaaS：视频会议 / 语音会议 / CDN 云直播三模式，免装免登录，链接/扫码即入 |

## 二、架构与目录地图

```
addons/swa_meeting/
├── manifest.json            # 模块清单（版本号每次发布同步递增）
├── site.php                 # 主入口：ConsoleRequest/AppRequest 路由分发
├── install.php / uninstall.php / const.php
├── app/
│   ├── Controllers/
│   │   ├── BaseMeetingController.php      # 基类：响应封装
│   │   ├── web/MeetingWebController.php   # 后台：会议/会员/设置/额度套餐 CRUD
│   │   ├── app/MeetingAppController.php   # 移动端视图（首页/建房/入会/个人中心）
│   │   ├── app/AuthController.php         # 登录/注册/微信自动登录
│   │   └── api/MeetingApiController.php   # 移动端 API（create/tuiroom_config/opt 分发）
│   ├── Services/  RoomService / UserService / TrtcSigService（TRTC UserSig 签名）
│   ├── Models/    MeetRoom / MeetSetting / MeetUser / MeetOrder / CreditLog / CreditPack
│   └── Libraries/ TxCloud/TLSSigAPIv2 · Qrcode/phpqrcode
├── views/
│   ├── entry/   # 移动端（核心：room_meeting 会议页、room_index 首页、room_create 建房、
│   │            #   room_join/scan_join/list、user_* 个人中心、login、room_meeting_voice）
│   │   └── partials/  # 视频宫格布局(_video_layout_*)、底栏(_bottom_nav)、toast、音频头像
│   └── site/    # 后台 layui（setting/log/user/credit_pack 及其 _edit）
├── database/migrations/     # 5+ 迁移：room/setting/user/order/credit_log/…
├── public/                  # 模块静态资源入口（框架 public/addons/swa_meeting 软链接指向此处）
└── resource/assets/         # js（room-meeting.js 等版本化文件名防 CDN 缓存）、layui 等
```

> 任务档案与工具在本目录：`tasks/swa_meeting/`。其中 `tools/room-meeting-sim-test.js` 是会议页 JS 的行为仿真测试
> （Node 环境模拟 Vue 2 initMethods 与 TRTC 单容器播放语义），改会议页 JS 前后都应跑一遍。

## 三、关键路由与数据表

**移动端**（`/app/m/swa_meeting/…`）：`room/index` 首页 · `room/create` 建房 · `room/meeting` 会议页 ·
`room/join` / `room/join_by_code` / `room/scan_join` 入会 · `user/*` 个人中心 · `login`

**后台**（`/console/m/swa_meeting/…`）：`dashboard` 控制台概览 · `user` 会员（+`opt=add/edit`）·
`log` 会议管理（`type=video|audio`）· `record` 录制管理（预留）· `package` 会议套餐（+`opt=add/edit`）·
`setting` 系统设置 · `credit_pack` 额度套餐（旧版 layui，保留）

**API**（`/api/m/swa_meeting/…`）：`create` 建房 · `tuiroom_config` 会议配置 ·
`doMobileRoom/doMobileUser?opt=…` 兼容 API（详见应用根 `API.md`，923 行完整接口文档）

**数据表**：`swa_meet_room`（含 meeting_type 视频video/语音audio）· `swa_meet_setting`（key-value）·
`swa_meet_user`（含 viptime/password）· `swa_meet_order` 订单 · `swa_meet_credit_log` 额度流水 ·
`swa_meet_package` 会议套餐定义 · `swa_meet_user_package` 用户持包（剩余分钟/到期）·
`swa_meet_record` 录制（预留）。所有表含 `uniacid` 多租户字段。

## 四、开发约束（必须遵守）

1. **禁止改框架源码**；应用逻辑全部在 `addons/swa_meeting/` 内；git 提交在应用仓库内执行，禁推框架主仓库。
2. **Laravel 6 / PHP ^7.2 实际运行**（非 Laravel 12）：禁用 PHP 8 独有语法；DB facade paginate 在 L6 返回 Builder 而非 Paginator（历史踩坑）。
3. **TRTC 原生 SDK 直连**（TUIRoomKit 已于 2026-06-29 彻底移除，仅历史参考）：Web SDK 当前 4.15.22。
4. **严禁在服务器构建前端**（3.5GB 内存会 OOM）；构建只能在本地/受控 Docker 内做。
5. **静态资源缓存**：会议页 JS 采用「文件名带版本号」破 CDN 缓存（当前 `public/assets/js/meeting/room-meeting-1.0.8.js`，引用在 `views/entry/room_meeting.blade.php`）。改动 JS 必须同步改名 + 升版本，并改 Blade 引用与 HUD `VERSION`。
   - 改前先跑仿真测试：`node tasks/swa_meeting/tools/room-meeting-sim-test.js addons/swa_meeting/public/assets/js/meeting/room-meeting-X.js`（37 项断言：宫格行列、聚焦进出、duplicated play、语音离屏播放、mute-video 同步）。
   - 改模板后跑编译+交互测试：`node tasks/swa_meeting/tools/room-meeting-template-test.js`（需 jsdom 装在 /tmp/node_modules；真实 vue.min.js 挂载，单击宫格角标切换等交互断言）。
   - ⚠ **样式唯一源是 `public/assets/css/meeting.css`**：`_video_layout_css.blade.php` 已删除（它从未被 include，SM-006/007 曾改它而浏览器拿不到样式——SM-009 事故根因）。新增样式一律写进 meeting.css（页面以 ?t=time() 破缓存）。
   - **自动播放策略**：进页无手势前 `stream.play()` 必被 NotAllowedError 拦截（TRTC 弹「恢复播放」框）；手势后由 JS 的手势钩子自动重放。改播放逻辑时务必保留该机制。
   - **iOS 17 注意**：TRTC 对本地流用 `<canvas>` 渲染，容器内选择器要兼容 `video,canvas`。
   - **后台控制台（1.9.0 起）**：应用自有布局 `views/site/console/_layout.blade.php`，Tailwind（框架 `/static/tailwind/tailwind3.4.17.js`）+ Vue3（框架 `/static/vue/vue.global.js`），**零构建**，全部静态资源必须带 `?v={{ QingRelease }}`。
     - 改模板后必跑：`php tasks/swa_meeting/tools/blade-compile-check.php addons/swa_meeting/views/site/console`（真实 Blade 编译 + 指令冲突预检 + 产物 `php -l`）。
     - 改页面/接口后必跑：`node tasks/swa_meeting/tools/console-contract-check.js --verbose`（模板绑定↔JS 定义、opt↔后端分支、cfg 键↔page_json）。
     - ⚠ **Vue 事件名撞 Blade 指令**：`@error` `@disabled` `@checked` `@selected` `@required` `@readonly` `@class` `@json` `@props` `@env` `@auth` `@can` `@lang` 都是 Blade 内置指令，用作 Vue 事件必须写 `v-on:xxx`，否则编译成未闭合 IF → 整页 500。
     - Vue 插值一律 `v-text`/`v-html`，禁 `{{ }}`（会被 Blade 先吃掉）。
6. **响应约定**：控制器 `return $this->message(...)`，禁直接 `response()->json()`；调用微服务用 `serv('ucenter')->…`。
7. **安装脚本先于 migrations 执行**：install.php 不得向迁移建的表写数据，种子写进迁移 `up()` 内；迁移须加 `hasTable` 幂等保护。
8. **多租户**：`uniacid` 全覆盖；禁硬编码平台/站点 ID。
9. 入口方法默认 `main()` 而非 `index()`；后台必须保留前台直达入口（按钮/复制链接/二维码）。
10. 完整规范见框架根 [AGENTS.md](../../AGENTS.md) 与技能 qingframe-dev。

## 五、开发历程与当前进度（2026-11-05 梳理）

| 阶段 | 时间 | 提交量 | 内容 |
| --- | --- | --- | --- |
| 微擎→qingframe 迁移 | 2026-05（88 提交） | 高 | 整体迁移：Eloquent 替换 ThinkPHP ORM、Blade+layui 后台、Vue SPA 前台 legacy 保留、订单系统新增；见 `MIGRATION_REPORT.md` |
| TUIRoomKit 尝试→弃用 | 2026-05~06（27 提交） | 中 | Phase1 集成后因服务器 OOM 与体积问题于 06-29 完全移除，改原生 TRTC SDK 直连 |
| 功能补齐与修复 | 2026-07（44 提交） | 中 | 会员/额度套餐（credit_pack）、会议列表批量操作、CSRF 419 修复、L6 分页兼容、状态口径统一（0=已结束） |
| 停滞期 | 2026-08~10 | 0 | 无提交 |
| 实机回归大修 | 2026-11-03~04（38 提交） | 高 | 两天集中冲刺，详见下节 |

**2026-11 冲刺内容（1.7.x → 1.8.0）**：
- **11-03（UI/审查）**：审查 P0/P2 修复（jQuery 升级、install 补齐、userid 密码学随机）；用户端全线 UI 对齐腾讯会议设计稿（登录/注册/首页/创建会议/详情/个人中心）；扫码加入直达；9 位唯一会议编号。
- **11-04（会议页多人协作攻坚）**：TRTC SDK 4.11.3→4.15.22 + stop/play 分离修复 duplicated play()；显式订阅视频轨；宫格布局直渲（弃用隐藏容器+移 DOM）；离开者实时移出；结束会议广播与 action sheet；HTTPS 反代下 JSSDK 签名 URL 误拼修复；迁移幂等保护全覆盖。

**2026-11-05（1.8.1 / SM-004）**：修复「只显头像不显视频」「宫格布局不更新」两大硬伤。总根因是 `layoutTimer` 误写在 `methods`，被 Vue 2 `initMethods` 替换为 truthy noop，`updateLayout()` 防抖守卫永久短路、布局与渲染管道从未执行；同时重写播放管线（playTargets 记录流所在容器、stop→等待→play、失败重试、序号防错位），并清掉 pip 死代码与 `remote_vid_*` id 冲突。

**2026-11-06/07（1.9.0~1.9.1 / SM-010、SM-011）**：后台从 layui 整体改为 Tailwind + Vue3 零构建控制台（9 个页面、5 组菜单、列表全带关键词搜索），新增套餐体系 3 张表与录制/数据概览，并配套 Blade 编译校验、页面契约检查、路由白名单反射检查三个工具。随后修两处改造副作用：① 控制台路由未登记 `site::ConsoleRequest` 白名单 → `Method not found`；② 新增会议丢失旧表单的「创建者」→ `swa_meet_room.uid` NOT NULL insert 报错（并顺带修新增用户未写 uniacid）。

**2026-11-07（1.9.2 / SM-012）**：控制台 6 项细节修复。核心是一条被忽略的工程约束——**换代码 ≠ 升级数据库**：老环境 `swa_meet_user` 缺 `viptime` 等后期新增列，`count(*)` 不受影响的统计页正常出数，而显式 select 这些列的列表页直接 Unknown column 变空白、insert 直接报错。处理方式是三层兜底：`SchemaRepairService`（report 只读检测 / repair 按迁移 up() 幂等补全）+ 参数设置页一键修复入口 + `upgrade.php`/`install.php` 自动调用；同时代码侧改为按实际列裁剪，缺列环境也不崩。另外修了两类"看着没保存"的假象：GET 请求被浏览器复用缓存（加 `_t` + no-store）、写入后未回读（加 uniacid 回读校验）。

**2026-11-07（1.10.0 / SM-013）**：套餐管理新增「开通记录」页。核心决策是**不另建"开通日志"表，直接把 `swa_meet_user_package` 当开通记录用**（发放与购买都落这张表，分开必然对不上账）；统计卡与列表共用一个 `$applyScope` 口径闭包（杜绝"卡片 3 条、列表 5 条"）；行级 state/days_left 由后端算好，模板只展示。支持全部/生效中/近期到期(3~30天)/已过期/额度耗尽/已作废六口径、关键词搜索、调整/作废/恢复/删除（删除仅限已作废或已过期）。

**2026-11-08（1.11.0 / SM-014）**：加量包管理（CRUD）+ 购买记录 + 使用记录。定位仍是「同一笔账只落一张表」：加量包不另立余额，到账直接加进某条持包记录的 `minutes_left`，到期随套餐；购买记录与到账账本分表（作废/退款不改账本历史），名称与分钟存快照；发放走 `DB::transaction` 三写原子。

**2026-11-09（1.12.0 / SM-015）**：概览页「近 7 天建会趋势」空白。根因不是数据，是**渲染时序**：Tailwind Play CDN 用异步 MutationObserver 注入样式，Vue `$nextTick` 里的 `echarts.init` 抢在样式生效前执行，拿到 0×0 容器 → canvas 永久空白且无 resize 自愈（数字卡片不受影响，所以只有图表空）。修法是内联高度 + 尺寸轮询等待 + 库缺失/空态三分支。同日新增「客户端常用入口」三张卡（链接/复制/二维码）。

**2026-11-09（1.12.1 / SM-016）**：会员管理系统排查。方法与结论都值得记：先跑静态检查全绿，说明不是模板/绑定问题，于是逐条比对「界面能力 / 前端提交内容 / 后端白名单与校验」三者，抓到 6 处不一致 —— 其中两条是真伤：**编辑会员手机号前后端都没提交**（提示成功、数据没变，且手机号属登录凭据必须走账号中心）、**删除会员不级联**（持包/加量包/额度流水变孤儿，开通记录里出现空白用户）；另外发现编辑页把 `token`（入会凭据）随页面 JSON 下发。修复统一遵守两条原则：登录凭据只认账号中心（先 UpdateInfo 再同步本表）、删除要么级联干净要么明确保留（订单留作交易凭证）。

**2026-11-09（1.12.2 / SM-017）**：会员头像弃用「手填完整 URL」，改存储服务图片选择器。值得记住的是**这不是一处 bug，而是同一列存在两种数据形态**：客户端上传一直存相对路径（`serv('storage')->putFile()` 的 `path`），后台表单却让运营手填完整 URL，而列表两端都直接 `src=avatar` —— 于是「有的能看有的裂」。修法是把约定收回到框架标准：**库里只存 attachment 相对路径，输出统一 `tomedia()`**，表单用选择器（附件库 `core_attachment` 选图 / 上传 / 手填兜底），后端再做一次 `attachmentPath()` 归一化，让老数据与手滑提交的完整 URL 都能自动收敛。另外：控制台是 Tailwind+Vue3、不加载 layui，框架的 `tpl_form_image` 套不进来，选择器只能自建（`MeetCore.imagePicker`，纯 DOM，不接管 Vue 节点）。

**2026-11-09（1.12.3 / SM-018）**：套餐列表空白的根因是**框架 DB 是 PDO::FETCH_ASSOC（微擎惯例）—— Query Builder 的 get()/first() 元素是关联数组而非 stdClass**。三种教科书写法全部踩雷：`array_map(fn, $collection)` 直接 TypeError；`$row->field` 对数组访问 Fatal；`success($collection)` 的 `is_array()` 为 false，数据落进 msg 字段前端 data 拿空。三者都只在「列表有数据」时触发，所以之前概览/新增正常、列表空白，且地雷遍布套餐/加量包/开通记录/发放弹窗/会员编辑各页。修法：基类加 `rowsToArrays()` 归一（数组与 stdClass 双环境安全），加工段统一 `$row['field']`。**Eloquent（MeetUser::find）不受影响**——模型自己 hydrate 属性。教训：jsdom 前端测试测不出这类「后端有数据才崩」的问题，新增 `console-json-smoke-test.php`（本地建表造数据直调控制器，20 项）以后改后端必跑。

**2026-11-09（1.12.4 / SM-019）**：加量包管理补配套四件——定义「复制」（副本默认下架防误发放）、购买记录「调整备注」（金额/分钟是交易快照不可改，只有备注可维护——补齐购买记录的 U）、「按加量包筛选」（购买/使用两页同口径，SSR 注入全部状态的 boostOptions）、概览加量包统计卡组（与套餐统计对称，v-if 兜底防新 JS + 旧后端错位）。冒烟测试 25 项、boost 页测试 47 项。**教训：jsdom 测试的 mock 数据必须跟随后端 json 演进同步补段**（dashboard mock 缺 boost 段直接渲染崩，暴露了部署错位风险）。

**2026-11-09（1.12.5 / SM-020）**：套餐/加量包的状态开关恒显示下架 —— 又是 **tinyint 经 PDO 返回字符串**，`p.status === 1` 严格比较恒 false（SM-016 在会员列表踩过，这两页没同步）。同类一并修：开通记录「作废」按钮、购买记录「恢复」按钮、会议列表「进行中」徽章与结束按钮、概览最近会议状态。统一 `Number(x.status) === 1`。设置页三卡改 `grid lg:grid-cols-2` 两列。**关键教训：jsdom mock 数据必须用真实返回形态（tinyint = 字符串）** —— 之前测试写数字 `status: 1`，所以这类 bug 一直测不出来；本轮把 boost/package_record 的 mock 全部字符串化，并新建套餐页测试（此前无行为测试）。

**2026-11-11（1.13.0 / SM-021）**：身份角色体系重构为订阅制。**取消 level（会员/管理员）**，会议 mode 不再参与权限；套餐改为**用户一对一订阅**，无可用套餐时自动创建「免费版」（60 分钟/月、10 人、免费、长期）；**可用时长 = 每月分配 + 加量包剩余 − 本月已用**（自然月重置不结转），为 0 禁止建会并引导升级，入会不受限；参会人数按创建者套餐快照限额校验；后台可配视频消耗倍数。核心是 `QuotaService`（订阅保障/配额/幂等结算/懒结算），建会不再预扣而是**结束时按实际时长结算**（先月度后加量包、不足记透支）。客户端新增 5 页（我的套餐/升级/订单/我的加量包/购买），后台新增订单管理。**payment 服务在本框架不存在，按用户决策做占位**：下单→待支付→后台手动确认履约→退款标记，`fulfillOrder()` 已抽好供未来回调复用。教训：迁移里给已有表加列必须写 `hasColumn` 守卫（本轮 usage_log 建表后加列导致结算静默失败）。

**2026-11-13（1.13.1 / SM-022）**：对接 payment 服务完成在线支付。新增 `PayGateway` 适配层（探测/下单/收银台/退款，服务不可用给出可读原因）；`payResult` 回调做**金额校验 + 幂等履约**，`refundResult` 回调做逆向（套餐降级/加量包归零），`revertOrder()` 抽公共供后台兜底；后台退款改为「优先原路退款，未走在线支付的订单自动本地逆向」。**环境前提未满足**：payment 的 install 强制要求 gmp 扩展，本机 PHP 7.4.33 无 gmp，且服务未注册（microserver 空、core_paylog 未建），故用 21 项契约级测试（直调回调方法）验证业务逻辑，真实支付需先装 gmp + 后台安装服务 + 配置商户。

**当前状态**：前台多人会议核心链路经 SM-004~SM-009 收敛（1.0.8 / 1.8.6）；后台控制台完成改造并修复白名单、uid 必填、结构落后三处副作用，补齐套餐开通记录、加量包与两类记录、概览图表与客户端入口，并完成会员管理 6 项缺陷修复，当前版本 **1.13.1**，待实机回归（支付需先装 gmp 并安装服务）。

**待办线索（后续任务候选）**：
- 直播/屏幕分享两模式的实机验证与完善（PRODUCTS 宣称三模式，近期冲刺全部聚焦视频会议模式）
- 语音会议（room_meeting_voice，已统一复用视频视图）专项回归
- 支付闭环（`doMobileCharge` + payResult 回调）真实环境验证
- 微信 OAuth/JS-SDK 真实公众号全链路验证（本地不可用项）
- MIGRATION_REPORT §6.2 验证清单未勾选项逐项核销
- `swa_meet_order` 订单/额度体系与 credit_pack 的运营侧完善

## 六、任务登记表

| ID | 任务标题 | 状态 | 创建日期 | 完成日期 | 任务目录 |
| --- | --- | --- | --- | --- | --- |
| SM-001 | 开发前准备：进度分析 + 建立开发索引机制 | 已完成 | 2026-11-05 | 2026-11-05 | [archive/2026-11/2026-11-05-dev-index-setup](archive/2026-11/2026-11-05-dev-index-setup/TASK.md) |
| SM-002 | 视频会议页分析：多参会者宫格逻辑与视频画面渲染机制 | 已完成 | 2026-11-05 | 2026-11-05 | [archive/2026-11/2026-11-05-video-grid-analysis](archive/2026-11/2026-11-05-video-grid-analysis/TASK.md)（详版 [ANALYSIS.md](archive/2026-11/2026-11-05-video-grid-analysis/ANALYSIS.md)） |
| SM-003 | 硬伤根因分析：宫格无画面 + 布局不更新（updateLayout 被 methods/noop 毒化永久失效） | 已完成 | 2026-11-05 | 2026-11-05 | [archive/2026-11/2026-11-05-grid-bug-rootcause](archive/2026-11/2026-11-05-grid-bug-rootcause/TASK.md) |
| SM-004 | 修复两大硬伤：layoutTimer 归位 data + 重写播放管线 + 清 pip 死代码（1.0.4 / 1.8.1） | 已完成（待实机回归） | 2026-11-05 | 2026-11-05 | [archive/2026-11/2026-11-05-grid-bug-fix](archive/2026-11/2026-11-05-grid-bug-fix/TASK.md) |
| SM-022 | 订单在线支付对接 payment：PayGateway 适配（下单/收银台/退款探测与降级）、payResult 金额校验+幂等履约、refundResult 逆向（套餐降级/加量包归零）、后台退款优先原路退回并兜底本地逆向；21 项契约测试；环境需 gmp + 服务安装（1.13.1） | 已完成（待环境就绪联调） | 2026-11-13 | 2026-11-13 | [archive/2026-11/2026-11-13-sm022-payment-online](archive/2026-11/2026-11-13-sm022-payment-online/TASK.md) |\n| SM-021 | 身份角色重构为订阅制：取消会员/管理员 level 与会议 mode 权限；套餐用户一对一（无则自动建「免费版」）；可用时长 = 每月分配 + 加量包剩余 − 本月已用（自然月不结转），为 0 禁建会并引导升级、入会不受限；参会人数按套餐限额快照校验；后台视频时长消耗倍数；客户端 5 页（我的套餐/升级/订单/我的加量包/购买）+ 后台订单管理；payment 服务缺失按决策做下单/手动确认/退款占位，fulfillOrder 可复用（1.13.0） | 已完成（支付待接入） | 2026-11-11 | 2026-11-11 | [archive/2026-11/2026-11-11-sm021-subscription-refactor](archive/2026-11/2026-11-11-sm021-subscription-refactor/TASK.md) |\n| SM-020 | 状态开关与数据挂钩：tinyint 经 PDO 返回字符串导致 `status === 1` 恒 false（套餐/加量包开关永远下架，JS toggle 翻不动）；同类修开通记录作废按钮、购买记录恢复按钮、会议列表进行中徽章与结束按钮、概览最近会议状态，统一 `Number()`；设置页三卡改两列网格（1.12.5） | 已完成（待实机回归） | 2026-11-09 | 2026-11-09 | [archive/2026-11/2026-11-09-sm020-status-switch-setting-grid](archive/2026-11/2026-11-09-sm020-status-switch-setting-grid/TASK.md) |
| SM-019 | 加量包管理完善：定义「复制」（副本默认下架）；购买记录「按加量包筛选」+「调整备注」（补齐 U，快照字段不可改）；使用记录「按加量包筛选」+ chip；概览新增加量包统计卡组（累计到账/笔数/今日/在架）；冒烟测试扩 25 项、boost 页测试扩 47 项（1.12.4） | 已完成（待实机回归） | 2026-11-09 | 2026-11-09 | [archive/2026-11/2026-11-09-sm019-boost-management-enhance](archive/2026-11/2026-11-09-sm019-boost-management-enhance/TASK.md) |
| SM-018 | 修复 PDO::FETCH_ASSOC 连环 Fatal：Query Builder get()/first() 元素是数组（微擎惯例），`array_map(fn, $list)` TypeError / `$row->field` Fatal / `success($collection)` 数据落 msg —— 套餐列表空白（概览正常/新增成功的假象），同样的雷遍布加量包、开通记录、购买/使用记录、发放弹窗三数据源、会员编辑手机号同步、会员列表 avatar_url 派生等 20 处；基类新增 `rowsToArrays()` 统一归一；新增 `console-json-smoke-test.php` 后端接口冒烟（20 项）（1.12.3） | 已完成（待实机回归） | 2026-11-09 | 2026-11-09 | [archive/2026-11/2026-11-09-sm018-package-list-fetchassoc](archive/2026-11/2026-11-09-sm018-package-list-fetchassoc/TASK.md) |
| SM-017 | 会员头像改存储服务图片选择器：表单不再手填 URL，改「我的图片（core_attachment）+ 上传 + 手填兜底」弹窗，只提交 attachment 相对路径；列表/详情补 `avatar_url`（tomedia）渲染 + 占位图；后端 `attachmentPath()` 归一化（本站 URL/CDN/storage 前缀 → 相对路径，外链原样）+ 协议白名单校验；新增 `opt=attachment_list` / `attachment_upload`（扩展名 + getimagesize + 5MB 三重校验）；console-core 升 1.0.2（新增 upload/imagePicker）（1.12.2） | 已完成（待实机回归） | 2026-11-09 | 2026-11-09 | [archive/2026-11/2026-11-09-sm017-avatar-storage-picker](archive/2026-11/2026-11-09-sm017-avatar-storage-picker/TASK.md) |
| SM-016 | 会员管理 6 处缺陷：①编辑会员手机号前端不提交+后端白名单无 mobile（改走 ucenter UpdateInfo 再同步本表）②编辑页 page_json 泄漏 token（改详情白名单）③删除会员不级联（统一 purgeUsers 单事务清会议/录制/持包/加量包/额度流水，订单保留）④发放套餐不校验在架 ⑤昵称/姓名/头像长度无校验 ⑥tinyint 返回字符串时状态判断失效（统一 Number()）（1.12.1） | 已完成（待实机回归） | 2026-11-09 | 2026-11-09 | [archive/2026-11/2026-11-09-sm016-member-management-fixes](archive/2026-11/2026-11-09-sm016-member-management-fixes/TASK.md) |
| SM-015 | 概览页「近 7 天建会趋势」空白：根因是 Tailwind CDN 异步注入样式早于 echarts.init，容器 0×0；改为内联高度 + 尺寸轮询等待 + 库缺失/空态三分支；新增客户端常用入口卡片（链接/复制/二维码，jquery.qrcode canvas 优先 table 降级）（1.12.0） | 已完成（待实机回归） | 2026-11-09 | 2026-11-09 | [archive/2026-11/2026-11-09-sm015-dashboard-trend-and-entries](archive/2026-11/2026-11-09-sm015-dashboard-trend-and-entries/TASK.md) |
| SM-014 | 加量包管理（CRUD）+ 购买记录 + 使用记录：加量包定位为「给已持有套餐充值」，到账直接加 `swa_meet_user_package.minutes_left` 不另立余额；三张新表（定义/购买/到账账本，购买与到账分离、带名称与分钟快照）；发放走事务原子三写，作废不回滚已到账额度；使用记录只读账本 + uid 深链；加量包有未作废购买记录时拒绝删除（1.11.0） | 已完成（待实机回归） | 2026-11-08 | 2026-11-08 | [archive/2026-11/2026-11-08-sm014-boost-package](archive/2026-11/2026-11-08-sm014-boost-package/TASK.md) |
| SM-013 | 套餐「开通记录」：直接复用 swa_meet_user_package 不另建表；4 统计卡 + 6 口径（含近期到期 3/7/15/30 天）+ 关键词搜索；管理动作调整/作废/恢复/删除（删除仅限已作废或已过期）；状态口径前后端各只定义一次；概览预警深链（1.10.0） | 已完成（待实机回归） | 2026-11-07 | 2026-11-07 | [archive/2026-11/2026-11-07-sm013-package-record](archive/2026-11/2026-11-07-sm013-package-record/TASK.md) |
| SM-012 | 控制台细节 6 项 + 数据库结构幂等自检：新增 SchemaRepairService（缺表/缺列检测 + 按迁移 up() 幂等补全），参数设置页自检修复入口 + upgrade.php/install.php 双兜底；用户列表与写入按实际列裁剪（修「概览有 10 人、会员管理空白」与「新增用户 viptime 报错」）；套餐列表防缓存 + 写入回读；【控制台】→【概览】、去【预留】角标、顶栏外链新窗口（1.9.2） | 已完成（待实机回归） | 2026-11-07 | 2026-11-07 | [archive/2026-11/2026-11-07-sm012-schema-repair-console-polish](archive/2026-11/2026-11-07-sm012-schema-repair-console-polish/TASK.md) |
| SM-011 | 后台「新增会议」缺创始人（uid 必填）导致 SQL 报错：新增 opt=admins 三级兜底 + 弹窗创始人下拉 + 服务端归属校验；顺带修新增用户未写 uniacid（1.9.1） | 已完成（待实机回归） | 2026-11-07 | 2026-11-07 | [archive/2026-11/2026-11-07-sm011-console-new-meeting-uid](archive/2026-11/2026-11-07-sm011-console-new-meeting-uid/TASK.md) |
| SM-010 | 后台控制台改造：Tailwind + Vue3 全新控制台 UI（5 组菜单 9 个页面，列表全带关键词搜索，顶栏内容复刻换新样式）；新增会议套餐体系（3 张表 + CRUD + 用户持包发放）、录制管理（数据表预留 + 列表）、全局数据概览（会议/用户/订单/额度/套餐预警 + echarts 趋势）；新增 Blade 编译校验与页面契约检查工具（1.9.0） | 已完成（待实机回归） | 2026-11-07 | 2026-11-07 | [archive/2026-11/2026-11-07-sm010-console-vue3-tailwind](archive/2026-11/2026-11-07-sm010-console-vue3-tailwind/TASK.md) |
| SM-009 | 四项细节修复：语音无声回归(离屏容器播放)/成员管理弹层对齐邀请弹层/角标样式交付(删孤立CSS partial)/关视频 mute-video 全房间同步（1.0.8 / 1.8.6） | 已完成（待实机回归） | 2026-11-05 | 2026-11-05 | [archive/2026-11/2026-11-05-sm009-detail-fixes](archive/2026-11/2026-11-05-sm009-detail-fixes/TASK.md) |
| SM-008 | 黑屏热修：SM-007 的 :class 未引号连字符键 empty-cell 触发 Vue 生产版静默吞错 → 空 render 整页黑屏（TRTC 弹窗照常）。一行修复 + 新增模板编译回归工具（1.8.5） | 已完成 | 2026-11-05 | 2026-11-05 | [archive/2026-11/2026-11-05-blackscreen-hotfix](archive/2026-11/2026-11-05-blackscreen-hotfix/TASK.md) |
| SM-007 | 会议界面 5 项交互优化：宫格规则(≤4人4宫格)/单击角标双击聚焦/关视频BUG(健康检查误自愈)/空格加号占位邀请/主持人成员管理(member_control 信令)（1.0.7 / 1.8.4） | 已完成（待实机回归） | 2026-11-05 | 2026-11-05 | [archive/2026-11/2026-11-05-meeting-ui-overhaul](archive/2026-11/2026-11-05-meeting-ui-overhaul/TASK.md) |
| SM-006 | 头像层遮挡视频画面修复：cellVideoOn + 模板 v-show（1.0.6 / 1.8.3） | 已完成（待实机回归） | 2026-11-05 | 2026-11-05 | [archive/2026-11/2026-11-05-avatar-overlay-fix](archive/2026-11/2026-11-05-avatar-overlay-fix/TASK.md) |
| SM-005 | 实机回归：播放成功仍不出画 → 手势钩子重放 + iOS17 canvas 兼容 + 健康自检（1.0.5 / 1.8.2） | 已完成（待实机复测） | 2026-11-05 | 2026-11-05 | [archive/2026-11/2026-11-05-autoplay-black-fix](archive/2026-11/2026-11-05-autoplay-black-fix/TASK.md) |

<!-- 新任务在此行上方插入，编号递增：SM-005、SM-006… -->
