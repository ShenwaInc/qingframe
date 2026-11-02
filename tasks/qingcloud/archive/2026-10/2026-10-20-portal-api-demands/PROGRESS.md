# 进度日志 · [QC-021] 门户客户端 API 诉求：支付发起 + 账户安全 + 订单口径 + 市场排序 + 平台统计

> 追加式时间线，**最新条目写在最上方**。

---

### 2026-10-21 —— B-5（回归收口：补用例 + 全量回归 + 文档提版 + S-05 评估）完结 ✅
- **补用例 ×8**（devtools/api-verify.php，本地生效不入库）：
  - A19~A22 账户查询四端点 `account/myCodes / mySecretKeys / myServices / myBundles`——
    `{total, items}` 契约 + 新用户空列表（QC-010/T7 落地后此四端点一直无用例，本轮补齐，
    account 域端点用例全覆盖）；
  - C17~C18 `application/list` keyword 搜索——命中自建应用（identifier 随机唯一 → total=1 且
    首条 id 一致；publishApp published 经 P-24 归一落库 online，在架可见）+ 无命中 total=0；
  - E7 `workOrder/categories` 免 token 白名单正向；G21 白名单外免 token 401 负向（鉴权层
    正反两面补齐）。
- **验证**：容器内 php -l 预检通过；全量回归（`--base=http://nginx`）**123 PASS / 0 FAIL /
  退出码 0，首轮即绿**（基线 115 + 8）。⚠️ 首次直连 `docker exec qingframe-php php -l
  /var/www/...` 踩 MSYS 路径转换坑（/var/www 被改写为 C:/Program Files/Git/var/www），按
  ENVIRONMENTS.md 备案改 `sh -c` 包裹即过——环境文档既有条目再次实证。
- **S-05 站内消息评估结论（成文，二期不实现）**：**技术可行、无框架阻碍（纯应用内能力），
  建议二期立项，一期不做；与 T12 短信接入解耦**（站内消息=库内数据即时可见，短信/推送仅为
  后续可选触达通道）。实码核实：全应用无任何消息表/模型，唯一通知占位
  WorkOrderService.php:238 TODO(T12)。最小方案骨架：① 数据 cloud_message 表（迁移幂等 +
  模型，read_at nullable 推导未读）；② API `account/messages`（GET token，列表+未读数）/
  `account/messageRead`（POST token，归属绑定 fail-closed）；③ 触发点三处——工单反馈
  （现 TODO(T12) 位点先行，T12 重启后叠短信）、site.php refundResult 退款回调、授权/卡密
  发放；④ 客户端消息中心页 + 顶栏未读红点（拉取式，不做长轮询）；⑤ 工作量≈后端 1 切片 +
  客户端 1 切片；风险=触发点分散三链路，二期首片建议只做工单场景。
- **文档**：API接口文档.md 提版 **v1.0.8**（无契约变化：头部变更块注记回归收口 + 附录 C
  v1.0.8 验证记录 123/0 + S-05 评估备案注记）。
- **git**：收口提交（docs(qingcloud)，dev-fei，未 push）；devtools/ 按 .gitignore 留本地。
- **测试数据**：本轮新增注册用户 3 个（13x 前缀随机，验证员A/买方B/攻击者C）+ 1 应用 + 订单/
  站点/工单等回归数据，未清理（--cleanup 不清注册用户，既有备案；伞任务整体备案见 TASK 结果摘要）。
- **伞任务状态**：B-1~B-5 全部完结，QC-021 收口归档；客户端工作区 SNAPSHOT 锚点同步 v1.0.8。

### 2026-10-21 —— B-3（S-02b 订单口径）完结 ✅
- **落地**（提交 `40b8675`，dev-fei，未 push）：
  - **orderPay（续付）**：`AccountController::orderPay()`（POST，token）——order_sn 非空 →
    本人订单（归属绑定，他人/不存在统一「订单不存在」）→ paid 拒 → 非 pending 拒 →
    `issuePayUrl()` 重签一次性票据；响应 `{order_id, order_sn, amount, pay_url, pay_status}`
    与 orderCreate 同构。票据签发自 orderCreate 提取为 `issuePayUrl()`（行为不变，续付复用）。
  - **applyRefund（退款）**：`AccountController::applyRefund()`（POST，token）——本人校验后
    委托 `OrderService::applyRefund()`（T6 全链路）：pending 直取消 / paid 支付服务异步退款 /
    refunded·canceled 幂等提示；响应 `{order_sn, pay_status(刷新后), message}`，异常转 code=1。
  - **orders 口径成文**：详情字段核对=cloud_order 全列够用，门户详情列表字段前端展开，
    不设独立详情端点（`user` 关系系管理端共用 list 所需，不动）；1.5 章节按实码重写
    （v1.0.3 遗留的 cloud_user_order / user_id ✅ 旧口径清除），pay_status 字典修正为四态
    pending/paid/refunded/canceled。
  - 两端点均不加白名单（token 必带）；无库表变更（manifest 不提版，沿 B-1/B-2/B-4 先例）。
