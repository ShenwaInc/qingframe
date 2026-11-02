# PROBLEMS — QC-019 多租户（uniacid）审计修复

> 问题编号接续 T14（QC-015）序列：P-158 起。格式沿用：`## P-xxx [切片] 标题（级别，状态）`。
> 状态：待修 / 已修（提交号） / 登记不修 / 待决策。

## P-158 [MT-02/MT-03] 用户端身份绑定可伪造：app 通道 20 处 user_id 信任点 + pay 绕过（P0，已修 f6ad029）

**发现**（2026-10-08 审计）：用户端 app 通道全部业务控制器以 `input('user_id')` 作为数据归属依据，
登录后不写任何会话身份（AuthController::login 仅更新 login_at 并回传 user_id JSON/跳转）。
框架在 app 通道本提供会话身份 `$_W['member']['uid']`（AppRuntime 中间件组装）与 session 机制，
qingcloud 未使用（全模块 0 处 `$_W` 引用，仅 site.php payResult 的 global 声明）。

信任点清单（20 处，横跨 6 控制器；✅=已会话化）：

| 控制器 | 信任点（file:line） |
| --- | --- |
| app/OrderController | ✅ :34(index) ✅ :61(create) ✅ :88(submit) ✅ :146(pay) ✅ :178(detail)——MT-02（d254cfc） |
| app/WorkOrderController | ✅ :35 ✅ :73 ✅ :114 ✅ :136——MT-03（f6ad029） |
| app/DeveloperController | ✅ :36 ✅ :55 ✅ :95 ✅ :117——MT-03（f6ad029） |
| app/SiteController | ✅ :35 ✅ :65 ✅ :99——MT-03（f6ad029） |
| app/CodeController | ✅ :34 ✅ :51 ✅ :77——MT-03（f6ad029） |
| app/AuthController | ✅ :149（center）——MT-03（f6ad029） |

**最锐利证据**：`app/Controllers/app/OrderController.php:149`
`if (!$order || ($userId && (int)$order->user_id !== $userId))` —— 不传 user_id（=0）时短路放行，
任意 order_sn 可唤起收银台（泄露品名/金额，可替付）；`index?user_id=N` 可翻看任意用户订单列表
（user_id 即顺序 uid，无保密性）。

**MT-02 修复记录（2026-10-09，提交 d254cfc）**：
- 身份源定案：服务端会话键 `qingcloud_user_id`（app 通道 AuthController::doLogin/doRegister
  成功后 `session()` 写入；logout 实做清除 + `session()->save()`）。
- OrderController 5 信任点身份一律取会话；**pay 归属校验改无条件**（`!$order || user_id !== 会话值`
  → 订单不存在），原 `($userId && ...)` 短路放行废除。
- URL user_id 全部降级为忽略（实测带 user_id=99999 仍只返回会话用户数据）。
- 登录链修正：登录/注册页从 api 通道切回 app 通道 doLogin/doRegister（带 CSRF），口令链从
  遗留 md5-remark 切 ucenter（QC-007 决策③，遗留链对 api 注册用户本已死），会话写入由此可达。
- 视图链：orders/order_create/order_detail/detail/layout/center 的 user_id 传参清理或会话回退；
  site.php::payResult 回跳 URL 去 user_id。
- 回归：E2E 越权用例 23 PASS / 0 FAIL（未登录拦截/双用户越权/伪造 user_id/0 元单/logout 闭环）。

**MT-03 修复记录（2026-10-09，提交 f6ad029，P-158 闭合）**：
- 其余 5 控制器 15 信任点按同一身份源会话化；Site@create/WorkOrder@create 页面补登录守卫；
  center 档案缺失时清残留会话回登录页。
- 视图修复面扩大（勘察新发现）：5 条页面提交链直连 api 通道无 token 现网必 401（QC-014 断链
  同型）→ repoint app 通道（site/save、code/activate、workOrder/submit、workOrder/reply、
  developer/apply）；11 个 blade 的 user_id 传参/链接全部清理（含 layout 导航、center 入口）。
- 5 个 JSON 端点裸 response()->json 切 message() 统一结构（规范 2.3 顺带纠正）。
- 回归：E2E 越权用例 62 PASS / 0 FAIL；api-verify 54 PASS / 0 FAIL（api 通道零波及）。

## P-159 [MT-04] API 通道归属校验 user_id=0 放行（P1，已修 MT-04）

