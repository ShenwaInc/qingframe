# qingcloud 实时任务计划（ROADMAP）

> **本文件是 qingcloud 应用的实时任务计划**：菜单功能对照 + 任务队列。
> 规则：每次任务的创建/状态变更，须同步更新本文任务队列状态（与 INDEX.md 联动，
> INDEX 登记"已创建的任务"，本文件承载"计划全貌与实时状态"）。
> 生成依据：QC-002（需求/计划/模板三方差距分析）+ QC-003（菜单逐项核验，2026-09-14）。

---

## 一、管理端菜单功能对照表（2026-09-14 核验）

菜单源：`app/Services/MenuService::getAllMenu()`（9 个一级菜单 / 31 个菜单项），
由 `views/layout/sidebar.blade.php` 渲染。分发规则：`/console/m/qingcloud/{c}/{do}`，
`do` 缺省为 `main()`，方法不存在直接 404（`app/Http/Controllers/Console/ModuleController.php:30,78`）。

**图例**：✅ 可用｜⚠️ 部分（页面可用但有功能缺口）｜❌ 404 断链｜G# = QC-002 缺口编号

| # | 菜单 | 路由 | 判定 | 功能缺口（对应任务） |
|---|------|------|:---:|------|
| 1 | 仪表盘 | `main` | ✅ | 指标/销售趋势/待办/动态 Service 齐备 |
| 2 | 应用-应用列表 | `application` | ✅ | 编辑/迭代/上下架/发布商品/删除齐全 |
| 3 | 应用-应用分类 | `application/category` | ✅ | 二级分类 |
| 4 | 应用-新增应用 | `application/create` | ✅ | — |
| 5 | 应用-应用迭代 | `application/versions` | ✅ | 已补齐（QC-008/T5：包上传+扫描MD5+统计+测试/正式发布区分+发布动作） |
| 6 | 应用-下载记录 | `application/download` | ✅ | 已补齐（QC-004/T1：download 方法+视图+服务层筛选分页） |
| 7 | 应用-商品管理 | `application/goods` | ⚠️ | G3：未同步 swa_mall；首插 mall_goods_id NOT NULL 风险（T9） |
| 8 | 站点-站点列表 | `site` | ✅ | — |
| 9 | 站点-新增站点 | `site/create` | ✅ | — |
| 10 | 站点-站点授权 | `site/authorizeList` | ✅ | 已落地预生成激活（QC-007/T4：管理端发码+activate 校验激活） |
| 11 | 站点-请求记录 | `site/requestLog` | ✅ | 高频写入清理策略属优化项 |
| 12 | 秘钥-Secret Key管理 | `secretKey` | ✅ | 已补 main() 别名（QC-004/T1） |
| 13 | 秘钥-额度套餐 | `secretKey/bundle` | ✅ | — |
| 14 | 秘钥-卡密管理 | `secretKey/code` | ✅ | 并发核销锁已修复并验证（QC-008：原子UPDATE，并发1成1拒） |
| 15 | 秘钥-使用记录 | `secretKey/codeRecord` | ✅ | — |
| 16 | 用户-用户管理 | `user` | ⚠️ | G1：未走 serv('ucenter')，本地体系（T4 决策方向） |
| 17 | 用户-开发者管理 | `user/developer` | ✅ | 认证审批 ✓；年审 API 已补（QC-011/T8：developer/annualReview） |
| 18 | 用户-客户池 | `user/customer` | ✅ | — |
| 19 | 用户-操作记录 | `user/log` | ✅ | — |
| 20 | 用户-购买记录 | `user/order` | ✅ | 导出已补（QC-013/T10：CSV 流式+筛选；表格假数据一并真实化） |
| 21 | 工单-工单列表 | `workOrder` | ✅ | 已验证/处理完成/通知客户反馈+自动调度已补（QC-013/T10；真实通知渠道待 T12） |
| 22 | 工单-工单分类 | `workOrder/category` | ✅ | — |
| 23 | 团队-部门管理 | `team` | ✅ | 已补 main() 别名（QC-004/T1） |
| 24 | 团队-人员管理 | `team/member` | ✅ | — |
| 25 | 团队-事项管理 | `team/task` | ✅ | 转结已补（QC-013/T10：逾期转结生成新事项，原事项只读；表格假数据一并真实化） |
| 26 | 团队-资产管理 | `team/asset` | ✅ | — |
| 27 | 销售-订单管理 | `sales` | ✅ | 订单口径已统一（f00c9d9 方案A）；支付/退款闭环已落地（QC-009/T6） |
| 28 | 销售-商机管理 | `sales/lead` | ✅ | — |
| 29 | 销售-发票管理 | `sales/invoice` | ✅ | 已补 invoice() 入口+页内 tab 互切（QC-004/T1） |
| 30 | 系统-参数设置 | `system` | ✅ | 已补 main() 别名（QC-004/T1） |
| 31 | 系统-系统日志 | `system/log` | ✅ | — |

