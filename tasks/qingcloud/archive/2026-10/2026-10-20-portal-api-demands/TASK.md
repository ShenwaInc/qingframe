# [QC-021] 门户客户端 API 诉求：支付发起 + 账户安全 + 订单口径 + 市场排序 + 平台统计（S-01~S-05）

- **任务ID**：QC-021
- **状态**：已完成 <!-- 待开始 / 进行中 / 已完成 / 已搁置 / 已取消 -->
- **创建日期**：2026-10-20
- **完成日期**：2026-10-21
- **关联任务**：无 <!-- 其它任务ID，如 QC-002 -->

## 背景与目标

qingcloud 门户客户端（独立 Web SPA，开发工作区 `D:\developer\qingcloud`，应用 qingcloud_client）
首版功能规划（客户端侧任务 QCC-004）产出五项 API 诉求 S-01~S-05。用户已授权客户端工作区
Agent 直接在本仓库立项并处理（2026-10-20）。门户对接基线以客户端工作区
`docs/platform/API-SNAPSHOT.md` 为准（x-auth-token 强制、user_id 弃用——QC-014 / QC-019·MT-04 口径）。

**立项时现状核实（2026-10-20，实码为准）：**

- S-01 确认缺口：`AccountController` 无 updateProfile / changePassword 方法。
- S-02 确认缺口 ×2：① `orderCreate` 返回仅 `order_id/order_sn/amount/plan`，**无 pay_url**
  （收银台唤起仅在 app 通道 submit，API 通道无法发起支付——客户端购买闭环的关键缺口，
  升级 **P0**）；② `applyRefund` 不在 api 通道（用户端无退款申请端点）；
  `orders` 列表返回字段是否够门户详情页待核（service 层）。
- S-03 确认缺口：`application/list` 仅 `keyword/category_id/type/status/page/page_size`，
  无排序与推荐位参数（keyword 搜索确认可用）。
- S-04 确认缺口：api 通道无统计端点。
- S-05：站内消息，二期，本任务仅出评估结论。

## 范围

- **涉及**：`addons/qingcloud/app/Controllers/api/`、`app/Services/`（OrderService /
  ApplicationService / AccountService 等）、必要时 `app/Models/`、
  `devtools/api-verify.php`、`API接口文档.md`
- **不涉及**：web 管理端、app 通道既有页面与逻辑（S-02a 仅复用其 cashier 唤起路径，不改其行为）、
  框架文件

## 需求要点 / 实施方案

1. **S-02a 支付发起（P0）**：API 通道补支付发起能力——orderCreate 直接返回 `pay_url`（复用
   app 通道 submit 的 cashier 唤起逻辑）或独立 `account/pay` 端点；0 元单维持直成；payResult
   回跳地址如何指回 SPA 由门户侧配置（决策项）。
2. **S-01 账户安全**：`account/updateProfile`（昵称/头像）、`account/changePassword`（口令走
   `serv('ucenter')` 桥接，参照 MT-02 登录链校验方式；改密后既有 api_token 处理口径定案）。
3. **S-02b 订单口径**：`orders` 返回字段核对（门户详情页可用性）；待支付续付口径（复用支付
   发起）；`applyRefund` 是否开放 api 通道（决策项：开放 / 明确不开放只走线下）。
4. **S-03 市场参数**：`application/list` 增加 `sort`（newest / downloads / price 等）；推荐位
   （featured）是否加字段属产品决策，定案后落地或排除。
5. **S-04 统计端点**：公开统计（应用数/站点数/开发者数），注意缓存键前缀与公开白名单归属
   （参照 SYS-01 dashboard 缓存口径）。
6. **S-05 评估**：站内消息方案结论（二期，本任务不实现）。
7. 全部新端点遵守 MT-04 口径：身份取 `$this->apiUser`（`apiUserId()`），fail-closed，
   `user_id` 入参弃用；列表类归属恒绑 token 用户。
