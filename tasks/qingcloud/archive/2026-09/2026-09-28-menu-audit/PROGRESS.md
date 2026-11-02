# 进度日志 · [QC-015] 菜单审计任务切片规划与逐片执行

> 追加式时间线，**最新条目写在最上方**。

---

### 2026-09-29 —— DAS-01 仪表盘执行完成，31/31 片收官（用户指令"DAS-01 连续切片任务执行"）

**提交**（qingcloud 仓库 dev-fei）：839ef64（DAS-01，单提交）。问题台账 P-149~P-157
共 9 项（P0×1 / P1×3 / P2×4 / P3×1）全部登记 PROBLEMS.md 并同片修正，无遗留。

**勘察关键发现**：仪表盘实为**整页 500**（getRecentSites 引用不存在关系 authorizes，
tinker 实测 RelationNotFoundException）——QC-005 走查"200+模块引用"判定标准对内容
渲染失败不敏感，此坑已在本条目留痕；三项跨字典口径错位（工单/订单/成员）均为
P-24 同型字典漂移，实库对照全部复现（53 开口单统计 0、56 实付单图表两系列 0、
成员统计恒 0）。

**两项跨片待办闭环**：P-104（成员 type 统计口径）→ P-152；P-146（缓存键前缀）→
P-156（system_key 需框架 key_all 注册表登记不可用，定案模块前缀
`qingcloud:dashboard_*`，AGENTS"应用内实现"边界内）。

**验证**：php -l ×2 + tinker 服务方法全量（待处理 0→53/紧急 35/授权-应用名链路
「测试应用」/缓存前缀落库+clearCache 往返/trend 30 天）+ HTTP 登录走查（仪表盘
200/62KB/41 处模块引用/卡片实算渲染/salesTrend days=30 success+days=45 中文拒绝）
+ api-verify **78 PASS / 0 FAIL**。走查零数据残留（纯只读统计，无写操作）。

**任务完结**：DAS-01 为第 31 片（最后一片），QC-015 全部切片执行完毕 → 本任务
归档 archive/2026-09/，ROADMAP T14 槽位更新。

---

### 2026-09-28 —— SYS-01~02 连续切片执行完成（用户指令"SYS-01～02 连续切片任务执行，每执行完一次任务提交一次代码"）

**提交链**（qingcloud 仓库 dev-fei）：583a331（SYS-01）→ 9077139（SYS-02；log()
控制器改动随 SYS-01 同文件先行入库，SYS-02 提交仅 log 视图）。问题台账 P-140~P-148
共 9 项（P0×1 / P1×3 / P2×5，P-147 cloud_system_log 无写入方登记 ROADMAP 遗留）全部
登记 PROBLEMS.md。

**每片验证**：php -l + php artisan view:cache + api-verify 回归，两片均
**78 PASS / 0 FAIL**（基线不回退；SYS-02 后一次误跑漏带 `-e QC_BASE=http://nginx`
触发已知远程基址误报 12 FAIL，带基址重跑即恢复——坑已固化仍需盯命令行）。

**服务层实测**（bootstrap 脚本）：all() 临时键排除（98→0）+ keyword 四分支精确 +
set() description null 保留/空串清空 + sms 临时键 get() 不受影响，全过（测试行清理）。

**功能级实测**（浏览器端到端 + 页面内 fetch）：
- 参数配置：98 临时键全部隐去（空态 0 行）→ 新增弹窗（key 可编辑）→ TEST_SYS01_UI
  落库渲染（时间到分钟）→ 编辑弹窗 data-* 三项回填 + key readonly → 改值落库 →
  坏键名 'bad key!' 中文拒绝 → keyword=SYS01 筛选保持 → 无匹配空态 → 清除缓存
  （confirm → type=success「清除缓存成功」）✅
- 基本设置：8 字段渲染（数字默认 30/80）→ 勾选自动审核 + 填站点名/邮箱 → 落库
  （auto_approve_developer='1'）→ 刷新回显 checked → 取消勾选 → 落库 '0'
  （P-142 双向闭环）→ 阈值 150/abc、分钟 -5、坏邮箱四处守卫全中文拦截 ✅
- 系统日志：临时三行（真实用户 27/系统 0/幽灵 99999 × info/warning/error）渲染——
  昵称链详情页/「系统」/#99999（已注销）三形态正确、api_token 出现 0 次、
  keyword=ban 精确 1 行、level=error 精确 1 行、组合无匹配空态、筛选回填保持 ✅

**走查数据清理**：配置 6 行（TEST_SYS01_UI + 5 个 settings 键）、日志 3 行、
临时脚本 1 个，全部真删零残留；库还原为 102 行纯 sms 临时键（走查前存量）。

**工具坑复用与补充**：IAB 页面 reload 后 window.confirm/alert 覆盖丢失——本次
clearCache 走查因 confirm 未覆盖挂起真实对话框阻塞标签页（getJsDialog 清理后恢复，
已在本组固化为「每次 reload 后重新覆盖对话框」）；api-verify 漏带 QC_BASE 误报
12 FAIL（坑已知，重跑带基址即恢复）。

**定案与跨片遗留**：
1. **P-147 登记 ROADMAP**：cloud_system_log 全库无写入方（框架走 system_logs 表 +
   Exceptions\Handler），管理端操作打点写入链属新功能待立项，本片仅修读端；
2. settings 八键全库无消费方（write-only），消费方接入登记 ROADMAP；
3. 过期短信验证码行永久累积登记 P3；pay_secret 未来接入建议专门密钥页；
4. **DAS-01 跨片待办 +1**：DashboardService::clearCache 专属键无 system_key 前缀
   （member.type 统计口径之外新增）；
5. 无 schema 变更 → manifest 版本未提升。

**下一步**：31 片仅余 DAS-01（含 member.type 统计口径 + clearCache 缓存键两项跨片
待办），待用户点名执行。

---

### 2026-09-28 —— SYS-01~02 连续切片执行：分析与执行方案（用户指令"SYS-01～02 连续切片任务执行，每执行完一次任务提交一次代码"）

**任务分析**（勘察范围：web/SystemController 201 行、ConfigService 71 行、CloudConfig /
CloudSystemLog 两模型、两张表迁移 + 实际库 SHOW COLUMNS 核对、system/ 3 视图、MenuService
系统组菜单、cloud_config 全部读写方（api AccountController 短信 KV、api GoodsController
pay_secret）、框架 SystemLogs 机制、库内实测数据）：

- 核心结论：**SYS 组是"低水量但有一处 P0 暴露"状态**——参数配置页逻辑链路存在
  （列表/编辑弹窗/保存真提交），但 `cloud_config` 被 api AccountController 用作运行时
  KV（`sms_code:{phone}` 存**明文短信验证码**、`sms_sent_at:{phone}` 防刷时间戳），
  `ConfigService::all()` 无排除 → 列表页把 OTP 明文直接展示给管理端任意登录者
  （实库 98 行 100% 为该类临时键，真实参数行 0 个）；基本设置页整页无菜单入口
  （MenuService 系统组只有参数设置/系统日志），settings/saveSettings 全链路不可达；
  两视图 AJAX 用 `res.code === 0`/`res.msg` 错型（message() 错误分支 code 同为 0，
  错误被当成功 reload，C2 约定 P-89 同型第七、八处）；`auto_approve_developer`
  checkbox 未勾选时键不提交、settingsSave 非 null 才写 → **开关开启后永久无法关闭**；
  cloud_system_log 全库无写入方（框架走自己的 system_logs 表 + Exceptions\Handler），
  系统日志页是无数据源死视图（0 行），且视图 user 列渲染 `$item['user']`（关系名非列，
  恒 '-'；若未来 with('user') 则成 P-75 同型泄露隐患）。
- 库内实测：ims_cloud_config 98 行 = 49 组 sms_code:*（JSON 含明文 code）+ 49 组
  sms_sent_at:*，无任何真实参数行（settings 八键/pay_secret 均未落库）；过期未验证的
  验证码行永久累积（仅验证成功才删除）。ims_cloud_system_log 0 行。