**汇总**：✅ 21 ｜ ⚠️ 10 ｜ ❌ 0（QC-004/T1 修复 5 项断链后逐项实数；此前汇总 ✅20/⚠️9/❌5 计数有出入，一并修正）

**非菜单维度缺口**（API/架构，承接 QC-002）：
- ~~G5 API 缺口~~ ✅ 全部闭合（QC-010/T7 账户查询 4 个 + QC-011/T8 开发者财务发票 9 个；需求 5.4/5.5 端点 26/26）
- ~~G6 API 鉴权 x-auth-token 未校验~~ ✅ 已处理（QC-014/T11：site.php::ApiRequest 统一鉴权，
  白名单外 token 归属校验 401）；G8 短信服务商未接（T12 部署项）
- ~~G2 支付未走 cashier+payResult~~ ✅ 已处理（QC-009/T6：用户端 cashier 收银台 + site.php
  payResult/refundResult 回调 + applyRefund 真实退款 + 购买/退款流水记账）
- ~~G1 用户体系未走 serv('ucenter')~~ ✅ 已处理（QC-007/T4 桥接：口令/主档走 ucenter，cloud_users 降为业务档案）
- ~~G3 商品未同步 swa_mall~~ 需求已变更（2026-09-20）：商品独立维护不联动，G3 原同步方案作废，落地为 T9 商品独立化改造（待商品-应用关系定案）
- ~~G9 本地 Docker 未全链路验证~~ ✅ 已处理（QC-005/T2）

---

## 二、任务队列（实时状态）

> 状态：`待开始 / 进行中 / 已完成 / 已搁置`。任务创建后在 INDEX.md 登记编号，
> 本表同步状态与产出。T 编号 = 计划槽位，任务创建时映射为 QC-xxx。

