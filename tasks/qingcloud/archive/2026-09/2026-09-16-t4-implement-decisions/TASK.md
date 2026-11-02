# [QC-007] T3 结论落地：授权码预生成激活 + 用户体系桥接 ucenter + mall_goods_id 修复（T4）

- **任务ID**：QC-007（ROADMAP 槽位 T4，P1，依赖 T3/QC-006 已完成）
- **状态**：已完成
- **创建日期**：2026-09-16
- **完成日期**：2026-09-16
- **关联任务**：QC-006（决策来源）；T9（swa_mall 同步，搁置中）

## 范围

- **涉及**（均在 `addons/qingcloud/`）：
  - ②：`app/Services/AuthorizeService.php`（activate 改造）、`app/Controllers/api/AuthorizeController.php`、
    `views/site/authorize_create.blade.php`（状态选项）、`API接口文档.md`、`devtools/api-verify.php`（本地）
  - ③：`app/Controllers/api/AccountController.php`（register/login/profile）、`app/Models/CloudUser.php`（uid）、
    新迁移（cloud_users.uid + 存量桥接）、`API接口文档.md`
  - ④：新迁移（mall_goods_id nullable）、`app/Services/GoodsService.php`（同步预留位）
  - `manifest.json` 版本提升（有结构变更）
- **不涉及**：框架文件（ucenter 服务只调用）；x-auth-token 校验（T11）；积分/提现改造（消费点未出现，T7 时按需）；
  swa_mall 同步（T9 搁置）

## 实施方案（依 QC-006 拍板）

### ② 授权码预生成激活
- `AuthorizeService::activate(code, siteId, applicationId)`：码不存在/已激活/非 pending/过期/站点不匹配 → 异常；
  pending → 置 authorized 返回记录。废除"入参直存 create"。
- API `authorize/activate` 改调上述方法。管理端新增授权视图加"待激活"状态选项（发放语义）。
- api-verify D 组用例同步改新语义（seed 预插 pending 记录）。

### ③ 用户体系桥接 serv('ucenter')
- **策略：cloud_users 加 uid 列桥接，user_id 主键与全部外键引用不动**（爆炸半径收敛）。
- register：`serv('ucenter')->register(phone, password, [nickname])` → uid → CloudUser 建档案（remark 不再存密码）。
- login：ucenter 口令验证（md5(pw.salt.authkey) 比对 mc_members）→ 按 uid 找/补建 CloudUser 档案 → banned 检查 → token。
- makeToken 脱离 remark 依赖（remark 回归备注用途，MD5 密码硬伤消除）。
- 存量迁移：12 条 cloud_users（全测试数据，remark 均为 MD5）→ mc_members 建账号（uniacid=1、随机口令、mobile=phone）回填 uid。
- profile 响应增加 uid 与 serv('ucenter')->avatar()。

### ④ mall_goods_id 首插修复
- 迁移 ALTER 改 nullable（框架无 doctrine/dbal，Blueprint change 不可用，迁移内 DB::statement 说明原因）。
- GoodsService 增 syncToMall 预留空方法（TODO 等 swa_mall 就绪）。

## 验收标准

- [x] api-verify 全量重跑：**54 PASS / 0 FAIL**（D 组新语义 4 用例 + A 组桥接后 15 用例全过）
- [x] activate：pending 码激活 code=0；已激活码/不存在码/空码均 code=1（api-verify D 组覆盖）
- [x] register/login 走 ucenter：新注册用户 user_id=uid（27/28/29 实测），mc_members 对应行存在
- [x] 存量 12 条 cloud_users 桥接完成（uid 全部回填，与 mc_members 手机号一一对应）
- [x] mall_goods_id 已 nullable（SHOW COLUMNS 确认 YES/NULL）；api-verify F 组 orderCreate/saveGoods 链路 PASS
- [x] 受影响 7 页走查全 200+模块内容（authorizeList/authorizeCreate/goods/user/download/secretKey/invoice），待激活选项与真实提交就位
- [x] manifest 1.0.4/2026091601；php -l 全过；改动仅限 addons/qingcloud

## 关联文档

- [QC-006 TASK](../2026-09-16-design-decisions/TASK.md)（决策原文）

## 结果摘要（完结时填写）

- **②授权码预生成激活**：`AuthorizeService::activate()`（校验链：存在/未激活/待激活态/未过期/站点应用匹配
  → 置 authorized）；API activate 改走该法废除入参直存；管理端新增授权页补"待激活"状态选项 +
  真实提交（原为半成品 alert），authorizeSave 响应携带授权码供复制发放。
- **③用户体系桥接 ucenter**：迁移 000003 加 `cloud_users.uid`（存量 12 条自动桥接 mc_members，
  口令随机重置）+ register/login 改走 serv('ucenter')（新用户 user_id=uid、口令仅存 mc_members、
  remark 回归备注——MD5 硬伤消除）+ makeToken 脱离 remark + profile/login 头像走 ucenter。
- **④mall_goods_id**：迁移 000004 改 nullable（无 doctrine/dbal，迁移内 DB::statement ALTER 并注释
  原因）；GoodsService::syncToMall() 预留接口位（TODO T9）。
- **踩坑记录**（详见 PROBLEMS）：Laravel 6 无全局 str_random()（→ Str::random）；框架 PDO assoc
  fetch 导致 stdClass 属性访问静默失败（迁移改为数组访问）。
- **文档**：API接口文档（1.1/1.2/3.2 节重写+遗留问题两条标记已处理）、manifest 1.0.4/2026091601。