- 勘察定案：
  - **临时键排除**：ConfigService::all() 按前缀排除运行时 KV（sms_code:/sms_sent_at:），
    该两前缀为 api AccountController 专用运行时语义，非运营参数；pay_secret 是真实
    敏感参数但当前 0 行无写入方，保留在列表可见范围，其"未来接入建议走专门密钥页"
    登记 P3 不修；
  - **settings 八键全库无消费方**（write-only）：保存链路照常修通，消费方接入属
    功能缺口登记 ROADMAP，不片内造读取方（不做假功能）；
  - **cloud_system_log 无写入方**：读端修正保证未来有数据时正确展示；管理端操作
    打点（写入链）属新功能，登记 ROADMAP 由后续任务立项，不片内建 logger；
  - set() description=null 时不再无条件覆盖清空（保护既有描述）；
  - key varchar(64)/description varchar(255) 列宽守卫补入 save()（strict=false
    静默截断坑，KEY-01 同款教训）；
  - 无 schema 变更 → manifest 版本不提升；api-verify 无 system 组用例 → 基线 78
    PASS 无涉险面。

**执行方案**（每片：修正 → php -l + Blade 编译 → api-verify 回归 → git commit dev-fei → 总表登记）：

| 切片 | 修正内容 | 涉及问题 |
| --- | --- | --- |
| SYS-01 | 服务层：all() 排除临时键前缀 + keyword 筛选、set() description 非 null 才写；控制器：save() 键格式/列宽守卫、settingsSave checkbox boolean 归一 + 数值键范围校验 + 邮箱格式校验 + SETTING_KEYS 常量去重；config 视图重写（临时键不再可见/新增配置入口/编辑 data-* 回填/说明可编辑/分页/时间格式化/清除缓存按钮接线/JS type 判定）；settings 视图修正（JS type 判定+reload/logo 预览 error 兜底）；MenuService 系统组补「基本设置」入口 | P-140~P-146 |
| SYS-02 | 控制器 log() 补 with('user') + level 白名单；log 视图重写（操作人昵称实绑含已注销兜底/GET 筛选表单 name 化去 JS/分页/时间格式化/级别徽章字典保留） | P-147~P-148 |

**风险与注意**：
1. all() 排除仅影响管理端列表读端；api 短信链路直连 CloudConfig 模型不受影响，
   api-verify 基线无涉。
2. auto_approve_developer 归一写 '1'/'0' 字符串，视图 `!empty()` 判定 '0' 为关，
   读写闭环自洽；无存量消费者，无兼容面。
3. settingsSave 增加的校验仅对本表单端点生效（api/app 无调用方），无回归面。
4. PHP 7.2 + ES5；CSRF 走 layout `window._csrfToken`；分页沿用 http_build_query 模式。
5. 过期验证码行累积不做自动清理（新功能），登记 P3；sms_code 明文存储本身属
   api 端设计（dev 环境验证码直接回显），不属本片。

---

### 2026-09-28 —— SAL-01~03 连续切片执行完成（用户指令"SAL-01～03 连续切片任务执行，每执行完一次任务提交一次代码"）

**提交链**（qingcloud 仓库 dev-fei）：0f06049（SAL-01）→ 24ad931（SAL-02）→
a70f73e（SAL-03）。问题台账 P-119~P-139 共 21 项（P0×8 / P1×5 / P2×6 / P3×1，
P-125 注释漂移登记不修、P-139 环境项登记待授权）全部登记 PROBLEMS.md。

**每片验证**：php -l + php artisan view:cache + api-verify 回归，三片均
**78 PASS / 0 FAIL**（基线不回退）。

**功能级实测**（浏览器端到端 + 页面内 fetch + FormData）：
- 订单管理：销售概览实算渲染（总额 ¥2,376/环比/待支付 31/待开票 33/排行 TOP3/
  今日订单）→ 列表（status=pending 精确 20 行/keyword 精确/分页链接筛选保持）→
  详情弹窗白名单 9 字段（无模型 JSON）→ 取消 pending→已取消 → 退款支付服务错误
  「该记录未支付或已失效」中文反馈 ✅
- 商机管理：空态 → 新增（表单 9 字段）→ 渲染（金额格式化/未分配/徽章）→ 编辑回填
  10 项 → 守卫 7 分支（不存在负责人/坏状态/坏金额/超长标题/空新增/坏流转/删除不存在，
  全中文）→ 部分更新语义（仅传 staff_id 不误触标题必填、清空金额归 null）→ 赢单
  推进（pending→已赢单、终态按钮消失）→ 删除软删 → status/keyword 筛选 ✅
- 发票管理：开票（发票号 INV-WALK-001 落库+开票时间+上传按钮出现）→ 上传 pdf
  （文件落盘 invoices/202609/+状态 uploaded+uploaded_at）→ exe/无扩展名拒绝 →
  uploaded 重复上传拒绝 → complete 重复开票拒绝 → 抬头编辑回填 7 项+保存落库 →
  keyword 筛选 → 删除软删 → user/title 列无 JSON 泄露特征 ✅

**执行中新发现**：leadSave 控制器无条件构造全量键（缺省空串），部分键提交（如仅改
负责人）误触标题必填——改 $request->has() 仅收集实际提交键，编辑转部分更新语义。
**工具坑新增**：curl 直连管理端做 multipart 上传会因会话 token 轮换（登录/切平台均
再生）持续 419——改用浏览器页面内 `new File([...bytes])` + FormData + window._csrfToken
发 fetch，完整走服务端 multipart 链路，验证效果等同且免登录态同步。

**走查数据清理**：订单 1（SAL01WALKORDER01）、商机 3（含软删）、开票记录 1（含
上传文件 invoices/202609/）、抬头 2（含软删），全部真删清理零残留。

**定案与跨片遗留**：
1. **P-139 待用户授权**：public/storage 软链指向失效旧路径（wwwroot/qingframe），
   发票文件下载 404——框架 public/ 软链超出「public/addons/ 软链修复」授权范围，
   待授权后容器内 `php artisan storage:link` 重建；
2. 商机推进按钮定案「赢单」语义（仅 pending 显示）；won/lost 终态经编辑弹窗改状态；
3. 订单支付方式列移除（表无该列，支付方式在 user_flow 流水备注）；抬头编辑定案
   接通（api/app 均无抬头维护接口，管理端为唯一入口，user_id 归属不可改）；
4. cloud_user_flow.type 注释漂移（withdraw/purchase/refund vs 注释 withdraw/refund/
   income）登记 P-125 不发 alter；
5. 迁移 060100 order_sn→order_id 修正（P-74 同型第二例，现库零影响 manifest 不提升）；
6. 无现库 schema 变更 → manifest 版本未提升。

---

### 2026-09-28 —— TEAM-01~04 连续切片执行完成（用户指令"TEAM-01～04 连续切片任务执行，每执行完一次任务提交一次代码"）

**提交链**（qingcloud 仓库 dev-fei）：eb04432（TEAM-01）→ a82aa16（TEAM-02）→
3342ae3（TEAM-03）→ e26dc1b（TEAM-04）。问题台账 P-100~P-118 共 17 项
（P0×3 / P1×5 / P2×8 / P3×1，P-116 为执行中新发现）全部登记 PROBLEMS.md 并已解决。
编号对方案的偏移：TEAM-03 实际 P-106~P-116（P-116 执行中新发现占号），TEAM-04
顺延为 P-117~P-118。

**每片验证**：php -l + php artisan view:cache + api-verify 回归，四片均
**78 PASS / 0 FAIL**（基线不回退）。

**功能级实测**（浏览器端到端 + HTTP 层）：
- 部门管理：0 行空态 → 新增顶级（弹窗/编码/父级下拉）→ 添加子部门（父级预选）→
  树形两级缩进渲染 → 编辑回填 5 项+改名落库 → 删除守卫 4 分支（有子部门拒绝/
  三层拒绝/自引用拒绝/空名拒绝）→ 删除成功路径 ✅
- 人员管理：筛选表单（部门下拉/类型字典/keyword）→ 新增弹窗+绑定用户弹窗
  （选人回填 id=27 验证员A）→ 列表渲染（部门实绑/类型徽章/绑定用户昵称）→
  编辑回填 10 项 → keyword=Walker 精确 1 行/type=comprehensive 空态 → 守卫 5 分支
  （空名/坏类型/不存在部门/不存在用户/坏邮箱）→ 活跃事项删除守卫（挂 1 个
  pending 拒绝，事项删除后放行）✅