| 槽位 | 任务 | 优先级 | 依赖 | 状态 | QC编号 |
|------|------|:---:|------|:---:|:---:|
| T1 | 修复 5 个 404 菜单：application/download（方法+视图）、secretKey/team/system 补 main() 别名或菜单路由改显式方法、sales/invoice 建发票聚合页或菜单指向 invoiceRecord | P0 | 无 | 已完成 | QC-004 |
| T2 | 本地 Docker 基线验证：api-verify.php 改连 localhost:3307 重跑；后台 31 菜单逐项走查（含 T1 验收） | P0 | T1 | 已完成 | QC-005 |
| T3 | 设计决策纪要：①订单表口径（建议统一 cloud_order）②授权码自动生成 vs 入参存储 ③用户体系是否回归 serv('ucenter') ④swa_mall 联动方式；结论回写需求/计划文档 | P1 | 无 | 已完成 | QC-006 |
| T4 | T3 结论落地：②授权码预生成激活（activate 改 verify+绑定）+ ③用户体系桥接 serv('ucenter')（uid 映射/存量迁移/修 MD5 密码硬伤）+ ④ mall_goods_id nullable 首插修复 | P1 | T3 | 已完成 | QC-007 |
| T5 | 版本发布扫描流水线：解压→文件结构 MD5→统计→测试/正式发布区分→Jobs 队列化；连带卡密并发锁回归 | P1 | 无 | 已完成 | QC-008 |
| T6 | 支付闭环：serv('payment')->cashier + site.php payResult/refundResult + 订单口径落地（依赖 T3①） | P1 | T3 | 已完成 | QC-009 |
| T7 | API 端点补全·账户查询类 4 个（我的卡密/SecretKey/增值服务/额度套餐，纯读表低风险） | P2 | 无 | 已完成 | QC-010 |
| T8 | API 端点补全·开发者财务发票类 ~9 个（认证状态/年审/商品列表/提现记录/待开票/可开票/发票申请/开具发票等） | P2 | T3 | 已完成 | QC-011 |
| T9 | 商品订阅制三表模型改造（2026-09-28 QC-012 完成：三表迁移+存量16行+管理端三层页+plan_id 购买单元+口径全量切换；api-verify 77 PASS） | P2 | T3④ | 已完成 | QC-012 |
| T10 | 管理端需求补齐：购买记录导出、事项转结、工单"通知客户反馈/自动调度"核验补全 | P2 | 无 | 已完成 | QC-013 |
| T11 | API 鉴权加固：x-auth-token 校验落地 | P2 | 无 | 已完成 | QC-014 |
| T12 | 短信服务商接入（部署项）——**搁置**（2026-09-20：当前阶段为后台功能实现，短信场景未启用；重启条件：面向用户的验证码/通知场景上线时，需服务商凭据阿里/腾讯+签名模板） | P3 | 无 | 已搁置 | QC-018（QC-016 已被 2026-09-29 Docker 升级任务占用，重启时顺延） |
| T13 | 本地从零安装演练：Docker 内 install.php 检测 + 迁移 + 卸载幂等 | P3 | T2 | 待开始 | QC-017 |
| T14 | 菜单审计任务切片规划与逐片执行（QC-015）：按 31 个菜单功能建立审计切片（每片映射控制器方法/服务/模型/视图），用户按切片号驱动逐片执行审计+修正+回归+提交；规划 2026-09-28 完成；同日 APP-01~06 六片执行完成（24 项问题修正，六提交 144b985→737fea3，api-verify 77 PASS，P-24 状态口径冲突已按方案A闭环：API入参归一+存量迁移+manifest 1.0.7，api-verify 78 PASS）；同日 SITE-01~04 四片执行完成（24 项问题修正 P-25~P-48，四提交 9f47765→d1f6496，关键修复：管理端授权创建缺 version_id SQL 失败、授权/请求列表关系对象 500、urls JSON 读写归一，api-verify 78 PASS）；同日 KEY-01~04 四片执行完成（22 项问题修正 P-49~P-70，五提交 e9ee01c→3792581，关键修复：管理端创建的 SecretKey 明文入库+secret_key 列宽 varchar(64) 漂移静默截断密文（迁移 2026_09_28_000002 修复，manifest 1.0.8）、服务层列名错位 qps_limit/quota_remaining（update/verify/consumeQuota）、卡密生成表单字段名三方错位+类型字典补 goods/voided，api-verify 78 PASS）；同日 USR-01~05 五片执行完成（16 项问题修正 P-71~P-86，五提交 1ab4516→afe46b3，关键修复：developer 列表 user 整行 JSON api_token 泄露、客户池/操作记录整页静态原型重写、员工ID误写 user_id 语义修正、建表迁移 060026 表名笔误 cloud_user→cloud_users、cert_data 双重编码，api-verify 78 PASS）；同日 WO-01~02 两片执行完成（13 项问题修正 P-87~P-99，两提交 4868af7→cf0f5a1，关键修复：工单列表/详情关系对象泄露重灾区、addLog remark→note 备注全量丢失 77 行存量、状态白名单+重复关闭守卫，api-verify 78 PASS）；同日 TEAM-01~04 四片执行完成（17 项问题修正 P-100~P-118，四提交 eb04432→e26dc1b，关键修复：部门/人员/资产三页静态原型、addTaskLog 列名错位 6 行存量双列 NULL、transferTask 短格式时间 Carbon Data missing，api-verify 78 PASS）；同日 SAL-01~03 三片执行完成（19 项问题修正 P-119~P-139，三提交 0f06049→a70f73e，关键修复：invoice_title 35 行 api_token 全量泄露、订单详情/退款 id-order_sn 错位双链路断裂、上传按钮状态字典错位永不显示、发票号丢弃、上传协议错位 100% 失败改真文件上传、建表迁移 060100 order_sn 漂移修 order_id，api-verify 78 PASS）；同日 SYS-01~02 两片执行完成（9 项问题修正 P-140~P-148，两提交 583a331→9077139，关键修复：**参数配置页明文暴露短信验证码**（cloud_config 被 api 短信链路当运行时 KV，sms_code:* 明文 OTP，98 行 100% 临时键，all() 前缀排除+keyword）、settingsSave 复选框未勾选不提交致 auto_approve_developer 开启后永久无法关闭（boolean 归一）、基本设置页无菜单入口不可达（MenuService 补项）、set() description 防覆盖清空、save 键格式/列宽守卫、config 视图重写（新增入口/data-* 回填/分页/清除缓存接线）、log 视图昵称实绑+GET 表单 name 化+分页，P-147 遗留：cloud_system_log 全库无写入方待立项，api-verify 78 PASS）；2026-09-29 DAS-01 收官片执行完成（9 项问题修正 P-149~P-157，单提交 839ef64，关键修复：**仪表盘整页 500**（getRecentSites 引用不存在关系 authorizes）、工单/订单/成员三处统计字典漂移对齐（待处理工单 0→53、图表两系列恒 0、成员统计恒 0）、图表周期死按钮接线 salesTrend 端点、缓存键模块前缀 qingcloud:dashboard_*，两项跨片待办随片闭环，api-verify 78 PASS）。**31/31 片全部执行完毕，QC-015 任务完结归档** | P1 | T11 | 已完成 | QC-015 |
| T15 | 多租户（uniacid）审计修复（QC-019）：审计确认全局中台口径（实库 35 表无 uniacid 列、框架桥接层 uniacid 绑定完备），发现双层标识撕裂 4 项问题；7 切片 MT-01 基线矩阵 → MT-02 P0 用户端订单链会话身份绑定（P-158：20 处 user_id 信任点+pay 绕过）→ MT-03 P0 横扫其余 5 控制器 → MT-04 P1 API 归属收紧（P-159：user_id=0 放行 + **MT-01 新增 P-162：api 通道归属缺口横扫 19 项 P0×9**，scope 扩围至 api 6 控制器+3 服务层+模型 $hidden）→ MT-05 P2 双层口径决策门（P-160：方案A 钉默认平台 vs 方案B 引入 uniacid 维度，用户拍板后落地）→ MT-06 P3 phone 唯一索引（P-161）→ MT-07 回归收口；问题编号 P-158~P-163；**MT-01 已完成（2026-10-08 提交 7cc04f3：16 处 public $uniacid 死属性删除；绑定口径矩阵落档 MATRIX.md；P-159 证据修正；api-verify 基线修正为 54 PASS/0 FAIL=重建版脚本，本地回归须容器内 --base=http://nginx，默认域名会打远程站致读写分裂）；MT-02 已完成（2026-10-09 提交 d254cfc：订单链 5 信任点身份改服务端会话 qingcloud_user_id + pay 无条件归属校验修 P-158 核心绕过，URL user_id 降级忽略；登录页收回 app 通道 doLogin/doRegister 并切 ucenter 口令链写会话（遗留 md5-remark 死链废除），logout 实做；order_create 提交切回 app order/submit 修 QC-014 后 401 断链+plan_id 参数错位；新发现并修复 P-163——QC-012 视图未跟上四项：详情页购买入口断裂（goods 关系已不存在）/价格恒¥0.00/blade ?-> PHP8 语法订单页与支付回跳页 500；E2E 越权用例 23 PASS/0 FAIL + api-verify 54 PASS/0 FAIL）；MT-03 已完成（2026-10-09 提交 f6ad029：其余 5 控制器 15 信任点会话化 P-158 闭合 + 5 条视图提交链 repoint app 通道 + 11 blade user_id 清理 + 6 处 ?-> 修复；E2E 62 PASS/0 FAIL + api-verify 54 PASS/0 FAIL）；MT-04 已完成（2026-10-10 提交 23d39d4：API 通道归属收紧 P-159/P-162 闭合——site.php `>0` 短路废除（缺省/空串→token 归属、携带非空必恒等否则 401）+ 鉴权产物注入 $instance->apiUser + ApiBaseController fail-closed，6 控制器 37 端点弃用 input('user_id')、孤儿写结构性根除；P-162 十九项逐项闭合：全表泄露×3（控制器身份化+3 服务 list user_id≤0 空集）、工单/授权/订单归属绑定、应用写 ownedApp 校验×4、payNotify 验签强制+paySuccess 金额复核、CloudUser $hidden=[api_token,uid,remark]；新登记 P-164 备案（公开 versions/structure 暴露 draft 版本）；api-verify 新基线 77 PASS/0 FAIL（54+G 组 23 越权用例，脚本存任务目录 mt04-api-verify-77cases.php）+ MT-02/03 E2E 23/62 PASS 零波及）；MT-05 已完成（2026-10-10 提交 93e80e8：P-160 拍板**方案A**——账户链钉死 SITEACID，方案B 平台隔离改造否决备案；两控制器 ucenterService() 5 调用点切换，SITEACID=0 平滑降级；MT-05 免疫 E2E 12 PASS——注册@i=1→登录@i=2/3 成功、口令档恒落平台1、api 注册@i=2 不漂移；api-verify 77 PASS 连续 4 轮 + MT-02/03 E2E 零波及；本地 .env APP_UNIACID 0→1 已授权，改后须 docker restart qingframe-php（artisan serve 快照 .env）；MT-06 phone 唯一索引确认维持全局单列；MT-06 已完成（2026-10-12 提交 4dde909：迁移 2026_10_12_000001 phone 唯一索引幂等落地 P-161 闭合 + api/app 注册链 1062 友好兜底 + manifest 1.0.9/2026101201；MT-06 回归 11 PASS/0 FAIL + api-verify 77 PASS/0 FAIL；孤儿口令档风险实证备案不动桥接链）；MT-07 已完成（2026-10-12 回归收口：五套回归 185 PASS/0 FAIL=api-verify 77+mt02 23+mt03 62+mt05 12+mt06 11；MATRIX.md 终稿回写 §七 逐表/逐通道终态；数据卫生残留全零；收口片无应用代码改动无提交；备案：api-verify 容器冷启动首跑 token 级联第 3 次复现复跑即绿、--cleanup 不清注册用户须手动指纹清理）** | P0 | 无（可立即执行，建议先于 T13） | 已完成（2026-10-12，7 切片全毕；移交：P-164 draft 暴露产品决策、mc_members 孤儿档根除框架授权、P-147/T13/T12 沿队列） | QC-019 |