**发现**：`site.php:41-44` `$requestUserId = (int) $request->input('user_id', 0); if ($requestUserId > 0 && $requestUserId !== (int) $authUser->user_id)` ——
校验仅在 user_id>0 时生效，携带 0/缺省一律放行。读接口（myCodes/mySecretKeys/mySites 等
`where('user_id', 0)`）查空无害；但 `orderCreate`（api/AccountController:250-276）会以
user_id=0 落库制造孤儿订单（占单号/污染统计）。

**修复方向**：user_id 缺省→取 token 归属；携带且≠token 一律 401；写接口显式拒绝 user_id=0。

**MT-01 证据修正（2026-10-08）**：原登记"orderCreate 可造 user_id=0 孤儿单"不成立——
`api/AccountController::orderCreate:255` 自带 `if (!$userId)` 拒绝，无孤儿路径。真实
user_id=0 写入路径为 activateCode/redeemCode（卡密核销）、authorize/register（站点）、
workorder/create（工单）、developer/register/createApp（开发者/应用），均已并入 P-162
统一修复；本条保留作为 site.php:42 `>0` 短路的原始证据（读接口全表泄露问题在 P-162#1/#9/#10）。

**MT-04 修复记录（2026-10-10）**：
- user_id 入参语义定案：**缺省/空串 → token 归属；携带非空值（含 '0'）必须恒等 token
  归属，否则 401**（`>0` 短路废除）。"写接口拒绝 user_id=0"由结构承接——控制器身份
  一律取 site.php 注入的鉴权产物（`$instance->apiUser`），不再读 input('user_id')，
  身份恒 >0，孤儿写路径不复存在。
- 传播机制：site.php 鉴权通过后 `$instance->apiUser = $authUser`（镜像 moduleSite 注入
  模式）；新增应用级基类 `api/ApiBaseController`（AGENTS 2.3 应用级基类口径）提供
  `apiUser(): CloudUser` fail-closed（未注入抛 HttpResponseException 401），6 控制器
  全部改继承。
- 回归：api-verify G1（携带他人 user_id 401）/G2（user_id=0 401）/G3c（本人恒等放行）
  实测通过。

## P-160 [MT-05] 双层标识口径撕裂：mc_members 按平台隔离 vs cloud_users 全局（P2，已修 93e80e8）

**发现**：QC-007 桥接后，口令主档在 ucenter（mc_members，SQL 恒绑 uniacid，注册落
"请求时的平台"= `i` 参数或 SITEACID 缺省）；而 cloud_users（api_token、phone 查重）与
订单/站点等业务表全局。多平台部署下同一用户换 `i` 访问：`serv('ucenter')->getUser($phone, [], 'mobile')`
按当前平台查 mc_members 查无此人 → 登录失败；注册侧 phone 全局查重又会挡住
其他平台的合法注册。单平台（本地 uniacid=1）不暴露。

**决策门**（MT-05 呈报，用户拍板前不动桥接链）：
- **方案A**：qingcloud 账户链钉死默认平台（SITEACID）——mc_members 注册/校验恒用缺省平台，
  不随 `i` 漂移。改动小，承认"qingcloud 是全局中台、账户不属于任何业务平台"。
- **方案B**：cloud_users/业务表引入 uniacid 维度——真·平台隔离，涉及 36 表加列 +
  全查询改造 + 缓存键加维度，属架构级改造。

**MT-05 呈报定稿（2026-10-10 勘察，待用户拍板）**：

**勘察事实**（file:line + 实库，呈报证据链）：

1. *框架链*：`SITEACID = (int)config('system.site.uniacid', 0)`（app/Http/Middleware/App.php:16，
   源自 .env `APP_UNIACID`，**本地当前 0**）；app/api 通道 `$_W['uniacid'] = $request->input('i', SITEACID)`、
   为空 abort(404)（AppRuntime.php:29,35）；`serv('ucenter')` 无参 → `UcenterService(0)` → 构造函数
   `empty($uniacid)` 回落 `$_W['uniacid']`（UcenterService.php:31-37）→ register/getUser/avatar/
   CheckUni/UpdateInfo/UpdateCredit 全部方法恒绑该平台；`serv('ucenter', N)` 支持构造传参
   （core.php:43-45）即钉平台合法通道，**N=0 时回落请求平台（=现状行为，天然平滑降级）**；
   `murl()` 恒追加 `i=$_W['uniacid']`（core.php:305）→ qingcloud app 内链全量传播当前平台。