- 事项管理：10 行种子渲染（负责人「调度测试员（已移除）」/逾期标红/转结只读行/
  条件按钮组）→ 新增（processing+逾期 end_at）→ 编辑（after_data 流水
  {"title":{old,new},"priority":{...}} 落库）→ 守卫 4 分支（空标题/坏状态/坏优先级/
  不存在负责人）→ progress=150 clamp 100+completed 联动 → 回落 50→processing 联动 →
  转结（新事项 #16 生成/transferred_from/双日志）→ transferred 只读双端点拒绝 →
  日志页（操作人「运营」×5/action 中文字典/note 全渲染/时间到分钟）→ 删除任务 15/16
  孤儿日志 0 行 → keyword=T10 精确 10 行 ✅
- 资产管理：0 行空态 → 新增弹窗+负责人选择（id=28）→ 渲染（类型/状态徽章/负责人
  昵称实绑）→ 编辑回填 7 项 → 守卫 4 分支（空名/坏类型/坏状态/不存在负责人）→
  更新/删除/删除不存在守卫 → 空态还原 ✅

**执行中新发现（P-116）**：transferTask 用户输入时间未归一——Laravel 6 datetime
cast 走严格 `Carbon::createFromFormat('Y-m-d H:i:s')`，短格式（'YYYY-MM-DD HH:MM'）
抛 InvalidFormatException "Data missing" 转结必失败；归一修复后 tinker+HTTP 双实测。
**T10 验收盲区教训**：当时用完整秒格式验收，未覆盖用户实际输入的短格式。

**走查数据清理**：部门 3（含 TEAM-01 两行，软删态列表正确隐藏）、成员 1、任务 2+日志 5
（orphan_logs=0 实测）、资产 1，全部真删/软删清理；T10 种子任务 10 行按惯例保留；
用户弹窗内的 验证员A/买方B 为 api-verify 历轮种子，由脚本自管理。

**定案与跨片待办**：
1. member.type 写侧归一 comprehensive/dev/staff（默认对齐表默认）；**DAS-01 跨片
   待办**——DashboardService 按 type='admin'/'member' 统计团队人员的口径失真
   （现库恒 0），DAS-01 执行时对齐；
2. task_log.operator_id=0=运营；存量 6 行 NULL 展示 '-'（note 不可恢复不假回填）；
3. removeMember 仅守卫本模块活跃事项，跨模块引用（USR-03/SAL-02）走各页 '#'
   兜底（分配时各自有存在性校验）；
4. updateTask 的 after_data 为 cloud_team_task_log before_data/after_data 列首次
   接入写入方（WO-01 曾定案"读端兜底保留"——本片打通写侧，task_log 视图 note 已
   展示变更字段清单，JSON 明细未做展示读端，留后续需要时扩展）；
5. 无 schema 变更 → manifest 未提升版本。

---

### 2026-09-28 —— TEAM-01~04 连续切片执行：分析与执行方案（用户指令"TEAM-01～04 连续切片任务执行，每执行完一次任务提交一次代码"）

**任务分析**（勘察范围：web/TeamController 397 行、TeamService 238 行、
CloudTeam/CloudTeamMember/CloudTeamTask/CloudTeamTaskLog/CloudTeamAsset 五模型、5 张表
迁移+实际库 SHOW COLUMNS 核对、5 视图、跨模块消费方（WorkOrderService 自动调度、
UserController/SalesController staff 下拉、DashboardService 人员统计、CustomerService
staff_id）、库内实测数据）：

- 核心结论：**TEAM 组是"半静态"状态**——部门/人员/资产三个视图整页静态原型
  （写死 3~4 行假数据，真数据不可见）；事项视图 T10 已真实绑定但端点大半无调用方
  （taskSave/taskDelete/taskLog 视图无入口）；task_log 存在 **P-88 同型第三例**
  （addTaskLog 写 user_id/remark，实际列 operator_id/note，库内 6 行存量双列全 NULL）
  叠加 **operator 关系对象 echo 泄露隐患**（当前因 operator_id 全 NULL 暂未泄露，
  修复写侧后若视图不同步修将开始输出 cloud_users 整行含 api_token）。
- 库内实测：cloud_team 0 行、cloud_team_member 1 行（唯一行已软删，type=comprehensive）、
  cloud_team_task 10 行（T10 种子：transferred×3/unassigned×3/pending×2/processing×1，
  assignee_id 全=1 指向已软删成员）、cloud_team_task_log 6 行
  （operator_id/note 100% NULL）、cloud_team_asset 0 行。
- 勘察定案：
  - **member.type 字典四套词汇并存**：表默认 comprehensive / memberSave 默认 dev /
    DashboardService 统计 admin+member / WO-01 handler_type 白名单 dev+staff。
    定案写侧白名单 comprehensive(综合)/dev(开发)/staff(运营)，默认对齐表默认
    comprehensive；Dashboard 的 admin/member 统计口径已失真（现库恒 0），属 DAS-01
    片范围，登记跨片待办不跨片修；
  - task_log.operator_id 定案 **0=运营**（WO-01 user_id=0 定案同款）：全部写入方
    均为管理端动作；存量 6 行 NULL 展示 '-'（备注内容从未落库不可恢复，不做假回填）；
  - asset 字典定案：type=physical(实物)/virtual(虚拟)（对齐表默认 virtual）、
    status=available(可用)/in_use(使用中)/scrapped(报废)（对齐表默认 available）；
  - task 状态机沿用 T10 既有六态 unassigned/pending/processing/confirming/completed/
    transferred；补一致性联动：status=completed ⇔ progress=100 双向同步；
  - 部门树定案两层（与既有 UI 一致）：save 校验 parent_id=0 或顶级部门存在，
    防自引用/不存在父级/三层不可见节点；
  - before_data/after_data（team_task_log 有列）：updateTask 写变更前后 JSON 入
    after_data（读端兜底已有），不扩散到全部动作。

**执行方案**（每片：修正 → php -l + Blade 编译 → api-verify 回归 → git commit dev-fei → 总表登记）：

| 切片 | 修正内容 | 涉及问题 |
| --- | --- | --- |
| TEAM-01 | index 视图整页重写（真绑定/人员数实算/新增编辑弹窗/添加子部门/删除接线/空态）；控制器 member_count 改单查询分组实算；服务层 save 校验（name 必填+长度、parent_id=0 或顶级存在、非自引用） | P-100~P-101 |
| TEAM-02 | member 视图整页重写（真绑定/筛选表单 keyword+department+type/新增编辑弹窗 data-* 回填/用户绑定弹窗复用 SITE-02 模式/删除/分页）；服务层 members() 补 keyword+type 筛选；memberSave 校验（name 必填/type 白名单/department_id+user_id 存在性/长度守卫）；removeMember 活跃事项守卫 | P-102~P-105 |
| TEAM-03 | 服务层 addTaskLog 键名修正 operator_id/note（写入方 operator_id=0 运营）；createTask/updateTask/transferTask 事务化；updateTask 补变更流水（after_data）；updateTaskProgress clamp+状态联动；deleteTask 下沉服务层事务清日志；tasks() 补 keyword；控制器 task() 成员 withTrashed、taskLog() 预载 operator；task 视图重写（type 判定/筛选表单/分页/新增编辑弹窗/行内日志链接/删除）；task_log 视图修正（operator 昵称实绑防泄露/action 字典/时间格式） | P-106~P-115 |
| TEAM-04 | asset 视图整页重写（真绑定/owner 昵称实绑/新增编辑弹窗/负责人弹窗/删除/分页）；assetSave 校验（name 必填/type+status 白名单对齐表默认/owner_id 存在性）；控制器 asset() 预载 owner | P-116~P-117 |

**风险与注意**：
1. member.type 字典归一仅改写侧，DashboardService 读侧（admin/member 统计）不动，
   登记跨片待办由 DAS-01 执行时对齐；
2. task_log 存量 6 行 note 不可恢复，视图 '-' 展示；operator_id 不做假回填；
3. removeMember 仅守卫本模块活跃事项；USR-03 客户 staff_id、SAL-02 商机负责人等
   跨模块引用删除后走各页既有 '#' 兜底展示（分配时各自有存在性校验），登记定案；
4. 无 schema 变更 → 不升 manifest 版本；PHP 7.2 兼容（无箭头函数/无类型化属性）。

---

### 2026-09-28 —— WO-01~02 连续切片执行完成（用户指令"每片一提交"）

**提交链**（qingcloud 仓库 dev-fei）：4868af7（WO-01）→ cf0f5a1（WO-02）。问题台账
P-87~P-99 共 13 项（P0×2 / P1×3 / P2×7 / P3×1）全部登记 PROBLEMS.md 并已解决。

