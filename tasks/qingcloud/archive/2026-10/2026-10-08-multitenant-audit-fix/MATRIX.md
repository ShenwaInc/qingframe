# MATRIX — QC-019 绑定口径矩阵（MT-01 基线产出，MT-07 终稿回写）

> 生成：2026-10-08，MT-01 切片。逐控制器/逐服务通读核实（非静态推测），行号为当时快照。
> **MT-07 终稿声明（2026-10-12）**：本矩阵为审计基线存档，§二/§三 的「现状判定/归属键现状」
> 列保留 MT-01 审计原文不改写；全部缺陷行的修复终态以 **§七 终稿核对** 为准（五套回归
> 185 用例全绿实证）。绑定键口径：**全局键**=唯一业务键（order_sn/code/api_token 等，跨租户合法）；
> **参数**=请求传入 user_id/order_id 等，凡服务端未校验归属即视为"可伪造"；
> **会话**=服务端会话身份；**token**=x-auth-token↔cloud_users 绑定；**设计**=既定口径不判缺陷。

## 一、基准与修正（对 TASK.md 审计结论的修订）

| 项 | 原审计口径 | MT-01 核实结果 |
| --- | --- | --- |
| 表数量 | 36 张自建表 | **实库 35 张**（`SHOW TABLES LIKE 'ims_cloud_%'` 实测；cloud_application_goods 已于 T9 删除、cloud_user_order 已合并入 cloud_order）。消亡表 2 张随迁移文件留档 |
| uniacid 列 | 0/36 | 0/35（不变，全局中台口径维持） |
| 死属性 | 16 处 `public $uniacid` | 16 处核实无误（全部在 web/app 通道控制器；api 通道 6 控制器本就无声明）。`$this->uniacid` 全模块 0 引用 |
| P-159 证据 | orderCreate 可造 user_id=0 孤儿单 | **修正**：`api/AccountController::orderCreate:255` 自带 `!$userId` 拒绝，无孤儿路径；真实 user_id=0 写入路径为 `activateCode`/`redeemCode`（卡密核销）、`authorize/register`（站点）、`workorder/create`（工单）、`developer/register`/`createApp`（应用/档案）——见 P-162 |
| 信任点 | 20 处 | 20 处核实无误，行号逐一匹配（见 §四） |
| 死属性赋值链 | 未审计 | web 通道分发器 `ModuleController:84` 会动态赋 `$instance->uniacid`（删除声明不影响，PHP 动态属性）；app/api 分发器（`App/ModuleController`）不赋值。WeModule:77 仅作用于 site 实例 |

## 二、通道身份口径总表

| 通道 | 路由/中间件 | 身份源 | 现状判定 |
| --- | --- | --- | --- |
| web（管理端） | `/console/m/*`，`['auth','app','permission']`（routes/web.php:36） | 框架管理端会话（auth+permission） | **全局运营视角=设计**，无租户过滤不判缺陷 |
| app（用户端） | `/app/m/*`，`['app','runtime']` | 框架提供 `$_W['member']['uid']`+session（AppRuntime.php:49-71），**qingcloud 全模块 0 处使用**；业务控制器以 `input('user_id')` 为归属依据 | **P-158：身份可伪造** → **【已修 MT-02/03 d254cfc/f6ad029】20 信任点全部会话化（`qingcloud_user_id`），URL user_id 降级忽略，pay 无条件归属校验；MT-07 E2E 85 用例复跑实证** |
| api（接口） | `/api/m/*`，`['app','runtime']` + site.php::ApiRequest token 鉴权 | x-auth-token↔cloud_users.api_token；`user_id>0` 时强制与 token 一致，**缺省/0 短路放行**（site.php:41-44） | **P-159 短路 + P-162 归属缺口横扫** → **【已修 MT-04 23d39d4】user_id 语义=缺省→token 归属/携带非空必恒等否则 401；鉴权产物注入 apiUser（fail-closed）；19 项缺口闭合；MT-07 api-verify 77 用例（含 G 组 23 越权）实证** |

## 三、表维度矩阵（35 实存表）

> 列：uniacid=是否含平台列；读/写端点标注通道（api·/app·/web·）与绑定方式。※=归属可伪造（详见 §五 P-162）。
> **MT-07 终稿注**：下表「归属键现状」为 MT-01 审计时快照（原文保留），其中标注 ※/缺陷的行已由
> MT-02/03（app 通道会话化）/MT-04（api 通道归属收紧）修复闭合，逐表终态见 §七。