2. *qingcloud 桥接触点全量清单（完整无遗漏，全模块 grep 核实）*：仅 2 控制器 5 调用点——
   api/AccountController register:55 / login:115（getUser+口令比对）/ profile:225（avatar）；
   app/AuthController doLogin:78 / doRegister:140。无积分/CheckUni/ResetPassword 引用；
   web 管理端零 ucenter 调用。
3. *撕裂机理*：注册@i=1 → mc_members(p1)+cloud_users(全局)；换 `i=2` 登录 →
   CloudUser::where(phone) 全局命中 → getUser@p2 查无此人 →"账号不存在"。**更锐利变体**：
   同一手机号两平台各有 mc_members 行时（本地实库即有：13344556677@p1 uid=6 与 @p2 uid=5），
   登录按"当前平台"解析口令档——档案主人被拿别人口令档校验，口令偶合即身份混淆登录。
   反向：p2 用户注册 p1 已占手机号 → cloud_users 全局查重拒绝，合法注册被挡。
4. *实库证据（dev5_qingruyun）*：3 平台并存（uniacid=1/2/3）；mc_members 9 行@p1 + 5 行@p2；
   cloud_users 现存 1 条档案桥接 uid=15@p1（MT-04 清理后），暂无跨平台漂移档案。

**方案A：账户链钉死默认平台（SITEACID）**

- 口径：qingcloud 是全局中台——账户/订单/市场全局（35 表既定设计维持），唯 mc_members
  主档恒落 SITEACID 平台，不随 `i` 漂移。
- 改动面：2 控制器 5 调用点 `serv('ucenter')` → `serv('ucenter', SITEACID)`（每控制器收敛
  为一个取实例方法，注释标注 MT-05 决策）；无迁移、无结构变更、manifest 不提版。
- 兼容性：SITEACID=0（未配置）时构造回落请求平台 = 现状行为，零破坏平滑降级；配置
  APP_UNIACID 后即刻钉死。
- 存量数据：需勘测"cloud_users.uid → mc_members.uniacid ≠ pin"漂移档案（本地 0 条，生产
  未知须勘测 SQL）——有则一次性在 pin 平台补建口令档，无则无操作。
- 联动收益：MT-06 phone 唯一索引维持全局单列方案（无需 uniacid 复合）；MT-02 会话键
  `qingcloud_user_id` 无平台维度自洽不动。
- 风险：①SITEACID=0 部署不生效（部署指引：多平台部署必须配置 APP_UNIACID）；②本地
  APP_UNIACID=0 → 钉平台代码本地不激活，全栈免疫验证（注册@i=1 → 登录@i=2 成功）需临时
  改 1（.env 属框架保护文件，单独请授权）；③与 swa_* 成员身份不互通（mc_members 本按平台
  隔离，钉死后是确定性口径；跨应用 SSO 属框架文档 23 范畴，qingcloud 从未依赖）。

**方案B：cloud_users/业务表引入 uniacid 维度**

- 口径：真·平台隔离，qingcloud 从中台变为"每平台一套"。
- 改动面（架构级）：35 表加列迁移+存量回填；22 控制器+约 20 服务数百查询点位全改；
  `qingcloud_user_id` 会话键加平台维度；api_token/site.php 鉴权链加平台；`qingcloud:*` 缓存键
  全量加维度（CacheService::system_key 平台参数补传）；管理端从"全局运营"重定义为"按平台
  运营"（产品语义重设计）；payment 收银台回调链核对；MT-06 改复合唯一 (uniacid,phone)。
- 冲突：推翻 MT-01/T14 已备案的"全局中台无 uniacid 是设计"（本文件附：设计口径备案）——
  不是修缺陷而是产品重定位。
- 风险：工程量约为已完成 MT-01~04 总和的数倍；回归面全量（77 api + 85 E2E + 全矩阵人工）；
  数据回填规则需产品定义。
- 适用前提：仅当产品要求"各业务平台的 qingcloud 用户/订单/市场独立"（定位从中台改为
  平台内应用）。

**建议：方案A**。理由：①与既定全局中台设计零冲突，不推翻任何已定案决策；②改动面
5 调用点，一次回归闭环；③撕裂唯一受害侧就是账户链（业务表本就全局且自洽），方案A 恰好
只修这一侧；④方案B 的隔离诉求与中台定位矛盾，真需要时属产品重定位另立任务。

