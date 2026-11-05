# [QC-039] 支付链路审查修复：票据载荷携带 uniacid + notify 失败信号上抛

- **任务ID**：QC-039
- **状态**：已完成
- **创建日期**：2026-11-03
- **完成日期**：2026-11-03
- **关联任务**：QC-009（支付闭环）、QC-021（门户 API 票据支付）、QC-019/MT-05（SITEACID 方案A）

## 背景与目标

用户要求「使用 qingframe-dev 检查 qingcloud 应用购买的流程是否规范，使用了支付的微服务调用没有」。审查结论：**全链路均走 `serv('payment')` 支付微服务，无绕过，合规**；同时发现两个 P3 级观察项，用户指示「进行修复」：

1. **平台 ID 默认值硬编码**：`AccountController::pay()` L614 `$request->input('i', 1)` 兜底默认平台 1，违背「禁止硬编码平台 ID」精神；且 `issuePayTicket` 的 3 个调用点同样存在 `$request->input('i', 1)` 模式。
2. **notify 异常吞掉**：`site.php::payResult` notify 分支 catch 异常后仅记日志并返回 `$params`，而框架在调模块回调**之前**已把 `core_paylog` 置 `status=1`（PaymentService.php:1733），吞掉异常=放弃失败信号，QC-034 注释「回调重试可补偿」实际只能靠用户重发支付自愈。

## 范围

- **涉及**：
  - `addons/qingcloud/app/Services/OrderService.php`（issuePayTicket 载荷加 uniacid）
  - `addons/qingcloud/app/Controllers/api/AccountController.php`（pay 从载荷取 uniacid；两处 issuePayTicket 调用点 SITEACID 兜底）
  - `addons/qingcloud/app/Controllers/api/DistributionController.php`（issuePayTicket 调用点 SITEACID 兜底）
  - `addons/qingcloud/site.php`（payResult notify 分支 return error）
  - `addons/qingcloud/manifest.json`（版本提升 1.12.1 / 2026110301）
- **不涉及**：框架文件（servers/payment 只读参考）、数据库结构、views

## 需求要点 / 实施方案

**修复①（uniacid 进载荷）**
- `issuePayTicket(CloudOrder $order, int $uniacid)`：payload 增加 `'uniacid' => $uniacid`。
- 3 个调用点：`$request->input('i', 1)` → `(int) ($request->input('i') ?: (defined('SITEACID') ? SITEACID : 0))`，对齐 MT-05/P-160 方案A 与框架 AppRuntime 中间件「缺失回退 SITEACID」语义。
- `AccountController::pay()`：uniacid 从票据载荷取（权威源）；载荷缺失（遗留票据，10 分钟 TTL）fail-closed 提示重新发起，删除默认 1。
- 兼容性：票据一次性 + 10 分钟 TTL，切换瞬间在途的旧格式票据 fail-closed，用户重发起即可，可接受。

**修复②（notify 失败信号上抛）**
- `site.php::payResult` notify 分支：catch 后 `return error(-1, '...')` 替代吞掉后落到底部 `return $params`。
- 依据：`PaymentService::payResult()`（L1398-1423）对模块回调有 try/catch 兜底，error 返回沿 notify 链路向上透传（微信路径 L1736-1741 `return $this->payResult($payLog, $from)`），给框架/渠道应答失败与重试的机会；同步 return 分支行为不变。
- `paySuccess`/`refundDone` 本身幂等，重试安全。

## 验收标准

- [x] 票据载荷含 uniacid，`account/pay` 302 收银台 URL 的 `i` 来自载荷（api-verify F2b~F2d 用例全过）
- [x] 全应用 grep 无 `$request->input('i', 1)` 残留（默认 1 消除）
- [x] `site.php` notify 失败时返回 error 结构而非 `$params`
- [x] `php -l` 全部改动文件通过（5 文件，容器内）
- [x] api-verify 基线 123 用例回归 PASS（`--base=http://nginx` 连续两轮 123 PASS / 0 FAIL）
- [x] manifest 版本提升（1.12.1 / 2026110301），提交至 dev-fei，格式沿用仓库惯例 `fix(qingcloud): …`

## 结果摘要

两项 P3 观察项均已修复并回归全绿：
1. **uniacid 入票据载荷**：签发侧（issuePayTicket）写入、支付侧（AccountController::pay）读取并 fail-closed，签发调用点兜底改 SITEACID（`ApiBaseController::requestUniacid()`），多租户下不再有默认平台 1。
2. **notify 失败信号上抛**：site.php payResult notify 分支异常时 `return error(-1, ...)`，把失败沿框架 notify 链路透传给渠道应答/重试判定；已知限制（框架渠道 handler 是否应答 FAIL 不在应用侧控制范围）见 PROBLEMS.md P-02。
回归：php -l 5 文件全过；api-verify 123 用例连续两轮全 PASS（F 段票据链端到端覆盖修复①）。环境维护：qingframe-mysql 容器挂载占位修复（P-05）、误跑远程站备案（P-04）、测试数据按今日指纹清理并对账平（PROGRESS 16:4x 条目）。无数据库结构变更。

## 关联文档

- `docs/qingframe/22.开发指南-支付服务开发文档.md`（cashier/orderBuild/Refund 规范）
- `docs/qingframe/16.开发指南-应用模块-规范（内置应用）.md`（site.php 回调）
- `servers/payment/PaymentService.php` L1332-1424（payResult 模块分发）、L1125（Refund 签名）——只读参考
- `app/Http/Middleware/App.php` L16（SITEACID 定义）——只读参考
