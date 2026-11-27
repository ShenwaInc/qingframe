# PROGRESS · WT-010

## 2026-11-25

1. 读方案 + 现状盘点：旧 `applePay` 的 `TradeController` 写入了不存在的 `whotalk_apple_order`/`whotalk_user`/`whotalk_credit_log` 表，发货逻辑为 TODO 占位；`hook/credit.recharge.php` 在主模块 API 通道不会被触发（hook 仅在插件请求里执行）。
2. 核对官方文档：
   - xpay 签名：`paySig = hmac_sha256(appKey, uri + '&' + signData)`，C 端 `uri=requestVirtualPayment`，B 端 `uri=/xpay/query_order` 等；`signature = hmac_sha256(sessionKey, signData)`。
   - `signData` 字段：offerId / buyQuantity / env / currencyType / productId / goodsPrice / outTradeNo / attach（`mode` 为顶层参数）。
   - 消息推送：GET 校验 + POST（安全模式 msg_signature + AES-256-CBC/PKCS#7），事件 `xpay_goods_deliver_notify`、`xpay_refund_notify`、`xpay_subscribe_ios_refund_query_notify`。
   - 退款：`/xpay/refund_order` 仅启动退款任务，需 `query_order` 轮询至「退款完成」，最终态由 `xpay_refund_notify` 通知（RetCode=0 成功）。
   - Apple：`/inApps/v1/transactions/{id}`（生产 `api.storekit.itunes.apple.com`，沙箱 `api.storekit-sandbox.apple.com`），JWT ES256（iss/iat/exp/aud=appstoreconnect-v1/bid）；通知 V2 请求体 `signedPayload`。
3. 目录 `plugin/applePay` → `plugin/thirdPay`（保留 git 历史）。
4. 实现：Manifest（建表 + 旧商品迁移）、Models、Services（Channel/Product/Order/WechatXpay/WxNotify/AppleIap）、api 控制器（Xpay/Trade/Notify）、web 控制器（商品/订单/设置）、views。
5. 主模块兼容：`custom_routes.php` 增加 `applePay` 旧通道别名，`whotalkController` 增补别名分发方法，`SearchService` 插件目录索引改为 `thirdPay`。
6. 升级收尾：`upgrader()` 串联 `installer()` → `migrateAppleProducts()` → `removeLegacyPlugin()`；`removeLegacyPlugin()` 在旧目录已不存在时删除 `whotalk_plugin.identity='applePay'` 记录并清理插件列表/分组缓存，执行后 `whotalk_plugin` 仅剩 `thirdPay`（id=82）。

## 验证结论（本地 CLI 环境）

- 类加载：13 个类（Manifest/3 Models/6 Services/3 api/2 web/mod/hook）全部可加载，无语法错误。
- 建表：`whotalk_thirdpay_product` / `_order` / `_refund` 三表建立成功；`whotalk_paylog.is_virtual`、`transaction_id` 保留。
- 模板：7 个 Blade 模板编译通过。
- 路由：`/api/m/whotalk/thirdPay/*`、`/app/m/whotalk/thirdPay/*`、`/console/m/whotalk/thirdPay/*` 及 `applePay` 旧别名均正确匹配。
- 算法：`paySig` 官方向量 PASS；消息推送 AES-256-CBC 加解密往返 PASS；Apple JWT ES256（DER ↔ RAW 转换）验签 PASS；`signData` 字段顺序与官方一致。
- 业务链路：`open()` → `deliver()` → 重复 `deliver()` 幂等（不重复发货）→ `whotalk_paylog.status=1` → `reverse()` → `status=3` 全链路 PASS；金额不一致（abs(diff) > 0.01）拦截 PASS。
- 已知环境限制：CLI 下 `$_W['member']` 上下文缺失，`serv('ucenter')` 链路的 VIP 分组同步与真实 HTTP 冒烟无法在本地完整复现；`App` 中间件定义 `QingVersion` 常量亦仅在真实 HTTP 请求中生效，不影响插件运行。

## 遗留说明

- `plugin/.gitignore` 保持白名单现状：`thirdPay` 是独立 git 仓库（嵌套仓库），不应加入父仓库白名单。
- 远程仓库仍为 `https://e.coding.net/shenwa/whotalkdev/applePay.git`（`thirdPay.git` 尚不存在），建议在 coding.net 后台改名后再 `git remote set-url`。
- 前端 `whotalk_uniapp` 的 MP-WEIXIN 分支改造（recharge/payDesk/pay 走 `credit/xpay`）未包含在本次后端交付范围内。


## 补充交付（2026-11-25 下午）

- 新增前端接入文档 `plugin/thirdPay/docs/api.md`（随插件仓库提交 d8947a7 并已推送）：通用约定（URL/鉴权/响应信封）、xpay 与 Apple 全部接口的参数响应示例、wx.requestVirtualPayment 调用示例与 signData 原样透传约束、trade 幂等语义、回调接口说明、联调前置条件、常见错误对照、whotalk_uniapp 改动清单。
- 文档内容已逐一对照实际代码：XpayController/TradeController/NotifyController、WechatXpayService::buildPayData、OrderService::open/syncWechatOrder、ProductService::formatList、baseController::response 信封字段（message/data/code/type/redirect）。
