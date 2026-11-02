# [QC-014] API 鉴权加固：x-auth-token 校验落地（T11）

- **任务ID**：QC-014（ROADMAP 槽位 T11，P2；G6 缺口闭合）
- **状态**：已完成
- **创建日期**：2026-09-20
- **完成日期**：2026-09-20
- **关联任务**：QC-010/T7、QC-011/T8（token 注入兼容全部既有用例）

## 实施内容

1. **token 存储**：迁移 000005 给 cloud_users 加 `api_token`（unique，重新登录刷新）；
   register/login 生成 token 后落库（此前只返回不存，无从校验）。
2. **统一鉴权**：site.php 重写 `ApiRequest()` 接管 API 通道（框架 ModuleController::Api 检测到
   该方法即交给应用），白名单外校验 `x-auth-token` 头（兼容 query token）：
   - 白名单（公开）：account/{register,login,sendSms}、application/{list,detail,versions,
     latestVersion,structure}、workOrder/categories
   - 校验链：token 存在 → cloud_users.api_token 匹配 → 未封禁 → 请求 user_id 与 token 归属一致
     （防越权，401）
   - 通过后按框架默认规则分发到 api 控制器（复刻 ModuleController 解析段，应用内实现不动框架）
3. **manifest**：1.0.4 → 1.0.5 / 2026092001（结构变更）。
4. **api-verify**：http() 全局 token 自动注入；register/login 后保存/刷新 token；F 组买方身份
   token 切换（F5 切回开发者）；新增鉴权 5 用例。

## 验收结果

- [x] 鉴权 5 用例：市场白名单免 token ✓ / 缺 token 401 ✓ / 错 token 401 ✓ /
      token 与 user_id 不匹配 401 ✓ / 正确 token 通过 ✓
- [x] api-verify 全量 **76 PASS / 0 FAIL**（71 既有用例带 token 注入后全部兼容——分发复刻正确）
- [x] 管理端 console 通道回归 200（鉴权仅影响 /api/ 通道）
- [x] php -l 全过；迁移已执行；manifest 已提升

## 结果摘要

G6（API 鉴权 x-auth-token 未校验）闭合。API 通道从"user_id 裸传可冒充"升级为
"token 归属校验"；存量用户 token 为空需重新登录获取。G1-G9 九大缺口至此全部闭合（G8 短信为
部署项 T12、G3 同步为搁置项 T9）。
