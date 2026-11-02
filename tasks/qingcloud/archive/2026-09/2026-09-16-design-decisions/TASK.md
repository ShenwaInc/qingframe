# [QC-006] 设计决策纪要（T3）

- **任务ID**：QC-006（ROADMAP 槽位 T3，P1）
- **状态**：已完成 <!-- 待开始 / 进行中 / 已完成 / 已搁置 / 已取消 -->
- **创建日期**：2026-09-16
- **完成日期**：2026-09-16
- **关联任务**：QC-005（T2 发现 f00c9d9 已落地①）；T4/T6/T8/T9 依赖本任务结论

## 背景与目标

QC-002 差距分析给出 4 个需拍板的设计决策（G1/G3/G7 + 授权码语义）。
目标：逐项勘察现状 → 方案对比与建议 → 用户拍板 → 结论回写需求/计划文档与 ROADMAP。

## 四项决策现状勘察（2026-09-16）

### ① 订单表口径（G7）——已落地，无需再决策
远程 `f00c9d9` 方案A 已实施：cloud_user_order 并入 cloud_order（金额字段映射）、
提现记账迁 cloud_user_flow、删 CloudUserOrder 模型、2 个迁移本地已执行（T2）。
api-verify 53 PASS / 0 FAIL 确认闭环。**纪要结论：维持方案A，已落地。**

### ② 授权码语义（ROADMAP #10 / T4 关联）
- 管理端：`AuthorizeService::create` 支持自动生成（generateAuthorizeCode + 唯一性校验）。
- API：`authorize/activate` 为**入参直接 create**（status=authorized），未走已有的 `verify()`；
  客户端自报任意码即获授权，无预发放校验。
- 分歧：需求语义是"管理端发码→站点激活"还是"站点注册即授权"。

### ③ 用户体系（G1，需求红线：必须走 serv('ucenter')）
- 现状为完整本地体系：cloud_user 表 + phone/nickname 登录 + MD5 token。
- 加重发现：`user_id` = date('YmdHis')+3位随机 的本地伪 ID（与系统用户表零关联）；
  **密码 MD5 后挪存 remark 字段**（AccountController:66 "密码哈希暂存 remark"）——安全硬伤。
- app/ 内 0 处 serv('ucenter') 调用。

### ④ swa_mall 商品联动（G3，需求红线：不额外建商品表）
- 本地 addons/ **不存在 swa_mall 应用**（仅 qingcloud/swa_account/swa_education/swa_meeting/swa_quickai/whotalk）。
- `cloud_application_goods.mall_goods_id` NOT NULL 无默认（首插风险）；表 unique(application_id) 单商品。
- saveGoods 仅写本地表，无任何商城联动。

## 验收标准

- [x] ②③④ 三项经用户拍板（均采纳推荐方案）：②预生成激活 ③桥接 ucenter（含 MD5 密码修复）④暂缓+修风险
- [x] 结论回写：云平台开发需求.md（新增"设计决策纪要"节）/ 应用开发计划.md（重写"关键设计决策"节）/ ROADMAP（T3 完成、T4 范围明确、T9 搁置注明重启条件）
- [x] 任务档案归档，INDEX 同步

## 关联文档

- [ROADMAP.md](../../ROADMAP.md)（T3 槽位；T4/T6/T9 依赖）
- [QC-002 TASK](../2026-09-14-gap-analysis-dev-roadmap/TASK.md)（G 编号原始定义）

## 结果摘要（完结时填写）

- **四项决策定案**：①订单口径——维持方案A，已由 f00c9d9 落地（纪要确认，无新动作）；
  ②授权码——预生成激活模式（管理端发码，activate 改 verify+绑定站点，废除入参直存）；
  ③用户体系——桥接 serv('ucenter')（cloud_user 降为业务档案，真实 uid 映射+存量迁移，
  修复密码 MD5 挪存 remark 硬伤）；④swa_mall——暂缓+修风险（mall_goods_id 改 nullable，
  预留接口位，等 swa_mall 部署后重启同步）。
- **勘察新发现（决策依据）**：③现状 user_id 为时间戳+随机数伪ID（与系统用户表零关联）、
  密码 MD5 存 remark 字段（AccountController:66）；④本地未安装 swa_mall 应用，同步无法联调。
- **文档回写**：需求文档新增决策纪要节、计划文档关键设计决策节重写、ROADMAP 三任务联动更新。
- **实施落点**：②③ 与 ④ 首插修复 → T4；④ 同步联动 → T9（已搁置，重启条件明确）。