**每片验证**：php -l + php artisan view:cache + api-verify 回归，两片均
**78 PASS / 0 FAIL**（基线不回退）。

**功能级实测**（浏览器端到端 + HTTP 层）：
- 工单列表：43 条真数据渲染（提交人/分类实绑、状态徽章、时间到分钟）；status=pending_process
  筛选 2 行、order_sn 精确关键词 1 行、第 3 页翻页（3/3）、pending_verify 行「已验证」
  按钮条件渲染 ✅
- 详情页：api_token 出现 0 次（P-87 修复生效）；action 中文字典/操作人实绑/时间格式化；
  回复表单提交 → 库内 user_id=0 + 页面「运营」归属展示 ✅；关闭工单 → note 落库
  （P-88 修复生效）+ 状态徽章 + 关闭/回复按钮消失 ✅
- HTTP 守卫分支：重复关闭拒绝 / transition 非法状态拒绝 / 不存在执行人拒绝 / 自动调度
  0 成员明确报错 / 错误状态 completeProcess 拒绝 / 空回复拦截——全部按预期报错 ✅
- 合法流转：pending_verify → processing 成功，日志页 3 条（创建/反馈/状态变更）操作人
  实绑、备注展示 ✅
- 工单分类：2 行真数据（功能咨询 44 单实算/Bug 反馈 0 单）；新增子分类全字段落库
  （缩进/父级名/团队处理/需核查徽章/排序）；编辑弹窗 8 项 data-* 回填 + 自身选项禁选；
  删除守卫（在用分类拒绝）+ 空分类真删 ✅
- HTTP 守卫分支：空名/bad handler_type/不存在父级/自引用/不存在部门——5 分支全拦截 ✅

**走查数据清理**：回复 39、日志 3 行（close/reported×1）、分类 3 真删；工单 43/44 状态
还原 pending_access。api-verify E 组自建工单（45/46）按惯例保留。

**执行中新发现**：
1. 无新增 P 编号外问题；Wurl/CSRF shim（P-03）与 type 判断约定（C2）横切复用顺畅。
2. IAB 走查沿用 evaluate() 内点击+prompt/confirm 覆盖模式，零超时（SITE 组坑固化有效）。

---

### 2026-09-28 —— WO-01~02 连续切片执行：分析与执行方案（用户指令"每片一提交"）

**任务分析**（勘察范围：web/WorkOrderController 373 行、WorkOrderService 279 行、
CloudWorkOrder/CloudWorkLog/CloudWorkReport/CloudWorkCategory 四模型、4 张表迁移+实际库
SHOW CREATE TABLE 核对、4 视图、api/app 端同链路调用方（api WorkOrderController 5 端点、
app WorkOrderController 5 方法）、api-verify E 组、库内实测数据）：

- 核心结论：**工单组是"半接线"状态**——列表/详情视图真实绑定但存在 P0 泄露（关系对象
  echo）、P0 数据丢失（addLog 备注键名错位 77 行全 NULL）、全 AJAX 判定错误
  （res.code===0）；分类视图整页静态原型（4 行假数据，真数据不可见）；categorySave
  全链无校验（可自引用建环）。共 13 项问题（P-87~P-99）：P0×2 / P1×3 / P2×7 / P3×1。
- 库内实测：cloud_work_order 42 行（pending_access×40/pending_process×2，无
  pending_verify 存量→verify 链路从未实跑）、41 个 user_id（1 个幽灵 user 777 无
  cloud_users 行——历史脏数据，视图实绑兜底 '#' + id 展示）、executor_id 仅 1 有值；
  cloud_work_category 2 行（功能咨询/Bug反馈，handler_type 全 NULL）、
  cloud_work_log 77 行（note 100% NULL）、cloud_work_report 37 行（全用户端写入）；
  cloud_team 0 行 / cloud_team_member 0 行（软删 1 行）→ 自动调度必失败（明确报错
  兜底已验证）。
- 勘察定案补充：
  - addLog 'remark' 键是**第二例服务层键名不在 fillable**（KEY-01 qps_limit 同型）——
    api/app/web 三端共享服务层单点，修一处全端生效；
  - before_data/after_data 两列全库无写入方（状态流转只写 note 文本）→ 视图保留读端
    兜底展示，不补写侧（扩大范围）；
  - report() user_id=1 默认值：库内 user_id=1 是真实用户（轻如云平台主账号）→ 运营
    回复挂其名下会被用户端「我/客服」比对误判为用户自己的发言；定案 user_id=0=运营；
  - handler_type 全库无消费方（app 端提交不传、api 端不返回语义）→ 白名单 dev/staff
    为 UI 自洽最小枚举，不引入新语义；
  - 部门实体是 cloud_team（非成员名去重）——category() 死代码 $departments 语义混淆
    一并移除；TEAM 组未审计（0 行），弹窗空态兜底。
  - **no-pending_verify 存量 + autoDispatch 0 成员** → verify 自动调度分支当前环境
    不可达（明确报错验证）；手动指定分支用临时 pending_verify 行实测。

**执行方案**（每片：修正 → php -l + Blade 编译 → api-verify 回归 → git commit dev-fei → 总表登记）：

| 切片 | 修正内容 | 涉及问题 |
| --- | --- | --- |
| WO-01 | 服务层：list 补 keyword 闭包筛选、STATUSES 白名单+updateStatus 同值守卫、close 重复关闭守卫、verify/completeProcess 执行人存在性校验、addLog remark→note；模型：CloudWorkLog/CloudWorkReport order() 错指 CloudOrder 修正；控制器：status_map 统一 getStatusMap()、report 归属 user_id=0+内容必填；index 视图重写（GET 筛选三控件/实绑/分页/type 判定/移除死新增按钮）；detail 视图重写（泄露修复/action 字典/操作人实绑/状态操作按钮组/关闭接线/回复表单）；log 视图修正（字典/操作人/备注/时间） | P-87~95 |
| WO-02 | 模型补 workOrders 关系；控制器 category() 重写（order_count 实算/父级名/移除死代码 $departments/传 departments CloudTeam）+ categorySave 全链校验（name 必填/handler_type 白名单/parent_id 存在性+非自引用/department 存在性）；category 视图整页重写（真绑定/工单数实算/属性徽章/新增编辑弹窗 data-* 回填/自身禁选/部门空态兜底/删除接线/type 判定） | P-96~99 |

**风险与注意**：
1. 响应约定沿用 C2：`res.type === 'success'` + `res.message`；fetch 带
   X-CSRF-TOKEN（layout wurl/_csrfToken shim 已就位）。
2. addLog 键名修正对 api/app 端透明（服务层单点，调用方传参不变）；api-verify E 组
   feedback 断言 code=0 不受影响。
3. reply 端点（detail 视图回复表单）委托 report()——user_id=0 语义对用户端展示兼容
   （0 ≠ 创建人 → 显示「客服」侧）。
4. 分类自引用守卫仅挡直接自引用（parent=自身）；环形（A→B→A）需两次编辑才能构造且
   categories(0) 树只加载两层（with('children') 一层 eager load），不会无限递归——
   不引入祖先链递归校验（成本/收益不匹配，留痕）。
5. PHP 7.2 + ES5；分页沿用 user/index 的 http_build_query 模式。
6. api-verify 回归：工单组改动触 api 端共享服务层（addLog 键名）与共享模型（关系
   order() 指向修正），E 组断言不涉 note/关系输出，基线 78 PASS 不回退。


### 2026-09-28 —— USR-01~05 连续切片执行完成（用户指令"每片一提交"）

**提交链**（qingcloud 仓库 dev-fei）：1ab4516（USR-01）→ 8d87088（USR-02）→
993ca75（USR-03）→ 8b9f49e（USR-04）→ afe46b3（USR-05）。问题台账 P-71~P-86 共
16 项（P0×2 / P1×7 / P2×6 / P3×1；P-86 为执行中发现的 cert_data 双重编码）全部
登记 PROBLEMS.md 并已解决。

**每片验证**：php -l + php artisan view:cache + api-verify 回归，五片均
**78 PASS / 0 FAIL**（基线不回退）。

