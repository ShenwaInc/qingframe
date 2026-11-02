# [QC-015] 菜单审计任务切片规划与逐片执行（31 切片）

- **任务ID**：QC-015
- **状态**：已完成 <!-- 2026-09-29 DAS-01 收官，31/31 片全部执行完毕 -->
- **创建日期**：2026-09-28
- **完成日期**：2026-09-29
- **关联任务**：QC-003（菜单功能核验，本任务是其"实现质量审计"延伸）、QC-005（基线走查）

## 背景与目标

用户指令（2026-09-28）："qingcloud 根据菜单建立审计任务，审计需要参与功能的修正。"
同日澄清："目前只是建立任务……我需要的是建立任务，可以按照每个菜单功能建立切片，
后续根据切片执行任务。"

**任务定位**：按管理端 31 个菜单功能建立审计切片（每菜单项一片），本任务只做规划
（不执行代码）；后续用户按切片号（如"执行 APP-01"）驱动逐片执行——每片执行 = 审计
该菜单功能的实现质量 + 修正确认的问题 + 回归验证 + 提交登记。

## 范围

- **涉及**：`addons/qingcloud/` 管理端 9 组菜单对应的 web 控制器（8 个）、关联 Service、
  Models、`views/{dashboard,application,site,secret_key,user,work_order,team,sales,system}/`。
- **不涉及**：框架文件；多平台 uniacid 隔离改造（数据表为全局单实例设计、无 uniacid 列，
  属架构决策）；新功能需求（审计中发现的功能缺口登记 ROADMAP，不在片内扩scope）。

## 审计基准（每片执行时统一适用）

1. **功能正确性**：状态机、边界条件、空值链、分页参数、日期时区、类型混淆、逻辑错误
2. **安全**：SQL 注入（orderBy/raw 接用户输入）、XSS（`{!! !!}`）、CSRF（`@csrf`）、
   越权（user_id/developer_id 归属校验）、批量赋值、文件上传校验
3. **数据一致性**：多表写入缺事务、状态与流水不同步
4. **规范**（AGENTS.md 自检清单）：控制器继承/依赖注入/统一响应 `message()`/无超全局/
   exit 前 `session()->save()`；模型 `$fillable`/`$casts`；原生 SQL `tablename()`；
   视图 Blade 化/`app_asset()` 引用
5. **PHP 7.2 兼容**（禁 PHP 8 语法）

> 勘察定案（2026-09-28）：
> - 全部 `cloud_*` 表无 uniacid 列 → 多平台隔离不审；
> - 服务层为实例注入模式（非 AGENTS.md "final+static" 条款，历史演进）→ 以现状为准不报。

## 切片总表（31 片，状态：待执行 / 进行中 / 已完成 / 无问题闭合）

> 执行约定：用户点名切片号 → 按该片范围审计 → 问题记 PROBLEMS.md → 修正 →
> api-verify 回归（基线 77 PASS/0 FAIL）→ 提交 dev-fei → 本表登记执行记录。
> 切片执行不另占 QC 编号（本伞任务内跟踪）；若片内发现需独立立项的功能缺口，另建 QC 任务。

