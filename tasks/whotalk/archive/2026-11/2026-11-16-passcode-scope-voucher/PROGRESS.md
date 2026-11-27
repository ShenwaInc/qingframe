# PROGRESS · WT-001

> 追加式时间线，最新条目在最上方。

## 2026-11-16

- 读取现状：`passcode` 插件为 QingFrame 新结构（Manifest + Models + api/app/web + views），现状用途为硬编码 `useTypes()`（recharge/vip/cloud）。
- 确认抵扣参考实现：cloud 插件 `CloudService::redeemByCard()`（先减少 `paylog.amount`，再核销卡密）；passcode 已有 `consumeAs()` 供其它插件原子核销。
- 设计定稿：`use_type=''` 作为「系统代金券」内置用途；新增 `balance/used/expiretime` 字段承载余量与有效期；用途字典拆到 `Services/ScopeService`，代金券抵扣拆到 `Services/VoucherService`。
- 编码完成：
  - `PasscodeManifest.php`：版本 1.0.14 → 1.1.0；建 `whotalk_passcode_scope`（type 唯一、无 uniacid）；默认写入「充值」「兑换VIP」；扫描存量 `use_type` 去重补登记（cloud → 云服务代金券）；`whotalk_passcode` 幂等加 `balance/used/expiretime`，并把空用途卡密 `balance` 回填为面额；卸载同步 drop 用途表。
  - 新增 `Models/WhotalkPasscodeScope.php`、`Services/ScopeService.php`（字典 CRUD + 默认值兜底 + 请求内缓存）、`Services/VoucherService.php`（我的卡密查询、订单可用券、订单抵扣）。
  - `passcode.mod.php`：`useTypes()` 改读用途表；`make()` 支持空用途=系统代金券、用途有效性/启停校验、`$expiredays` 新增参数；`verify/verifybycode` 增加过期校验；`getstate` 增加「已过期/已用完」；`getlist` 增加 `state=5 已过期` 与 `voucher` 用途筛选；`parseCode` 输出用途名、余量、有效期；`consume` 禁止系统代金券自助兑换、自定义用途提示由插件核销；`consumeAs`/`pay` 增加用途守卫。
  - 后台：`web/PostController` 下拉用途 + 面额/会员字段 + 有效天数；`views/post.blade.php` 动态字段；`web/IndexController`、`views/index.blade.php` 用途筛选、余量展示、已过期筛选；`web/LogController`、`views/log.blade.php` 用途名读字典。
  - 新增 `web/ScopeController.php` + `views/scope.blade.php`：卡密用途管理（新增/编辑/停用/删除，有卡密时禁删）。
  - 前台接口：`api/IndexController` 新增 `mycards`（已获得/已使用/已过期 + 计数）、`vouchers`（收银台可用券）、`usevoucher`（订单抵扣，足额抵扣时派发 payResult 完成订单）。
  - 文档：`addons/whotalk/docs/卡密插件-用途字典与代金券接口.md`。
- 实测（本地 DB `qingframe`，已清理测试数据）：
  - `installer()` 执行成功且幂等：用途表 3 条（recharge/vip + 历史 cloud 迁移），三列均存在。
  - `make()`：空用途生成代金券（balance=面额、expiretime 正确）；无面额/无效用途被拦；充值卡密 balance=0。
  - 抵扣链路：30 元订单用 50 元券 → 抵扣 30、余量 20、订单 amount=0、setting.card_deduct=30；再抵 5 元 → 余量 15；再抵 15 元（订单 100）→ 余量 0、status=2、剩余待付 85；券用完再抵返回「该代金券已使用完毕」。
  - 我的卡密：obtained/used/expired 分类与计数正确，过期券进入 expired，可用券 `canuse=1`，`usableForOrder` 返回 deduct/remainder。
- 全部改动 `php -l` 通过（PHP 7.4 环境，代码保持 7.2 兼容语法）。
- 兼容性决策：`getbycode($code,$uniacid,$use_type)` 保持严格按用途匹配（不做通用券回退），系统代金券统一走 `VoucherService` 的订单抵扣，避免被其它插件 `consumeAs` 整体核销导致余量丢失；cloud 插件零改动。
- 待办：提交并推送 passcode 插件仓库；whotalk 仓库提交接口文档。