**功能级实测**（HTTP 层 + 浏览器端到端）：
- HTTP 层：toggleBan 封禁/解封闭环落库（ban_reason/清空断言）、非法 action 守卫；
  客户新增（staff_id/user_id 均 NULL）→ 编辑（landline/email 落库）→ 分配
  （staff_id=成员ID、user_id 不再被污染）→ 空名/不存在成员守卫全拦截；开发者审核
  approved 落库+review_remark、非法状态/重复审核守卫；CSV 导出（BOM/表头/
  user_id+pay_status 双筛选/`=calc_test` 行 `'` 前缀防护）；
- 浏览器端到端：用户列表筛选/分页/封禁↔解封双向徽章翻转、详情页字段/开发者卡
  字典/查看全部链接、审核弹窗（拒绝+备注 → pending 20→19）、客户池新增弹窗落库+
  data-* 回填+分配空态守卫、操作记录 register 筛选+detail JSON 解析展示、购买记录
  paid 筛选+导出链接携带条件——全部通过（用户列表截图视觉确认布局正常）。
- 走查测试数据（用户 999903、开发者行、客户 browser-cust）已全部真删清理；api-verify
  历轮自建种子行按惯例保留。

**执行中新发现（P-86，已修）**：CloudDeveloper `cert_data` array cast 下三处写入链
（DeveloperService::review / save、app/DeveloperController::apply）手动 json_encode
→ 双重编码落库，实测审核后 JSON_TYPE=STRING；修复后 JSON_TYPE=OBJECT 且
review_remark 可提取。api 端 register 同步直传数组，api-verify 回归无回退。

**坑固化**：
1. Git Bash `curl --data` 传中文以 GBK 发送 → 服务端 Malformed UTF-8（且框架
   SystemLogs 记录失败时二次异常掩盖原始错误）——HTTP 层实测一律 ASCII 值。
2. `MSYS_NO_PATHCONV=1` 会同时禁掉 curl `-o /d/...` 的路径转换（Windows 原生
   curl 不认 /d/ 路径）——同命令混用 docker exec（需 NO_PATHCONV）与宿主 curl
   落盘时，落盘用相对路径。
3. 临时数据 SQL 插中文经 docker exec 进 GBK 乱码——临时行走查数据用 ASCII 值。
4. api-verify 每轮全量回归会新建用户+开发者（随机手机号），属脚本自管理种子数据，
   非走查残留，不清理。

---

### 2026-09-28 —— USR-01~05 连续切片执行：分析与执行方案（用户指令"每片一提交"）

**任务分析**（勘察范围：web/UserController 366 行、User/Developer/Customer 三个 Service、
CloudUser/CloudDeveloper/CloudCustomer/CloudUserLog/CloudOrder/CloudTeamMember 六模型、
5 张表迁移 + 3 个后续 alter 迁移、user/ 6 视图、跨端调用方（api/app Account·Auth·Developer·
Order·Goods 控制器、Dashboard/Order 服务）、api-verify B/D 组、库内实测）：

- 核心结论：**用户组是"原型残留最重"的一组**——6 个视图中 index/detail 是字段错位的
  半静态页（绑定字段 username/role/mobile/last_login/auth_type/auth_status/type/content
  在表中全部不存在），customer/log 整页无循环纯写死假数据（端点全裸），developer 视图
  把 user 关系对象当字符串 echo（输出整行用户 JSON，**含 api_token**，P0 泄露），
  customerSave/customerAssign 把员工ID写进 user_id 列（语义错位 P0 级数据污染）。
  共 15 项问题（P-71~P-85）：P0×2 / P1×6 / P2×6 / P3×1。
- 库内实测：cloud_users 72 行（全 normal/active，user_type 仅 normal 有写入方）、
  cloud_developer 36 行（全 pending，cert_type manual×13/idcard×23）、cloud_customer
  0 行、cloud_user_log 144 行（action 仅 login/register 各 72，写入方为 api
  AccountController + app AuthController 注册/登录打点）、cloud_order 62 行
  （pay_status paid×40/pending×20/refunded×1/canceled×1，product_type 全 goods）、
  cloud_team_member 1 行已软删（客户池负责人下拉实际为空，需空态兜底）。
- 勘察定案补充：
  - **建表迁移 060026 表名笔误**：`Schema::create('cloud_user')` 与模型
    `cloud_users` 及 09_16/09_20 两个 alter 迁移、实际库表 `ims_cloud_users` 均不一致
    ——全新环境安装链路必然中断（alter 不存在的表）。本地迁移记录已存在该条（不重跑），
    修正文件本身零影响，属修笔误非结构变更，随 USR-01 修正并留痕；
  - cloud_customer 同时有 staff_id（负责人→team_member）与 user_id（绑定平台用户）
    两列，模型关系已定义两向；customerSave 表单字段名 staff_id 证实 UI 意图为负责人
    → 两端点统一写 staff_id，user_id 保留绑定语义不动；
  - CloudUserLog.detail 为 JSON 列但模型无 cast、UserService::log 写入侧传
    json_encode 字符串 → 若加 array cast 会 double-encode，故只在读取端
    json_decode 展示（P-27 同款定案）；
  - detail 页"查看全部"链接带 user_id 但 order()/log()/orderExport() 均不支持该筛选
    → 归 USR-04/05 补 user_id 精确筛选；
  - 云用户创建走 ucenter 注册（serv('ucenter')），管理端无创建/编辑用户服务 →
    index 的"新增用户/编辑"死按钮移除不补（不做无服务支撑的假入口）。

**执行方案**（每片：修正 → php -l + Blade 编译 → api-verify 回归 → git commit dev-fei → 总表登记）：

| 切片 | 修正内容 | 涉及问题 |
| --- | --- | --- |
| USR-01 | 060026 表名笔误修正；index 视图重写（GET 筛选 keyword/user_type/status、字段对齐、状态徽章、详情链接、封禁/解封 toggle 接线、分页、移除死新增/编辑按钮）；detail 视图字段对齐（login_at/cert_* /product_type/detail）+ 封禁按钮接线 + ban_reason/到期展示 + 支付状态徽章；toggleBan action 白名单 + expire_at 空串→null | P-71~74 |
| USR-02 | developer 视图重写（user 昵称实绑修泄露、字典化 developer_type/cert_type/cert_status、审核弹窗（备注）接线 developerAudit、GET 筛选、分页、时间格式化）；developerAudit status 白名单（pending/approved/rejected）+ review() 兜底 | P-75~77 |
| USR-03 | customer 视图整页重写（真绑定、keyword 闭包筛选、分页、新增/编辑弹窗、分配弹窗（staff 空态兜底）、移除站点数/来源幽灵列）；customerSave 语义修正（staff_id）+ name 必填/staff 存在性校验 + 补 landline 字段；customerAssign 写 staff_id；CustomerService::transfer 同步 | P-78~80 |
| USR-04 | log 视图整页重写（真绑定、user 实绑、detail JSON 解析展示、action 字典徽章、GET 筛选、分页）；log() 补 user_id 筛选 | P-81~82 |
| USR-05 | order 视图补 GET 筛选表单/分页/时间格式化/product_type 字典；order()/orderExport() 补 user_id 筛选；CSV 公式注入防护（=+-@ 前缀单元格加 '） | P-83~85 |

**风险与注意**：
1. 响应约定沿用既有范式：AJAX 按 `res.type === 'success'` 判断 + fetch 带
   `X-CSRF-TOKEN: window._csrfToken`；分页沿用 `$pageQuery` + http_build_query 模式。
2. USR-03 语义修正为**确定性缺陷修复**：cloud_customer 0 行存量、user_id 写入方仅此
   两端点、模型 staff()/user() 关系齐备 → 无兼容风险；transfer 更新 staff_id 后
   列表"负责人"列用 with('staff') 实绑。
3. USR-02 泄露修复不动 api 端：api-verify B 组断言 developer/profile 等 api 输出
   （api 端自有白名单输出），仅修管理端视图绑定；DeveloperService::save() 无调用方
   （api/app 端直连模型 create），不扩 scope 不动。
4. 审核通过/拒绝为不可逆状态迁移（pending→approved/rejected 后 api 年审状态机依赖
   cert_status）：弹窗二次确认 + 备注写入 cert_data.review_remark（review() 既有逻辑）。
5. PHP 7.2 + ES5；Blade 无内联 PHP 业务逻辑（@php 仅字典映射）；CSRF 表单 GET 无需
   token，POST 走 fetch 头。
6. api-verify 回归：用户组改动不触 api 响应结构（api 端仅读共享模型），基线 78 PASS
   不回退。