| 切片号 | 菜单项（组） | 路由 do | 审计范围（控制器方法 + 服务 + 模型 + 视图） | 状态 | 执行记录 |
| --- | --- | --- | --- | :---: | --- |
| DAS-01 | 仪表盘 | main | IndexController::index/main/salesTrend；DashboardService；views/dashboard/index | 已完成 | 2026-09-29：整页 500 修复（authorizes→authorizations，P-149/P0）+ 工单九态字典对齐（待处理 0→53，P-150）+ 图表 product_type 字典对齐与周期按钮接线（P-151/155）+ 成员 type 口径对齐（P-152，P-104 跨片闭环）+ 卡片 trend 实算（P-153/154）+ 缓存键模块前缀（P-156，P-146 跨片闭环）+ 死 URL 变量精简（P-157）。提交 839ef64 |
| APP-01 | 应用列表 | application | ApplicationController::main/index/edit；ApplicationService；CloudApplication、CloudApplicationCategory；views/application/index、edit | 已完成 | 2026-09-28：整页静态原型改真数据绑定（P-01）；补 toggle/delete 端点（P-02）；layout JS wurl shim 横切修复（P-03）；历史状态值字典兼容（P-24）。提交 144b985 + 737fea3 |
| APP-02 | 应用分类 | application/category | category/categoryList/categorySave/categoryDelete；views/application/category | 已完成 | 2026-09-28：app_count 实算（P-07）；删除统一服务层事务+应用解绑（P-08）；sort 可编辑（P-09）。提交 e5e91da |
| APP-03 | 新增应用 | application/create | create（含保存逻辑）；views/application/create | 已完成 | 2026-09-28：新增 save/selectList/userOptions 端点打通保存链路（P-04）；弹窗假数据改动态加载、枚举值统一（P-05）；edit 视图提交修复+移除 module_type 脏值项（P-06）。提交 cda8f91 |
| APP-04 | 应用迭代 | application/versions | versions/saveVersion/publishVersion/deleteVersion；VersionService；Jobs/ScanVersionPackage；CloudApplicationVersion；views/application/versions | 已完成 | 2026-09-28：字段名错位/徽章渲染/编辑回填修复（P-10/11/12）；保存与发布解耦堵发布旁路（P-13）；code 校验+重名查重（P-14）；菜单直达全量列表+选应用+分页（P-15）；unpublish 对齐字典（P-16）。提交 809c85b |
| APP-05 | 下载记录 | application/download | download；CloudApplicationDownload；views/application/download | 无问题闭合 | 2026-09-28：视图绑定/筛选/分页/空值兜底均正确，无代码改动（P-23） |
| APP-06 | 商品管理 | application/goods | goods/goodsEdit/publishGoods/saveGoods/saveGoodsSku/deleteGoodsSku/saveGoodsPlan/deleteGoodsPlan/deleteGoods/toggleGoodsStatus；GoodsService；CloudGoods/Sku/Plan；views/application/goods、goods_edit | 已完成 | 2026-09-28：周期档 sale_status 缺省不改（P-17）；deleteGoods 服务层事务（P-18）；planIdsByOwner 口径修正（P-19）；logo→icon（P-20）；列表分页（P-21）；SKU/周期档弹窗化+SKU 编辑（P-22）。提交 2b45bf7 |
| SITE-01 | 站点列表 | site | main/index/edit/save/update/delete；SiteService；CloudWebsite；views/site/index、edit | 已完成 | 2026-09-28：筛选表单/行操作/批量接线+toggle端点（P-25/26/32）；urls 读取accessor+服务层归一（P-27/29）；user列实绑（P-28）；分页+日期格式（P-30）；删除事务连带授权（P-31）。提交 9f47765 |
| SITE-02 | 新增站点 | site/create | create；views/site/create | 已完成 | 2026-09-28：create/edit 表单真提交+type判断修正（P-33）；identifier 选填+格式/唯一查重（P-34）；save/update 必填/存在性/白名单校验（P-35）；edit 补字段防静默清空（P-36）；expire_at 回填格式（P-37）；用户弹窗排除 banned+返回入口（P-38）。提交 b0c950e |
| SITE-03 | 站点授权 | site/authorizeList | authorizeList/authorizeCreate/authorizeSave/authorizeEdit/authorizeDelete；AuthorizeService；CloudWebsiteAuthorize；views/site/authorize、authorize_create | 已完成 | 2026-09-28：创建补 version_id 修复 SQL 失败（P-39，tinker 实测）；application/site 对象输出 500（P-40）；编辑弹窗/撤销/删除接线（P-41）；pending 徽章+过期运行时态+状态白名单（P-42）；保存校验+菜单直达全量模式（P-43）；授权码结果弹窗+跳转上下文（P-44）；分页+日期格式（P-45）。提交 3b161e3 |
| SITE-04 | 请求记录 | site/requestLog | requestLog；RequestRecordService；CloudRequestRecord；views/site/request_log | 已完成 | 2026-09-28：site 对象输出 500（P-46）；筛选表单接线+移除不存在列 application_id 幽灵筛选（P-47）；分页+status_code 空值灰色（P-48）。提交 d1f6496 |
| KEY-01 | Secret Key管理 | secretKey | main/index/create/save/edit/delete/refresh；SecretKeyService；CloudSecretKey；views/secret_key/index、create | 已完成 | 2026-09-28：密钥明文入库修复（恒加密+secret_key varchar(64)列宽漂移迁移+去密文唯一索引，manifest 1.0.8）；行操作接线（toggle端点/编辑弹窗/刷新结果弹窗/删除）；服务层列名错位对齐（update/verify/consumeQuota）；refresh 继承原配置；筛选/分页/用户列实绑。提交 e9ee01c（P-49~P-58） |
| KEY-02 | 额度套餐 | secretKey/bundle | bundle/bundleSave/bundleDelete；BundleService、ServiceService；CloudBundle、CloudApplicationService；views/secret_key/bundle | 已完成 | 2026-09-28：新增/编辑页内弹窗（data-*回填）+保存/删除接线（P-59）；bundleSave 必填/金额/白名单校验、空串→null（P-60）；卡片描述+分页（P-61）。提交 aeef9e6 |
| KEY-03 | 卡密管理 | secretKey/code | code/codeCreate/codeGenerate；CodeService；CloudCode；views/secret_key/code、code_create | 已完成 | 2026-09-28：生成表单字段名对齐+真提交、codeGenerate 数量/类型/目标校验、expire_at 落库（P-62）；筛选接线+字典补 goods/voided（P-63）；codeVoid 端点+撤销接线（P-64）；目标列按 type 解析+删错误关系（P-65）；user 实绑（P-66）；batchCreate 事务+分页（P-67）；ES5 化（P-68）。提交 c5a8f93 |
| KEY-04 | 使用记录 | secretKey/codeRecord | codeRecord；CodeService；CloudCodeRecord；views/secret_key/code_record | 已完成 | 2026-09-28：key_id_or_code_id 字段名错位修正+分页+时间格式（P-69/70）。提交 d57ff48 |
| USR-01 | 用户管理 | user | index/detail/toggleBan；UserService；CloudUser；views/user/index、detail | 已完成 | 2026-09-28：列表/详情字段系统性错位对齐（P-71/72）；toggleBan action 白名单+expire_at 归一（P-73）；建表迁移 060026 表名笔误修正 cloud_user→cloud_users 修复全新安装链路（P-74）。提交 1ab4516 |
| USR-02 | 开发者管理 | user/developer | developer/developerAudit；DeveloperService；CloudDeveloper；views/user/developer | 已完成 | 2026-09-28：user 关系对象 echo 致用户整行 JSON（含 api_token）泄露修复（P-75/P0）；审核弹窗接线+状态白名单+仅 pending 可审守卫（P-76）；cert_data 三处写入链双重编码修复（P-86）；字典/筛选/分页（P-77）。提交 8d87088 |
| USR-03 | 客户池 | user/customer | customer/customerSave/customerAssign；CustomerService；CloudCustomer；views/user/customer | 已完成 | 2026-09-28：整页静态原型重写（真绑定/新增编辑弹窗/分配弹窗/staff 空态兜底/分页，P-78/P0）；员工ID误写 user_id 语义修正统一写 staff_id+必填/存在性校验+补 landline（P-79）；keyword 闭包+移除幽灵列（P-80）。提交 993ca75 |
| USR-04 | 操作记录 | user/log | log；CloudUserLog；views/user/log | 已完成 | 2026-09-28：整页静态原型重写（真绑定/用户实绑/detail JSON 解析/action 字典/筛选/分页，P-81）；log 补 user_id 筛选修复详情页死链（P-82）。提交 8b9f49e |
| USR-05 | 购买记录 | user/order | order/orderExport（CSV）；CloudOrder；views/user/order | 已完成 | 2026-09-28：筛选表单/分页/时间格式/product_type 字典（P-83）；order/orderExport 补 user_id 筛选（P-84）；CSV 公式注入防护（P-85）。提交 afe46b3 |
| WO-01 | 工单列表 | workOrder | index/detail/assign/report/close/verify/completeProcess/notifyCustomer/transition/reply/log/main；WorkOrderService；CloudWorkOrder、CloudWorkLog、CloudWorkReport；views/work_order/index、detail、log | 已完成 | 2026-09-28：user/category/executor 关系对象 echo 泄露修复（P-87，P0）；addLog remark→note 备注全量丢失修复（P-88，P0，api/app 共享）；AJAX code 判定改 type（P-89）；列表筛选/分页接线（P-90）；status_map 双源统一（P-91）；detail/log 字段错位对齐+action 字典（P-92）；transition 状态白名单（P-93）；close 重复守卫+detail 操作按钮组（P-94）；执行人存在性+回复归属运营（P-95）。提交 4868af7 |
| WO-02 | 工单分类 | workOrder/category | category/categorySave/categoryDelete；CloudWorkCategory；views/work_order/category | 已完成 | 2026-09-28：整页静态原型重写（真绑定/弹窗/回填/删除接线，P-96）；category() 死代码 $departments 移除（P-97）；categorySave 全链校验（必填/白名单/自引用/存在性，P-98）；工单数 withCount 实算+workOrders 关系（P-99）。提交 cf0f5a1 |
| TEAM-01 | 部门管理 | team | main/index/save/delete；TeamService；CloudTeam；views/team/index | 已完成 | 2026-09-28：整页静态原型重写（真绑定/人员数单查询实算/弹窗/删除接线，P-100）；save 全链校验（必填/长度/父级顶级存在/非自引用）+两层树自洽（P-101）。提交见 git log |
| TEAM-02 | 人员管理 | team/member | member/memberSave/memberDelete；CloudTeamMember；views/team/member | 已完成 | 2026-09-28：整页静态原型重写（真绑定/筛选表单/弹窗回填/用户绑定弹窗/分页，P-102）；members() 补 keyword+type 筛选（P-103）；memberSave 全链校验+type 字典归一 comprehensive/dev/staff（P-104）；removeMember 活跃事项守卫（P-105）。提交见 git log |
| TEAM-03 | 事项管理 | team/task | task/taskSave/taskProgress/taskTransfer/taskDelete/taskLog；CloudTeamTask、CloudTeamTaskLog；views/team/task、task_log | 已完成 | 2026-09-28：addTaskLog 列名错位 operator_id/note 修复（6 行存量双列 NULL，P-106/P0）+ operator 关系对象 echo 泄露隐患同片修复（P-107/P0）；AJAX type 判定（P-108）；taskSave/taskDelete/taskLog 端点补视图入口（P-109）；taskSave 全链校验+transferred 只读守卫+progress clamp（P-110）；updateTask 变更流水 after_data（P-111）；服务层全量事务化（P-112）；taskDelete 下沉+日志清理（P-113）；keyword 筛选+分页（P-114）；软删成员解析（P-115）；transferTask 时间归一修复 Carbon Data missing（P-116，执行中新发现）。提交见 git log |
| TEAM-04 | 资产管理 | team/asset | asset/assetSave/assetDelete；CloudTeamAsset；views/team/asset | 已完成 | 2026-09-28：整页静态原型重写（真绑定/负责人昵称实绑/弹窗回填/负责人弹窗/分页，P-117）；assetSave 字典归一 physical|virtual + available|in_use|scrapped 对齐表默认+全链校验+owner 存在性（P-118）。提交见 git log |
| SAL-01 | 订单管理 | sales | main/index/refund/orderDetail/markInvoiced/uploadInvoice；OrderService；CloudOrder、CloudUserFlow；views/sales/index、order | 已完成 | 2026-09-28：orderDetail 模型整行 JSON 泄露 api_token 改白名单+escapeHtml（P-119）；详情/退款 id/order_sn 错位双链路断裂修复（P-120）；销售概览假数据全量实算（P-121）；裸 json 改统一响应+type 判定（P-122）；订单列表孤儿页补入口（P-123）；筛选/分页/假列/时间格式（P-124）；flow.type 注释漂移登记（P-125）。提交 0f06049 |
| SAL-02 | 商机管理 | sales/lead | lead/leadSave/leadTransition/saveLead/deleteLead/transitionLead；SaleLeadService；CloudSaleLead；views/sales/lead | 已完成 | 2026-09-28：staff 下拉 echo 模型对象渲染整行 JSON 改 id/name 实绑（P-126）；编辑回填三连错位（DOM 文本取值/select 回填昵称/状态不回填）改 data-* 全字段回填+补 description 表单字段（P-127）；validateLead 全链校验+leadSave 部分更新语义（P-128）；推进按钮定案赢单语义+终态隐藏（P-129）；deleteLead 统一响应/筛选/分页/时间格式（P-130）。提交 24ad931 |
| SAL-03 | 发票管理 | sales/invoice | invoice/invoiceTitle/invoiceRecord/invoiceDo/invoiceUpload/deleteInvoiceTitle；InvoiceService；CloudInvoiceTitle、CloudInvoiceRecord；views/sales/invoice_title、invoice_record | 已完成 | 2026-09-28：invoice_title user 关系对象 echo api_token 全量泄露（35 行）改昵称实绑（P-131）；invoice_record 不存在列+title 关系整行 JSON 改 order.user/title_name 实绑（P-132）；上传按钮状态字典错位永不显示修正（P-133）；invoiceDo 收 invoice_no 落库+complete 状态守卫（P-134）；uploadInvoice 协议错位 100% 失败改真文件上传四重校验（P-135）；建表迁移 060100 order_sn 漂移修 order_id（P-136）；抬头编辑死按钮接线 invoiceTitleSave+deleteInvoiceTitle 统一响应（P-137）；筛选/分页/时间格式（P-138）；public/storage 软链失效登记待授权（P-139）。提交 a70f73e |
| SYS-01 | 参数设置 | system | main/index/save/settings/settingsSave/saveConfig/saveSettings/clearCache；ConfigService；CloudConfig；views/system/config、settings | 已完成 | 2026-09-28：cloud_config 被 api 短信链路当运行时 KV（明文 OTP）且列表无排除致管理端明文暴露验证码（P-140，P0）改 all() 前缀排除+keyword；settingsSave 复选框无法关闭改 boolean 归一（P-142）+数值/邮箱校验+SETTING_KEYS 常量（P-141 同片）；基本设置无菜单入口补 MenuService 项（P-143）；set() description 防覆盖清空（P-144）；config 视图重写（新增入口/data-* 回填/分页/键格式列宽守卫/清除缓存接线/type 判定，P-145/146/141）。提交 583a331 |
| SYS-02 | 系统日志 | system/log | log；CloudSystemLog；views/system/log | 已完成 | 2026-09-28：log 视图 user 列关系名渲染改昵称实绑（0=系统/幽灵#id 已注销兜底，P-148）+GET 表单 name 化+分页+时间格式化+level 白名单；cloud_system_log 全库无写入方登记 ROADMAP（P-147 遗留）。提交 9077139 |