| T16 | 门户客户端 API 诉求（QC-021，来源客户端工作区 QCC-004，用户授权跨仓处理）：S-02a 支付发起（orderCreate 返回无 pay_url，API 通道无法发起支付，**P0**）→ S-01 账户安全端点（updateProfile/changePassword，ucenter 口令桥接）→ S-02b 订单详情字段/续付/退款口径 → S-03 市场排序参数 → S-04 平台统计端点 → S-05 站内消息评估（二期）；全部端点守 MT-04 鉴权口径（apiUser、fail-closed、user_id 弃用）；api-verify 补用例容器内回归 + API接口文档.md 版本提升 | P1 | 无（S-02a 影响 qingcloud_client 购买切片，建议最先做） | 已完成（2026-10-21，B-1~B-5 五切片全毕：5aefad7 / 79326d7+9787991 / 53b2865 / 40b8675 / ebd2084 均 dev-fei 未 push；api-verify 终态 123 PASS / 0 FAIL；API 文档 v1.0.8；S-05 结论=二期立项交客户端排期；SNAPSHOT 锚点 v1.0.8 已同步） | QC-021 |

**推进顺序建议**：T1 → T2 ∥ T3 →（T5 ∥ T7 ∥ T10）→ T6 → T8/T9 → T11 → T12/T13。
T4 视 T3 决策结果单独立项。