---

### 2026-09-28 —— KEY-01~04 连续切片执行完成（用户指令"每片一提交"）

**提交链**（qingcloud 仓库 dev-fei）：e9ee01c（KEY-01）→ aeef9e6（KEY-02）→
c5a8f93（KEY-03）→ d57ff48（KEY-04）→ 3792581（走查补充：code_create 类型切换
目标下拉选中修复 + SecretKeyController 补 CloudSecretKey use 导入）。
问题台账 P-49~P-70 共 22 项（P0×4 / P1×10 / P2×6 / P3×2）全部登记 PROBLEMS.md
并已解决。

**每片验证**：php -l + php artisan view:cache + api-verify 回归，四片均
**78 PASS / 0 FAIL**（基线不回退）。

**功能级实测**（tinker/bootstrap + HTTP 层 + 浏览器端到端）：
- SecretKeyService 全链路：create 密文落库（eyJpdiI6 前缀）→ verify 正确密钥
  YES/错误密钥 null → rotate（旧 revoked、新 key 继承 user/total/qps/白名单、
  remain 重置）→ update 列名生效 → consumeQuota → 全部通过（测试行真删清理）；
- 浏览器端到端（登录态走查）：
  - 新增秘钥：选用户弹窗 → 提交 → 结果弹窗展示 key_id/secret_key（仅此一次）
    → 库内密文+白名单 JSON 正确 ✅
  - 编辑弹窗：data-* 回填（qps/remain/expire）→ 保存落库 ✅
  - 禁用→启用双向 toggle：徽章翻转、库内 status 同步 ✅
  - 刷新轮换：confirm → 结果弹窗新密钥 → 旧行 revoked、新行 active 继承配置 ✅
  - 删除：软删确认 ✅（revoked 行隐藏编辑/toggle 按钮，符合状态机）
  - 额度套餐：新增弹窗 → 卡片渲染（描述/首单优惠/额度/有效期）→ 编辑回填
    （价格 88.00 落库）→ 删除软删 ✅
  - 卡密管理：4 条 goods 存量显示"商品卡密"徽章（P-63 字典补全生效）、目标列
    '-' 兜底；codeGenerate 校验分支（数量 1-10000/类型/目标不存在）全拦截；
    生成 3 张 application 卡密落库正确（type/target_id/expire_at，P-62 修复
    生效）；作废 → voided，二次作废被状态守卫拒绝 ✅
  - 类型切换：bundle 组空时留空由提交校验拦截、切回自动选第一项（3792581）✅
- 走查产生的测试数据（秘钥 3 行软删、套餐 1 行软删、卡密 3 行真删）已全部清理。

**走查新发现（已修复）**：SecretKeyController edit/toggle 直接引用 CloudSecretKey
但缺 use 导入（浏览器走查编辑弹窗时首暴露 "Class not found"）；code_create 类型
切换后目标下拉选中项不恢复。

**环境坑固化**：
1. **实际库表结构与迁移漂移**：ims_cloud_secret_key.secret_key 实际为 varchar(64)
  （迁移定义 text），历史建库遗留——密文 280 字符在非严格会话（config/database.php
  `'strict' => false`）下被**静默截断**，无任何报错。涉及加密存储的表，务必先
  SHOW CREATE TABLE 核对实际列宽，勿信迁移文件。
2. 后台 curl 登录链路完整字段：GET /TcVXTaTI → GET /login/1 → POST /auth/login
  需带 `_token` + `uniacid=1` + **`username`**（非 user_name）+ `password`。
3. docker exec 传文件/路径参数在 Git Bash 需 MSYS_NO_PATHCONV=1（或 //var 双斜杠）；
  docker cp 源路径也不能是 /tmp（会被转换为 Windows Temp），先 cp 到工作区再传。

---

### 2026-09-28 —— KEY-01~04 连续切片执行：分析与执行方案（用户指令"每片一提交"）

**任务分析**（勘察范围：web/SecretKeyController 330 行、SecretKey/Bundle/Code/Service 四个
Service、CloudSecretKey/CloudBundle/CloudCode/CloudCodeRecord/CloudApplicationService 五个
模型、5 张表迁移、secret_key/ 6 视图、api 端同链路调用方（activateCode/mySecretKeys/
redeem）、api-verify seed、库内实测数据）：

- 核心结论：**秘钥组是"完全未接线"状态**——比 SITE 组更差：4 个页面全部静态原型
  （bundle 页新增/编辑/删除是 alert 占位、create 表单 alert 假提交、code_create 表单
  alert 假提交、列表行操作全裸），且服务层存在系统性列名错位（`SecretKeyService` 写
  qps_limit/quota_remaining/domain_whitelist，真实列为 qps/remain_quota/white_domains）；
  最重的是 **P0：管理端创建/刷新的 SecretKey 明文入库**——create() 仅在 key_id 或
  secret_key 为空时才加密，save()/refresh() 都显式传明文 → 不加密 → verify() decrypt
  必然失败 → 管理端创建的密钥 100% 无法通过验证。
- 全部 22 项问题（P-49~P-70）已登记 PROBLEMS.md，级别分布：P0×4 / P1×10 / P2×6 / P3×2。
- 勘察定案补充：
  - 库内实测：cloud_secret_key/bundle/code_record 均 0 行（无存量迁移负担）；cloud_code
    4 行均为 type='goods'（api-verify seed）→ 类型字典实为 application/bundle/goods 三类
    （goods 为 T9 商品订阅引入），视图字典需补全；
  - `cloud_code_record` 无任何写入方（全库 grep）→ KEY-04 纯只读查看页；
  - `SecretKeyService::verify()/consumeQuota()` 当前无调用方（API 鉴权尚未接入），但列名
    错位属确定性缺陷，随片修正（remain_quota 对齐）；
  - AccountController::mySecretKeys 掩码展示库内存储串——密文化后展示密文前缀，口径
    不变，属 API 展示问题不属本片（不另行立项，随 API 审计片处理）；
  - 明文化影响面：仅新写入行；历史明文行（若有）verify 失败需走"刷新"重建，本地 0 行
    无需迁移。

**执行方案**（每片：修正 → php -l + Blade 编译 → api-verify 回归 → git commit dev-fei → 总表登记）：

| 切片 | 修正内容 | 涉及问题 |
| --- | --- | --- |
| KEY-01 | 服务层：create 恒加密 + white_domains 归一、update 允许列修正、verify/consumeQuota 列名对齐、list 补 keyword 筛选 + with('user')；控制器：save/edit/refresh 校验、refresh 继承原记录上下文并返回新密钥 data、新增 toggle（active/disabled 白名单）；index 视图重写：GET 筛选、真实绑定、编辑弹窗、行操作接线、刷新结果弹窗、分页、revoked 徽章、移除死 checkbox 列 | P-49~58 |
| KEY-02 | bundle 视图：卡片补描述、新增/编辑页内弹窗（data-* 回填）、保存/删除接线、分页；bundleSave 校验（name 必填、金额数值、status 白名单 online/offline、first_price 空串→null） | P-59~61 |
| KEY-03 | code 视图重写：GET 筛选、字典补 goods/voided、目标列按 type 解析（application/bundle/goods）、使用人实绑、撤销接线、分页、移除死 checkbox；code_create 视图重写：字段名对齐（type/count/target_id 裸值/expire_at）+ 真提交；codeGenerate 校验（count 1-10000、type 白名单、目标存在性、expire_at 归一）；batchCreate 事务包裹；新增 codeVoid 端点；CodeService::list 补 keyword | P-62~68 |
| KEY-04 | code_record 视图：key_id_or_code_id 字段名修正、分页、时间格式化 | P-69~70 |

**风险与注意**：
1. 响应约定沿用 C2/P-33 模式：AJAX 按 `res.type === 'success'` 判断 + `res.redirect`
   跳转；fetch 统一带 `X-CSRF-TOKEN`（layout 已有 `window._csrfToken` + `window.wurl`
   shim，P-03/P-44 横切修复已就位）。
2. 刷新秘钥结果弹窗展示新 key_id/secret_key（P-44 授权码同款模式，clipboard +
   execCommand 兜底）——密钥仅此一次完整展示机会。
3. JSON_NUMERIC_CHECK 极端情况（全数字 secret_key，概率 ~1e-10）可能显示漂移，接受。
4. code_create 仅提供 应用/套餐 两类生成（原型口径），goods 类型仅展示层兼容；
   codeGenerate 后端 type 白名单 application/bundle。