8. `devtools/api-verify.php` 补用例 + 容器内全量回归（当前基线 77 PASS）；
   `API接口文档.md` 同步新端点并提升版本号（该版本号是客户端工作区 SNAPSHOT 的同步锚点）。

> **执行切片**（用户按切片号驱动，与客户端工作区 ROADMAP B 系列一致）：
> `B-1` = 第 1 条（P0 支付发起）｜`B-2` = 第 2 条（账户安全）｜`B-3` = 第 3 条（订单口径）｜
> `B-4` = 第 4 + 5 条（市场排序 + 统计）｜`B-5` = 第 6~8 条收口（S-05 评估 / 回归 / 文档版本）。

## 验收标准

- [x] S-02a 支付发起落地并过用例（P0；含 0 元单回归）✅ **B-1 已完成（2026-10-20）**：一次性票据方案，提交 5aefad7（dev-fei），回归 83 PASS / 0 FAIL（基线 77+新增 6），0 元单手工探测通过；细节见 PROGRESS
- [x] S-01 两个端点落地（ucenter 口令桥接正确；改密后 token 口径定案）✅ **B-2 已完成（2026-10-20）**：`account/updateProfile`（ucenter+cloud_users 双写）+ `account/changePassword`（md5 口径同 login；**改密成功即刷新 api_token，原 token 立即全端失效，响应不返 token，客户端须引导重新登录**），提交 79326d7（dev-fei），profile 响应组装重构为 buildProfileData 复用；细节见 PROGRESS
- [x] S-02b 订单详情字段、续付、退款三项口径定案并落地或明确排除（结论成文）✅ **B-3 已完成（2026-10-21）**：① orders 字段核对=cloud_order 全列够用，门户详情列表字段前端展开，不设独立详情端点（pay_status 字典修正四态，文档 v1.0.7）；② 续付=新增 `account/orderPay`（本人 pending 单重签一次性票据，与 orderCreate 同构）；③ applyRefund=**开放 api 通道**（新增 `account/applyRefund`，委托 OrderService 既有全链路：pending 直取消 / paid 异步退款 / 幂等提示）；提交 40b8675（dev-fei），回归 115/0；细节见 PROGRESS
- [x] S-03 排序参数落地；推荐位产品决策记录 ✅ **B-4 已完成（2026-10-21）**：`application/list` 新增 `sort`（newest 默认 / downloads+created_at 稳定次序 / 非法静默回退）；featured（产品决策未定案）与价格排序（无冗余价格列需 join）明确排除；细节见 PROGRESS
- [x] S-04 统计端点落地（缓存 + 白名单归属正确）✅ **B-4 已完成（2026-10-21）**：`application/stats` 公开白名单端点，三计数口径对齐 DashboardService::getStats()，`Cache::remember('qingcloud:portal_stats', 300)`（P-156 模块级前缀）；细节见 PROGRESS
- [x] S-05 评估结论记录 ✅ **B-5 已完成（2026-10-21）**：**结论=技术可行、无框架阻碍（纯应用内能力），建议二期立项，一期不做；与 T12 短信接入解耦**（站内消息为库内数据即时可见，短信/推送仅是后续可选触达通道）。最小方案骨架备案（见 PROGRESS B-5 条）：cloud_message 表（迁移幂等+模型）+ account/messages（GET token 列表+未读数）/ account/messageRead（POST token 归属绑定）两端点 + 三触发点（工单反馈 WorkOrderService:238 现有 TODO(T12) 位点先行、refundResult 退款回调、授权/卡密发放）+ 客户端消息中心页与顶栏红点；工作量约后端 1 切片 + 客户端 1 切片；风险=触发点分散三链路，二期首片建议只做工单场景
- [x] api-verify 容器内全量 PASS，基线数提升（`--base=http://nginx`）✅ 进度：B-1 后 83 PASS；B-2 后 96 PASS；B-4 后 102 PASS；B-3 后 115 PASS；**B-5 后 123 PASS / 0 FAIL（2026-10-21，首轮即绿）**——补用例 8：账户查询四端点 myCodes/mySecretKeys/myServices/myBundles（契约+空列表 ×4）、list keyword 命中/无命中 ×2、workOrder/categories 免 token 白名单 ×1、G21 白名单外免 token 401 ×1
- [x] `API接口文档.md` 版本提升、新端点成文（含既有鉴权章节按实码回修）✅ 进度：B-1 提 **v1.0.4**（含鉴权章节按实码重写）；B-2 提 **v1.0.5**（categories + updateProfile/changePassword 成文 + 改密 token 口径）；B-3 提 **v1.0.7**（orderPay/applyRefund 成文 + 1.5 orders 按实码重写四态字典）；B-4 提 **v1.0.6**（sort + stats）；**B-5 提 v1.0.8（无契约变化：回归收口验证记录 + S-05 评估备案注记）**
- [x] git 提交仅针对 `addons/qingcloud` 仓库，信息风格 `feat(qingcloud): …` / `fix(qingcloud): …` ✅ B-1 5aefad7 / B-2 79326d7（+9787991）/ B-4 53b2865 / B-3 40b8675 / **B-5 docs 收口提交（dev-fei，未 push）**；devtools/api-verify.php 按仓库既定 .gitignore 留本地生效

