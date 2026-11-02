# [QC-002] 进度差距分析：静态模板/需求/计划三方对照，判定剩余开发流程

- **任务ID**：QC-002
- **状态**：已完成
- **创建日期**：2026-09-14
- **完成日期**：2026-09-14
- **关联任务**：QC-001（环境已恢复）；后续开发任务建议见结果摘要（QC-003 起）

## 背景与目标

QC-001 恢复本地 Docker 环境后，需要判断 qingcloud 应用距离"按需求可用"还差哪些开发流程。
以三份资料为输入做差距分析：html/ 静态模板（设计基准）、云平台开发需求.md（业务基准）、
应用开发计划.md（阶段基准，文档自称阶段0-7全部100%）。
产出：剩余开发流程判定（未覆盖的页面/功能清单 + 建议的任务拆分顺序）。

## 范围

- **涉及**：仅阅读分析 `addons/qingcloud/`（html/、views/、app/Controllers/、三份文档）；结论写入本任务目录
- **不涉及**：任何代码改动；框架文件；其它应用

## 验收标准

- [x] html/ 模板清单完整盘点（含页面用途归类）：5 个管理端模板全部消费完毕
- [x] 需求文档功能点提取并与实现对照，标注 已实现/部分/缺失（见结果摘要对照表）
- [x] 得出明确结论：剩余开发流程（顺序化步骤/任务建议）
- [x] 结论回写本任务 TASK.md 结果摘要

## 关联文档

- [云平台开发需求.md](../../../../addons/qingcloud/云平台开发需求.md)
- [应用开发计划.md](../../../../addons/qingcloud/应用开发计划.md)
- [API接口文档.md](../../../../addons/qingcloud/API接口文档.md)（附录C 遗留设计项）
- `addons/qingcloud/html/`（静态模板 5 个）、`addons/qingcloud/views/`（Blade 64+）

## 结果摘要（完结时填写）

### 一、三方对照结论

**1. 静态模板 vs 实现**：html/ 仅 5 个管理端模板（home / application-list / category / create / version），
对应视图全部落地（dashboard/index、application/index|category|create|edit|versions）——**模板层无欠账**，
静态模板不是当前瓶颈。

**2. 计划 vs 实现**：计划自称阶段 0-7 全部 100%，与代码规模基本相符（33 表迁移+模型、web 9 控制器
105 方法、44 管理端视图、api 6 控制器 39 方法、用户端 7 控制器 20 视图、install/uninstall 脚本）。
但"完成"仅指**计划内的 CRUD/页面层面**；计划有意跳过的框架服务集成与深度流程未纳入阶段定义。

**3. 需求 vs 实现（真正的缺口，按严重度）**：

| # | 缺口 | 需求出处 | 现状 |
|---|------|---------|------|
| G1 | 用户体系未走用户服务 serv('ucenter') | 需求红线：用户与积分必须严格使用用户服务 | 登录=本地 CloudUser(phone/nickname)+MD5 token，app/ 内 0 处 serv('ucenter') |
| G2 | 支付未走支付服务 cashier + site.php payResult/refundResult | 需求红线：支付需遵守应用支付规范 | payNotify/payQuery 为本地桩，无收银台唤起 |
| G3 | 商品未同步 swa_mall | 需求红线：不额外建商品表，同步商城取 goods_id | saveGoods 仅写本地 cloud_application_goods；且首插 mall_goods_id NOT NULL 无默认（API 文档附录C 风险） |
| G4 | 版本发布无"解压源码+扫描文件结构(MD5)+统计文件量"，无测试/正式发布区分执行 | 需求·应用迭代 | publishVersion 仅落库 source_package_path；Services 无 md5_file/ZipArchive；无 app/Jobs 队列 |
| G5 | API 端点缺 ~13/45：账户查询类4（我的卡密/SecretKey/增值服务/额度套餐）、开发者财务发票类~9（认证状态/年审/商品列表/提现记录/待开票/可开票/发票申请/开具发票）、授权2（站点服务查询/到期提醒）、工单1（完成工单） | 需求·云服务接口 | api/ 6 控制器 39 方法已实现 32 个左右 |
| G6 | API 鉴权：x-auth-token 未实际校验，user_id 明文传参 | 需求·请求规范（框架监测登录态） | API 文档自述"生产接入时建议叠加" |
| G7 | 订单双表口径：orderCreate 写 cloud_user_order，payQuery/OrderService 读 cloud_order（API 验证唯一 FAIL） | 计划·风险1（早有预警） | 未决策未修复 |
| G8 | 短信真实服务商未接（sendSms 通道桩） | 需求·其它规范 | 已知部署项 |
| G9 | 本地 Docker 全链路未验证：2026-09-07 的 52/53 验证连的是旧 dev5 远程库；本地 mysql(3307) 由 docker-compose 导入 dump，应用未在本地容器跑过安装/登录/主流程 | — | QC-001 仅恢复静态资源 |

（管理端 web 通道对照需求覆盖良好：9 模块 CRUD、工单状态机操作 assign/transition/close/reply、
发票上传/开票等均在，视为达标；用户端 7 控制器 20 视图覆盖需求列出的用户场景。）

### 二、剩余开发流程判定（建议顺序，A→D）

**A. 基线确认（先行，半天级）**
1. 本地 Docker 重跑 `devtools/api-verify.php`（连接改 localhost:3307）复核 52/53 基线在本地是否复现；
2. 本地后台/用户端页面人工走查一遍（登录、列表、表单）。

**B. 设计决策定案（不动代码，先拍板，1 次决策会）**
1. G7 订单表口径（建议统一 cloud_order，cloud_user_order 降级为流水或合并）；
2. authorize/activate 语义（授权码由服务端自动生成，卡密仅作激活依据）；
3. G1 用户体系：回归 serv('ucenter')（合规、返工大）或保留本地体系补同步（快、欠合规）——需用户拍板；
4. G3 swa_mall 联动方式（同步 API / 跨应用写表 / 暂缓并留字段）。

**C. 核心业务补全（主体开发，按依赖顺序）**
1. G4 版本发布流水线：解压→扫描(MD5/文件量)→测试/正式发布区分→建议 Jobs 队列化；
2. G2 支付闭环：serv('payment')->cashier + site.php payResult()/refundResult() + 订单口径落地（依赖 B1）；
3. G5 缺失 API 端点补全（账户查询类 4 个先行——纯读表，风险低；开发者发票财务类随后）；
4. G6 API 鉴权叠加 x-auth-token 校验。

**D. 集成与部署收尾**
1. G3 swa_mall 商品同步（依赖 B4 与 swa_mall 应用侧约定）；
2. G8 短信服务商接入；
3. 本地从零安装演练（install.php 检测 + 迁移 + 卸载幂等验证，Docker 内）。

### 三、任务拆分建议（后续 QC 编号）

- QC-003 本地 Docker 基线验证（A）
- QC-004 设计决策纪要（B，产出决策记录回写需求/计划文档）
- QC-005 版本发布扫描流水线（C1）
- QC-006 支付闭环 + 订单口径（C2，依赖 QC-004）
- QC-007 账户查询类 API 补全（C3）
- QC-008 开发者财务/发票 API 补全（C3）
- QC-009 API 鉴权加固（C4）
- QC-010 swa_mall 商品同步（D1）
- （G1 用户体系方案视 QC-004 决策另立任务）