- **验证**：`api-verify` 容器内全量回归（`--base=http://nginx`）**115 PASS / 0 FAIL / 退出码 0，
  首轮即绿**（B-4 后基线 102 + 新增 13：续付链 ×6——pending code=0 / pay_url 契约 /
  pay_status·order_sn 回显 / 新票据首用 302 / 二次失效 / 不存在订单；退款链 ×3——pending 直
  取消、canceled 拒续付、canceled 幂等（独立第二单，不扰动 G15b 主单链）；越权 ×2——
  G19/G20 他人订单 orderPay·applyRefund 拒）。php -l 双文件语法预检通过。
- **文档**：API接口文档.md 提版 **v1.0.7**（头部变更块 / 1.5 orders 按实码重写含四态字典与
  字段契约 / 新增 1.6c orderPay、1.6d applyRefund 小节 / 附录 A 补两方法 / 附录 C v1.0.7
  验证记录 115/0）。

### 2026-10-21 —— B-3（S-02b 订单口径）开工
- 用户发令 C-5 ∥ B-3 并行执行（客户端工作区同会话，每任务一提交）。三项口径实施方案定稿：
  ① orders 详情字段核对=现返回够用（cloud_order 全列 + user 关系），门户详情列表字段前端
  展开，不新增详情端点（user 关系系管理端共用 list 所需，不动）；pay_status 实际四态
  pending/paid/refunded/canceled，文档随 v1.0.7 修正字典；② 待支付续付=新增
  `account/orderPay`（POST token，本人 pending 单重签一次性票据，返回与 orderCreate 同构
  pay_url），票据签发自 orderCreate 提取 issuePayUrl() 复用；③ applyRefund=开放 api 通道，
  新增 `account/applyRefund`（POST token，本人校验后委托 OrderService::applyRefund：
  pending 直取消 / paid 支付服务异步退款 / refunded·canceled 幂等提示）——依据：客户端
  REQUIREMENTS #5「申请退款」首版已定案，服务层全链路 T6/QC-009 已落地，开放仅通道暴露。
- 无库表变更（manifest 不提版）；两端点不加白名单（均 token）；api-verify 补用例
  （续付链 / 越权 / 退款链）+ 容器内全量回归（基线 102）后文档提版 v1.0.7。

### 2026-10-21 —— B-4（S-03 市场排序 + S-04 平台统计）完结 ✅
- **落地**：
  - **S-03**：`ApplicationService::list()` filters 增 `sort`（白名单：`newest` 默认=created_at desc
    维持现状；`downloads`=downloads desc + created_at desc 稳定次序；非法/缺省静默回退 newest
    不报错），返回结构 `{total, items, page, pageSize}` 不变；`ApplicationController::list()`
    传参 `'sort' => (string) $request->input('sort', 'newest')`。**featured 推荐位（产品决策未定案）
    与价格排序（无冗余价格列，需跨表 join）明确排除**，已在代码注释与文档注明。
  - **S-04**：`ApplicationController::stats()`（GET，公开白名单）——`{applications: online 应用数,
    sites: cloud_website 总数, developers: cloud_developer 总数}`，口径对齐
    `DashboardService::getStats()`；`Cache::remember('qingcloud:portal_stats', 300, …)`（300s 同
    Dashboard CACHE_STATS；键为模块级前缀，沿 P-156 定案）；site.php 白名单 application 组增补
    `stats`。无库表变更（manifest 不提版，沿 B-1/B-2 先例）。