**汇总**：31 片全部完成（2026-09-29 DAS-01 收官）——已完成 30 片 / 无问题闭合 1 片（APP-05）：应用 6 ✅、站点 4 ✅、秘钥 4 ✅、用户 5 ✅、工单 2 ✅、团队 4 ✅、销售 3 ✅、系统 2 ✅、仪表盘 1 ✅。两项跨片待办（member.type 统计口径、clearCache 缓存键前缀）均随 DAS-01 闭环。

## DAS-01 执行小结（2026-09-29，任务收官片）

- 共修正 9 项问题（P-149~P-157），P0×1 / P1×3 / P2×4 / P3×1，无遗留。
- 提交记录（qingcloud 仓库 dev-fei，每片一提交）：839ef64（DAS-01）。
- 回归：api-verify 全量 78 PASS / 0 FAIL。
- 关键修复：
  - **P0 整页 500**：getRecentSites 引用不存在关系 `authorizes`（实为
    `authorizations`，SITE 组勘察期定名后 DashboardService 未同步）——tinker 实测
    RelationNotFoundException，仪表盘自该提交起即不可用（QC-005 走查"200+模块引用"
    判定对渲染失败不敏感，方法论留痕）；连带 expire_at `(object)` 脏转换与授权应用名
    取错列（授权行自有 name 恒空串）一并修正（应用名改 authorizations.application.name）；
  - **字典漂移三连**（P-24 同型）：工单（pending/processing→九态真实字典，待处理
    卡片 0→53）、订单（图表 service 系列不在字典恒 0→goods/application/bundle 对齐，
    合计线正名）、成员（admin/member→comprehensive/dev/staff，P-104 跨片闭环）——
    三处均为"写侧已归一、仪表盘读侧掉队"，印证跨片字典治理必须包含统计读端；
  - **口径定案**：待处理工单=pending_access/pending_verify/pending_process/processing
    （验收环节与终态不算）；待审批=pending_verify（核查即审批动作）；紧急工单=口径内
    24h 新单；
  - **缓存键定案（P-156，P-146 跨片闭环）**：CacheService::system_key() 依赖框架
    key_all() 硬编码注册表，登记=改框架超出授权 → 模块前缀 `qingcloud:dashboard_*`
    统一 remember/forget（qingcloud 内无其他 Cache 使用方，无兼容负担）；
  - **死按钮接线**：图表周期按钮（近7/30天、本季度）接 salesTrend GET 端点（days
    白名单，message() 统一响应；只读免 CSRF）；主题切换重建图表保持当前周期数据；
  - **trend 治理**：总应用数卡片误挂 $salesTrend（复制粘贴）、总授权站点恒 0 写死
    → 均改累计口径实算；上架/下架按 status 实算（原下架写死 0）。