---

## 三、变更记录

- 2026-10-21：T16/QC-021 **B-5 回归收口完成，任务完结**（B-1~B-5 五切片全毕）。api-verify
  补 8 用例（账户查询四端点 myCodes/mySecretKeys/myServices/myBundles 契约+空列表、list
  keyword 命中/无命中、workOrder/categories 白名单正向、G21 白名单外免 token 401），容器内
  全量 **123 PASS / 0 FAIL 首轮即绿**；API 接口文档提版 **v1.0.8**（无契约变化）；S-05 站内
  消息评估结论=**技术可行、无框架阻碍，建议二期立项，与 T12 短信接入解耦**（方案骨架备案
  任务档案：cloud_message 表 + account/messages·messageRead 两端点 + 工单/退款/发放三触发点，
  客户端消息中心页顶栏红点；实码核实唯一通知占位 WorkOrderService:238 TODO(T12)，全应用无
  消息模型）。提交 ebd2084（dev-fei，未 push，仅文档）；客户端工作区 SNAPSHOT 锚点 v1.0.8
  已同步。遗留移交：featured 推荐位/价格排序（产品决策）、S-07（图集字段+商品可售态）、
  S-08（服务端登出）、P-164（draft 暴露）沿各自队列。

- 2026-10-20：T16/QC-021 立项（门户客户端 API 诉求 S-01~S-05）。来源：客户端工作区
  qingcloud_client 首版功能规划（QCC-004），用户授权跨仓直接立项处理。立项时现状核实
  （实码）：S-01 AccountController 无改密/资料端点；S-02 orderCreate 返回无 pay_url
  （API 通道无法发起支付，升级 P0）+ applyRefund 不在 api 通道；S-03 application/list
  无排序/推荐位参数（keyword 搜索可用）；S-04 无统计端点。