- **验证**：`api-verify` 容器内全量回归（`--base=http://nginx`）**102 PASS / 0 FAIL / 退出码 0**
  （B-2 后基线 96 + 新增 6：sort=newest 契约 total/首条 id ×2、sort=downloads total 一致、
  sort=bogus 回退 newest、stats 三计数 is_numeric、stats 免 token 白名单），首轮即绿。
  另手工探测：stats 真实返回 `{"applications":18,"sites":33,"developers":17}`（无 token 请求亦
  code=0，白名单实证）；库内 downloads 全为 0，sort=downloads 与 newest 同序属预期（稳定次序生效）。
- **文档**：API接口文档.md 提版 **v1.0.6**（头部变更块 / 总览白名单行补 stats / 2.1 补 sort 参数行
  与排序口径 / 新增 2.8 stats 小节（含响应示例）/ 附录 A 补 stats / 附录 C v1.0.6 记录 102/0）。
- **git**：主会话审查后提交 `53b2865`（dev-fei，未 push）；devtools/api-verify.php 按既定 .gitignore 留本地生效。

### 2026-10-20 —— B-2（S-01 账户安全）+ C-2 依赖补口（application/categories）完结 ✅
- **落地**：
  - **categories（提交 1）**：`ApplicationController::categories()`（GET，调既有
    `ApplicationService::categories()`，一级分类含 children、按 sort 排序）；`site.php` 公开
    白名单 application 组增补 `categories`（免 token）；文档新增 2.7 小节 + 总览白名单行同步。
  - **S-01（提交 2）**：`account/updateProfile`（POST，token）——昵称/头像**双写**：主档
    ucenter `UpdateInfo` 先行，成功后同步 `cloud_users`；nickname trim 非空才更新且 ≤64、
    avatar 传入即更新（允许空串清空）≤255；空参 code=1。`account/changePassword`（POST，
    token）——uid 桥接兜底（login 同款）→ `getUser(uid)` → md5(old+salt+authkey) 验原密码 →
    `ResetPassword` → **makeToken 覆盖 api_token（旧 token 立即全端失效）**，响应仅
    user_id/uid 不返 token。profile 响应组装重构为私有 `buildProfileData()` 供两方法复用
    （行为不变）。均未加白名单；无库表变更（manifest 不提版）。
  - **实现细节（设计内微护栏）**：updateProfile 对值未变化的字段跳过 ucenter 写（框架
    `pdo_update` 按影响行数判定，同值更新会被 `UpdateInfo` 误报「保存失败」），仍同步
    cloud_users 收敛两表差异——保证端点幂等友好，不改双写主次结构。
- **验证**：`api-verify` 容器内全量回归（`--base=http://nginx`）**96 PASS / 0 FAIL / 退出码 0**
  （B-1 后基线 83 + 新增 13：categories ×3——code=0/数组契约、首元素 id/name、免 token 白名单；
  S-01 ×10——空参 code=1、更新昵称+回读生效、旧密码错 code=1、改密成功不返 token、旧 token
  401、新密码 login、旧密码失效、改回原密码、恢复 login）。S-01 用例置于 account 组末尾，
  改密作废 token 后即时恢复，后续组不受影响。
- **文档**：API接口文档.md 提版 **v1.0.5**（头部变更块 / 总览白名单行补 categories / 新增
  2.7 categories、1.16 updateProfile、1.17 changePassword 小节 / 1.17 写明改密后 api_token
  刷新失效口径 / 附录 A 速查两行 / 附录 C v1.0.5 验证记录 96/0）。
- **git**：`9787991`（categories）+ `79326d7`（S-01+文档 v1.0.5），均 dev-fei 未 push；
  devtools/ 按仓库既定 .gitignore 不入库，改动留本地生效。
- **测试数据**：未新增——库内已有 5 个分类（人工智能/智能硬件两个一级 + 3 个子分类）与
  15 个 status='online' 应用（14 个名为「测试应用」，category_id=1，icon 均空可验证占位），
  满足 C-2 客户端联调需要，故未补种。

### 2026-10-20 —— B-2（S-01 账户安全）+ C-2 依赖补口（application/categories）开工
- 用户发令双事项两提交：① `application/categories` 公开分类端点（客户端 C-2 市场列表
  分类筛选数据源补口，公开白名单增补）；② B-2/S-01 `account/updateProfile` +
  `account/changePassword`（ucenter 口令桥接；改密后 api_token 刷新失效口径定案）。
- 无库表变更（manifest 不提版）；api-verify 两端各补用例，容器内全量回归后提版本号至
  v1.0.5。执行由客户端工作区 Agent 会话完成，本文件由执行会话同步登记。

