# PROGRESS — QC-019 多租户（uniacid）审计修复

> 最新进展在最上。每片执行后追加记录。

## 2026-10-12 MT-07 完成（回归收口，无应用代码改动）

- **五套回归全绿（合计 185 PASS / 0 FAIL）**：
  - R1 api-verify 77 用例：容器内 `--base=http://nginx`。首跑 32/20——「登录令牌无效或已
    过期」级联 = MT-05 首登记的冷启动抖动**第 3 次复现**，复跑即绿 **77 PASS / 0 FAIL**，
    判定维持（与代码无关）。`--cleanup` 轮 76/1（redeemCode 夹具不重播，脚本设计备案）。
  - R2 mt02 E2E 23 PASS / 0 FAIL：订单链会话身份/pay 越权/P-163 渲染/logout 闭环。
  - R3 mt03 E2E 62 PASS / 0 FAIL：站点/卡密/工单/开发者/中心越权横扫（脚本自清理）。
  - R4 mt05 免疫 12 PASS / 0 FAIL：注册@i=1→登录@i=2/3、口令档恒落平台1（自清理）。
  - R5 mt06 唯一索引 11 PASS / 0 FAIL：双通道并发注册 1 成 1 拒、库内恒 1 行。
- **数据卫生（R6）**：api-verify 本轮残留（9 用户 208-213/223-225 级联订单 120/122、站点
  146-150、工单 80/82 及 report/log、开发者 79/81、应用 70/71 及 version/sku/plan、卡密
  TESTCODE 312-315、流水 12/13、user_log、mc_members 口令档 9 行）+ mt02（214/215 及订单
  121）+ mt06（220/221 及 mc_members 孤儿 222）级联全清；终检残留全零。保留核验完好：
  testerA（user_id=20260907161510931）、id=1 夹具链（app/goods/sku/plan 各 1）、T6/T8 孤儿
  （订单 9/10/11/29/30/93、工单 15/16、flow 1/2@user777）、09-28 商品历史夹具（goods 1-52）。
  **备案**：`--cleanup` 不清注册用户/业务数据（清理范围有限），每轮 api-verify 后须按
  号段/uid 指纹手动级联清理——MT-06 惯例再次实证。
- **MATRIX.md 终稿回写**：顶部终稿声明 + §二 app/api 行【已修】标注 + §三 快照保留注 +
  §四 信任点终稿确认 + 新增 **§七 终稿核对**（五套回归证据表、§三 受影响行逐表终态、
  逐通道终态结论、备案不修项清单）。MT-01 审计原文全部保留不重写。
- **收口归档**：TASK.md 状态已完成 + 验收标准 8 项全勾 + 结果摘要（含生产部署前必办 4 条
  汇总与后续任务移交清单）；INDEX.md QC-019 完结；ROADMAP.md T15 完结；任务目录移
  archive/2026-10/。
- **提交说明**：收口片无应用代码改动，qingcloud 仓库无新提交（HEAD 维持 4dde909）；tasks/
  文档属主仓库 Agent 工作区维持不入库。
- **QC-019 任务完结**。遗留移交：P-164（产品决策）、mc_members 孤儿档根除（框架授权）、
  P-147/T13/T12 沿 ROADMAP。

## 2026-10-12 MT-07 执行中：回归收口方案定稿

**任务定位**：收口验证片——全量回归 + 矩阵终稿回写 + INDEX/ROADMAP 归档；无应用代码开发
（若回归暴露缺陷则修复并提交，沿"一次任务一提交"约定）。

**阶段一勘察结论**（2026-10-12）：
- 环境：Docker 三容器正常（nginx 80→host 8000 / php / mysql healthy）；qingcloud 仓库
  dev-fei@4dde909（MT-06）工作区干净；.env APP_UNIACID=1（MT-05 授权态）维持。
- 回归资产五套在位：mt04-api-verify-77cases.php（77 用例快照）、mt02-e2e（23）、
  mt03-e2e（62）、mt05-immunity（12）、mt06-phone-unique（11）。
- 执行方式确认：E2E 四脚本=宿主机 curl（BASE=localhost:8000→nginx:80）；
  api-verify=php 容器内 `--base=http://nginx`（默认域名打远程站，备案坑）。

**方案定稿（回归矩阵 R1~R6 + 文档收口）**：

| # | 动作 | 口径 |
| --- | --- | --- |
| R1 | api-verify 全量 77 用例（容器内，无 cleanup） | 77 PASS / 0 FAIL；首跑 FAIL 按 MT-05/06 备案复跑判冷启动抖动 |
| R2 | mt02 E2E 23 用例（订单链越权/会话/logout） | 23 PASS / 0 FAIL |
| R3 | mt03 E2E 62 用例（站点/卡密/工单/开发者/中心横扫） | 62 PASS / 0 FAIL |
| R4 | mt05 免疫 12 用例（钉 SITEACID） | 12 PASS / 0 FAIL |
| R5 | mt06 唯一索引 11 用例（并发注册） | 11 PASS / 0 FAIL |
| R6 | 数据卫生：全部脚本残留级联清理 | 号段/uid 指纹法；保留 testerA、id=1 夹具链、T6/T8 孤儿、09-28 历史夹具 |

- 文档收口：MATRIX.md 终稿回写（§二/§三/§四 修复终态增量标注+终稿核对节，不重写
  MT-01 审计证据）→ TASK.md 验收标准逐项核对+结果摘要+状态完结 → PROGRESS/PROBLEMS
  补录 → INDEX.md（QC-019 已完成+归档路径）→ ROADMAP.md（T15 已完成+变更日志）→
  任务目录移 archive/2026-10/。
- 提交约定：收口片无应用代码改动时 qingcloud 仓库无新提交（无 diff）；tasks/ 属主仓库
  Agent 工作区维持不入库。