- 2026-10-12：T15/QC-019 **MT-07 回归收口完成，任务完结**（7 切片全毕）。五套回归
  **185 PASS / 0 FAIL**（api-verify 77+mt02 23+mt03 62+mt05 12+mt06 11；api-verify 容器
  冷启动首跑 token 级联第 3 次复现、复跑即绿，备案维持）；MATRIX.md 终稿回写（§七：
  逐表终态+逐通道结论——除 P-164/uploadFile/孤儿口令档备案项外无遗留越权攻击面）；
  测试数据级联清理残留全零（保留 testerA/id=1 夹具链/T6·T8 孤儿/09-28 历史夹具 1-52；
  备案：api-verify --cleanup 不清注册用户，每轮后须号段/uid 指纹手动清理）。收口片无
  应用代码改动无提交。移交：P-164（产品决策）、mc_members 孤儿档根除（框架授权）、
  P-147/T13/T12 沿 ROADMAP 队列。生产部署前必办 4 条汇总见任务档案 TASK.md 结果摘要。

- 2026-10-12：T15/QC-019 MT-06 完成（提交 4dde909，P-161 闭合）。迁移 2026_10_12_000001 补
  cloud_users.phone 唯一索引（SHOW INDEX 守卫幂等，down/up 全周期实测；坑：Blueprint
  显式索引名不补前缀，回滚用原生 DROP INDEX）；api/app 注册链撞 1062 转友好拒绝；
  manifest 1.0.9/2026101201（伞任务首个结构变更片，生产部署前须勘测 phone 存量重复）。
  MT-06 回归 11 PASS/0 FAIL（api/app 双通道并发 1 成 1 拒）+ api-verify 77 PASS/0 FAIL；
  孤儿口令档风险实证备案（mc_members 无 (uniacid,mobile) 唯一索引，8 轮并发 3 轮产生
  孤儿，根除须改 ucenter 微服务，框架授权另行走）。

- 2026-10-10：T15/QC-019 MT-05 完成（提交 93e80e8）。P-160 双层口径撕裂用户拍板**方案A**
  （账户链钉死 SITEACID，5 调用点/2 控制器；方案B 35 表平台隔离改造否决备案）；免疫 E2E
  12 PASS + api-verify 77 PASS 连续 4 轮 + MT-02/03 E2E 零波及。环境备案：本地 .env
  APP_UNIACID 0→1（用户授权）；api-verify 原件实位 addons/qingcloud/devtools/（已从任务
  目录快照恢复）；artisan serve 快照 .env，改后须重启 php 容器。