- 验证：tinker 全量（含缓存前缀落库+clearCache 往返、授权-应用名链路实测「测试应用」）
  + HTTP 登录走查（200/62KB/卡片实算/端点白名单守卫）+ api-verify 78 PASS / 0 FAIL；
  纯只读统计页，零走查数据残留。
- 定案补充：团队成员卡片 0 为正确行为（现库 2 成员均软删）；expire_at 不加 cast 保
  api/app 输出形状（USR-01 定案沿用，读端 substr）；无 schema 变更 → manifest 未提升。

## SYS-01~02 执行小结（2026-09-28）

- 共修正 9 项问题（P-140~P-148，其中 P-147 登记遗留），P0×1 / P1×3 / P2×5。
- 提交记录（qingcloud 仓库 dev-fei，每片一提交）：583a331（SYS-01）→ 9077139
  （SYS-02；log() 控制器改动随 SYS-01 同文件先行入库，SYS-02 提交仅视图）。
- 回归：api-verify 每片后全量跑，均 78 PASS / 0 FAIL（SYS-02 后一次误跑漏带
  `-e QC_BASE=http://nginx` 触发已知远程基址误报 12 FAIL，带基址重跑即恢复）。
- 关键修复：
  - **P0 暴露**：cloud_config 被 api AccountController 用作运行时 KV（sms_code:*
    明文 OTP + sms_sent_at:* 时间戳，实库 98 行 100% 临时键、真实参数 0 行），
    参数配置页明文展示验证码给任意管理员（P-131 同级）——all() 按前缀排除 +
    keyword 筛选；api 短信链路直连模型不受影响；
  - **P1 开关失效**：auto_approve_developer checkbox 未勾选不提交 + 非 null 才写 →
    开启后永久无法关闭，改 boolean() 归一恒写 '1'/'0'，浏览器实测双向闭环；
  - **P1 孤儿页**：基本设置页（settings/settingsSave/saveSettings 全链）无菜单入口
    不可达，MenuService 补「基本设置」；
  - **P1 AJAX 错型第七、八处**（config/settings 两视图 code===0/msg → type/message）；
  - 校验治理：save() key 格式白名单 + description 列宽守卫（strict=false 静默截断
    坑）、settingsSave 数值范围/邮箱格式、set() description 非 null 才写防覆盖清空；
  - SYS-02：log 视图 USR-04 范式重写（昵称实绑三形态/GET 表单 name 化免 JS/分页/
    时间格式化），浏览器实测 api_token 0 次。