**风险与预案**：①api-verify 首跑 token 失效级联（备案冷启动抖动）→复跑绿轮为准；
②--cleanup 轮固定 76/1（redeemCode 夹具不重播，脚本设计）→回归口径=无 cleanup 77 PASS，
cleanup 仅收尾清理；③mt02 无自清理逻辑→R6 手动清；④E2E 依赖 id=1 商品夹具链（MT-04
重建）→异常先验夹具；⑤宿主机 curl 中文断言坑→沿用既有脚本断言不新增。

## 2026-10-12 MT-06 完成（提交 4dde909，P-161 闭合）

- **范围**：P3 phone 唯一索引。迁移 `2026_10_12_000001`（SHOW INDEX 守卫幂等，沿
  2026_09_28_000002 先例；**Laravel 6 无 hasIndex API**）+ 注册链 1062 友好兜底
  （api/app 两处 catch 链新增 QueryException 分支）+ manifest 1.0.8/2026092802 →
  **1.0.9/2026101201**（本伞任务首个结构变更片）。
- **迁移验证**：容器内 migrate 落索引 `ims_cloud_users_phone_unique`；幂等复跑
  Nothing to migrate；**down/up 全周期实测**通过——过程中发现 Blueprint 显式传入索引名
  不自动补前缀（down 首版 DROP 报错），改原生 `DROP INDEX`（显式带前缀名）后闭环。
  **坑登记**：Blueprint `$table->dropUnique('字面索引名')` 只适合 Blueprint 自动命名
  场景，带前缀环境的显式名回滚一律用原生 ALTER。
- **存量查重**：本地库 0 重复（16 行中 1 行 testerA，无 NULL/空串 phone）。**生产部署指引**：
  上线本迁移前执行 `SELECT phone FROM cloud_users GROUP BY phone HAVING COUNT(*)>1`
  （补表前缀），有命中先归并（保留最小 user_id、下游引用改指），否则迁移在重复行上失败。
- **并发注册回归（mt06-phone-unique-test.sh，11 PASS / 0 FAIL）**：api 通道双请求并发、
  app 通道双独立会话并发（同会话会被 Laravel 文件会话锁串行化掩盖竞态，须双会话）、
  顺序重复注册——全部 1 成 1 拒、拒绝方为友好「该手机号已注册」、无 SQLSTATE 泄露、
  库内恒 1 行。8 轮并发中 3 轮命中真竞态（1062 分支实证生效），孤儿口令档风险实证备案
  （PROBLEMS P-161，桥接链不动）。
- **回归**：api-verify **77 PASS / 0 FAIL**（--base=http://nginx，绿轮实证）。
  备案两点：①首跑 20 FAIL token 失效级联再次复现（MT-05 已备案同形态，复跑即绿，
  与本改动无关）；②`--cleanup` 模式固定 76 PASS/1 FAIL（redeemCode）——脚本设计使然
  （`if (!$doClean) seedFixtures()`，cleanup 轮跑测试前不重播卡密夹具），回归口径 =
  无 cleanup 跑出 77 PASS，cleanup 仅作收尾清理。
- **数据卫生**：MT-06 并发测试残留（号段 19110002%，含 3 条 mc_members 孤儿口令档）与
  api-verify 残留（用户 193-207/订单 116-119/站点 138-145/开发者 75-78/应用 66-69 及
  版本、verify商品 66-69 及 sku/plan/工单 76-79 及日志/TESTCODE 卡密/授权行）级联全清；
  保留：testerA、id=1 夹具应用、T6/T8 孤儿（订单 9/10/11/29/30/93、工单 15/16）、
  09-28 商品历史夹具（1-52）。库内复检全零。
- **测试脚本坑登记**：宿主机 curl 不可用容器网络名 `http://nginx`（解析失败空响应，
  易误判为应用故障）；cookie jar 跨宿主机/容器 /tmp 不互通（CSRF 会话对不上）；JSON
  中文断言须同时匹配原文与 `\uXXXX` 转义（grep -E 中写 `\\u`）。
- **下一步**：等待点名 MT-07（回归收口：api-verify 全量 + 用户端登录态 HTTP 走查 +
  矩阵终稿回写 + INDEX/ROADMAP 收口归档）。

## 2026-10-10 MT-05 完成（提交 93e80e8）

- **决策门闭合**：对比呈报定稿（证据链录 PROBLEMS.md P-160）→ 用户拍板**方案A**（账户链
  钉死默认平台 SITEACID；方案B 35 表平台隔离改造否决备案）+ 授权本地 .env 临时改 1。
- **P-160 闭合**：api/AccountController 与 app/AuthController 新增 `ucenterService()`
  （`serv('ucenter', SITEACID)`）5 调用点切换；SITEACID=0 构造回落请求平台 = 历史行为，
  平滑降级零破坏。无结构变更，manifest 不提版。
- **免疫实证（mt05-immunity-test.sh，12 PASS / 0 FAIL）**：注册@i=1 → 口令档落平台1；
  登录@i=2/i=3 成功（修复前"账号不存在"）；错密码@i=2 →"密码错误"（口令档恒在钉平台
  解析）；api 注册@i=2 → 口令档仍落平台1。app+api 双通道、注册+登录双侧覆盖。
- **回归**：api-verify **77 PASS / 0 FAIL**（连续 4 轮）+ MT-02 E2E 23 + MT-03 E2E 62。
- **环境坑（登记备查）**：①本地 .env `APP_UNIACID` 0→1（用户授权）——php 容器入口
  `php artisan serve` 主进程启动时快照 .env 传给 worker，改 .env 后必须
  `docker restart qingframe-php` 方生效（CLI/内置服务器即时生效，FPM 形态不，排查走弯路）；
  ②api-verify 原件实位于 `addons/qingcloud/devtools/api-verify.php`（dirname(__DIR__,3)
  定位仓库 .env，任务目录快照直接运行会读 tasks/.env 报错——已按原位恢复，gitignore
  已覆盖不入库约定维持）；③php 容器重启后 api-verify 首跑曾现 20 FAIL token 失效级联，
  未复现（后续 4 轮全绿），与改动无关（不触碰 token 签发），登记供 MT-07 留意。