- 2026-10-08：T15/QC-019 立项（多租户 uniacid 审计修复，7 切片 MT-01~07）。用户指令审计
  "sql 语句是否绑定特定标识"后建立修复任务。审计结论：全局中台口径确认（36 表无 uniacid 列、
  框架桥接层 ucenter/payment SQL 恒绑 uniacid 且健康），发现 4 项问题登记 P-158~P-161——
  P0 用户端 20 处 user_id 信任点身份可伪造（pay 归属校验 user_id=0 短路绕过，OrderController:149）、
  P1 API 通道同型放行（site.php:42）+ orderCreate 孤儿单、P2 mc_members 按平台隔离 vs
  cloud_users 全局的口径撕裂（MT-05 决策门：方案A 钉默认平台 / 方案B 引入 uniacid 维度）、
  P3 phone 无唯一索引并发注册可重复。问题编号接续 T14 序列（P-158 起）。

- 2026-09-28：T9/QC-012 完成。商品三表模型落地：cloud_goods/cloud_goods_sku/cloud_goods_plan
  （迁移 000006-000009，旧表删除存量 16 行迁移）、GoodsService 重写、管理端三层编辑页+发布入口、
  orderCreate plan_id 购买单元（价格快照）、开发者收益/提现/卖出订单口径切换、install/uninstall
  对齐、manifest 1.0.6。api-verify 77 PASS / 0 FAIL。教训固化：heredoc python 补丁污染文件
  （→BEL），今后补丁一律 Write 文件+assert。

- 2026-09-20：T9 商品模型定稿（用户确认）：订阅制三表 cloud_goods/cloud_goods_sku/cloud_goods_plan
  （SKU=绑定应用独立展示名如开源版/SaaS版；周期价格档挂 SKU 层：1年/3个月/终身，period_days 0=永久；
  购买单元 plan_id）。方案已回写《云平台开发需求.md·商品管理》《应用开发计划.md·决策④》，
  状态 待讨论→**待执行**（等用户发令立项，QC-012）。

- 2026-09-20：T9 需求变更（用户决策）：商品独立维护、不与 swa_mall 联动——原"同步商城取 goods_id"
  方案作废（含需求文档红字注记、T3 决策④的联动部分）。已定：mall_goods_id 彻底删除（含索引）、
  syncToMall 移除、goods 页 limit_days/sort 补表列；**商品与应用关系（1:1 vs 多套餐）待独立讨论，
  定案前不执行代码**。状态：已搁置 → 待讨论。

- 2026-09-20：T12 置为已搁置（用户决策：当前为后台功能实现阶段，短信用不上；T10 工单通知的
  TODO(T12) 代码位保留，重启时接入）。队列仅剩 T13。
- 2026-09-20：T11/QC-014 完成。API 鉴权落地：api_token 列+落库、site.php::ApiRequest 接管
  API 通道统一校验（白名单 3 组/缺 token/错 token/越权三态 401/归属一致），分发复刻框架规则。
  api-verify 全量 76 PASS / 0 FAIL（+5 鉴权用例，71 既有用例 token 注入兼容）。
  manifest 1.0.5。G6 闭合——G1-G9 全部处理完毕（G8 部署项、G3 搁置项除外）。

- 2026-09-20：T10/QC-013 完成。购买记录导出（CSV 流式）、事项转结（逾期转结+原事项只读）、
  工单已验证/处理完成/通知客户反馈三动作（含自动调度=最少负载成员）。顺手真实化 user/order、
  team/task 两处硬编码假数据表，修 CloudTeamTask cast 缺失。CLI 11/11 + CSV 实测 + 回归 71 PASS。
  菜单 ⚠️ 清零（#20/#21/#25 转 ✅；#10/#27 补记 T4/T6 已落地）。31 菜单全 ✅。

- 2026-09-16：T8/QC-011 完成。开发者财务发票类 9 端点（certify/certStatus/annualReview/myGoods/
  orders 卖出/withdrawRecords/invoiceApplicable/invoiceApply/invoiceRecords），发票归属经订单间接
  关联（表无 user_id）。顺手修复 CloudInvoiceRecord fillable 与表不符、CloudDeveloper cert_data 缺
  cast 两个模型缺陷。api-verify 71 PASS / 0 FAIL（+11）。G5 全闭合、菜单 #17 转 ✅。

