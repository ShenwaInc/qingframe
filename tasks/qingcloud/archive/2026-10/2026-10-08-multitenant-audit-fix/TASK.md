# [QC-019] 多租户（uniacid）审计修复：身份绑定 P0 修复 + 归属收紧 + 口径定案（7 切片）

- **任务ID**：QC-019
- **状态**：已完成 <!-- MT-01~06 逐片修复；MT-07 回归收口 2026-10-12 完成 -->
- **创建日期**：2026-10-08
- **完成日期**：2026-10-12
- **关联任务**：QC-007（用户体系桥接 ucenter，双层标识的历史根源）、QC-014（API 鉴权 T11，site.php 校验链）、QC-015（T14 菜单审计，问题编号 P-001~P-157 的序列来源）

## 背景与目标

用户指令（2026-10-08）："检查多租户的情况下，sql语句是否绑定特定标识"，随后：
"建立关于多租户（uniacid）的审计修复任务，把任务划分执行切片，并把目前发现的 P0/P1/P2/P3 纳入进切片任务。"

**审计结论（2026-10-08 勘察，详见 PROBLEMS.md P-158~P-161）**：qingcloud 走"全局中台"
设计——36 张自建表无 uniacid 列、SQL 全部绑定全局业务键（user_id/order_sn/api_token），
16 个控制器声明的 `public $uniacid` 全部未使用（死属性）；框架桥接层（ucenter/payment
微服务）的 SQL 则恒绑 `$_W['uniacid']`（由 `runtime` 中间件从请求 `i` 参数取、缺省回落
SITEACID）。两层口径撕裂出 4 项问题，其中用户端身份绑定可伪造为 P0 漏洞（20 处信任点
横跨 6 个 app 控制器）。

**任务定位**：本任务只做规划与切片（本文档）；后续用户按切片号（如"执行 MT-01"）驱动
逐片执行——每片执行 = 片内审计/修复 + api-verify 回归（基线 78 PASS/0 FAIL）+ 提交
dev-fei + 切片表登记执行记录。

## 范围

- **涉及**：`addons/qingcloud/` 的 app 通道 7 控制器、api 通道 6 控制器、`site.php`
  鉴权链、Services 调用点、相关 Models/Migrations/manifest.json、views 中 user_id 传参链。
- **不涉及**：框架文件（中间件/微服务源码，如需框架行为变更另行走授权流程）；管理端
  web 控制器（全局运营视角属设计口径，仅核查不改造）；swa_* 等其它应用。

## 审计基准（每片执行时统一适用）

1. **通道身份口径**：管理端=全局运营（无租户过滤是设计）；用户端 app 通道=会话身份
   绑定（修复目标：身份只认服务端会话，URL user_id 不可作为归属依据）；API 通道=token
   归属绑定（x-auth-token ↔ cloud_users 严格一致）。
2. **双层标识现状**：口令主档 mc_members 按 uniacid 隔离（ucenter 微服务恒绑），
   cloud_users 及业务表全局——此撕裂的最终口径由 MT-05 决策门定案，此前各片不动
   ucenter 桥接链行为。
3. **绑定键唯一性**：api_token/order_sn/flow_sn/authorize_code/site_identifier/key_id
   均有唯一索引（已核实），全局键查询合法；phone 无索引待 MT-06。
4. **缓存键**：`qingcloud:*` 前缀无 uniacid 维度——与全局数据口径自洽，MT-05 若定案
   引入平台维度则一并改造，否则登记备案。
5. **回归基线**：api-verify 全量 78 PASS / 0 FAIL；manifest 版本号在含结构变更的片内
   按规范提升。**MT-01 修正**：78 用例版已随切分支事故丢失，现行重建版脚本基线
   =**54 PASS / 0 FAIL**（--base=http://nginx 本地容器）；后续各片以此为准。
6. **PHP 7.2 兼容**（禁 PHP 8 语法）；AGENTS.md 提交前自检清单逐项核对。