- **部署指引（多平台生产启用钉平台前）**：①确认 .env `APP_UNIACID` 指向 qingcloud 账户
  归属平台；②勘测存量漂移：`SELECT u.user_id,u.phone FROM cloud_users u JOIN mc_members m
  ON u.uid=m.uid WHERE m.uniacid <> <SITEACID>`（注意补表前缀），命中档案需在 pin 平台
  补建口令档（register 随机口令+用户重置），否则该批用户登录"账号不存在"。
- **联动收益**：MT-06 phone 唯一索引维持全局单列方案（无需 uniacid 复合唯一）；MT-02
  会话键 `qingcloud_user_id` 无平台维度自洽确认不动。
- **下一步**：等待点名 MT-06（P3 phone 唯一索引：存量查重 → 幂等迁移 → manifest 提版 →
  并发注册回归）。

## 2026-10-10 MT-05 执行中：勘察完成 + 对比呈报定稿（决策门，待拍板）

**阶段一勘察结论（呈报证据链，详录 PROBLEMS.md P-160）**：

1. **桥接触点全量核实**：qingcloud 与 mc_members 的交互仅 2 控制器 5 调用点（api
   AccountController register:55/login:115/profile:225-avatar、app AuthController
   doLogin:78/doRegister:140），无积分/CheckUni/ResetPassword，web 管理端零 ucenter 调用。
2. **框架钉平台通道存在且平滑**：`serv('ucenter', N)` 走构造传参（core.php:43-45）；
   N=0 时 UcenterService 构造回落 `$_W['uniacid']`（UcenterService.php:31-37）= 现状行为——
   钉 SITEACID 在未配置平台时零破坏降级。
3. **撕裂更锐利变体实库实锤**：本地 3 平台并存，mc_members 中 13344556677 同号双档
   （p1 uid=6 / p2 uid=5）——登录按"当前平台"解析口令档，档案主人可能被拿别人口令档校验，
   不止"查无此人"还有身份混淆面。`murl()` 恒传 `i`（core.php:305）使 app 内链全量传播平台。
4. **本地边界**：.env `APP_UNIACID=0`（SITEACID=0）→ 钉平台代码本地不激活；全栈免疫用例
   （注册@i=1 → 登录@i=2 成功）需临时改 1——.env 属框架保护文件，随拍板一并请授权。
5. **测试基线核对**：api-verify 与两套 E2E 全部显式 `i=1`，钉平台改动对既有用例零扰动。

**呈报定稿**：方案A（钉 SITEACID，5 调用点，无迁移，与全局中台设计零冲突）vs 方案B
（35 表+缓存键+管理端语义架构级改造，推翻已备案中台口径）→ **建议方案A**。完整对比与
风险清单见 PROBLEMS.md P-160 呈报段。等待用户拍板后落地，未拍板不改代码（本片定义）。

## 2026-10-10 MT-04 完成（提交 23d39d4）

- **P-159 闭合**：user_id 入参语义定案——缺省/空串→token 归属；携带非空值（含 '0'）必须
  恒等 token 归属否则 401（`>0` 短路废除）。身份传播机制建立：site.php 鉴权产物注入
  `$instance->apiUser`（镜像 moduleSite 模式）+ 新增应用级基类 `api/ApiBaseController`
  （`apiUser()` fail-closed 抛 401），6 控制器 37 端点全部弃用 `input('user_id')`——
  身份恒 >0，user_id=0 孤儿写（核销/站点/工单/开发者/应用）结构性根除。
- **P-162 十九项闭合**（逐项对应表见 PROBLEMS.md 修复记录）：全表泄露×3（控制器身份化 +
  3 服务 list 防御纵深：user_id 键显式 ≤0 → 空集，管理端零波及实测）；工单 detail/
  feedback、authorize query/status、goods/payQuery 归属绑定；应用写 4 端点 `ownedApp()`
  归属校验；payNotify 验签强制（密钥未配置→拒）+ OrderService::paySuccess 金额复核
  （幂等检查后，`abs(payAmount-actual_price)>0.001` 抛异常，site.php 网关回调双入口同
  防护，0 元单走幂等分支）；CloudUser `$hidden=['api_token','uid','remark']`（CloudOrder
  无密钥列，scope 中"CloudOrder $hidden"诉求由前者承接）；uploadFile 备案不修仅
  fail-closed 显式化。
- **新发现 P-164（备案不修）**：白名单公开端点 application/versions、structure 返回任意
  应用全部版本（含 draft）及 source_package_path，未发布包路径可匿名枚举（public
  storage 直达）——属公开市场设计调整，登记待后续片。
- **行为变更备案**：①携带 user_id=0 的客户端从放行变 401（残缺客户端正向反馈）；
  ②profile 序列化输出失去 uid/api_token/remark（Uniapp 取 uid 应改用 login/register
  响应显式字段）；③authorize/query 双参数从 OR 变 AND（现网无已知调用方）。
- **验证**：12 改动文件容器内 php -l 全过；api-verify 全量 **77 PASS / 0 FAIL**（既有
  54 用例逐条对账零回归 + 新增 G 组 23 项越权用例：恒等校验 401×2/全表泄露空集×3/
  资源越权拒绝×8/payNotify 验签与金额×3/输出脱敏×2/阳性对照×5——新基线 77 PASS，
  77 用例版脚本存本目录 `mt04-api-verify-77cases.php`，devtools 原件不入库约定维持）；
  MT-03 E2E 62 PASS / 0 FAIL、MT-02 E2E 23 PASS / 0 FAIL（app 通道零波及，paySuccess
  0 元单幂等分支实测不受金额复核影响）。
- **测试数据清理（含历史存量）**：本轮起清理了 api-verify 历次运行累积的全部测试数据
  （124 用户/98 订单/60 应用/122 站点及其级联——全部具备脚本指纹：139/138/137 号段
  100%、uid 桥接 100%，此前各片仅清了 E2E 侧）；T6（user 777）与 T8 发票流（日期串
  uid）时代孤儿 6 订单 2 工单非本脚本残留，保留未动。