5. PHP 7.2 + ES5（code_create 既有 `?.` 可选链一并清除）；分页沿用 download 视图
   http_build_query 模式。
6. api-verify 回归覆盖 account/mySecretKeys（读 cloud_secret_key）与 activateCode
   （CodeService::redeem 未动）；不改方法签名与响应结构，基线 78 PASS 不回退。

---

### 2026-09-28 —— SITE-01~04 连续切片执行完成（用户指令"每片一提交"）

**提交链**（qingcloud 仓库 dev-fei）：9f47765（SITE-01）→ b0c950e（SITE-02）→
3b161e3（SITE-03）→ d1f6496（SITE-04）。问题台账 P-25~P-48 共 24 项
（P0×7 / P1×10 / P2×6 / P3×1）全部登记 PROBLEMS.md 并已解决。

**每片验证**：php -l + php artisan view:cache + api-verify 回归，四片均
**78 PASS / 0 FAIL**（基线不回退）。

**功能级实测**（tinker/bootstrap 脚本 + 浏览器 + HTTP 层）：
- AuthorizeService::create 落库实测：version_id 缺省 0、授权码 19 位生成正常
  （P-39；测试行已清理）；
- 浏览器端到端（登录态走查）：
  - 站点列表：62 条真实数据、域名列/所属用户列实绑、筛选表单与批量/行操作齐备 ✅
  - 禁用/启用端到端：confirm → POST toggle → 刷新后徽章翻转（normal↔banned 双向）✅
  - 新增站点端到端：用户弹窗选择 → 提交 → 跳回列表；库内 urls 正确编码为
    JSON 数组（不再 "Array"）、site_identifier 自动生成 ✅
  - 编辑保存端到端（HTTP 层 POST update）：双域名 JSON 编码、source 未传不覆盖、
    is_dev/expire_at 空串→null 均实证 ✅
  - 授权列表：全量模式（页头"全部站点的授权记录"+站点列）与单站点模式均正常，
    pending「待激活」徽章生效 ✅
  - 授权创建端到端：站点锁定上下文 → 提交 → 结果弹窗展示授权码 → 确认跳转带
    site_id；库内 status/version_id 正确 ✅
  - 授权编辑弹窗：回填 → 状态 pending→authorized 保存成功（库内确认）✅
- HTTP 层走查（判定标准 200 + m/qingcloud 引用>3）：site/edit、site/requestLog
  （含筛选参数组合）、site/authorizeList、site/authorizeCreate 全部 200 ✅
- 走查产生的测试数据（站点 63/授权 39）已真删清理。

**工具坑固化**：IAB 浏览器对管理端页面的 Playwright locator.click 频繁超时
（actionability/reload 时序），统一改页面内 `evaluate(() => el.click())` + 覆盖
window.confirm/alert 完成 JS 交互验证；对话框 pending 会阻塞后续命令，需先
getJsDialog 清理。

---

### 2026-09-28 —— SITE-01~04 连续切片执行：分析与执行方案（用户指令"每片一提交"）

**任务分析**（勘察范围：web/SiteController 310 行、Site/Authorize/RequestRecord 三个
Service、CloudWebsite/CloudWebsiteAuthorize/CloudRequestRecord 三模型、site/ 6 视图、
三张表迁移、api/app 端同链路调用方、库内实测数据、api-verify D 组）：

- 核心结论：**站点组是"半接线"状态**——授权创建（authorize_create）视图已有 fetch
  提交（QC-006 遗产），但站点列表筛选/行操作全静态、新增/编辑表单假提交、授权列表
  存在两处"eager load 关系对象直接输出"的页面级 500、管理端创建授权缺 NOT NULL 的
  version_id 在严格模式下必然 SQL 失败、urls JSON 列读写两端均无处理（写入会产生
  "Array" 脏数据）。共 24 项问题（P-25~P-48）：P0×7 / P1×10 / P2×7 / P3×（并入计）。
- 勘察定案补充：
  - `cloud_website.urls` 为 JSON 列，库内存 JSON 数组字符串；api/app 端写入侧均
    json_encode，读取端（app/sites 视图）已做 is_array 防御 → 修读取端（模型 accessor）
    + 服务层归一写入，不动表结构、不动 API 调用方；
  - `cloud_website_authorize.version_id` NOT NULL 无默认 + 严格模式（实测
    STRICT_TRANS_TABLES）→ 服务层 create 缺省补 0（整应用授权语义，与 api-verify
    seed 口径一致），不做迁移；
  - 管理端是授权唯一创建入口（api 端只有 activate）；api-verify 对 urls 输出形态
    无断言 → accessor 低风险。

**执行方案**（每片：修正 → php -l + Blade 编译 → api-verify 回归 → git commit dev-fei → 总表登记）：

| 切片 | 修正内容 | 涉及问题 |
| --- | --- | --- |
| SITE-01 | index 视图重写（GET 筛选表单含 source、分页、行操作/批量接线、user 列实绑）；控制器新增 toggle 端点（normal/banned 白名单）；SiteService::list 支持 source 筛选、delete 事务连带软删授权；模型加 urls 读取 accessor；save/update 的 urls 服务层归一 | P-25~32 |
| SITE-02 | create/edit 视图 fetch 真提交；save 接收 site_identifier（空则自动生成+唯一校验）+ 必填/存在性/status 白名单；edit 补 client_ip/wildcard_domain/source 字段 + update 未传不覆盖；expire_at 回填取日期部分；用户弹窗排除 banned | P-33~38 |
| SITE-03 | authorize 视图重写（application.name 实绑、编辑弹窗、撤销=revoked、删除接线、pending 徽章、分页）；authorizeCreate 无 site_id 时站点必选下拉（对齐 P-15 模式）；authorizeSave 必填/存在性校验 + 服务层 version_id 缺省 0 + status 白名单；成功改结果弹窗展示授权码+复制 | P-39~45 |
| SITE-04 | request_log 视图重写（site.name 实绑、GET 筛选 keyword/status_code/date/site_id 下拉、分页、status_code 空值灰色）；控制器接收筛选 + 服务层支持（api_url/source_ip like、status_code=、date 单日） | P-46~48 |

**风险与注意**：
1. 响应约定：既有 save/update/delete 端点用 message()/success()（JSON 分支输出
   `{redirect,type,code,message,data}`，type=success 才是成功）→ 本组 AJAX JS 统一按
   `res.type === 'success'` 判断 + `res.redirect` 跳转，不套用 C1 的 code 判断
   （authorize_create 旧代码 `res.code===0` 判断是错的，本组一并修正）。
2. urls 归一函数兼容三种入参（数组 / JSON 字符串 / 单串），空值过滤后 json_encode
   （JSON_UNESCAPED_SLASHES），与 api 端写入口径一致；模型只加读取 accessor 不加
   写入 cast（避免双重编码破坏既有调用方）。
3. 状态白名单：站点 normal/audit/banned（创建仅 normal/audit，toggle 仅 normal/banned）；
   授权 authorized/pending/revoked（expired 为运行时态不手动设置）。
4. 删除站点连带软删其授权记录（事务内）；请求记录为流水保留不删（site 名显示兜底）。
5. PHP 7.2 语法 + ES5；CSRF 走 layout 已有 `window._csrfToken`；分页沿用 download 视图
   的 `http_build_query` 链接模式。

---

### 2026-09-28 —— P-24 状态口径冲突按方案A闭环（用户确认"按建议处理"）

- **代码**：`ApplicationService::normalizeAppStatus()`（published/off/audit →
  online/offline/pending，规范值透传，未知返回 null）+ `toggleStatus()` 白名单兜底；
  `DeveloperController::publishApp` 入参归一（未传默认 online=原 published 语义，
  未知值 code=1 拒绝并列出允许值）。
- **数据**：幂等迁移 `2026_09_28_000001_normalize_cloud_application_status_values`
  （WHERE 守卫，down() 空操作防有损回滚），本地执行后 25 行全 online、历史值清零。
- **版本**：manifest 1.0.6→1.0.7、2026092002→2026092801（升级链路自动执行迁移）。
- **文档/测试**：API接口文档 publishApp 段改写（兼容映射说明）；api-verify B8 传旧值
  published 断言落库 online；管理端 index 移除历史值兼容标签。