- 浏览器/HTTP 端到端走查：参数配置（98 临时键隐去空态/新增弹窗→落库渲染/编辑回填
  3 项→改值落库/坏键名拒绝/keyword 筛选保持/清除缓存 success）、基本设置（8 字段
  渲染/勾选落库 1→回显→取消落库 0/阈值 150 与 abc/分钟 -5/坏邮箱四处守卫）、系统
  日志（临时三行 info+warning+error 渲染：真实用户昵称链详情/系统/幽灵已注销/
  keyword+level 筛选精确/空态）全部通过。
- 走查数据已全部清理（配置 6 行含 TEST_SYS01_UI 与 5 个 settings 键、日志 3 行、
  临时脚本 1 个），零残留；api-verify 种子按惯例保留自管理。
- 定案与遗留：
  - **P-147（登记 ROADMAP）**：cloud_system_log 全库无写入方（框架走 system_logs
    表），管理端操作打点写入链属新功能待立项；本片仅修读端保证未来可展示；
  - 过期短信验证码行永久累积（仅验证成功删除）登记 P3 不修（自动清理属新功能）；
  - settings 八键全库无消费方（write-only），消费方接入属功能缺口登记 ROADMAP；
  - pay_secret 未来接入建议走专门密钥配置页（P-140 附注不修）；
  - DashboardService::clearCache 专属键无 system_key 前缀 → DAS-01 跨片待办；
  - 无 schema 变更 → manifest 版本未提升。

## SAL-01~03 执行小结（2026-09-28）

- 共修正 19 项问题（P-119~P-139，其中 P-139 登记待授权），P0×8 / P1×5 / P2×5 / P3×1
  （P-125 注释漂移 P3 不修、P-139 环境项待授权）。
- 提交记录（qingcloud 仓库 dev-fei，每片一提交）：0f06049（SAL-01）→ 24ad931
  （SAL-02）→ a70f73e（SAL-03）。
- 回归：api-verify 每片后全量跑，均 78 PASS / 0 FAIL。
- 关键修复：
  - **P0 泄露×3**：SAL 组是关系对象 echo 泄露最重的组——invoice_title 页 35 行
    user 整行 JSON（**api_token 全量泄露，单页泄露量全任务之最**）、invoice_record 页
    title 整行（税号/银行账号敏感资料）、orderDetail 接口 user 整行；全部实绑后浏览器
    实测 api_token 出现 0 次（P-75 同型累计第六处）；
  - **P0 功能断裂×5**：order 页详情/退款（id vs order_sn）、invoiceDo 发票号丢弃、
    uploadInvoice 协议错位（URL 字符串 vs file）、上传按钮状态字典（invoiced vs
    completed）、lead 页编辑回填三连错位（编辑保存静默重置商机状态）；
  - **P0 静态原型×1**：销售概览整页假数据改实算（环比除零防护/排行按 product_name
    分组 SUM/今日订单实查）；
  - **全新安装链路断裂（P-74 同型第二例）**：建表迁移 060100 order_sn 与实库
    order_id 漂移——修正迁移文件（现库不重跑零影响，manifest 不提升）；
  - 校验治理：SaleLeadService::validateLead（create 全量/update 仅校验提交键）、
    InvoiceService::validateTitle/complete 状态守卫、invoiceUpload 四重上传校验；
    leadSave 改 $request->has 部分更新语义（执行中新发现：全量缺省键误触必填）；
  - 交互定案：商机推进按钮定案「赢单」语义（仅 pending 显示，won/lost 终态经编辑
    弹窗改状态）；订单列表孤儿页补销售概览「查看全部订单」入口；抬头编辑接通
    （api/app 均无抬头维护接口，管理端为唯一入口）。
- 浏览器/HTTP 端到端走查：销售概览（实算渲染）、订单列表（筛选 status/keyword/
  分页 5 页/详情弹窗白名单 9 字段/取消 pending→已取消/退款支付服务错误中文反馈）、
  商机（空态/新增/编辑回填 10 项/守卫 7 分支/赢单推进/删除/软删隐藏/筛选）、发票
  （开票+发票号落库/上传 pdf 落盘+四重校验/exe 拒绝/重复上传守卫/抬头编辑回填+
  保存/keyword 筛选/删除）全部通过。
- 走查数据已全部清理（订单 1、商机 3 含软删、开票记录 1、抬头 2 含软删、上传文件
  1），零残留；api-verify 种子（INV 系列订单/抬头/记录）按惯例保留由脚本自管理。
- 定案与遗留：
  - **P-139（待用户授权）**：public/storage 软链指向失效旧路径（wwwroot/qingframe），
    发票文件下载链接 404——属框架 public/ 软链，超出「public/addons/ 软链修复」授权
    范围，待授权后 `php artisan storage:link` 重建（Windows 需管理员）；
  - cloud_user_flow.type 迁移注释与实际写入词汇（withdraw/purchase/refund）不一致，
    仅为注释漂移不发 alter（P-125），下次该表自然变更时顺带修正；
  - 订单「支付方式」列移除（cloud_order 无该列，支付方式记录在 user_flow 流水备注）；
  - 无 schema 变更于现库 → manifest 版本未提升。