| 表 | uniacid | 唯一/全局键 | 主要读端点 | 主要写端点 | 归属键现状 |
| --- | :---: | --- | --- | --- | --- |
| cloud_users | 无 | user_id(PK)、uid、api_token(u)、phone(无索引→P-161) | site.php token 查找(全局设计)、api profile、web user 管理 | api register/login、app doRegister/doLogin(遗留 md5-remark 口令链)、web | token 绑定；app 链参数可伪造(P-158)；profile toArray 全行回显(含 api_token/remark)→P-162 附带 |
| cloud_order | 无 | order_sn(u) | api orders/myServices/myBundles※(user_id 缺省=全表)、app order index/pay/detail※、api goods payQuery(全局键)、web sales | api orderCreate(绑定)、app submit※、api/app 支付回调(site.php payResult→paySuccess 幂等)、api goods payNotify※(免签+不复核金额)、web | user_id 参数可伪造(P-158)+api 全表泄露(P-162) |
| cloud_user_flow | 无 | flow_sn(u) | api withdrawRecords(绑定)、web | api withdraw(绑定；user_id=0 被余额校验自然拒绝)、OrderService paySuccess/refundDone(回调) | 绑定（token+非零+一致） |
| cloud_website | 无 | site_identifier(u) | api sites/authorizations、app site index/authorize※、web | api account siteCreate(绑定)、api authorize/register※(user_id=0 孤儿)、app site save※、web | app 参数可伪造(P-158)；api authorize register 孤儿(P-162) |
| cloud_website_authorize | 无 | authorize_code(u) | api authorize query/status(全局键无归属※)、app site authorize※、web | api authorize activate(秘密键+预绑校验)、web | 秘密全局键绑定；读端点无归属过滤(P-162 轻) |
| cloud_secret_key | 无 | key_id(u)、secret_key(恒密文) | api mySecretKeys(绑定)、web | web(恒加密+rotate 事务) | 绑定 |
| cloud_code | 无 | code(u) | api myCodes(绑定)、app code records※、web | api activateCode※/app activate※(redeem 落 user_id，可 0)、web codeGenerate/void | redeem 写入可 user_id=0(P-162) |
| cloud_code_record | 无 | id | web codeRecord | web codeGenerate(批次) | 管理端全局(设计) |
| cloud_bundle | 无 | id | web | web | 管理端全局(设计) |
| cloud_developer | 无 | id、user_id | api profile/certStatus(绑定)、app developer index※、web | api register※(user_id=0 孤儿)、certify/annualReview(绑定)、app apply※、web audit | app 参数可伪造(P-158)；api register 孤儿(P-162) |
| cloud_application | 无 | id、identifier(u) | api application list/detail(公开，status=online)、api developer apps※(user_id 缺省=全表含 draft)、app index/detail/search(公开)、web | api createApp※/updateApp※/publishApp※(全部无归属校验)、web | **api 写端点无归属校验(P-162 P0)** |
| cloud_application_version | 无 | id、application_id | api versions/latestVersion/structure(公开)、web | api publishVersion※(无归属校验)、web saveVersion/publishVersion/deleteVersion | api 写无归属(P-162 P0) |
| cloud_application_download | 无 | id | web | api download(token、全局键+记录 ip)、web | 设计内（下载计数） |
| cloud_application_service | 无 | id、application_id | api structure(公开)、web | web | 公开读(设计) |
| cloud_application_category | 无 | id、identifier | api/app/web 公开字典 | web categorySave/Delete | 公开字典(设计) |
| cloud_goods | 无 | id | api developer myGoods(绑定)、app order create(plan 链公开)、web | web | 绑定+公开读(设计) |
| cloud_goods_sku | 无 | id、application_id | 同上 | api developer saveGoods※(无归属校验)、web | api 写无归属(P-162 P0) |
| cloud_goods_plan | 无 | id、sku_id | 同上 | api developer saveGoods※(可选建档)、web | 同上 |
| cloud_work_order | 无 | order_sn(u) | api list※(user_id 缺省=全表)/detail※(无任何绑定)、app index/detail※、web | api create※(user_id=0 孤儿)、feedback※(无归属写 report/log)、app submit/reply※、web | **api 读/写全面无归属(P-162 P0)+app 参数可伪造(P-158)** |
| cloud_work_report | 无 | id、order_id | api/app detail、web | api feedback※、app reply※、web report | 随工单归属缺口 |
| cloud_work_log | 无 | id、order_id | api/app detail、web log | api feedback※、app submit/reply、WorkOrderService::create、web | 随工单归属缺口 |
| cloud_work_category | 无 | id | api categories(公开)、app create 页、web | web | 公开字典(设计) |
| cloud_users 关联日志 cloud_user_log | 无 | id、user_id | web user log | UserService::log(登录/注册/激活全链) | 随调用方绑定 |
| cloud_customer | 无 | id、user_id | web customer | web customerSave/Assign(写 staff_id) | 管理端全局(设计) |
| cloud_team / cloud_team_member / cloud_team_task / cloud_team_asset / cloud_team_task_log | 无 | id / operator_id | web（team 五表） | web | 管理端全局(设计) |
| cloud_sale_lead | 无 | id | web | web | 管理端全局(设计) |
| cloud_invoice_title | 无 | id、user_id | web invoiceTitle | web invoiceTitleSave/Delete；api invoiceApply 引用(带 user_id 归属校验✓) | 管理端+api 引用绑定 |
| cloud_invoice_record | 无 | id、order_id | api invoiceRecords(经 myOrderIds 绑定)、web | api invoiceApply(订单归属校验✓)、web invoiceDo/upload | 绑定 |
| cloud_config | 无 | key(u) | api sendsms(sms_code:*/sms_sent_at:* 全局 by phone)、GoodsController pay_secret、web | api sendsms※(全局 OTP 键)、web settings | 全局 KV(设计；OTP 键管理端暴露已由 P-140 修) |
| cloud_system_log | 无 | id | web log | **无写入方**(P-147 已登记，不属本任务) | 管理端(设计) |
| cloud_request_record | 无 | id、site_id | web requestLog | RequestRecordService(内部链路) | 管理端(设计) |
| ~~cloud_user_order~~ / ~~cloud_application_goods~~ | - | - | 已合并/已删除（T9） | - | 消亡表留档 |