**MT-05 修复记录（2026-10-10，用户拍板方案A + 授权本地 .env 临时改 1，提交 93e80e8）**：
- 实现：api/AccountController 与 app/AuthController 各新增 `ucenterService()` 收敛方法
  （`serv('ucenter', SITEACID)`，注释标注 MT-05/P-160 定案与降级语义），5 调用点切换；
  SITEACID=0 时 UcenterService 构造回落请求平台 = 历史行为（零破坏降级）。无结构变更，
  manifest 不提版。
- 免疫 E2E 实测（脚本 `mt05-immunity-test.sh`，12 PASS / 0 FAIL）：注册@i=1 →
  mc_members.uniacid=1（钉平台落库）；登录@i=2 / i=3 正密码成功（修复前"账号不存在"）；
  错密码@i=2 → "密码错误"（口令档恒在钉平台解析，同号双档错配面消除）；api 注册@i=2 →
  口令档仍落平台1（注册侧不漂移）；api 登录@i=2 + profile token 可用。
- 回归：api-verify **77 PASS / 0 FAIL**（连续 4 轮稳定；php 容器重启后首跑曾现 20 FAIL
  token 失效级联，未复现、与改动无关——钉平台不触碰 token 签发链，判定冷启动抖动，
  登记供 MT-07 留意）+ MT-02 E2E 23 PASS + MT-03 E2E 62 PASS。
- 环境备案：本地 .env `APP_UNIACID` 0→1（用户授权；AGENTS 1.5 文档化单平台调试开关，
  php 容器 `artisan serve` 主进程启动快照 .env，改后须 `docker restart qingframe-php`）；
  存量数据勘测：cloud_users 档案-口令档跨平台漂移本地 0 条（testerA@p1 一致），生产部署
  上线钉平台前须执行同款勘测 SQL（漂移档案在 pin 平台补建口令档）。
- 数据清理：今日 5 轮 api-verify + mt02 残留全清（用户 165-181/订单 111-115/工单 71-74/
  应用 62-65 级联/授权行/TESTCODE 卡密/mc_members 165-181）；testerA、id=1 夹具链、
  T6/T8 孤儿（订单×6 工单×2）按既定备案保留。

## P-161 [MT-06] cloud_users.phone 无唯一索引，并发注册可重复（P3，已修 MT-06）

**发现**：建表迁移 `2026_06_24_060026_create_cloud_users_table.php` 仅 index(user_type/status/
login_at)，phone 无唯一索引；注册查重为应用层全局 `CloudUser::where('phone')->exists()`
（api/AccountController:48），并发窗口下双请求可同号双注册（此后 mc_members 侧
uniacid+mobile 口径还会与之错位，见 P-160）。

**修复方向**：存量查重 → 幂等迁移加唯一索引（hasIndex 守卫）→ manifest 版本提升 →
并发注册回归（1 成 1 拒）。与 P-160 方案B 冲突时（若引入 uniacid 复合唯一）以 MT-05 定案为准。

**结案（2026-10-12 MT-06）**：
- 迁移 `2026_10_12_000001_add_unique_index_to_cloud_users_phone.php`：SHOW INDEX 守卫
  幂等（Laravel 6 无 hasIndex API，模式沿 2026_09_28_000002 先例）；down() 实测发现
  Blueprint 显式传入索引名**不自动补表前缀**（`dropUnique('cloud_users_phone_unique')`
  生成无名索引致 DROP 报错），改用原生 `ALTER TABLE ... DROP INDEX \`ims_cloud_users_phone_unique\``
  后 down/up 全周期验证通过。本地存量勘测 0 重复（生产部署前须跑同款勘测 SQL，见 PROGRESS 部署指引）。
- 注册链并发兜底：api/AccountController::register 与 app/AuthController::doRegister 的
  catch 链新增 QueryException 分支，1062+phone_unique 转友好「该手机号已注册」（并发回归
  实证：双通道 8 轮并发全部 1 成 1 拒、无 SQLSTATE 裸错误泄露）。
- **残留风险备案（不修，桥接链 MT-05 定案不动）**：真并发窗口下 ucenter register 应用层
  查重（pdo_get）同样存在竞态，mc_members 无 (uniacid,mobile) 唯一索引——实测 8 轮并发
  3 轮产生孤儿口令档（撞索引方已在 mc_members 落档后于 cloud_users 层被拒）。该批孤儿
  仅占用 uid 无业务危害（cloud_users 无档案即不可登录 qingcloud），生产如需根除须改
  ucenter 微服务（框架，另行走授权）。MT-07 收口时无须动作。

## P-162 [MT-04] api 通道归属缺口横扫：全表泄露/无归属写/免签支付（P0，已修 MT-04）