## TEAM-01~04 执行小结（2026-09-28）

- 共修正 17 项问题（P-100~P-118，其中 P-116 为执行中新发现），P0×3 / P1×5 / P2×8 / P3×1。
- 提交记录（qingcloud 仓库 dev-fei，每片一提交）：eb04432（TEAM-01）→ a82aa16
  （TEAM-02）→ 3342ae3（TEAM-03）→ e26dc1b（TEAM-04）。
- 回归：api-verify 每片后全量跑，均 78 PASS / 0 FAIL。
- 关键修复：
  - **P0 静态原型×3**：部门/人员/资产三个视图整页写死假数据（真数据完全不可见、
    列为表不存在字段），全部整页重写并接线全部既有端点；
  - **P0 数据丢失**：addTaskLog 写 user_id/remark（实际列 operator_id/note）→ 库内
    6 行存量双列 100% NULL——P-88 同型第三例，TEAM 组累计第 3 处系统性键名错位；
    配套 P0：task_log 视图 echo operator 关系对象（修复写侧后将开始输出
    cloud_users 整行含 api_token），同片改昵称实绑（P-75/P-87 同型第四处）；
  - **执行中新发现 P1**：transferTask 把用户输入时间直接写 datetime cast 列——
    Laravel 6 严格 createFromFormat('Y-m-d H:i:s') 下任何缺秒格式抛 Carbon
    "Data missing"，转结必失败（T10 用完整秒格式验收未暴露）；
  - 字典治理：member.type 四套词汇并存（表默认 comprehensive/控制器 dev/Dashboard
    统计 admin+member/WO dev+staff）→ 写侧归一 comprehensive/dev/staff；asset
    type/status 默认值与表默认错位 → physical/virtual + available/in_use/scrapped；
  - 一致性：服务层五方法事务化；updateTask 补变更流水（after_data 首次有写入方）；
    deleteTask 下沉清孤儿日志；completed ⇔ progress=100 双向联动；removeMember
    活跃事项守卫；部门 save 防三层不可见节点（parent 仅允许顶级）。
- 浏览器端到端走查：部门（新增顶级/子部门预选/树形缩进/编辑回填/删除守卫 4 分支）、
  人员（新增选人绑定/编辑回填 10 项/keyword+type 筛选/活跃事项删除守卫）、事项
  （列表 10 行种子渲染/已移除标记/转结链路/日志页运营归属+action 字典+note/删除
  零孤儿/keyword 筛选）、资产（新增选人/编辑回填 7 项/守卫 4 分支）全通过。
- 走查数据已全部清理（部门 3、成员 1、任务 2+日志 5、资产 1；孤儿日志实测 0 行）；
  T10 种子任务 10 行按惯例保留。
- 定案补充：
  - task_log.operator_id=0 表示运营（全部写入方均为管理端）；存量 6 行 NULL 展示
    '-'（note 内容从未落库不可恢复，不做假回填）；
  - removeMember 仅守卫本模块活跃事项；USR-03 客户 staff_id、SAL-02 商机负责人等
    跨模块引用删除后走各页既有 '#' 兜底展示（分配时各自有存在性校验）；
  - **跨片待办（DAS-01）**：DashboardService 按 type='admin'/'member' 统计团队人员
    的口径与归一后字典（comprehensive/dev/staff）不一致（现库恒 0），DAS-01 执行时
    须对齐；
  - 无 schema 变更 → manifest 版本未提升。

## WO-01~02 执行小结（2026-09-28）

- 共修正 13 项问题（P-87~P-99），其中 P0×2 / P1×3 / P2×7 / P3×1。
- 提交记录（qingcloud 仓库 dev-fei，每片一提交）：4868af7（WO-01）→ cf0f5a1（WO-02）。
- 回归：api-verify 每片后全量跑，均 78 PASS / 0 FAIL。
- 关键修复：
  - **P0 泄露**：工单是列表页关系对象 echo 泄露的重灾区——index 每行输出提交人
    （cloud_users 含 api_token）+分类两段整行 JSON，detail 再叠 executor（成员整行）；
    全部改昵称/名称实绑后实测 api_token 出现 0 次（P-75 同型第三处，视图 echo 关系对象
    已成系统性模式：APP/SITE/USR/WO 四组均有）；
  - **P0 数据丢失**：addLog 写 'remark' 键（列名实为 note）→ 77 行存量日志备注全 NULL，
    api/app/web 三端共享服务层单点修复；与 KEY-01 服务层列名错位同型（"服务层写的键
    不在 fillable"第二例）；
  - 管理端回复归属定案：user_id=0 表示运营（库内 37 行历史反馈全为用户端写入
    user_id>0，无冲突），用户端展示按 user_id==创建人比对区分「我/客服」天然兼容；
  - 状态机治理：STATUSES 常量白名单（transition 入口）+ close 重复关闭守卫 +
    verify/completeProcess 手动执行人存在性校验（自动调度 0 成员守卫既有）；
  - detail 页补状态条件操作按钮组（原 close/verify 端点在视图无调用方）。
- 浏览器端到端走查：列表（筛选 status/keyword 精确、分类下拉、分页 3 页、徽章、
  pending_verify 待核查行按钮渲染）、详情（字段/字典/时间、api_token=0）、回复链路
  （运营归属落库+展示「运营」）、关闭（备注落库+按钮隐匿+回复表单隐藏）、transition
  合法流转+日志页（操作人实绑/备注展示）、分类页（新增子分类全字段/编辑回填 8 项+
  自身禁选/6 守卫分支/在用删除守卫/真删清理）全部通过。
- 走查数据已全部清理（回复/日志/分类 3 行真删，工单 43/44 状态还原 pending_access）；
  api-verify 新增 2 工单（id 45/46 为 E 组自管理种子）按惯例保留。