## 关联文档

- 客户端工作区：`D:\developer\qingcloud\docs\platform\API-SNAPSHOT.md`（对接基线）、
  `D:\developer\qingcloud\docs\apps\qingcloud_client\REQUIREMENTS.md` 第五节（诉求跟踪表 S-01~S-05）
- 本仓库 ROADMAP T16；QC-014 / QC-019（鉴权口径来源）

## 结果摘要（完结时填写）

- **交付（五切片全毕，2026-10-20 ~ 2026-10-21）**：
  - B-1 支付发起（P0）：orderCreate 返回 pay_url（一次性票据）+ account/pay 白名单端点 +
    payResult 按 cloud_config `portal_base_url` 回跳门户口径；提交 5aefad7。
  - B-2 账户安全：account/updateProfile（ucenter+cloud_users 双写）+ changePassword（改密即刷
    api_token、原 token 全端失效、响应不返 token）；提交 79326d7；同伞顺带 C-2 补口
    application/categories（9787991）。
  - B-4 市场参数：application/list 增 sort（newest/downloads，非法回退）+ application/stats
    公开统计端点（白名单 + 300s 缓存）；featured/价格排序属产品决策明确排除；提交 53b2865。
  - B-3 订单口径：orders 字段核对=前端展开不设详情端点（pay_status 四态修正）+ account/orderPay
    续付 + account/applyRefund 退款开放 api 通道；提交 40b8675。
  - B-5 回归收口：api-verify 补 8 用例（账户查询四端点契约 / keyword 搜索 / 白名单正负向），
    容器内全量 **123 PASS / 0 FAIL**（首轮即绿）；API 文档提版 **v1.0.8**（无契约变化，
    验证记录 + S-05 评估备案）；S-05 结论=建议二期立项（方案骨架见验收项），与 T12 解耦。
- **文档**：API接口文档.md v1.0.3 → v1.0.8（鉴权章节 v1.0.4 按实码重写）；客户端工作区
  API-SNAPSHOT.md 同步锚点已随各片复核。
- **遗留移交**：① featured 推荐位/价格排序——产品决策未定案（客户端工作区 REQUIREMENTS S-03
  保持登记）；② S-07（应用图集字段 + detail 商品可售态）待立项；③ S-08（服务端登出）待用户
  决策；④ P-164（公开 versions/structure draft 暴露）沿 MT-04 备案。
- **测试数据备案**：各轮回归新增注册用户（13x 前缀随机手机号）与配套业务数据未清理
  （--cleanup 不清注册用户，既有备案）；stats 现计数 19/36/18 含回归数据。