## 问题清单（本次审计发现，编号接续 T14 序列）

| 编号 | 级别 | 摘要 | 归属切片 |
| --- | :---: | --- | :---: |
| P-158 | P0 | 用户端身份绑定可伪造：app 通道 20 处 `input('user_id')` 信任点（Order 5/WorkOrder 4/Developer 4/Site 3/Code 3/Auth 1），登录后无会话绑定；`order/pay` 归属校验 `($userId && ...)` 不传 user_id 即绕过（OrderController.php:149） | MT-02、MT-03 |
| P-159 | P1 | API 通道归属校验 user_id=0 放行：site.php:42 `$requestUserId > 0 &&`；orderCreate 可造 user_id=0 孤儿单（api/AccountController:250-276）（**MT-01 证据修正**：orderCreate 自带守卫，真实孤儿写并入 P-162；**已修 MT-04**） | MT-04 |
| P-162 | P0 | api 通道归属缺口横扫 19 项（P0×9）：全表泄露 list×3、无归属写×4、detail/feedback 无绑定、payNotify 免签+paySuccess 不复核金额、卖家单泄露买家 api_token、profile 全行回显（MT-01 通读新发现，**已修 MT-04**）；另 MT-04 白名单复查新发现 P-164（公开 versions/structure 暴露 draft 版本，P3 备案不修） | MT-04 |
| P-160 | P2 | 双层标识口径撕裂：mc_members 按 uniacid 隔离 vs cloud_users/业务表全局；多平台换 `i` 访问时 `ucenter->getUser` 按当前平台查无此人→登录失败；需产品口径定案（方案A 钉默认平台 / 方案B cloud_users 引入 uniacid 维度） | MT-05 |
| P-161 | P3 | cloud_users.phone 无唯一索引，注册查重为应用层全局 `where('phone')`，并发窗口可重复（建表迁移 2026_06_24_060026）（**已修 MT-06**） | MT-06 |
| P-163 | P1 | QC-012 视图未跟上一组存量缺陷：①应用详情页购买套餐区静默消失（detail 视图遍历 `$app->goods`，该关系 QC-012 后不存在，且 `with('goods')` 同名空载）→ 购买入口断裂；②order_create 提交传 `goods_id={{ $goods->id }}`（真商品 id）而 `getPlan()` 期望 plan id → 参数错位；③套餐价格显示 `$goods->current_price`（cloud_goods 无此列）→ 恒 ¥0.00；④orders/order_detail/detail 等 blade 用 PHP8 `?->` nullsafe 语法，PHP 7.4 容器下 Blade 编译 500（订单页/支付回跳落地页现网即坏） | MT-02 |

## 切片总表（7 片，状态：待执行 / 进行中 / 已完成 / 无问题闭合）

> 执行约定：用户点名切片号 → 按片范围审计/修复 → 问题记 PROBLEMS.md →
> api-verify 回归（78 PASS 基线）→ 提交 dev-fei → 本表登记执行记录。
> 切片不另占 QC 编号（本伞任务内跟踪）；依赖关系：MT-01 为其余各片前置，
> MT-07 收口。