- 定案补充：cloud_work_log 的 before_data/after_data 两列全库无写入方（log 视图保留
  读端兜底展示，写入侧未来接入自动生效）；handler_type 白名单 dev/staff 为 UI 自洽
  最小枚举（全库无消费方，app 端提交工单不传该字段）；分类部门下拉用 cloud_team
  （团队组 TEAM 未审计，0 行空态兜底已就位）。

## USR-01~05 执行小结（2026-09-28）

- 共修正 16 项问题（P-71~P-86，其中 P-86 为执行中新发现），P0×2 / P1×7 / P2×6 / P3×1。
- 提交记录（qingcloud 仓库 dev-fei，每片一提交）：1ab4516（USR-01）→ 8d87088
  （USR-02）→ 993ca75（USR-03）→ 8b9f49e（USR-04）→ afe46b3（USR-05）。
- 回归：api-verify 每片后全量跑，均 78 PASS / 0 FAIL。
- 关键修复：
  - **P0 泄露**：developer 列表 `{{ $item['user'] }}` 把 eager load 的 CloudUser 模型
    对象 echo（`__toString`=toJson），直接输出用户整行 JSON（**含 api_token 明文**），
    改昵称实绑后浏览器实测 body 中 api_token 出现次数为 0；
  - **P0 静态原型**：客户池整页无循环写死两行假数据（真数据完全不可见）、操作记录
    整页写死三行假数据——两页均整页重写并接线全部既有端点；
  - **数据污染**：customerSave/customerAssign 把员工（team_member.id）写入
    cloud_customer.user_id（绑定平台用户语义）——0 行存量+唯一写入口，定案两端点
    统一写 staff_id（跟进负责人），transfer 同步，user_id 绑定语义保留；
  - **全新安装链路断裂**：060026 建表迁移写 `cloud_user`，与模型/两个后续 alter 迁移/
    实际库 `cloud_users` 均不一致，新环境装到 09_16 alter 必失败——修正迁移文件
    表名笔误（已执行环境迁移记录不重跑，零影响）；
  - **cert_data 双重编码**（执行中发现，P-86）：模型 array cast 下三处写入链手动
    json_encode → 库内存"JSON 字符串的 JSON 字符串"，读取端单次 decode 只得字符串；
    review()/save() 归一 + api/app 两个 register 直传数组；实测审核后
    JSON_TYPE=OBJECT 且 review_remark 可 JSON_EXTRACT。
- 定案补充：
  - cloud_users 不加 login_at/ban_expire_at 的 datetime cast——api 端 profile
    `$user->toArray()` 直出，加 cast 会把日期序列化成 ISO 格式改变 API 输出形状，
    改为视图层 substr 格式化（P-27 同款读端处理定案）；
  - detail 页"查看全部"（order/log?user_id=x）原为语义死链，order()/orderExport()/
    log() 已补 user_id 精确筛选，导出链接同步携带；
  - 用户创建/编辑不设管理端入口：用户走 ucenter 注册（serv('ucenter')），管理端无
    创建服务，index 原"新增用户/编辑"死按钮移除不做假入口。
- 浏览器端到端走查：用户列表（筛选/分页/封禁→已封禁→解封双向 + 行按钮 JS 链路）、
  详情页（字段/开发者卡字典/查看全部链接）、开发者审核弹窗（拒绝+备注 → 落库
  rejected + review_remark，pending 数 20→19）、客户池（新增弹窗落库 + data-* 回填
  属性齐备 + 分配弹窗空态"请选择负责人"守卫）、操作记录（register 筛选 + detail JSON
  解析 "uid: 94, phone: …"）、购买记录（paid 筛选/导出链接携带条件）全部通过；
  CSV 导出实测（BOM/中文表头/user_id+pay_status 双筛选/`=calc_test` 值
  `'` 前缀防护生效）。走查产生的测试数据（用户 1、开发者 1、客户 1）已全部真删清理；
  库中另有 api-verify 历轮回归自建的用户/开发者种子行，按惯例保留由脚本自管理。
- 走查工具坑（沿用 SITE 组固化）：IAB 对管理端 locator.click 易超时，统一页面内
  `evaluate(() => { window.confirm/prompt/alert 覆盖; el.click(); })` + 刷新后查 DOM；
  Git Bash curl `--data` 中文会以 GBK 发送致服务端 Malformed UTF-8（框架日志层报错），
  HTTP 层实测一律用 ASCII 值，中文渲染验证走浏览器。

## KEY-01~04 执行小结（2026-09-28）

- 共修正 22 项问题（P-49~P-70），其中 P0×4 / P1×10 / P2×6 / P3×2。
- 提交记录（qingcloud 仓库 dev-fei，每片一提交）：e9ee01c（KEY-01）→ aeef9e6
  （KEY-02）→ c5a8f93（KEY-03）→ d57ff48（KEY-04）→ 3792581（走查补充：类型切换
  目标下拉选中修复 + edit/toggle 缺失的 CloudSecretKey use 导入）。
- 回归：api-verify 每片后全量跑，均 78 PASS / 0 FAIL。
- 关键修复：**管理端创建的 SecretKey 明文入库**（create() 仅在密钥对为空时才加密，
  save/refresh 都显式传明文 → 跳过加密 → verify() 解密必然失败，P-49/P0）；配套发现
  **实际库 secret_key 列为 varchar(64)**（与迁移 text 定义漂移，历史建库遗留），
  密文 280 字符被非严格会话静默截断——新增迁移 2026_09_28_000002 对齐 text + 去密文
  唯一索引，manifest 1.0.8/2026092802（P-49 配套，功能实测 create→verify→rotate 全通）。
- 服务层系统性列名错位：update 允许字段 qps_limit/quota_remaining/domain_whitelist
  均为不存在列（真实列 qps/remain_quota/white_domains），edit 端点静默只更新
  expire_at；verify/consumeQuota 同错（P-51）。
