# [WT-001] 卡密插件（passcode）优化：卡密用途表 + 系统代金券 + 我的卡密接口

- **任务ID**：WT-001
- **状态**：进行中
- **创建日期**：2026-11-16
- **完成日期**：-
- **关联任务**：无

## 背景与目标

用户需求（原话）：

1. 新增卡密用途表：`whotalk_passcode_scope`，不区分租户，默认填充【充值】、【兑换VIP】，并迁移原有数据的用途
2. 后台【生成卡密】的“卡密用途”改为下拉菜单，从卡密用途表选择用途
3. 默认不选择用途表示为系统代金券，代金券可以在所有支付订单使用，直接扣减订单金额，并记录余量
4. 前台新增【我的卡密】接口，查询已获得、已使用、已过期的卡密

## 范围

- **涉及**：`addons/whotalk/plugin/passcode/`（Manifest、Models、Services、api/web 控制器、views）
- **不涉及**：框架文件、主模块 `app/`、其它插件（`cloud` 仅做兼容性确认，不改动）
- **前端**：uni-app 端仓库不在本库，仅交付接口与字段说明

## 需求要点 / 实施方案

- **用途字典**：新表 `whotalk_passcode_scope(id, type, title, remark, face, status, sort, addtime, dateline)`，`type` 唯一、无 `uniacid`（全站共用）。
  - 默认两条：`recharge`＝充值（需面额）、`vip`＝兑换VIP（不需面额）。
  - 历史数据迁移：扫描 `whotalk_passcode` 的 `use_type` 去重值，缺失的用途自动补登记（`cloud`→云服务代金券）。
- **系统代金券**：`use_type=''` 为内置用途（不进用途表），可抵扣任意 `whotalk_paylog` 订单金额。
  - 新增字段：`balance`（代金券余量）、`used`（累计抵扣）、`expiretime`（过期时间，0＝永久）。
  - 抵扣走真实订单金额（`paylog.amount`），按 `min(余量, 待付)` 扣减，余量写回 `balance`；足额抵扣时派发 `payResult` 完成订单。
  - 用途筛选为 `cloud` 的旧接口（cloud 插件 `redeemByCard`）增加“通用代金券”回退，老客户端不受影响。
- **后台生成**：用途改为下拉（首个选项＝系统代金券，value 为空），按用途动态显示字段（面额 / 会员组+有效期），新增“有效天数”。
- **我的卡密接口**：`/api/m/whotalk/passcode/mycards`（已获得/已使用/已过期 + 计数）、`/api/m/whotalk/passcode/vouchers`（收银台可用代金券）、`/api/m/whotalk/passcode/usevoucher`（订单抵扣）。

## 验收标准

- [x] `whotalk_passcode_scope` 建表幂等，默认含【充值】【兑换VIP】，历史 `use_type` 已回填
- [x] `whotalk_passcode` 新增 `balance`/`used`/`expiretime`，存量代金券 `balance` 已回填
- [x] 后台生成卡密为下拉选择用途，未选择时按系统代金券生成
- [x] 代金券可在任意订单抵扣、扣减订单金额、余量可查且支持多次抵扣
- [x] 我的卡密接口返回已获得/已使用/已过期三类及计数
- [x] 全部改动通过 `php -l` 语法检查

## 关联文档

- `addons/whotalk/plugin/passcode/PasscodeManifest.php`
- `addons/whotalk/plugin/cloud/Services/CloudService.php::redeemByCard`（代金券抵扣参考实现）

## 结果摘要（完结时填写）

- 卡密用途改为字典表驱动（新建 `whotalk_passcode_scope`，默认「充值」「兑换VIP」，历史 `use_type` 自动迁移），后台生成卡密改为下拉选择，未选用途即生成「系统代金券」。
- 系统代金券新增 `balance`/`used`/`expiretime` 字段，可在任意 `whotalk_paylog` 订单抵扣（直接扣减 `paylog.amount`），余量写回并支持多次抵扣，抵扣流水记入 `card_data.voucher_logs`。
- 新增前台接口：`passcode.mycards`（已获得/已使用/已过期 + 计数）、`passcode.vouchers`（收银台可用券）、`passcode.usevoucher`（订单抵扣）。
- 后台新增「卡密用途」管理页；卡密列表/使用记录/导出同步展示用途名、余量、有效期。
- 本地 DB 实测安装迁移、生成、抵扣、我的卡密全链路通过，测试数据已清理。
- 接口文档：`addons/whotalk/docs/卡密插件-用途字典与代金券接口.md`。