- **环境坑（登记备查）**：①mt02-e2e 依赖外部夹具 plan_id=1（QC-012 时代遗留），其
  所属 sku/plan 挂靠 api-verify 测试应用，被本轮指纹清理级联清除 → E2E 首跑 5 FAIL、
  二跑 11 FAIL（叠加脚本不自清手机的运行间残留）——已重建 id=1 夹具链（app/goods/
  sku/plan 各 1 行，标识"夹具"）+ 清残留后复跑 23 PASS/0 FAIL。**教训：任务脚本的外部
  夹具应脚本内自建或指纹化登记，隐式依赖存量数据会在清理时断链**。②中文 SQL 字面量过
  docker exec 代码页转换失配，清理用 `CONVERT(0x.. USING utf8mb4)` HEX 字面量（MT-03
  已登记坑的解法落地）。
- **manifest 无结构变更未提版**；规范符合性：应用级基类（AGENTS 2.3 明示允许）、无超
  全局变量、无原生 SQL 建表、PHP 7.2 兼容（无 ?->/箭头函数，ownedApp 抛
  HttpResponseException 为 Laravel 6 既有 API）。
- **下一步**：等待点名 MT-05（P2 口径决策门：方案A 钉默认平台 vs 方案B uniacid 维度，
  用户拍板前只产出对比呈报不改代码）。

## 2026-10-10 MT-04 执行中：方案设计定稿

**阶段一勘察结论（P-159 + P-162 十九项逐点复核，行号与 MATRIX 一致）**：

1. **身份传播机制缺口确认**：site.php::ApiRequest 鉴权产物 `$authUser` 是局部变量，
   6 控制器拿不到——全部退回 `input('user_id')`（0 短路放行的根源）。身份传播是本片
   结构性前提。
2. **web 管理端零波及核实**：3 处服务 list 的 web 调用方（Sales:120 / WorkOrder:44 /
   Application:60）filters 均不含 user_id 键（全局运营设计）；app 通道不走服务 list
   （OrderController 自建查询）。服务层"user_id 键显式携带 0 → 空集"收紧可行。
3. **CloudUser $hidden 输出面核查**：全模块用户序列化仅 profile 一处 toArray
   （即 P-162#17 本体）；web 视图均为属性访问（$hidden 不影响）；login/register 响应
   的 uid/token 为显式字段输出（不走序列化）→ $hidden 零波及。
4. **api-verify 54 用例逐条对账**：全部现有断言与改造兼容——A10 profile 断言 phone
  （不在 $hidden）；所有携带 user_id 均与当前 token 一致；E2 workOrder/list 断言
   code=0（归属收窄后仍 0）；F4 payNotify 断言仅 http=200（验签强制/金额复核后仍
   JSON 200）。**pay_secret 本地未配置** → 验签强制后 F4 走"密钥未配置拒绝"分支，
   断言仍成立。
5. **新发现（P-164，备案不修）**：白名单公开端点 `application/versions` /
   `application/structure` 返回任意应用全部版本（含 draft/developing）及
   source_package_path——未发布包路径可被匿名探测（public storage 直达）。属公开
   市场行为设计调整，超出本片归属收紧范围，登记备案待后续片处理。
6. uploadFile（P-162#19）无归属概念（随机路径公开存储），维持备案不修。

**方案定稿（身份源=site.php 鉴权产物，控制层 fail-closed）**：

| # | 改动 | 说明 |
| --- | --- | --- |
| 1 | site.php::ApiRequest 收紧（P-159） | ①去 `>0` 短路：user_id 缺省/空串→token 归属；携带非空值（含 '0'）必须恒等 token 归属，否则 401。②鉴权通过后 `$instance->apiUser = $authUser`（镜像 moduleSite/moduleConfig 既有注入模式），控制器身份一律取此 |
| 2 | 新增应用级基类 `api/ApiBaseController` | extends App\Http\Controllers\Controller（AGENTS 2.3 允许应用级基类）；`public $apiUser` + `apiUser(): CloudUser` fail-closed（非实例抛 HttpResponseException 401 JSON）；6 控制器改继承 |
| 3 | 6 控制器身份源切换 | 全部弃用 `input('user_id')`：Account 10 端点、Authorize 4（activate 不涉身份维持）、Developer 15 + 4 写端点 owner 校验、Goods 2、WorkOrder 4、Application download token 显式化。资源归属校验在控制层做（服务层保持管理端全局复用） |
| 4 | P-162 资源归属补齐 | workorder/detail+feedback、developer updateApp/publishApp/publishVersion/saveGoods：先 load 资源 → `owner == apiUser` 否则按不存在拒绝；authorize/query 重写为 whereHas site 归属 scope（顺带修 orWhere 混拼为 AND 语义）、authorize/status、goods/payQuery 订单归属绑定 |
| 5 | payNotify 验签强制 + paySuccess 金额复核 | GoodsController：pay_secret 未配置→拒绝（原跳过）；OrderService::paySuccess 幂等检查后加 `abs(payAmount-actual_price)>0.001` 抛异常（site.php 网关回调与 api payNotify 双入口同防护；0 元单创建即 paid 走幂等分支不触达） |
| 6 | 3 服务 list 收紧 | Order/WorkOrder/ApplicationService::list：user_id 键存在且 ≤0 → 返回空集（不再"跳过过滤=全表"）；键缺省（管理端）不变。防御纵深：未来 api 端点漏传身份时空集而非泄露 |
| 7 | CloudUser $hidden | `['api_token','uid','remark']`（接管级/遗留口令哈希/内部桥接列）。scope 中"CloudOrder $hidden"无对象可藏（订单行无密钥列），其诉求=卖出订单泄露买家行，由 CloudUser $hidden 承接——登记说明 |

**明确不做**：api 通道响应结构批量切 message()（Uniapp 契约面，改动面=~40 端点，超范
围）；ucenter 桥接（MT-05）；数据库/迁移/manifest（无结构变更）；uploadFile 与
versions/structure 草稿暴露（P-164 备案）；web 通道。