**发现**（2026-10-08 MT-01 逐控制器通读，矩阵详见 MATRIX.md §五）：P-159 原只登记
site.php 短路与 orderCreate 单点；实际持任一合法 api_token 后的缺口横扫 api 6 控制器，
共 19 项，其中 P0 级 9 项：

- **全表泄露（服务层 `!empty($filters['user_id'])` 跳过过滤）**：workorder/list（全表工单
  with user）、account/orders（全表订单 with user→买家整行含 api_token）、developer/apps
  （全表应用含他人 draft）——OrderService:22 / WorkOrderService:28 / ApplicationService:33 三处同型。
- **无归属读**：workorder/detail（find 无绑定，含联系方式/反馈/日志）、authorize/query+status、
  goods/payQuery。
- **无归属写**：developer/updateApp、publishApp、publishVersion、saveGoods（任意 token 改任意
  应用/发版/上下架/改价）、workorder/feedback（任意写他人工单 report+log）。
- **user_id=0 孤儿写**（P-159 证据修正后归属此）：activateCode、redeemCode、authorize/register、
  workorder/create、developer/register、createApp。
- **支付完整性**：goods/payNotify 验签可选（pay_secret 未配置跳过）+ paySuccess 不复核金额
  （$payAmount 仅入备注）→ 任意 token 置任意 pending 订单已支付。
- **输出泄露**：developer/orders(sell) with('user') 卖家可见买家 api_token（账户接管级）；
  account/profile toArray 全行回显（CloudUser 无 $hidden，存量 app 链用户 remark=md5 口令哈希）。

**修复方向**（MT-04 执行，scope 需由"site.php+AccountController"扩为 api 6 控制器+3 服务层
list 签名+模型 $hidden）：身份源一律取 token 归属；服务层 list 对 user_id=0 显式拒绝或空集；
写端点补资源 owner==token 用户校验；payNotify 验签强制+paySuccess 金额复核；CloudUser 等输出
模型补 $hidden。

**MT-04 修复记录（2026-10-10，十九项逐项闭合）**：身份源改造见 P-159 修复记录（apiUser
fail-closed，全控制器弃用 input('user_id')）。十九项对应关系：

| # | 闭合方式 |
| --- | --- |
| 1/9/10 全表泄露×3 | 控制器身份恒为 token 归属（>0，服务层过滤恒生效）+ 三服务 list 加防御纵深：user_id 键显式携带 ≤0 → 返回空集（键缺省=管理端全局视角不变） |
| 2 工单 detail | `where('user_id', apiUserId)->find()` 归属绑定 |
| 3 工单 feedback | 先 load 归属内工单，不存在即拒；report/log 写入在归属校验之后 |
| 4/5/6/7 应用写×4 | DeveloperController 新增 `ownedApp()`：应用不存在或 owner≠token 一律按"应用不存在"拒绝；updateApp/publishApp/publishVersion/saveGoods 四端点入口统一调用 |
| 8 payNotify+paySuccess | 验签强制（pay_secret 未配置 → "回调通道未开通"拒绝，跳过分支废除）；OrderService::paySuccess 幂等检查后加金额复核（`abs(payAmount-actual_price)>0.001` 抛异常），site.php 网关回调与 api payNotify 双入口同防护，0 元单走幂等分支不触达 |
| 11 卖单泄露买家 | CloudUser 补 `$hidden=['api_token','uid','remark']`（接管级/遗留口令哈希/内部桥接列）；login/register 响应显式字段输出不受影响，web 视图属性访问不受影响 |
| 12 孤儿核销×2 | activateCode/redeemCode 身份=apiUserId（恒 >0） |
| 13/14/15 孤儿写×3 | authorize/register、workorder/create、developer/register/createApp 同上 |
| 16 authorize query/status | query 重写：`whereIn('site_id', 本人站点ids)` 归属 scope + site_id/authorize_code AND 语义（顺带修原 orWhere 混拼）；status 站点 `where('user_id',…)->find()` |
| 17 profile 全行回显 | CloudUser $hidden 承接（api_token/uid/remark 不再序列化输出） |
| 18 payQuery | `where('order_sn',…)->where('user_id',…)` 订单归属绑定 |
| 19 uploadFile | 备案不修（无归属概念，随机路径公开存储，属框架存储能力范畴）；控制器加 apiUser() fail-closed 显式化 |