### 2026-10-20 —— B-1（S-02a 支付发起）完结 ✅
- **落地**：orderCreate 返回 `pay_url`（一次性票据 `qingcloud:pay_ticket:*`，Cache 10 分钟、
  `Cache::pull` 取用即焚、绑定订单+用户）+ `pay_status`；0 元单 pay_url=null 直接置已支付（维持
  既有直成设计）；新增白名单端点 `account/pay`（GET，票据 fail-closed 校验链）；
  `payResult` 同步回跳按 `cloud_config` 键 `portal_base_url`（须含协议）分流指回
  `{portal}/#/pay/result?order_sn=`，未配置维持 app 通道现状。无库表变更。
- **已启用任务预案内兜底**：api 通道 `$_W['isapi']=true` 导致 `cashier()` 的
  `MicroService::View()` 直出 JSON 而非收银台页面（实测确认）——`account/pay` 改为
  `orderBuild`（先建 core_paylog）+ 302 跳框架收银台入口
  `/app/server/payment/cashier?i=&tid=&module_name=qingcloud`（等价唤起，app 通道正常渲染）。
  附带发现：api 通道 `message()` 亦返回 JSON（框架统一行为），fail-closed 语义不变。
- **验证**：`api-verify` 容器内全量回归 **83 PASS / 0 FAIL**（基线 77 + 新增 6：pay_url 契约/
  票据首用 302/收银台 HTML 200/票据一次性/伪造票据；含执行会话两轮 + 主会话独立复跑一轮），
  退出码 0；0 元单手工探测（plan price=0）通过。冷启动首轮 token 级联失败复跑即绿（既有现象）。
- **文档**：API接口文档.md 提版 **v1.0.4**（orderCreate 响应 / 新增 1.6b account/pay /
  鉴权章节按实码重写含 pay / 5.3 支付同步回跳口径 / 附录验证记录）。
- **git**：`5aefad7`（dev-fei，未 push；devtools/ 按仓库既定 .gitignore 不入库，改动留本地生效）。
- **测试数据**：本轮新增注册测试用户约 9+3×3 个（13x 前缀随机）——`--cleanup` 不清注册用户
  （已知遗留），如需清理按 `cloud_users.phone` 前缀+创建时间处理。
- 客户端侧 SNAPSHOT / REQUIREMENTS / ROADMAP 已由主会话同步（锚点 v1.0.4）；C-6 阻塞解除。

### 2026-10-20 —— B-1 切片开工（客户端工作区 Agent 按用户授权执行）
- 用户发令 C-1∥B-1 并行。B-1（S-02a 支付发起 P0）实施方案定稿：
  **orderCreate 返回 pay_url（一次性支付票据方案）+ 新增 `account/pay` 页面端点唤起统一
  收银台 + payResult 同步回跳按 `cloud_config` 键 `portal_base_url` 配置指回 SPA
  （未配置维持 app 通道现状）**。票据走 URL 而非登录 token（一次性 + 10 分钟 + 绑定订单
  与用户，避免长效 token 进访问日志/历史记录）；`site.php` 白名单 account 组增加 `pay`。
  无库表变更（票据存 Cache，配置存既有 cloud_config 键值表）。
- 执行与提交（dev-fei 分支）由执行会话完成，本文件由主会话同步登记。

### 2026-10-20 —— 切片映射登记
- 客户端工作区建立 ROADMAP 切片队列，本任务拆为 B-1（支付发起 P0）/ B-2（账户安全）/
  B-3（订单口径）/ B-4（排序+统计）/ B-5（回归收口+S-05 评估）五个执行切片，映射已写入
  TASK 需求要点。用户按切片号驱动执行。

### 2026-10-20 —— 立项 + 现状核实（客户端工作区 Agent 按用户授权代建）
- 用户授权（客户端工作区 QCC-004 会话）：门户 API 诉求直接在本仓库立项处理。
- 立项时现状核实完成（实码）：S-01 / S-03 / S-04 确认缺口；S-02 双缺口——
  **orderCreate 返回无 pay_url（API 通道无法发起支付，升级 P0）**、applyRefund 不在
  api 通道；orders 详情字段待核 service 层。结论已写入 TASK 背景与目标。
- 下一步：用户发令执行；建议先做 S-02a 支付发起（qingcloud_client 购买切片依赖）。