- 卡密组：code_create 表单与 codeGenerate 字段名三方错位（quantity/code_type/
  app_ 前缀 → count/type/target_id 恒 0，即便接上也生成脏数据，P-62）；类型字典补
  goods（T9 引入，库内存量全是该类型）与 voided（void 写值）；目标列删除指向
  CloudWorkOrder 的错误关系，按 type 分组解析 application/bundle/goods 名（P-65）。
- 浏览器端到端走查：新增秘钥（结果弹窗展示密钥+密文落库）/编辑弹窗（回填+保存）/
  禁用启用双向/刷新轮换（旧 revoked+新 key 继承 user/额度重置/qps/白名单）/删除
  软删；套餐新增/编辑回填/删除；卡密类型切换/生成校验/作废守卫；codeRecord 字段
  绑定。走查数据已全部真删/软删清理。
- 走查新发现并修复：SecretKeyController edit/toggle 直接引用 CloudSecretKey 缺
  use 导入（Class not found，HTTP 层首先暴露）；code_create 类型切换后目标下拉
  选中项不恢复（改总是选中对应分组首项）。
- 定案补充：框架 config/database.php `'strict' => false`——Laravel 会话非严格模式
  下超长写入静默截断（本次 varchar(64) 截断密文即其后果），属框架配置不属本片
  改动范围，特此留痕；cloud_code_record 全库无写入方，KEY-04 为纯只读查看页。

## SITE-01~04 执行小结（2026-09-28）

- 共修正 24 项问题（P-25~P-48），其中 P0×7 / P1×10 / P2×6 / P3×1。
- 提交记录（qingcloud 仓库 dev-fei，每片一提交）：9f47765（SITE-01）→ b0c950e
  （SITE-02）→ 3b161e3（SITE-03）→ d1f6496（SITE-04）。
- 回归：api-verify 每片后全量跑，均 78 PASS / 0 FAIL。
- 关键修复：授权创建缺 version_id 在严格模式下必然 SQL 失败（P-39，管理端为
  授权唯一创建入口）；两处 eager load 关系对象直接输出的页面级 500（P-40/P-46）；
  urls JSON 列管理端写入口径归一（P-29，杜绝 "Array" 脏数据）+ 读取 accessor
  （P-27）；编辑链路静默清空/改写字段（P-36）。
- 浏览器端到端走查：列表筛选/分页/toggle 双向/新增/编辑保存/授权创建（授权码
  结果弹窗）/授权编辑弹窗全链路验证通过（见 PROGRESS 2026-09-28 SITE 条目）。
- 定案补充：CloudWebsite 只加 urls 读取 accessor 不加写入 cast（避免双重编码
  破坏 api/app 调用方）；request 记录移除 application_id 幽灵筛选（表无该列）。

## APP-01~06 执行小结（2026-09-28）

- 共修正 24 项问题（P-01~P-22、P-24；P-23 无问题闭合），其中 P0×4 / P1×6 / P2×9 / P3×5。
- 提交记录（qingcloud 仓库 dev-fei，每片一提交）：144b985（APP-01）→ e5e91da（APP-02）→
  cda8f91（APP-03）→ 809c85b（APP-04）→ 2b45bf7（APP-06）→ 737fea3（P-24 走查补充）。
- 回归：api-verify 每片后全量跑，均 77 PASS / 0 FAIL（容器内需 `-e QC_BASE=http://nginx`，
  脚本默认基址指向远程 dev5，误用会误报 13 FAIL）。
- 浏览器走查：应用组 6 页全部真实渲染 + 上架操作端到端验证通过（见 PROGRESS 2026-09-28 条目）。
- **遗留冲突 P-24 已闭环（2026-09-28 用户确认方案A）**：API 入参归一（历史值
  published/off/audit → online/offline/pending，未知值拒绝）+ 服务层状态白名单 +
  幂等存量归一迁移（25 行全 online）+ manifest 1.0.7 + API 文档更新 + api-verify
  兼容断言（78 PASS / 0 FAIL）+ 管理端历史值标签移除。全库状态字典统一为
  online/offline/pending/draft。

## 验收标准

- [x] 按菜单功能建立 31 个审计切片，范围映射到控制器方法/服务/模型/视图
- [x] 切片逐个执行：审计全覆盖，问题清单入 PROBLEMS.md（APP-01~06：P-01~P-24；SITE-01~04：P-25~P-48；KEY-01~04：P-49~P-70；USR-01~05：P-71~P-86；WO-01~02：P-87~P-99；TEAM-01~04：P-100~P-118；SAL-01~03：P-119~P-139；SYS-01~02：P-140~P-148；DAS-01：P-149~P-157，共 157 项）
- [x] P0/P1 问题修正完成（不修的须记录遗留原因）（全部片内 P0/P1 修正完毕；登记遗留：P-125 注释漂移 P3 下次该表变更顺带修、P-139 环境项待授权、P-147 cloud_system_log 无写入方登记 ROADMAP）
- [x] api-verify 回归 0 FAIL（基线 78 PASS 不回退；APP/SITE/KEY/USR/WO/TEAM/SAL/SYS/DAS 各片均通过）
- [x] 修正提交至 qingcloud 仓库 dev-fei（APP 6 + SITE 4 + KEY 5 + USR 5 + WO 2 + TEAM 4 + SAL 3 + SYS 2 + DAS 1 共 32 提交完成）
- [x] INDEX/ROADMAP 联动更新，任务归档（2026-09-29 归档 archive/2026-09/；跨片待办两项均随 DAS-01 闭环）

## 关联文档

- `docs/qingframe/16.开发指南-应用模块-规范（内置应用）.md`、`docs/qingframe/24.开发指南-应用迁移指南-Agent必读.md`
- `tasks/qingcloud/ROADMAP.md`（菜单对照表 + T14 槽位）