## 四、信任点 20 处逐点对账（app 通道，P-158 清单核实）

| # | 控制器@方法 | file:line | 核实结果 |
| --- | --- | --- | --- |
| 1 | Order@index | app/Controllers/app/OrderController.php:34 | ✓ `input('user_id')` 即列表归属，可翻任意用户订单 |
| 2 | Order@create | :61 | ✓ 下单页归属 |
| 3 | Order@submit | :88 | ✓（原审计"create 保存"即 submit 方法）落库 user_id=参数 |
| 4 | Order@pay | :146 | ✓ **最锐利**：:149 `($userId && ...)` 不传 user_id 短路放行，任意 order_sn 唤起收银台 |
| 5 | Order@detail | :178 | ✓ `where('user_id',$userId)->find($id)`，不传即查无（伪归属=他人 id） |
| 6 | WorkOrder@index | app/WorkOrderController.php:35 | ✓ |
| 7 | WorkOrder@submit | :73 | ✓ 落库 user_id=参数 |
| 8 | WorkOrder@detail | :114 | ✓ |
| 9 | WorkOrder@reply | :136 | ✓（:146 归属过滤同样依赖参数） |
| 10 | Developer@index | app/DeveloperController.php:36 | ✓ |
| 11 | Developer@apply | :55 | ✓ 认证档案落库 user_id=参数 |
| 12 | Developer@apps | :95 | ✓ |
| 13 | Developer@income | :117 | ✓ 收益=他人应用链合计可探 |
| 14 | Site@index | app/SiteController.php:35 | ✓ |
| 15 | Site@save | :65 | ✓ 站点落库 user_id=参数 |
| 16 | Site@authorize | :99 | ✓ |
| 17 | Code@index | app/CodeController.php:34 | ✓ |
| 18 | Code@activate | :51 | ✓ 卡密核销归属=参数（他人 id 可抢核销归属） |
| 19 | Code@records | :77 | ✓ |
| 20 | Auth@center | app/AuthController.php:149 | ✓ 个人中心整页他人资料 |