| 切片号 | 内容 | 级别 | 范围（文件/链路） | 实施要点 | 状态 | 执行记录 |
| --- | --- | :---: | --- | --- | :---: | --- |
| MT-01 | 基线片：绑定口径矩阵 + 死属性处置 | P0 | 36 表 × 22 控制器 × 3 通道；16 处 `public $uniacid` 声明 | 产出"绑定口径矩阵"（每表/每端点：绑定键=无/会话/全局键/参数可伪造）写入本档案；逐点核实 20 处信任点清单成表；$uniacid 死属性处置定案（建议：删声明，修复片内顺手执行） | 已完成 | 2026-10-08 提交 7cc04f3（16 处声明删除，api-verify 54 PASS/0 FAIL）；矩阵=MATRIX.md（实库 35 表核实、20 信任点对账、P-159 证据修正、新增 P-162 十九项归属 MT-04）；环境事实：本地回归须 `--base=http://nginx`（默认域名打远程站） |
| MT-02 | P0 修复·用户端订单链会话身份绑定 | P0 | app/OrderController（index/create/submit/pay/detail 5 信任点）；app/AuthController（登录写入会话）；views/app 订单链传参（orders/order_create/order_detail/detail/layout/center）；login/register 页切 app 通道；IndexController+detail 视图购买入口修复（P-163）；site.php::payResult 回跳参数 | 身份源=服务端会话 `qingcloud_user_id`（登录/注册成功写、logout 清 + session()->save()）；URL user_id 全部降级为忽略；pay 归属校验改无条件（P-158 核心绕过修复）；登录口令链从遗留 md5-remark 切换为 ucenter（镜像 api login，QC-007 决策③，使会话写入可达）；订单链统一 message() 响应；顺带修 P-163 四项（含 ?-> PHP7.2 兼容）；0 元单/收银台跳转链回归 | 已完成 | 2026-10-09 提交 d254cfc（12 文件）；E2E 越权用例 23 PASS/0 FAIL + api-verify 54 PASS/0 FAIL；P-158 订单链 5 信任点闭合、P-163 闭合；遗留：MT-03 横扫其余 15 信任点 + 7 处 ?-> |
| MT-03 | P0 横扫·用户端其余控制器 | P0 | app/SiteController(3)、CodeController(3)、WorkOrderController(4)、DeveloperController(4)、AuthController(1) + 各自 views | 按 MT-02 定案的身份源方案横向修复全部信任点；views 中 user_id 隐式传参清理；退出登录清会话 | 已完成 | 2026-10-09 提交 f6ad029（16 文件：5 控制器 + 11 视图）；15 信任点全部会话化 + 5 条 api 断链 repoint app 通道 + user_id 链接清理 + 6 处 ?-> 修复；E2E 越权用例 62 PASS/0 FAIL + api-verify 54 PASS/0 FAIL；详见 PROGRESS/PROBLEMS |
| MT-04 | P1 修复·API 通道归属收紧 | P1 | site.php::ApiRequest；api 6 控制器全部端点（MT-01 扩围：原仅 AccountController）；OrderService/WorkOrderService/ApplicationService list 签名；CloudUser/CloudOrder 模型 $hidden | 归属校验改为：user_id 缺省→取 token 归属；携带时必须与 token 一致（去掉 `>0` 短路）；写接口（orderCreate 等）拒绝 user_id=0；白名单端点复查；**P-162 十九项横扫**（全表泄露 list×3、无归属写×4、detail/feedback 无绑定、payNotify 免签+paySuccess 金额复核、输出 $hidden） | 已完成 | 2026-10-10 提交 23d39d4：身份源=site.php 鉴权产物注入 `$instance->apiUser` + 新增 ApiBaseController fail-closed，6 控制器 37 端点身份全部弃用 input('user_id')；user_id 语义=缺省→token 归属/携带非空必恒等否则 401（`>0` 短路废除）；ownedApp 归属校验×4 端点、工单 detail/feedback 与 authorize query/status、payQuery 归属绑定；payNotify 验签强制+paySuccess 金额复核（双入口防护）；3 服务 list user_id≤0 空集（管理端零波及实测）；CloudUser $hidden=[api_token,uid,remark]（CloudOrder 无密钥列无需 $hidden，scope 诉求由前者承接）；P-164 备案（公开 versions/structure 暴露 draft 版本）；api-verify **77 PASS/0 FAIL**（54 既有+G 组 23 越权用例新基线）+ MT-03 E2E 62 PASS + MT-02 E2E 23 PASS |
| MT-05 | P2 口径决策门：双层标识撕裂定案与落地 | P2 | 登录/注册桥接链（api+app AuthController ↔ serv('ucenter')） | 呈报方案A（qingcloud 账户链钉死默认平台 SITEACID，多平台不裂）vs 方案B（cloud_users 引入 uniacid 维度，真·平台隔离，涉及 36 表+缓存键改造）→ **用户拍板后**落地；未拍板前本片只产出对比呈报不改代码 | 已完成 | 2026-10-10 提交 93e80e8：呈报定稿后用户拍板方案A+授权本地 .env APP_UNIACID 0→1；两控制器新增 ucenterService()（serv('ucenter', SITEACID)）5 调用点切换，SITEACID=0 平滑降级=历史行为；MT-05 免疫 E2E 12 PASS（注册@i=1→登录@i=2/3 成功、错密码@i=2=密码错误、api 注册@i=2 口令档仍落平台1）+ api-verify 77 PASS（连续4轮）+ MT-02 23 PASS + MT-03 62 PASS；无结构变更 manifest 不提版 |
| MT-06 | P3 修复·phone 唯一索引 | P3 | 迁移新增；CloudUser；注册链（api/AccountController::register） | 存量查重（有重复先人工/脚本归并）→ 迁移加唯一索引（幂等，hasIndex 守卫）→ manifest 版本提升 → 并发注册回归（双请求 1 成 1 拒） | 已完成 | 2026-10-12 提交 4dde909：迁移 2026_10_12_000001（SHOW INDEX 守卫幂等，down/up 全周期实测；Blueprint 显式索引名不补前缀的坑改用原生 DROP）；本地存量勘测 0 重复；api+app 注册链撞 1062 转友好「该手机号已注册」；manifest 1.0.9/2026101201；MT-06 回归 11 PASS/0 FAIL（api/app 双通道并发 1 成 1 拒、无 SQLSTATE 泄露、库内恒 1 行）+ api-verify 77 PASS/0 FAIL；孤儿口令档风险实证（8 轮并发 3 轮产生 mc_members 孤儿，桥接链 MT-05 定案不动，备案 PROBLEMS） |
| MT-07 | 回归收口 | P1 | 全量 | api-verify 全量回归 + 用户端登录态 HTTP 走查（订单/站点/卡密/工单越权用例）+ 矩阵终稿回写 + INDEX/ROADMAP 收口归档 | 已完成 | 2026-10-12：五套回归全绿——api-verify 77 PASS/0 FAIL（容器内 --base=http://nginx；首跑 20 FAIL token 级联=备案冷启动抖动第 3 次复现，复跑即绿）+ mt02 23 + mt03 62 + mt05 12 + mt06 11（合计 185 PASS/0 FAIL）；数据卫生全清（api-verify 本轮 9 用户级联 + mt02 214/215 + mt06 220/221 及 mc_members 孤儿 11 行；`--cleanup` 清理范围有限不清注册用户的备案再次实证）；MATRIX.md 终稿回写（§七 终稿核对：逐表终态+逐通道结论）；本表验收标准全勾、INDEX/ROADMAP 收口归档。收口片无应用代码改动，qingcloud 仓库无新提交 |