**风险与注意事项**：
- user_id 严格恒等校验对"携带 user_id=0 的存量客户端"是行为变更（401）——此类客户端
  本属残缺状态（持有 token 必知 user_id，登录响应含该字段），401+明确文案是正向反馈。
- profile 响应将失去 uid/api_token/remark 字段（$hidden）——Uniapp 若依赖 profile.uid
  需改用 login 响应值；属破坏越权面的必要代价，登记变更。
- paySuccess 金额复核对 site.php 网关回调链同样生效：fee≠actual_price 的回调将异常
  （记 Log 不中断 payResult），属支付完整性正确行为。
- authorize/query 原 orWhere 混拼改 AND 语义：同时携带 site_id+authorize_code 的调用方
  行为变化（原 OR 宽匹配），现网无已知调用方，风险备案。

**验收用例（阶段三执行）**：
①api-verify 现有 54 用例全 PASS（零回归）；
②新增 G 组越权用例：B token 访问 A 工单 detail/feedback 拒绝、B 改/发/上下架 A 应用及
saveGoods 拒绝、orders/workorder list 无 user_id 仅见本人（数量断言）、携带 user_id≠token
401、携带 user_id=0 401、profile 无 api_token/uid/remark 字段、payNotify 未配置密钥拒绝
+金额不符拒绝（种 pay_secret 后）、payQuery 他人订单拒绝；
③php -l 全部改动文件；
④测试数据清理（G 组与既有 A-F 残留）。

## 2026-10-09 MT-03 完成（提交 f6ad029）

- **P-158 闭合**：其余 5 控制器 15 信任点全部会话化（身份源=`sessionUserId()`，
  OrderController 同款）；Site@create / WorkOrder@create 两页面补登录守卫（原无校验、
  提交必失败，先拦体验更优）；AuthController::center 会话残留但档案已不存在时清会话回登录页。
  URL user_id 全部降级为忽略（伪造 user_id=A/99999 实测仍只见自己数据）。
- **5 条视图提交链 repoint**（勘察新发现①，QC-014 断链同型）：site_create→site/save、
  code_activate→code/activate、work_order_create→workOrder/submit、work_order_detail(回复)
  →workOrder/reply、developer→developer/apply，全部带 CSRF + X-Requested-With，响应判
  `res.type==='success'`。原直连 api 通道端点无 x-auth-token 现网必 401。
- **统一响应**：Site@save、Code@activate、WorkOrder@submit/reply、Developer@apply 从裸
  `response()->json` 切 `$this->message()`（规范 2.3，MT-02 同款纠正）。
- **视图清理**：11 个 blade 的 murl 链接/fetch body 全部去 user_id（含 layout 底部导航与
  顶部 user icon、center 统计区/功能入口、work_orders 状态筛选与详情链接）；site_create 的
  fetch body user_id=0 断链一并消除。另：SiteController::save 对 `urls` 表单 JSON 字符串
  解码兼容（原 `is_array` 直接拒绝字符串入参，该端点从页面不可达死码由此暴露）。
- **6 处 `?->` 修复**（计数修正：MT-02 备案 7 处，实勘 6 处）：authorizes×2、code_records×1、
  work_order_detail×2、work_orders×1，改 PHP 7.2 兼容三元。
- **验证**：容器内 php -l 5 文件全过；E2E 越权用例 **62 PASS / 0 FAIL**（未登录 12 页面 +
  5 JSON 端点拦截 / A 四条业务流落库归属=会话用户 / B 越权 11 项全拒 / 伪造 user_id 一致性 /
  logout 闭环）；api-verify 回归 **54 PASS / 0 FAIL**（api 通道零波及）。测试数据已清理
  （E2E 与 api-verify 双向清理，孤儿工单日志/反馈一并清零）。
- **测试环境坑（登记备查）**：①Windows 宿主 curl.exe 参数经 ANSI 代码页转换，脚本内
  UTF-8 中文字面量以 GBK 到达服务端——入库报错被 Handler.php:67 的 SystemLogs::error
  二次 JsonEncodingException 掩盖成 500；E2E 载荷中文一律用百分号编码规避。②`message()`
  JSON 输出中文为 `\uXXXX` 转义（框架默认 flags），JSON 断言须用 `grep -F` 匹配转义序列
  （checkj 助手）；HTML 页面为原样 UTF-8 不受影响。③docker exec 的 SQL 参数同样过代码页
  转换，SQL 内避免中文字面量。E2E 脚本存本目录 `mt03-e2e-test.sh`（不入应用仓库）。
- **下一步**：等待点名 MT-04（P1 API 通道归属收紧：site.php 短路 + P-162 十九项横扫 +
  服务层 list 签名 + 模型 $hidden）。

## 2026-10-09 MT-03 执行中：方案设计定稿

**阶段一勘察结论（含 3 项新发现）**：

1. **P-158 剩余 15 信任点核实**（行号与矩阵一致）：SiteController :35/:65/:99、
   CodeController :34/:51/:77、WorkOrderController :35/:73/:114/:136（:146 归属过滤同参数）、
   DeveloperController :36/:55/:95/:117、AuthController :149（center）。
2. **新发现①（QC-014 断链同型，并入 P-158 修复面）**：MT-03 页面 **5 条提交链直连 api 通道
   且不带 x-auth-token，现网必 401**：site_create→account/siteCreate、
   code_activate→account/activateCode、work_order_create→workOrder/create、
   work_order_detail(回复)→workOrder/feedback、developer(认证)→developer/register。
   与 MT-02 发现的 order_create→account/orderCreate 完全同型（T11 收紧 api 鉴权后无人跟进视图）。
3. **新发现②（视图 $userId 未传参 → 链接 user_id=0）**：sites（新增站点链接）、work_orders
   （状态筛选/提交工单链接）、work_order_create（返回链接）、site_create（fetch body 与回跳）
   所在控制器未向视图传 user_id，`$userId ?? 0` 恒 0——当前线上这些按钮生成 user_id=0 的
   链接，点过去必"请先登录"，本就是断链。