- **验证**：php -l ×3 + Blade 编译 + api-verify **78 PASS / 0 FAIL**（新增 1 用例）；
  浏览器复查列表 20 行全为规范标签「已上架」。
- 决策记录：外部消费方若依赖返回值 `status==='published'` 会受影响——用户确认按纯
  归一执行，不做返回值兼容层。

---

### 2026-09-28 —— APP-01~06 连续切片执行完成（用户指令"每片一提交"）

**提交链**（qingcloud 仓库 dev-fei）：144b985（APP-01）→ e5e91da（APP-02）→ cda8f91
（APP-03）→ 809c85b（APP-04）→ 2b45bf7（APP-06）→ 737fea3（P-24 走查补充）。APP-05
无问题闭合无改动。问题台账 P-01~P-24 全部登记于 PROBLEMS.md。

**每片验证**：`php -l` + `php artisan view:cache`（Blade 编译）+ api-verify 全量回归，
六次均 77 PASS / 0 FAIL。

**浏览器端到端走查**（登录链路：TcVXTaTI → /login/1 → /console/account/1）：
- 应用列表：24 条真实数据、动态分类下拉、真分页 1/2 页、行操作/批量按钮就位 ✅
- 上架操作端到端：confirm → POST toggle → 刷新后状态徽章正确翻转 ✅（wurl shim+CSRF 链路验证）
- 应用分类：树形加载、应用数实算生效（人工智能=24）✅
- 新增应用：表单渲染无报错 ✅（此前 edit 页 $categories 缺失问题已在 APP-01 修复）
- 应用迭代（菜单直达 + 单应用两种模式）：应用列/页头/分页/弹窗选应用均正常 ✅
- 下载记录 / 商品列表 / 商品编辑：渲染与绑定正常 ✅

**走查新发现（P-24）**：存量 status='published'（API publishApp 口径）不在管理端字典；
进一步定位为跨通道双口径冲突——API 写 published/off vs 市场端/客户端只认 online
（客户端硬编码）。管理端已做显示层兼容 + toggle 写 canonical 值；API 侧统一属架构
决策，已登记 PROBLEMS P-24 并在 TASK.md 留建议方案，**待用户确认后另立切片**。

**工具坑固化**：api-verify.php 默认基址 `https://dev5.qingruyun.com`（远程），容器内
必须 `-e QC_BASE=http://nginx`，否则误报 12-13 FAIL（全是远程旧版本缺 T7+ 端点所致）。

---

### 2026-09-28 —— APP-01~06 连续切片执行：分析与执行方案（用户指令"每片一提交"）

**任务分析**（勘察范围：ApplicationController 599 行、Application/Version/Goods 三个
Service、11 个模型、8 个视图、3 张旧表+3 张新表迁移、ScanVersionPackage、框架 web
分发链、layout 布局）：

- 核心结论：**应用菜单组是"半接线"状态**——category/versions/download/goods 的后端
  端点齐备且部分视图真实绑定，但应用列表整页静态原型、应用的新增/编辑/删除/上下架
  **完全没有后端端点**、版本与商品两组视图存在系统性绑定缺陷；另发现横切性 P0：
  布局未定义 JS 版 `wurl()`，四个视图的 AJAX 按钮点击即 ReferenceError。
- 全部 23 项问题（P-01~P-23，含 1 项无问题闭合）与修正方案已登记 PROBLEMS.md，
  级别分布：P0×4 / P1×6 / P2×8 / P3×4 + 无问题闭合 1。

**执行方案**（按切片提交，每片：修正 → api-verify 回归 → git commit dev-fei → 总表登记）：

| 切片 | 修正内容 | 涉及问题 |
| --- | --- | --- |
| APP-01 | 重写 index 视图（真绑定/筛选/分页/批量）；控制器补 toggle/delete 端点与分类传参；**layout 加 JS wurl shim**（横切修复随首片落地） | P-01/02/03 |
| APP-02 | app_count 实算；删除统一服务层事务（子分类提升+应用解绑）；sort 可编辑 | P-07/08/09 |
| APP-03 | create/edit 视图重写修复（字段名统一、真提交、动态弹窗）；新增 save/selectList/userOptions 端点；移除 module_type 编辑项 | P-04/05/06 |
| APP-04 | versions 视图字段名/徽章/回填修复；保存与发布解耦（status 不走 saveVersion）；code 数字校验+重名查重；app_id=0 全量列表+选应用；unpublish 对齐字典 | P-10~16 |
| APP-05 | 审计通过，无问题闭合，无代码改动 | P-23 |
| APP-06 | 周期档 sale_status 缺省不改；deleteGoods 服务层事务；planIdsByOwner 口径修正；logo→icon；goods 分页；SKU/周期档弹窗化+SKU 编辑 | P-17~22 |

**风险与注意**：
1. 新增端点沿用管理端 AJAX 约定 `{code:0/1,msg,data}`（约定 C1，见 PROBLEMS 末尾），
   不做全局响应结构改造。
2. save() 更新时 identifier 不可改（业务约定），create 时强校验唯一性（软删除感知）。
3. 版本状态改为生命周期管理（developing→发布 released），历史已存在 released 数据不受影响。
4. PHP 7.2 兼容：全部使用 7.2 安全语法（无箭头函数/无 8 特性）；JS 使用 ES5。
5. 移除 create/edit 的 module_type 编辑项是保守处理：DB 列 tinyint 默认 1 语义未定义，
   表单原字符串值（web/app/all）写入会产生脏数据；表结构不动，仅表单不再暴露。

---

### 2026-09-28 —— 方向修正：只建立切片，不执行代码（用户澄清）
- 用户澄清："目前只是建立任务……按照每个菜单功能建立切片，后续根据切片执行任务。"
  已取消已派发的审计子代理，qingcloud 代码零改动。
- 重写 TASK.md 为切片规划：31 个切片（每菜单项一片，编号 组-序号，如 APP-01），
  每片映射到控制器方法/服务/模型/视图；执行约定=按切片号驱动，审计+修正+回归+提交登记。
- 执行不另占 QC 编号，伞任务内跟踪；功能缺口另立项。

---


### 2026-09-28 —— 任务创建
- 从模板初始化任务文档，登记至 INDEX.md（编号 QC-015，T12/T13 预留编号顺延为 QC-016/QC-017）。
- 勘察定审计基准：①全部 cloud_* 表无 uniacid 列（全局单实例设计）→ 多平台隔离不审；
  ②服务层为实例注入模式（非 AGENTS.md 的 static 条款）→ 以项目现状为准。
- 审计分组与对象清单：
  - **A 组（仪表盘/应用/站点，菜单 #1-#11）**：web/IndexController、web/ApplicationController、
    web/SiteController；DashboardService、ApplicationService、VersionService、GoodsService、
    SiteService、AuthorizeService、RequestRecordService；Jobs/ScanVersionPackage；
    Models：CloudApplication、CloudApplicationCategory、CloudApplicationDownload、
    CloudApplicationService、CloudApplicationVersion、CloudWebsite、CloudWebsiteAuthorize、
    CloudRequestRecord、CloudConfig；views/dashboard|application|site/（16 视图）
  - **B 组（秘钥/用户，菜单 #12-#20）**：web/SecretKeyController、web/UserController；
    SecretKeyService、CodeService、BundleService、ServiceService、UserService、
    DeveloperService、CustomerService；Models：CloudSecretKey、CloudCode、CloudCodeRecord、
    CloudBundle、CloudUser、CloudUserLog、CloudDeveloper、CloudCustomer；
    views/secret_key|user/（11 视图）
  - **C 组（工单/团队/销售/系统，菜单 #21-#31）**：web/WorkOrderController、web/TeamController、
    web/SalesController、web/SystemController；WorkOrderService、TeamService、OrderService、
    InvoiceService、SaleLeadService、ConfigService；Models：CloudWorkOrder、CloudWorkCategory、
    CloudWorkLog、CloudWorkReport、CloudTeam、CloudTeamMember、CloudTeamTask、CloudTeamTaskLog、
    CloudTeamAsset、CloudOrder、CloudUserFlow、CloudInvoiceRecord、CloudInvoiceTitle、
    CloudSaleLead、CloudSystemLog；views/work_order|team|sales|system/（16 视图）
- 下一步：派发三批并行审计子代理 → 复核问题清单 → 修正。
  （**作废更正**：同日用户澄清后未派发/已取消，见上方"方向修正"条目。）