行为变更备案：①携带 user_id=0 的存量客户端从放行变 401（残缺客户端状态，正向反馈）；
②profile 序列化输出失去 uid/api_token/remark 字段（Uniapp 取 uid 应改用 login/register
响应）；③authorize/query 双参数同时携带从 OR 变 AND。回归：api-verify **77 PASS / 0 FAIL**
（既有 54 全绿 + 新增 G 组 23 项越权用例：恒等校验/全表泄露/资源越权/验签金额/输出脱敏/
阳性对照全过）。

## P-163 [MT-02] QC-012 视图未跟上一组存量缺陷：购买入口断裂/参数错位/价格恒0/PHP8语法500（P1，已修 d254cfc）

**发现**（2026-10-09 MT-02 勘察实测）：QC-012 三表改造（SPU/SKU/plan）后用户端视图未同步，
订单链入口在现网即断：
1. **详情页购买套餐区静默消失**：`views/app/detail.blade.php` 遍历 `$app->goods`，而
   `CloudApplication` 的 `goods()` 关系 QC-012 后已不存在（仅存 `goodsSkus()`）——
   `$app->goods` 取值 null → `?? collect()` → 计数 0 → 区块不渲染（HTTP 200 但无购买入口，
   页面不报错故无人察觉）；`IndexController::detail` 的 `with('goods')` 同名空载。
2. **order_create 提交参数错位**：视图 body 传 `goods_id={{ $goods->id }}`（真商品 id），
   而 `GoodsService::getPlan()` 期望 plan id（QC-012 后购买单元=plan）→ 查错表/查错行。
3. **价格恒 ¥0.00**：视图显示 `$goods->current_price`，cloud_goods 表无此列（价格在
   cloud_goods_plan.price）→ `number_format(null)` 恒 0.00。
4. **blade PHP8 nullsafe 语法 500**：`?->`（PHP 8.0+）出现在 orders.blade.php:31、
   order_detail.blade.php:22/24、detail.blade.php:70——本地容器 PHP 7.4 实测
   `order/index` HTTP 500（syntax error, unexpected '->'），订单页与**支付回跳落地页**
   （order_detail）现网即坏。

**修复记录**（2026-10-09，提交 d254cfc）：detail 套餐区改 `$plans`（控制器
`with('goodsSkus.plans.sku.goods')` + GoodsService::planSellable 预滤）按 plan 粒度展示
（名称/周期/价格取 plan）；购买链接传 `plan_id`；价格显示 `$plan->price`；订单链 3 个 blade
4 处 `?->` 改 PHP 7.2 兼容三元。E2E 实测：购买入口恢复渲染、价格正确、订单页/回跳页 200。
**MT-03 顺带修完**（提交 f6ad029）：其余 `?->` 实勘 **6 处**（MT-02 备案 7 处系计数偏差，
修正登记）——authorizes×2、code_records×1、work_order_detail×2、work_orders×1，全部改
PHP 7.2 兼容三元，A 会话渲染实测 200。本项彻底闭合。

## P-164 [备案] 公开端点暴露未发布版本与安装包路径（P3，登记不修，MT-04 白名单复查新发现）

**发现**（2026-10-10 MT-04 白名单复查）：白名单公开端点 `application/versions` 与
`application/structure`（无需 token）返回任意应用的**全部版本（含 draft/developing）**
及 `source_package_path`——未发布包路径可被匿名枚举，而包文件落 public storage 可直达
下载。latestVersion 已按 status=released 过滤，唯这两端点未滤。

**不修理由**：公开市场行为设计调整（安装器数据源口径），超出 MT-04 归属收紧范围；
是否公开 draft 属产品决策。建议后续片处理：versions/structure 按 status=released 过滤
（structure 保留给开发者本人 draft 的通道可经 token+ownedApp 另开）。

## 附：设计口径备案（非缺陷）

- **36 表无 uniacid 列（MT-01 核实实库 35 张，cloud_application_goods/cloud_user_order 已消亡）/ 管理端全局视角 / `qingcloud:*` 缓存键无平台维度**：全局中台既定设计
  （T14 审计基准已确认"表无 uniacid 不审多平台隔离"），本任务不判缺陷；若 MT-05 定案方案B
  则一并改造。
- **16 处 `public $uniacid` 死属性**：控制器声明未使用，疑似预留；**MT-01 已定案删除并执行**
  （依据与 16 处明细见 MATRIX.md §六）。
- **全局键唯一索引完备**：api_token/order_sn/flow_sn/authorize_code/site_identifier/key_id/code
  均有 unique（迁移核实），全局键查询合法。
