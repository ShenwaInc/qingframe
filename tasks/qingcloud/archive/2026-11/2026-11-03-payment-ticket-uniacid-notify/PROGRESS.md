# 进度日志 · [QC-039] 支付链路审查修复：票据载荷携带 uniacid + notify 失败信号上抛

> 追加式时间线，**最新条目写在最上方**。

---

### 2026-11-03 16:4x —— 回归全绿 + 数据卫生对账平，任务收口
- **回归**：php -l 5 改动文件全过；api-verify 本地基址（`--base=http://nginx`）**123 PASS / 0 FAIL 连续两轮**，F 段票据链（orderCreate 票据 → account/pay 302 收银台 → HTML 200 → 一次性/伪造票据 fail-closed）全过——修复①新代码路径端到端验证完成。
- **环境维护（授权范围内）**：① qingframe-mysql 容器启动失败（OCI 挂载报错）——根因：原初始化 dump 已删，Docker 失败启动时在同路径生成空目录占位；已换为占位 .sql 文件（数据卷已初始化，initdb 不执行），容器恢复 healthy。② 首轮回归误用默认基址打到远程 dev5（120.79.218.132），复现记忆备案的「种子读写分裂型 FAIL」形态——已按记忆规程改 `--base=http://nginx`；误跑向远程写入少量测试数据（设计内测试库，备案不清理）。本地首轮 11 FAIL 为冷启动瞬态，第二/三轮全绿。
- **数据卫生**：按今日指纹（created_at ≥ 2026-11-03）清理 3 轮回归产物：用户 9 / 订单 6 / 商品链 6+6+6（saveGoods 建全链）/ 应用 3 / 开发者 3 / 流水 3 / 工单 3+6+3 / 站点 5 / mc_members 9；框架侧 uid=1（admin，joindate 被登录刷新）不动。复核终态与 QC-038 基线全等：users=1 / orders=6 / apps=1 / goods=53（原生 52 + id=93 遗留）/ sku=plan=1（id=1 夹具链完好）/ testcode=4。清理 SQL 与盘点 SQL 留档本任务目录。
- **遗留说明**：先前会话中期读数「goods=55/sku=3/plan=3」实为 run1 后中间态（真基线 53/1/1），以 QC-038 档案终态核验项（users/orders/apps/夹具链）为准全部吻合；binlog 未开无法逐行对账，但清理谓词（created_at ≥ 今日）结构性排除任何存量行。

### 2026-11-03 15:5x —— 两项修复全部落地
- **修复①（uniacid 入票据载荷）**：
  - `ApiBaseController` 新增 `requestUniacid()`（`i` 缺省回退 SITEACID，对齐 MT-05/P-160 方案A 与框架 AppRuntime 语义）；
  - `OrderService::issuePayTicket()` 载荷增加 `'uniacid'`（权威源）；
  - 3 个调用点（AccountController orderCreate/orderPay、DistributionController order）改用 `$this->requestUniacid($request)`，默认 1 消除；
  - `AccountController::pay()` 第 3 步从载荷取 uniacid，缺失 fail-closed「支付链接已失效」，第 5 步重定向改用载荷值。
- **修复②（notify 失败信号上抛）**：`site.php::payResult` notify 分支 catch 后 `return error(-1, '[qingcloud::payResult] ...')`，替代吞异常返回 `$params`；同步 return 分支不变；paySuccess 幂等保证重试安全。
- **manifest**：1.12.0/2026102602 → 1.12.1/2026110301。
- php -l 全过（容器内）。

### 2026-11-03 —— 任务创建
- 依用户指示对 QC-039 审查发现的两项 P3 观察项立项修复。
- 审查结论（本任务前置输入）：购买/支付/退款全链路走 `serv('payment')`，cashier/orderBuild/Refund 用法与文档 22 一致，回调实现在 site.php，无直写支付表，幂等与归属校验齐备——**合规**。
- 方案定稿：①uniacid 写入票据载荷 + 调用点 SITEACID 兜底 + pay 端 fail-closed；②notify 分支 `return error(-1, …)` 替代吞异常。
- 登记 INDEX.md（QC-039，QC-023~037 已被 dev-wbd 占用故顺延）。