4. **新发现③（?-> 计数修正）**：实勘剩余 `?->` 共 **6 处**（authorizes:30,34 /
   code_records:15 / work_order_detail:22,44 / work_orders:27），MT-02 备案的"7 处"以
   实勘 6 处为准（修正登记）。
5. app 通道原生提交端点齐备（site/save、code/activate、workOrder/submit、workOrder/reply、
   developer/apply），断链 repoint 无需新增端点。
6. 服务层 SiteService::create / CodeService::redeem / WorkOrderService::create/addLog/addReport
   均为实例方法、归属由入参 user_id 决定——控制器会话化后**零服务层改动**。
7. message() JSON 依赖 isajax（app/Http/Controllers/Controller.php:39-43），repoint 的 fetch
   必须带 `X-Requested-With: XMLHttpRequest`（MT-02 已验证模式）。

**方案定稿（身份源=MT-02 会话键 `qingcloud_user_id`，模式完全复用 OrderController）**：

| # | 改动 | 说明 |
| --- | --- | --- |
| 1 | 5 控制器各加 `sessionUserId()` protected | 与 OrderController 同款；15 信任点身份源一律取会话；页面型端点未登录 `message('请先登录', murl('m/qingcloud/auth/login'), 'error')`，JSON 型 `message('请先登录', null, 'error')`；Site@create / WorkOrder@create 两个页面补登录守卫（原无校验，表单提交必失败，先拦体验更优） |
| 2 | 5 个 JSON 端点统一响应 | Site@save、Code@activate、WorkOrder@submit、WorkOrder@reply、Developer@apply 从裸 `response()->json` 切 `$this->message()`（规范 2.3，MT-02 submit 同款纠正） |
| 3 | 5 条视图提交链 repoint | fetch 改 `murl()` app 通道端点；body 去 user_id；加 X-Requested-With；响应判 `res.type === 'success'`；错误 alert `res.message`（order_create 同款） |
| 4 | 视图 user_id 传参清理 | sites/site_create/authorizes/code_activate/code_records/work_orders/work_order_create/work_order_detail/developer/center/layout 的 murl() 与 fetch body 全部去 user_id（含 layout 底部导航与顶部 user icon，center 统计区/功能入口） |
| 5 | 6 处 `?->` 改 PHP 7.2 兼容 | authorizes×2、code_records×1、work_order_detail×2、work_orders×1 |

**明确不做**：api 通道（MT-04）；web 通道；服务层签名；数据库/manifest（无结构变更）；
ucenter 桥接（MT-05）；logout（MT-02 已实做，本片只核验）。

**风险与注意事项**：
- app 通道 POST 需 CSRF：repoint fetch 必带 `X-CSRF-TOKEN`（沿用页面内 csrf_token()）。
- message() 走 JSON_NUMERIC_CHECK：activate 响应 data 含卡密串（含 `-` 非纯数字，安全），
  其余 data 为数值 id，无畸变风险。
- 旧分享链接（带 user_id）兼容：修复后所有端点忽略 user_id（不 404），自然回落会话身份或
  登录页——正是 P-158 修复目标，非回归。
- 控制器方法内 `$request` 依赖注入保留，仅身份源与响应结构变化。

**验收用例（阶段三执行）**：
①未登录访问 5 控制器全部页面端点 → "请先登录"；
②A/B 双用户：B 带/不带伪造 user_id 访问 A 的站点列表/授权/激活记录/工单详情/工单回复/
开发者中心/收益/个人中心 → 一律拒绝或仅见自己数据；
③A 会话完整业务流：新增站点（site/save）→ 列表可见；激活卡密（code/activate）→ 记录归属 A；
提交工单（workOrder/submit）→ 详情/回复可达；开发者认证（developer/apply）→ 落库
user_id=会话值；
④6 处 `?->` 页面（authorizes/code_records/work_orders/work_order_detail）A 会话渲染 200；
⑤页面链接无 user_id 残留（grep 验证）；
⑥api-verify 54 PASS / 0 FAIL（api 通道零波及）。

## 2026-10-09 MT-02 完成（提交 d254cfc）

- **P-158 订单链闭合**：OrderController 5 信任点（index/create/submit/pay/detail）身份一律取
  服务端会话 `qingcloud_user_id`；**pay 归属校验改无条件**（原 `($userId && ...)` 短路放行废除，
  实测 B 用户带/不带伪造 user_id 访问 A 订单的 pay/detail 均"订单不存在"）；URL user_id 全部
  降级为忽略（带 user_id=99999 仍只返回会话用户数据）。
- **登录链重定（方案关键决策）**：勘察发现真实登录页直连 api 通道 `account/login`（仅存
  localStorage、服务端零会话），app 通道 doLogin 是 md5-remark 遗留死链（api 注册用户 remark=''
  必登录失败）。会话写入要可达，登录必须收回 app 通道：doLogin/doRegister 切 ucenter 口令链
  （镜像 api AccountController，QC-007 决策③），成功写会话 + token 落库 api_token；logout
  空壳实做（清会话 + session()->save()）。遗留 md5-remark 链废除——该群体在 api 通道本无法
  登录，无新增损失（登记 PROBLEMS.md P-158 修复记录）。
- **QC-014 断链修复**：order_create 提交原直连 api `account/orderCreate`（无 token 恒 401）
  → 切 app 通道 `order/submit`（CSRF+X-Requested-With 头，响应 message() 统一结构）。
- **P-163 新发现并修复**（QC-012 视图未跟上四项，详见 PROBLEMS.md）：详情页购买套餐区静默
  消失（`$app->goods` 关系已不存在）→ `goodsSkus.plans` 预滤可售、plan 粒度展示、购买链接传
  plan_id、价格取 `$plan->price`（原 `$goods->current_price` 列不存在恒 ¥0.00）；blade PHP8
  `?->` nullsafe 语法 4 处改 PHP 7.2 兼容（本地 PHP 7.4 实测订单页/支付回跳落地页 HTTP 500
  修复）；其余 5 blade 7 处 `?->` 留 MT-03 顺带修。