## 验收标准

- [x] 绑定口径矩阵覆盖 36 表 × 3 通道全部查询入口，登记于本档案（MT-01 落档 MATRIX.md：实库 35 表核实；MT-07 终稿回写 §七 终稿核对——逐表终态+逐通道结论）
- [x] P-158：用户端 20 处信任点全部改为会话/强制归属绑定，URL user_id 不再是有效归属依据（越权用例实测拒绝）（MT-02/03 闭合 d254cfc/f6ad029；MT-07 E2E 85 用例复跑全绿实证）
- [x] P-159：API 通道 user_id 语义统一（缺省=token 归属；携带≠token 一律 401；写接口禁 0）（MT-04 闭合：缺省/空串→token 归属、携带非空必恒等否则 401、控制器弃用入参身份恒>0 孤儿写结构性根除）
- [x] P-160：双层标识口径经用户决策定案并落地（MT-05 闭合：2026-10-10 拍板方案A——账户链钉死 SITEACID，提交 93e80e8；方案B 平台隔离改造否决备案）
- [x] P-161：phone 唯一索引迁移幂等落地，并发注册 1 成 1 拒（MT-06 闭合：2026-10-12 迁移 2026_10_12_000001 + 注册链 1062 友好兜底；MT-06 回归 11 PASS/0 FAIL 双通道实证）
- [x] 每片 api-verify 全量回归 78 PASS / 0 FAIL（含新增越权回归用例）（基线演进：MT-01 修正 54 → MT-04 起含 G 组越权用例 77；各片均绿，MT-07 终轮 77 PASS/0 FAIL；78 用例原版脚本已丢失，77=重建版现行基线）
- [x] 涉结构变更片 manifest 版本按规范提升（MT-06 提 1.0.8→1.0.9/2026101201，本伞任务唯一结构变更片；MT-02/03/04/05 无结构变更不提版）
- [x] AGENTS.md 提交前自检清单逐项通过；每片提交 dev-fei 并登记执行记录（MT-01~06 六次提交 7cc04f3/d254cfc/f6ad029/23d39d4/93e80e8/4dde909；MT-07 收口片无应用代码改动无提交；各片执行记录见切片总表）