- 2026-09-16：T7/QC-010 完成。账户查询类 4 端点补全（myCodes/mySecretKeys 含密钥掩码回显/
  myServices/myBundles 订单切片口径）。api-verify 60 PASS / 0 FAIL（+6 用例）。G5 账户查询类闭合。

- 2026-09-16：T6/QC-009 完成。支付闭环落地：app 端 cashier 唤起统一收银台（submit 返回 pay_url、
  0元单直走 paySuccess）、site.php payResult/refundResult 回调实现（幂等+cloud_user_flow 流水）、
  applyRefund 走支付服务 Refund（顺带修复管理端对已支付订单退款必失败缺陷）。HTTP 收银台真实渲染、
  paylog module=qingcloud 确认、CLI 11/11、api-verify 回归 54 PASS。G2 闭合。

- 2026-09-16：T5/QC-008 完成。版本发布扫描流水线（zip 流式 MD5+统计，Job 化）、测试/正式发布
  区分（release_type 归一化 + latestVersion channel）、管理端安装包上传+发布动作、卡密并发核销
  原子化（真并发验证 1成1拒）。顺带修复 publish 状态值不一致与版本表单丢文件两个隐藏缺陷。
  api-verify 54 PASS/0 FAIL；无结构变更 manifest 不提升。菜单 #5 ⚠️→✅、#14 锁已验证。

- 2026-09-16：T4/QC-007 完成。②授权码预生成激活落地（activate 校验链+管理端待激活发放）；
  ③用户体系桥接 serv('ucenter')（uid 列+存量 12 条迁移+口令不再落库，G1 红线闭合）；
  ④ mall_goods_id nullable+syncToMall 预留（G3 首插风险消除）。api-verify 54 PASS/0 FAIL；
  manifest 1.0.4。菜单表 #10 ⚠️→✅。踩坑：PDO assoc fetch、str_random 移除（见任务档案 PROBLEMS）。

- 2026-09-16：T4/QC-007 启动（T3 结论落地：②授权码预生成激活、③用户体系桥接 ucenter、
  ④ mall_goods_id nullable）。因 T4 正式立项占用 QC-007，T5-T13 预分配编号整体顺延 +1。

- 2026-09-16：T3/QC-006 完成。四项设计决策定案：①订单口径维持方案A（已落地）；
  ②授权码预生成激活；③用户体系桥接 serv('ucenter')（含 MD5 密码硬伤修复）；
  ④swa_mall 暂缓+修风险。结论已回写《云平台开发需求.md》《应用开发计划.md》。
  T4 范围随之明确（②③④首插修复）；T9 置为已搁置（重启条件：swa_mall 应用部署）。

- 2026-09-14：初版。基于 QC-002 差距分析 + QC-003 菜单逐项核验建立；发现并登记 5 个 404 菜单断链（T1/QC-004）。
- 2026-09-14：T2/QC-005 完成。基线同步（rebase f00c9d9 + 迁移执行）；
  api-verify.php 全量 53 PASS / 0 FAIL（脚本按用户要求移出版本控制，82ac3d8）；
  后台登录链路打通（安全入口→CSRF→/auth/login，admin 开发密码 Dev123456）；
  31 菜单登录态走查 PASS=31/FAIL=0（含 T1 五项验收）。
  环境备注：模块路由需先 checkout 平台（GET /console/account/1）置 session uniacid；
  T3① 订单口径已由远程 f00c9d9 落地，T3 剩余决策项相应缩减。
- 2026-09-14：T2/QC-005 启动。发现远程 dev-main 已落地 f00c9d9（订单双表合并，即 T3① 决策方案A），
  含迁移 000001/000002；T2 基线验证需先同步代码与数据库。
- 2026-09-14：T1/QC-004 完成（提交 42a322d）——5 项 ❌ 菜单全部修复：application/download 新增方法+视图+服务层，
  secretKey/team/system 补 main() 别名，sales/invoice 补入口+发票页 tab 互切；汇总修正为 ✅21/⚠️10/❌0。
  登录态浏览器走查并入 T2 验收。