- **杂项**：site.php::payResult 回跳 URL 去 user_id；layout 底部导航 $userId 会话回退（顺带
  修复 MT-03 页面导航断链，其控制器仍信 URL 不恶化）；center 退出按钮接后端 logout、订单入口
  去 user_id；技术要点——控制器 message() 仅在 `$_W['isajax']` 时返回 JSON，fetch 必须带
  `X-Requested-With: XMLHttpRequest` 头（这正是旧代码绕开 message() 用裸 json 的原因）。
- **验证**：容器内 php -l 4 文件全过；E2E 越权用例 **23 PASS / 0 FAIL**（未登录三入口拦截/
  双用户注册写会话+双表落库 user_id=uid/下单归属会话/0 元单与 pending 双路径/pay+detail 越权
  4 载荷全拒/logout 闭环/支付回跳页渲染恢复）；api-verify 回归 **54 PASS / 0 FAIL**（api
  通道零波及）。测试数据已清理（用户/订单删除、goods show_status 与 plan price 还原）。
- **执行留痕**：E2E 脚本存本目录 `mt02-e2e-test.sh`（不入应用仓库）。
- **下一步**：等待点名 MT-03（P0 横扫：Site/Code/WorkOrder/Developer/Auth::center 共 15
  信任点 + 各自 views + 7 处 ?->，身份源复用 MT-02 定案会话键）。

## 2026-10-09 MT-02 执行中：方案设计定稿

**阶段一勘察结论（含环境实测）**：

1. **P-158 现状确认**：OrderController 5 信任点（index:34 / create:61 / submit:88 / pay:146+149 / detail:178）；pay 的 `($userId && ...)` 短路放行为最锐利绕过。
2. **登录链事实**（方案关键输入）：真实登录入口 `views/app/login.blade.php:45` 直连 **api 通道** `account/login`（ucenter 口令链），登录态仅存 localStorage，服务端零会话；app 通道 `AuthController::doLogin/doRegister` 是遗留 md5-remark 本地链——api 注册用户 remark=''，该链对现网用户**已死**（登录必"密码错误"）；logout 空壳，center 退出按钮只清 localStorage 不触后端。
3. **QC-014 遗留断裂**：`order_create.blade.php:42` 提交直连 api 通道 `account/orderCreate`（需 x-auth-token，页面不带）→ 恒 401；app 通道自有 `order/submit` 反而无人调用。
4. **P-163 新登记**（详见 TASK.md 问题清单）：QC-012 视图未跟上四项——详情页购买区静默消失（`$app->goods` 关系已不存在）、order_create 提交 goods_id 传真商品 id（getPlan 期望 plan id）、价格恒 ¥0.00（cloud_goods 无 current_price 列）、`?->` nullsafe 致 orders/order_detail/detail 在 PHP 7.4 容器下 Blade 编译 500（实测 HTTP 500 复现，订单页与支付回跳落地页现网即坏）。
5. **框架会话可用性**：`/app/*` 路由走 `web` 中间件组（Kernel.php:32-41 含 StartSession），session() 助手直接可用；全局 `message()`→`session_exit()` 已内置 `session()->save()`，site.php 回跳链会话安全。

**方案定案（身份源=服务端会话键 `qingcloud_user_id`）**：

| # | 改动 | 说明 |
| --- | --- | --- |
| 1 | AuthController::doLogin/doRegister 切 ucenter 链 + 写会话 | 镜像 api AccountController::login/register 的 serv('ucenter') 调用（口令 md5(password+salt+authkey)）；成功后 `session(['qingcloud_user_id'=>user_id])`；token 落库 api_token（T11 口径）。**依据**：QC-007 决策③"口令与账户体系走 ucenter，cloud_users 仅业务档案"；不切则登录页无从写会话（MT-02 目标不可达）。遗留 md5-remark 本地链废除（对现网用户本是死链，无新增损失，登记备案）。ucenter 桥接行为本身不动（MT-05 决策门保留） |
| 2 | AuthController::logout 实做 | 清会话键 + `session()->save()` + message('已退出登录', 登录页, 'success')；center 退出按钮改 GET 跳转后端 |
| 3 | OrderController 5 信任点会话化 | 身份一律 `(int) session('qingcloud_user_id')`；未登录走 `$this->message('请先登录', 登录页, 'error')`（模块公共错误反馈链）；**pay 归属校验改无条件** `!$order \|\| (int)$order->user_id !== $sessionUserId` → 订单不存在（修 P-158 核心）；URL user_id 全部忽略；submit 响应改 `$this->message()` 统一结构（原裸 response()->json 违反规范 2.3，顺带纠正） |
| 4 | IndexController::detail + detail 视图购买入口修复（P-163） | `with('goods')` → `with('goodsSkus.plans.sku.goods')`；控制器用 GoodsService::planSellable 预滤可售 plans；套餐区改遍历 plans（价格=$plan->price，购买链接传 plan_id） |
| 5 | 订单链视图清理 | orders 状态筛选/order_detail 返回/order_create 跳转链接去 user_id；order_create 提交切 app 通道 `order/submit`（带 CSRF header，body 传 plan_id 修参数错位，价格显示 plan->price）；`?->` 全部改 PHP 7.2 兼容三元 |
| 6 | login/register 页切 app 通道 | fetch → `m/qingcloud/auth/doLogin|doRegister`（带 X-CSRF-TOKEN）；响应判 `res.type==='success'`，localStorage qc_user 保留兼容 |
| 7 | layout.blade.php $userId 会话回退 | `@php $userId = $userId ?? (int) session('qingcloud_user_id'); @endphp`——MT-03 页面（code/workOrder/site/developer/center）导航断链顺带修复（其控制器仍信 URL，留 MT-03 修，不恶化不扩大） |
| 8 | center.blade.php | 退出按钮接后端 logout；指向 order/index 的链接去 user_id；指向 MT-03 页面的链接保留（值来自服务端会话用户） |
| 9 | site.php::payResult:90 | 回跳 URL 去 `&user_id=`（detail 已会话化，参数冗余且属 P-158 修复面） |