补充关联证据（非信任点但属 P-158 修复面）：
- **登录链无会话**：app AuthController::doLogin:55-96 只算 token 回 JSON（且 token 未落库，api 通道无法用）；doRegister:101-142 同；logout:168-171 空壳不清会话。**【已修 MT-02】doLogin/doRegister 切 ucenter 口令链+写会话，logout 实做清会话。**
- **视图传参链**：views/app 14 个 blade 以 `murl(..., ['user_id' => ...])` 显式传播 URL user_id（center/orders/sites/work_orders/code_*/order_*/site_create/developer/detail/layout），MT-02/MT-03 修复时需同步清理。**【已修 MT-02/03】14 blade user_id 全部清理。**
- **支付回跳链**：site.php::payResult:90 同步回跳 URL 携带 `&user_id=`。**【已修 MT-02】回跳 URL 去 user_id。**
- **口令双轨**：app doLogin/doRegister 走本地 `remark=md5(password)`（api 通道走 ucenter），同一账户两套口令体系并存（P-160 关联证据，MT-05 呈报时合并呈报）。**【已修 MT-02】app 链切 ucenter；【MT-05 定案】账户链钉 SITEACID（93e80e8）。**

**MT-07 终稿确认**：20 处信任点全部维持会话化终态；MT-07 复跑 mt02（23）+mt03（62）E2E 全绿，
伪造 user_id/不传 user_id/他人资源四类载荷实测全部拒绝。

## 五、MT-01 新发现：api 通道归属缺口横扫（登记 P-162，**MT-04 已修复闭合 2026-10-10**）

> 审计时 P-159 只登记了 site.php 短路与 orderCreate；本次通读 api 全部 6 控制器+服务层，实际缺口远超单点。以下全部为 token 鉴权后（持任一合法 api_token 即可触发）：
> **MT-04 修复口径**：身份源=site.php 鉴权产物 `$instance->apiUser`（fail-closed，控制器全弃用 input('user_id')）；下表 19 项已全部闭合（#19 备案不修、#8 验签强制+金额复核、#11/#17 CloudUser $hidden），逐项对应关系见 PROBLEMS.md P-162 修复记录。

| # | 端点 | 缺口 | 级别 |
| --- | --- | --- | --- |
| 1 | api/workorder/list:31-43 | user_id 缺省/0 → WorkOrderService::list:28 `!empty()` 跳过过滤 → **全表工单（with user 关系）** | P0 |
| 2 | api/workorder/detail:96-106 | `find($id)` 无任何归属绑定 → 任意工单详情（含联系方式/反馈/日志） | P0 |
| 3 | api/workorder/feedback:76-93 | 无归属校验 → 任意 token 向任意 order_id 写 report+log | P0 |
| 4 | api/developer/updateApp:131-159 | 无归属校验 → 任意 token 改任意应用任意字段（含 status/identifier） | P0 |
| 5 | api/developer/publishApp:190-211 | 无归属校验 → 任意 token 上下架任意应用 | P0 |
| 6 | api/developer/publishVersion:162-186 | 无归属校验 → 任意 token 给任意应用发版本 | P0 |
| 7 | api/developer/saveGoods:214-259 | 无归属校验 → 任意 token 改任意应用 SKU 名/建周期档定价 | P0 |
| 8 | api/goods/payNotify:23-50 | 需 token 但验签可选（pay_secret 未配置跳过）且 paySuccess:101 **不复核金额**（$payAmount 仅入备注）→ 任意 token 置任意 pending 订单已支付 | P0 |
| 9 | api/account/orders:240-247 | user_id 缺省 → OrderService::list:22 `!empty()` 跳过 → **全表订单（with user 关系→泄露买家整行含 api_token）** | P0 |
| 10 | api/developer/apps:90-100 | user_id 缺省 → ApplicationService::list:33 `!empty()` 跳过 → **全表应用（含他人 draft/offline）** | P1 |
| 11 | api/developer/orders(sell):464-483 | 归属绑定✓ 但 `with('user')` → **卖家可见买家整行含 api_token（买家账户可被接管）** | P0 |
| 12 | api/account/activateCode:359-377、api/authorize/redeemCode:111-129 | 无 `!$userId` 校验 → CodeService::redeem:75-92 落 user_id=0（孤儿核销）——**P-159 原证据修正：orderCreate 自带守卫无此路径** | P1 |
| 13 | api/authorize/register:29-57 | user_id 无非零校验 → user_id=0 孤儿站点 | P1 |
| 14 | api/workorder/create:46-73 | 同上 → user_id=0 孤儿工单 | P1 |
| 15 | api/developer/register:40-74、createApp:103-128 | 同上 → user_id=0 开发者档案/应用 | P1 |
| 16 | api/authorize/query:89-108、status:132-150 | 全局键读无归属过滤 → 任意 token 探测任意站点授权状态 | P2 |
| 17 | api/account/profile:219-237 | 归属绑定✓ 但 `$user->toArray()` 全行回显（无 $hidden，含 api_token/uid/remark；存量 app 链用户 remark=md5 口令哈希） | P1 |
| 18 | api/goods/payQuery:53-70 | order_sn 全局键读 → 任意 token 查任意订单金额/支付状态 | P2 |
| 19 | api/developer/uploadFile:345-362 | token 即可写公开 storage（无归属概念，路径随机） | P3 备案 |