## 关联文档

- 审计勘察记录：本目录 PROBLEMS.md（P-158~P-161 含 file:line 证据）
- QC-007 桥接决策：archive/2026-09/2026-09-16-t4-implement-decisions/
- QC-014 鉴权落地：archive/2026-09/2026-09-20-t11-api-auth/
- 框架租户机制：app/Http/Middleware/AppRuntime.php:29-48（`i` 参数→`$_W['uniacid']`）、
  servers/ucenter/UcenterService.php:31-37（uniacid 缺省回落）
- 规范：docs/qingframe/16（应用模块规范）、AGENTS.md

## 结果摘要（完结时填写）

- **任务结果**：7 切片全部完成（MT-01~07），4 项问题修复闭合（P-158 P0 用户端身份伪造、
  P-159 P1 api 短路、P-162 P0 十九项归属缺口、P-163 P1 视图断链）、2 项决策/加固闭合
  （P-160 方案A 钉 SITEACID、P-161 phone 唯一索引）、2 项备案不修（P-164 draft 暴露、
  uploadFile）；16 处 $uniacid 死属性删除；矩阵终稿（MATRIX.md §七）确认 35 表 × 3 通道
  除备案项外无遗留越权攻击面。
- **提交链**：7cc04f3（MT-01）→ d254cfc（MT-02）→ f6ad029（MT-03）→ 23d39d4（MT-04）→
  93e80e8（MT-05）→ 4dde909（MT-06），均在 qingcloud 仓库 dev-fei；MT-07 收口片无应用
  代码改动无提交。
- **终轮回归（2026-10-12 MT-07）**：api-verify 77 + mt02 23 + mt03 62 + mt05 12 + mt06 11
  = **185 PASS / 0 FAIL**；测试数据级联清理后库内残留全零（保留 testerA/id=1 夹具链/
  T6·T8 孤儿/09-28 历史夹具 1-52）。
- **生产部署前必办**（沿各片部署指引汇总）：①勘测 cloud_users.phone 存量重复（MT-06）；
  ②勘测 cloud_users.uid→mc_members 跨平台漂移档案并在 pin 平台补建口令档（MT-05）；
  ③确认 .env `APP_UNIACID` 指向 qingcloud 账户归属平台；④manifest 1.0.9 走应用升级流程。
- **移交后续任务**：P-164 公开端点 draft 暴露（产品决策）；mc_members 孤儿口令档竞态根除
  （框架授权流程）；P-147 打点写入链、T13 安装演练、T12 短信（搁置，重启 QC-018）沿
  ROADMAP 队列。