**明确不做**：api 通道全部文件（MT-04）；web 通道；其余 app 控制器（MT-03：Site/Code/WorkOrder/Developer/Auth::center）；ucenter 桥接行为（MT-05）；数据库结构（无迁移，manifest 版本不提升）。

**风险与注意事项**：
- 存量"app 本地注册"用户（日期串 user_id、remark=md5、无 mc_members 档）切换后无法经 ucenter 登录——该群体在 api 通道本就无法登录（死链），无新增损失；数据保留不动。
- 会话键 `qingcloud_user_id` 无 uniacid 维度，与 35 表全局中台口径自洽；MT-05 若定案引入平台维度则统一改造。
- php 容器 7.4：`?->`（PHP8）在既有 blade 已致 500，本片修复订单链 3 个 blade 的 4 处；其余 7 处（authorizes/work_orders/work_order_detail/code_records）属 MT-03 页面，MT-03 横扫时顺带修。
- logout 为 GET 清会话：无 CSRF 防护需求（登出无越权面），业界通行做法。

**验收用例（阶段三执行）**：①未登录 order/index → 请先登录；②A 会话访问 B 的订单 detail/pay（含原绕过载荷：不传 user_id）→ 订单不存在；③A 会话 order/index 带 user_id=B → 仍只返回 A 订单；④登录写会话、下单落库 user_id=会话值、0 元单 pay_url=null；⑤logout 清会话后再访问 → 请先登录；⑥支付回跳 detail 正常渲染（不再 500）；⑦api-verify 54 PASS / 0 FAIL。

## 2026-10-08 MT-01 基线片完成（提交 7cc04f3）

- **绑定口径矩阵落档**（MATRIX.md）：实库核实 **35 表**（原审计 36 系含已消亡
  cloud_application_goods/cloud_user_order）× 3 通道 × 22 控制器 + site.php 全查询入口；
  通道口径=web 管理端全局（设计）/ app 会话缺失（P-158）/ api token+user_id 短路（P-159）。
- **20 处信任点逐点对账**：app 通道 file:line 全部核实一致（原审计 OrderController"create
  保存"实为 submit 方法，已在校对表注明）；补充关联证据：app 登录 token 未落库、logout
  空壳、views/app 14 blade murl() 显式传 user_id、site.php payResult 回跳带 user_id、
  app 通道口令走本地 remark=md5 与 api 通道 ucenter 双轨并存（P-160 关联）。
- **P-159 证据修正**：orderCreate:255 自带 `!$userId` 守卫，无 user_id=0 孤儿路径；
  真实孤儿写=activateCode/redeemCode（卡密）、authorize/register（站点）、workorder/create、
  developer/register/createApp。
- **新增 P-162（归属 MT-04，scope 扩围已登记 TASK.md）**：api 通道持合法 token 后的归属
  缺口横扫 19 项（P0×9）：服务层 `!empty(user_id)` 跳过过滤致全表泄露×3（订单/工单/应用）、
  developer updateApp/publishApp/publishVersion/saveGoods 无归属写×4、workorder detail/feedback
  无绑定、**payNotify 免签（pay_secret 未配置）+paySuccess 不复核金额=任意置已支付**、
  卖家订单 with('user') 泄露买家 api_token、profile toArray 全行回显（CloudUser 无 $hidden）。
- **死属性处置定案并执行**：16 处 `public $uniacid;` 删除（app 7 + web 9；api 本无）。
  依据：全模块 `$this->uniacid` 0 引用；web 分发器 ModuleController:84 动态赋值不受声明
  影响，api/app 分发器不赋值；删除=零行为差异。php -l 16 文件全过。
- **api-verify 回归 54 PASS / 0 FAIL**。环境发现：脚本默认 base=dev5.qingruyun.com 解析
  公网 120.79.218.132（远程开发站），而 db() 种子按 .env 写本地 docker 库→读写分裂产生
  3 个假 FAIL；**本地回归须容器内 `--base=http://nginx` 执行**（首次误跑对远程站写入少量
  测试数据，属脚本设计内测试库，无处理动作）。基线修正：78 用例版已丢失，现行=54 用例。
- **下一步**：等待点名 MT-02（用户端订单链会话身份绑定，P-158 核心）。

## 2026-10-08 任务立项 + 规划完成

- 用户两段指令：①"检查多租户的情况下，sql语句是否绑定特定标识"（审计执行，结论见 PROBLEMS.md P-158~P-161）；②"建立审计修复任务、划分切片、纳入 P0/P1/P2/P3"（本文档与 TASK.md）。
- **审计勘察完成**（读代码核实，无代码改动）：
  - 框架侧：`/api/m/*` 与 `/app/m/*` 走 `['app','runtime']` 中间件，`$_W['uniacid']` 由请求参数 `i` 取、缺省回落 SITEACID（AppRuntime.php:29-48）；ucenter/payment 微服务 SQL 恒绑 uniacid（UcenterService.php:31-37 等）。
  - qingcloud 侧：36 张自建表迁移零 uniacid 列；16 个控制器 `public $uniacid` 声明零使用；app 通道 20 处 `input('user_id')` 信任点横跨 6 控制器；site.php 归属校验 user_id=0 短路放行；phone 无唯一索引；缓存键 `qingcloud:*` 无平台维度。
- **切片规划完成**：MT-01 基线矩阵 → MT-02 P0 订单链 → MT-03 P0 横扫 → MT-04 P1 API 收紧 → MT-05 P2 口径决策门 → MT-06 P3 索引 → MT-07 收口。已登记 INDEX.md（QC-019）与 ROADMAP.md（T15）。
- **下一步**：等待用户点名切片（建议顺序即编号顺序；MT-01 前置）。api-verify 回归基线 78 PASS / 0 FAIL。