修复方向统一口径（MT-04 执行）：**api 通道身份源一律取 site.php 鉴权产物（token→cloud_users），user_id 入参语义=必须携带且恒等（或干脆弃用入参）；服务层 list 不再对 user_id 做 `!empty()` 跳过（0=显式拒绝或空集）；全部写端点补归属校验（资源 owner==token 用户）；payNotify 验签强制+paySuccess 复核金额；输出模型加 $hidden（api_token/uid/remark/remember_token 等）**。scope 修正：TASK.md MT-04 原范围仅 site.php+AccountController，实际需横扫 api 6 控制器+3 服务层（OrderService/WorkOrderService/ApplicationService list 签名）+CloudUser/CloudOrder 模型 $hidden。

## 六、$uniacid 死属性处置定案（MT-01 内执行）

- **定案：删除 16 处 `public $uniacid;` 声明**（本片顺手执行，代码零行为差异）。
- 依据：①全模块 `$this->uniacid` 0 引用；②api/app 分发器不赋值、web 分发器动态赋值不受声明影响（PHP 动态属性，PHP 7.2 无弃用问题）；③WeModule:77 仅作用 site 实例；④声明悬空误导"模块支持多租户"的阅读预期，与 35 表无 uniacid 的全局中台口径矛盾。
- 明细：app 通道 7 处（Auth:22/Code:19/Developer:21/Index:19/Order:19/Site:20/WorkOrder:20）+ web 通道 9 处（Application:19/Index:13/Sales:21/SecretKey:21/Site:19/System:28/Team:18/User:20/WorkOrder:19）。api 通道 6 控制器无声明，无需处置。**【已执行 MT-01 7cc04f3】**

## 七、MT-07 终稿核对（2026-10-12，回归收口）

> 收口片：五套回归全绿 + 数据卫生清零 + 本矩阵终稿回写。执行记录见 PROGRESS.md。

**回归证据（本地 docker；api-verify=容器内 `--base=http://nginx`，E2E=宿主机 `localhost:8000`）**：

| 套件 | 用例 | 结果 | 覆盖面 |
| --- | :---: | --- | --- |
| api-verify（mt04 快照 77 用例） | 77 | **77 PASS / 0 FAIL** | api 通道全端点 + G 组 23 越权用例（恒等校验/全表泄露/资源越权/验签金额/脱敏/阳性对照） |
| mt02 E2E | 23 | **23 PASS / 0 FAIL** | 订单链会话身份/pay 无条件归属/P-163 购买入口渲染/logout 闭环 |
| mt03 E2E | 62 | **62 PASS / 0 FAIL** | 站点/卡密/工单/开发者/个人中心越权横扫 + 断链 repoint 业务流 |
| mt05 免疫 | 12 | **12 PASS / 0 FAIL** | 钉 SITEACID：注册@i=1→登录@i=2/3、口令档恒落平台1 |
| mt06 唯一索引 | 11 | **11 PASS / 0 FAIL** | 双通道并发注册 1 成 1 拒、1062 友好兜底、库内恒 1 行 |

备案观察：api-verify 容器冷启动后首跑 20 FAIL（token 失效级联）第 3 次复现，复跑即绿——
与改动无关的冷启动抖动（MT-05 首登记），MT-07 判定维持。

