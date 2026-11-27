# PROBLEMS · WT-001

> 现象 / 原因 / 解决 / 遗留。

## 1. `PasscodeManifest` 使用 TIMESTAMP 常量在控制台环境未定义

- **现象**：单独执行 `installer()` 时报 `Use of undefined constant TIMESTAMP`。
- **原因**：`TIMESTAMP` 由 HTTP 中间件 `App.php` 定义，控制台/脚本环境不存在（插件正式安装时在模块运行时内通常有定义，但不应依赖）。
- **解决**：Manifest 内新增 `now()`，`defined('TIMESTAMP') ? TIMESTAMP : time()`，安装脚本不再依赖全局常量。

## 2. `VoucherService` 事务闭包未捕获 `$paylog`

- **现象**：抵扣返回「Undefined variable: paylog」，卡密与订单均未变更（事务回滚，数据安全）。
- **原因**：`DB::transaction(function () use (...))` 的 `use` 列表漏写 `$paylog`，闭包内又用 `$paylog['tid']` 写流水与更新订单。
- **解决**：`use` 列表补 `$paylog`，回归测试通过。

## 3. 系统代金券若走 `consumeAs()` 会整张核销，余量清零

- **现象**：其它插件若按用途取到通用券后调用 `consumeAs`，会把卡密直接置为已使用，余量丢失。
- **原因**：`consumeAs` 为一次性卡密设计（整体翻转状态）。
- **解决**：`getbycode()` 保持严格用途匹配（通用券不参与其它用途查询），`consumeAs()`/`pay()` 增加用途守卫，系统代金券只能通过 `VoucherService::applyToPaylog()` 按金额抵扣。

## 遗留

- whotalk 迁移插件（`plugin/migrate`）的表清单未包含 `whotalk_passcode_scope`；跨站迁移后自定义用途名称会回退为用途标识，需要时再补。
- 云服务代金券（历史 `cloud` 用途）仍由 cloud 插件自己的入口处理；如需在收银台统一使用通用代金券抵扣云订单，前端调用 `passcode.usevoucher` 即可（订单金额与回调链路通用）。