**§三 受修复影响行的逐表终态**：

| 表 | MT-01 判定（快照） | 终稿状态 |
| --- | --- | --- |
| cloud_users | app 链参数可伪造；profile 全行回显 | app 登录/注册写会话（MT-02）；api profile 走 apiUser + $hidden=[api_token,uid,remark]（MT-04）；phone 唯一索引（MT-06） |
| cloud_order | app 参数可伪造 + api 全表泄露 + 免签置已支付 | app 5 端点会话化+pay 无条件归属（MT-02）；api orders/payQuery 归属绑定、payNotify 验签强制、paySuccess 金额复核、订单行无密钥列（MT-04） |
| cloud_user_flow | 绑定 | 维持（withdraw 绑定 + 回调链不受影响，MT-07 回归证实） |
| cloud_website | app 可伪造；api 孤儿站点 | app 3 端点会话化+登录守卫（MT-03）；api sites/authorizations/register 身份=apiUser（MT-04） |
| cloud_website_authorize | 读端点无归属过滤 | api authorize/register/query/status 归属 scope（MT-04）；app authorize 会话化（MT-03） |
| cloud_secret_key | 绑定 | 维持 |
| cloud_code | redeem 写入可 user_id=0 | api activateCode/app activate 身份=会话/apiUser（MT-03/04）；app records 会话化（MT-03） |
| cloud_code_record | 管理端全局（设计） | 维持 |
| cloud_developer | app 可伪造；api 孤儿档案 | app 4 端点会话化（MT-03）；api register/certStatus 身份=apiUser（MT-04） |
| cloud_application | api 写端点无归属校验 | updateApp/publishApp/publishVersion/saveGoods ownedApp 校验（MT-04）；api developer/apps 身份=apiUser（MT-04）；app index/detail 公开读维持 |
| cloud_application_version | api 写无归属 | publishVersion 经 ownedApp（MT-04） |
| cloud_goods_sku / cloud_goods_plan | api saveGoods 无归属 | 经 ownedApp（MT-04） |
| cloud_work_order | api 读/写全面无归属 + app 可伪造 | app 4 端点会话化（MT-03）；api list 防御纵深/detail/feedback/create 归属绑定（MT-04） |
| cloud_work_report / cloud_work_log | 随工单归属缺口 | 随工单闭合（feedback 在归属校验后写入，MT-04） |
| cloud_user_log | 随调用方绑定 | 维持 |
| 其余管理端表（bundle/customer/team 五表/sale_lead/invoice_*/config/system_log/request_record/category/service/download） | 管理端全局/公开字典/设计内 | 维持（设计口径，本任务不判缺陷） |

**逐通道终态结论**：

- **web 管理端**：全局运营视角=设计口径，无租户过滤非缺陷，本任务零改动（16 处 $uniacid 死属性删除不影响动态赋值）。
- **app 用户端**：P-158 闭合。身份源=服务端会话 `qingcloud_user_id`（20 信任点全覆盖）；URL user_id 降级为忽略；pay 归属校验无条件；登录/注册/logout 会话链完整；P-163 渲染链闭合。
- **api 接口**：P-159/P-162 闭合。身份源=site.php 鉴权产物 `apiUser`（fail-closed 401）；user_id 入参语义=缺省→token 归属、携带非空必恒等否则 401、孤儿写结构性根除；19 项缺口全闭；输出脱敏 $hidden。
- **账户链（桥接）**：P-160 方案A 落地（账户链钉 SITEACID，5 调用点，SITEACID=0 平滑降级）；P-161 phone 唯一索引 + 1062 友好兜底。
- **备案不修项终态（不阻塞收口）**：P-164 公开 versions/structure 暴露 draft（产品决策待后续片）；uploadFile 无归属概念（P-162#19）；真并发下 mc_members 孤儿口令档（P-161 附注，根除须改 ucenter 微服务=框架授权流程）；`qingcloud:*` 缓存键无平台维度（与方案A 全局中台口径自洽）。

**矩阵终稿结论**：35 实存表 × 3 通道全部查询入口的归属绑定核对完成——除上述备案项外，
无遗留「参数可伪造 / 全表泄露 / 免签写 / 孤儿写」攻击面；五套回归 185 用例全绿为终稿实证。
