# 问题记录 · [QC-015] 菜单逐项代码审计与功能修正

> 每个问题一节，编号递增（P-01、P-02…）。状态：待处理 / 已解决 / 遗留。
> 来源标注：子代理审计（A/B/C 组）→ 主会话复核确认后定级与修正。

---

## P-01 [APP-01] 应用列表视图为纯静态原型（P0，已解决 2026-09-28）

`views/application/index.blade.php` 整页硬编码：6 行假应用数据、筛选下拉假选项（分类写死
1-5；类型 free/paid/trial 与库值 independent/plugin/microservice/saas 不符；状态 1/0/2 与
online/offline/draft/pending 不符）、分页假数据（128 条/22 页）、搜索/重置/批量按钮仅 alert、
行操作按钮（编辑/迭代/上下架/发布商品/删除）无任何事件。控制器传入的
`$list/$total/$page/$filters/$status_map/$type_map` 全部未绑定。

**修正**：重写 index.blade.php，真实绑定数据 + GET 筛选表单（分类动态下拉）+ 真分页 +
行操作接线；批量上架/下架/删除经确认后循环调用单条端点。

## P-02 [APP-01] 应用缺后端操作端点（P0，已解决 2026-09-28）

ApplicationService 已有 `delete()/toggleStatus()` 但控制器无任何调用入口——应用的
上下架/删除在管理端完全不可达。

**修正**：ApplicationController 新增 `toggle()`（status 白名单 online/offline）、
`delete()`（软删除）；`index()` 补传分类集合供筛选下拉。

## P-03 [跨切片] 布局未定义 JS 版 wurl()，AJAX 按钮点击即 ReferenceError（P0，已解决 2026-09-28）

`views/layout/main.blade.php` 只定义了 `window._csrfToken`，没有 JS 版 `wurl()`；
而 versions/goods/goods_edit/edit 等视图在 `<script>` 中裸调用
`fetch(wurl('m/qingcloud/...'))`（Blade 不编译裸函数调用）→ 点击删除/发布/保存/
上下架按钮即抛 ReferenceError，**所有管理端 AJAX 操作实际全部失效**。
（download/work_order 等用 `{{ wurl() }}` 包裹的属于服务端执行，不受影响。）

**修正**：layout/main.blade.php 增加 JS shim `window.wurl(segment, params)`，复刻
PHP wurl 的相对 URL 行为（`/console/` + 段 + 查询参数），一次修复全部视图。

## P-04 [APP-03] 新增应用无保存逻辑（P0，已解决 2026-09-28）

create.blade.php 表单提交 JS 仅 `console.log + alert('表单验证通过')`，无真实请求；
后端也无保存端点（"create（含保存逻辑）"实际为零实现）。
（更正：控制器 `create()` 原本已传 $categories，新增页可正常渲染；"渲染报错"仅发生在
编辑页，见 P-06。初版登记表述有误，2026-09-28 走查时更正。）

**修正**：新增 `save()` 端点（identifier 唯一性/格式、name/description/user_id 必填、
user 存在性、type 白名单、main_app_id 依赖校验、status 白名单）；create 视图字段名与
edit 对齐（identifier/name/type/...），fetch 提交。

## P-05 [APP-03] 选择弹窗假数据 + 枚举值不一致（P1，已解决 2026-09-28）

主应用弹窗硬编码 4 个假应用、所属开发者弹窗硬编码 zhangsan 等假用户；type 选项
`module` 与库值 `plugin` 不一致；应用状态单选值 1/0 与库值字符串枚举不一致。

**修正**：新增 `selectList()`（应用候选）与 `userOptions()`（cloud_users 关键词搜索，
排除 banned）两个轻量数据端点，弹窗动态加载；type 统一为
independent/plugin/microservice/saas；状态值统一 online/offline。

## P-06 [APP-01/03] 编辑页渲染 500 + 提交无端点 + module_type 类型错位（P1，已解决 2026-09-28）

edit.blade.php 同样引用未传递的 `$categories` → 500；表单 POST 到只渲染页面的
`edit()`（框架 GET/POST 均进同名方法），保存无后端；`module_type` 表单值
web/app/all 为字符串而 DB 列为 tinyint（默认 1，语义未定义）。

**修正**：`edit()` 补传 $categories；表单改提交 `save()`（id>0 更新，identifier 不可改）；
移除 module_type 编辑项（避免写入脏值，DB 保持默认）；is_verify_auth/status 保持枚举一致。

## P-07 [APP-02] 分类「应用数」恒为 0（P2，已解决 2026-09-28）

categoryList 中 `'app_count' => 0` 硬编码，category 视图「应用数」列永远显示 0。

**修正**：按 cloud_application.category_id 分组计数（软删除自动排除），回填 app_count。

## P-08 [APP-02] 分类删除数据一致性缺陷 + 双实现冲突（P2，已解决 2026-09-28）

控制器 categoryDelete：子分类提升 + 删除两次写入无事务；分类被删后
cloud_application.category_id 悬挂成孤儿引用；ApplicationService::deleteCategory
（有应用/子分类则拒绝删除）是**未接线的死代码**，两套规则互相矛盾。

**修正**：统一走服务层——deleteCategory 重写为事务内「子分类提升 + 该分类应用解绑
（category_id 置 0）+ 删除」；控制器调用服务；视图删除确认文案补充应用解绑说明。

## P-09 [APP-02] 分类 sort 无编辑入口且保存不接收（P3，已解决 2026-09-28）

弹窗表单无排序字段，categorySave 也不接收 sort（create 硬编码 0、update 不更新），
「排序」列为死数据。

**修正**：弹窗增加排序数字输入；categorySave 接收 sort（新增/编辑均生效）。

## P-10 [APP-04] 版本列表字段名错位，恒显示 '-'（P1，已解决 2026-09-28）

versions.blade.php 取 `$item['min_app_version']`/`$item['description']`，而模型/表字段为
`master_version_require`/`update_content` → 「最低应用版本」「更新说明」两列恒 '-'。

**修正**：改用真实字段名；created_at 统一格式化 Y-m-d H:i。

## P-11 [APP-04] 状态徽章渲染错乱（P1，已解决 2026-09-28）

控制器 status_map 为 `['developing'=>'开发中',...]` 字符串字典，视图却按数组取
`$s['class']`/`$s['label']` → PHP 7.2 触发 Illegal string offset，徽章显示为标签首字符
且无样式。

**修正**：视图侧建立 状态=>[文案,样式类] 映射，控制器 status_map 保持纯文案用途。

## P-12 [APP-04] 编辑版本弹窗回填缺陷，保存静默重置状态（P1，已解决 2026-09-28）

编辑弹窗从行 DOM 文本刮值回填，status/release_type 两个下拉从不回填 → 已发布版本
点编辑再保存，status 静默变回 developing、release_type 变回 formal。

**修正**：行内嵌入 data-* 属性（version_name/version_code/min/desc/release_type），
弹窗全字段回填；配合 P-13 状态改为生命周期管理后不再有状态下拉。

## P-13 [APP-04] saveVersion 直传 status 可绕过发布流程（P1，已解决 2026-09-28）

saveVersion 接受任意客户端 status 入库——直接传 `released` 可绕过 publishVersion 的
包存在性/结构扫描/released_at 写入校验，破坏 T5 发布流水线语义。

**修正**：保存动作与状态解耦——create 固定 `developing`，update 不改状态；发布一律走
publishVersion；弹窗移除状态下拉（状态由「新增→发布」生命周期驱动）。

## P-14 [APP-04] version_code 无数字校验 + 同应用版本名无查重（P2，已解决 2026-09-28）

version_code 列为 integer，非数字输入依赖 DB 隐式转换；同应用下重复 version_name
可直接创建（无唯一索引也无服务层查重）。

**修正**：saveVersion 校验 version_code 为非负整数；create/update 时同应用内
version_name 查重（排除自身，软删除感知）。

## P-15 [APP-04] 菜单直达版本页恒为空列表（P2，已解决 2026-09-28）

菜单「应用迭代」链接不带 app_id → VersionService::list(0) 恒空；「新增版本」必报
参数不完整，页面从菜单入口完全不可用。

**修正**：app_id=0 时列全部版本（eager load application，列表加「应用」列）；弹窗在
app_id=0 时显示应用选择下拉（必选）；app_id>0 时页面头显示应用名、弹窗锁定应用。

## P-16 [APP-04] unpublish 状态值不在字典（P3，已解决 2026-09-28）

VersionService::unpublish 写 `'unpublished'`，而状态字典为
developing/testing/released/deprecated（迁移默认 draft 亦不在字典）。

**修正**：unpublish 对齐写 `'deprecated'`；draft 仅存在于迁移默认值，实际创建链路
固定写 developing，不另改表结构。

## P-17 [APP-06] 编辑周期档被静默重新上架（P1，已解决 2026-09-28）

编辑周期档的前端不传 sale_status，控制器 `input('sale_status', 'online')` 默认补
online → **每次编辑一个下架中的档位都会被静默重新上架**，破坏可售校验
（planSellable）口径。

**修正**：sale_status 仅在显式传入时生效（create 默认 online，update 缺省不改）；
周期档编辑弹窗回填状态并提供选择。

## P-18 [APP-06] 删除商品无事务（P2，已解决 2026-09-28）

控制器 deleteGoods 循环 `deleteSku()`（各删 plans+sku）再删 SPU，全程无事务——
中途失败即留下半删状态。

**修正**：连带删除逻辑下沉 GoodsService::deleteGoods()，DB::transaction 包裹
（plans → skus → SPU）。

## P-19 [APP-06] planIdsByOwner 返回值与注释口径不符（P2，已解决 2026-09-28）

注释声明「收益/提现口径：订单 product_id=plan_id ∈ 我的 plan」，实现却返回 **SKU id**
（CloudGoodsSku::pluck('id')）；当前无调用方（死代码），一旦被 T8 财务口径引用即成
数据正确性缺陷。

**修正**：实现改为 SKU → plan 两级换算，返回真实 plan id 集合。

## P-20 [APP-06] publishFromApplication 引用不存在的 logo 字段（P2，已解决 2026-09-28）

`'icon' => $app->logo ?? null`——cloud_application 表只有 `icon` 列（无 logo），
发布商品入口创建的 SPU 主图恒为 null。

**修正**：改取 `$app->icon`。

## P-21 [APP-06] 商品列表无分页（P3，已解决 2026-09-28）

goods 列表仅显示「共 N 个商品」，无翻页链接——超过 20 条后第 2 页不可达
（后端分页参数本身支持）。

**修正**：补与 download 视图一致的分页链接（保留 keyword/sale_status/page_size 筛选）。

## P-22 [APP-06] SKU/周期档交互用 prompt() 且 SKU 无编辑入口（P3，已解决 2026-09-28）

新增/编辑 SKU 与周期档使用浏览器 prompt() 连环弹窗（体验差、无校验联动）；
SKU 的 data-app-id/data-sku-name/data-sort 属性收集后从未使用（编辑 UI 未建）。

**修正**：按任务原则 7 升级为页内弹窗表单（SKU：应用下拉+展示名+排序；周期档：
档位名/天数/现价/原价/状态/排序），SKU 增加编辑按钮复用 saveGoodsSku 的更新分支。

## P-23 [APP-05] 下载记录审计通过，无问题闭合（2026-09-28）

download.blade.php 数据绑定、GET 筛选、分页链接、应用/版本/站点空值兜底
（已删除场景）、`{{ }}` 转义均正确；ApplicationService::downloads 参数绑定无注入面。
**无问题闭合，无代码改动。**

---

## 约定登记（勘察定案补充）

- **C1 响应约定**：qingcloud 管理端 AJAX 统一 `{code:0/1, msg, data}` 结构
  （category/versions/goods 等既有接线视图全部按此解析）；框架 `message()` 的
  `{code,message,redirect,type,data}` 用于页面级提示/跳转。本次新增端点沿用 C1，
  不做全局改造（属架构级调整，超出审计修正范围）。
- **C2 服务层模式**：实例注入模式沿用（勘察定案已有，不再重复报）。

## P-24 [APP-01/跨切片] 应用状态双口径：API 写 published/off，市场端只认 online（P1，已解决 2026-09-28 方案A落地）

浏览器走查发现存量数据 status='published'（api-verify 经 developer/publishApp 写入），
不在管理端状态字典（online/offline/draft/pending）内，列表徽章显示原始值。

**根源**：`DeveloperController::publishApp` 注释口径为 draft/audit/published/off 并写
'published'；而市场 API 默认过滤 status='online'、用户端市场硬编码
`where('status','online')`、迁移默认 'offline'——**API 发布的应用在市场端不可见**，
两套词汇并存且互不兼容。

**片内已处理**（提交 737fea3）：index 状态字典/样式映射补充 published/off/audit 的兼容
显示；管理端 toggle 继续写 canonical 值 online/offline。

**遗留已闭环（2026-09-28 用户确认按建议方案A处理）**：
① `ApplicationService::normalizeAppStatus()` 归一化函数 + `toggleStatus()` 状态白名单；
② `DeveloperController::publishApp` 入参兼容历史值（published/off/audit → online/offline/
pending），未传默认 online，未知值拒绝；③ 幂等迁移
`2026_09_28_000001_normalize`（存量 published/off/audit → 规范值，本地执行后 25 行全
online）；④ manifest 1.0.7/2026092801（升级时迁移随版本执行）；⑤ API文档 publishApp
段更新；⑥ api-verify B8 用例传旧值 published 断言落库 online（78 PASS / 0 FAIL）；
⑦ 管理端历史值兼容标签移除，浏览器复查列表全为规范标签。

## P-25 [SITE-01] 站点列表筛选/搜索完全不可用（P0，已解决 2026-09-28）

keyword/status/source 控件均无 name 属性、无 form 包裹、搜索/重置按钮无事件；控制器
filters 也不接收 source，服务层无 source 筛选 → 筛选链路前后端双向缺失。

**修正**：index 重写为 GET 表单（keyword/status/source/page_size + 重置链接）；
控制器 index 补收 source；SiteService::list 支持 source 筛选。

## P-26 [SITE-01] 行操作禁用/启用/删除按钮无事件，禁用/启用无后端端点（P0，已解决 2026-09-28）

三个按钮均为静态元素；delete 端点存在但不可达；启用/禁用完全没有后端入口。

**修正**：控制器新增 `toggle()`（status 白名单 normal/banned）；行操作按钮接线
fetch（confirm 后调用，成功刷新）；删除按钮接线既有 delete 端点。

## P-27 [SITE-01] urls JSON 列读取无解码，域名列渲染失效（P1，已解决 2026-09-28）

`cloud_website.urls` 为 JSON 列（库内实测存 JSON 数组字符串），模型无读取转换 →
`foreach($item['urls'])` 对字符串迭代报 warning、域名列恒空；edit 页域名回填同样失效。
app/sites 视图虽有 is_array 防御，但属各视图自行兜底。

**修正**：CloudWebsite 增加 `getUrlsAttribute` 读取 accessor（统一解码为数组）；
写入侧不动（调用方 json_encode 传参的既有口径保持），api-verify 无 urls 输出形态断言。

## P-28 [SITE-01] 所属用户列恒显示 '-'（P2，已解决 2026-09-28）

SiteService::list 未 eager load user，视图 `{{ $item['user'] ?? '-' }}` 因 ArrayAccess
offsetExists 为 false 走兜底 → 用户列永远 '-'。

**修正**：list 加 `with('user')`；视图改取 `$item['user']['nickname'] ?? '-'`。

## P-29 [SITE-01] urls 数组直传 Eloquent 产生 "Array" 脏数据（P1，已解决 2026-09-28）

管理端 save/update 将 `input('urls')` 数组直接传入 create/update；模型无 cast 无
mutator → insert 时数组转字符串，库内存 "Array" 字面量（api/app 端均 json_encode 后
传入，唯独管理端漏做）。

**修正**：SiteService 私有 `encodeUrls()` 归一（兼容数组/JSON 字符串/单域名三种入参，
trim + 去空 + JSON_UNESCAPED_SLASHES 编码），create/update 统一走归一；api/app 端
调用方行为不变（解码再编码幂等）。

## P-30 [SITE-01] 列表无分页 + 到期时间格式粗糙（P2，已解决 2026-09-28）

仅显示总数无翻页链接（超 20 条第 2 页不可达）；expire_at 全 datetime 格式直出。

**修正**：补 download 同款分页链接（保留 keyword/status/source/page_size）；
到期时间取日期部分（substr 0,10），空显示"永久"。

## P-31 [SITE-01] 删除站点遗留悬挂授权记录（P2，已解决 2026-09-28）

站点软删后其授权记录不动，授权列表/激活链路仍指向已删站点（数据一致性缺陷）。

**修正**：SiteService::delete 改为事务内「该站点授权软删 + 站点软删」；请求记录为
流水性质保留（site 名显示兜底 '-'）。

## P-32 [SITE-01] 批量按钮假操作 + 选择器缺陷（P3，已解决 2026-09-28）

批量启用/禁用/删除点击后仅 alert 假成功（原代码批量按钮无 batch-btn 类、内层判断
直接 return，事件实际从未生效）。

**修正**：批量按钮接线——confirm 后循环调用 toggle/delete 端点（APP-01 同款
Promise 链模式），汇报 成功/失败 计数后刷新。

## P-33 [SITE-02] 新增/编辑站点表单假提交（P0，已解决 2026-09-28）

create 表单验证通过后仅 alert('表单验证通过')；edit 提交仅 alert('保存修改')——
均无真实请求，保存链路不可达。

**修正**：两视图改 FormData + fetch 提交（create → save、edit → update），按
`res.type === 'success'` 判断（修正 authorize_create 旧代码 `res.code===0` 的错误
判断模式），成功跳转 `res.redirect`；提交期间禁用按钮防重复提交。

## P-34 [SITE-02] save() 忽略站点标识输入（P1，已解决 2026-09-28）

视图有 site_identifier 必填输入框，控制器 save 不接收该字段 → 用户输入被忽略、
总是走自动生成；且 DB 有 unique 索引、软删行会占坑，无查重逻辑。

**修正**：save 接收 site_identifier（选填：留空自动生成——视图提示同步改为选填；
填写则校验格式 `[A-Za-z0-9_-]{2,64}` + `withTrashed` 唯一性查重）。

## P-35 [SITE-02] save/update 无必填与白名单校验（P1，已解决 2026-09-28）

name/urls/user_id 均可为空入库；status 任意值可入库；user 不校验存在性；
expire_at 空串直写。

**修正**：save 校验 name 必填、urls 归一后非空、user_id>0 且用户存在、status
白名单（创建 normal/audit）、source 白名单兜底 manual；update 同口径且 status
白名单含 banned；expire_at 空串统一置 null（永久）。

## P-36 [SITE-02] 编辑页缺字段 + update 默认值兜底导致静默清空/改写（P1，已解决 2026-09-28）

edit 视图缺 client_ip/wildcard_domain/source 三字段，而 update 用
`input('source','manual')` 等默认值兜底 → 编辑保存一次即把 API 注册站点来源改写为
manual、客户端IP/泛解析域名清空。

**修正**：edit 视图补齐三字段（对齐 create 页字段顺序与回填）；update 的 source
改为仅显式传入时更新；视图字段补齐后表单完整提交。

## P-37 [SITE-02] 编辑页到期时间回填格式无效（P2，已解决 2026-09-28）

`$site['expire_at']`（"Y-m-d H:i:s" 全格式）直赋 date input → 浏览器无法解析，
显示为空导致误以为无到期时间。

**修正**：回填取日期部分 `substr(0,10)`，并补提示"清空表示永久有效"。

## P-38 [SITE-02] 用户弹窗含禁用用户 + 缺返回入口（P3，已解决 2026-09-28）

create/edit 的所属用户弹窗全量加载 cloud_users（含 banned）；create 页无返回
列表入口。

**修正**：用户查询排除 banned（对齐 APP-03 userOptions 先例）并按 user_id 排序；
create 页按钮区补"取消"返回链接。

## P-39 [SITE-03] 管理端创建授权必然 SQL 失败（P0，已解决 2026-09-28）

`cloud_website_authorize.version_id` 为 NOT NULL 无默认列 + 本地实测严格模式
（STRICT_TRANS_TABLES），authorizeSave 不传 version_id → 插入报 "Field doesn't
have a default value"；且管理端是授权唯一创建入口（api 端只有 activate）→
新增授权功能 100% 不可用。

**修正**：AuthorizeService::create 对 version_id 缺省补 0（整应用授权语义，与
api-verify seed 口径一致），不动表结构；tinker 实测创建成功（id=37 后清理）。

## P-40 [SITE-03] 授权列表页打开即 500（P0，已解决 2026-09-28）

视图 `{{ $item['application'] }}` 直接输出关系对象——list 已 eager load，
ArrayAccess 命中后 e(模型对象) 无 __toString → "could not be converted to string"
Error（库内有数据即触发）。

**修正**：改取 `$item['application']['name'] ?? '-'`；全量模式（site_id=0）补充
"所属站点"列（`$item['site']['name'] ?? '-'`）。

## P-41 [SITE-03] 编辑/撤销按钮无事件，删除/编辑端点不可达（P1，已解决 2026-09-28）

操作列两个按钮均为静态元素；authorizeEdit/authorizeDelete 端点存在但无入口。

**修正**：编辑改为页内弹窗（到期时间+状态，行内 data-* 回填）调 authorizeEdit；
撤销按钮 = confirm 后 authorizeEdit(status=revoked)（保留授权记录，语义对齐
状态字典）；删除按钮 = confirm 后调 authorizeDelete。

## P-42 [SITE-03] 状态字典缺 pending + 状态任意值可入库（P1，已解决 2026-09-28）

预生成激活模式（QC-006 决策②）核心状态 pending 不在视图徽章字典（显示原始值）；
authorizeEdit/authorizeSave 对 status 不设白名单（expired 等运行时态可被手动写入）。

**修正**：徽章字典补 pending（待激活）+ 运行时判断（authorized 且已过到期时间
显示"已过期"）；authorizeSave 白名单 authorized/pending、authorizeEdit 白名单
authorized/pending/revoked。

## P-43 [SITE-03] authorizeSave 无校验 + 菜单直达无站点上下文（P1，已解决 2026-09-28）

site_id=0/application_id=0/空 name 可直接入库；菜单直达 authorizeList/authorizeCreate
无 site_id → 页头站点名恒空、新增授权无站点可依。

**修正**：authorizeSave 校验 name 必填、站点/应用存在性、状态白名单；菜单直达时
authorizeList 列全量授权（页头"全部站点的授权记录"）；authorizeCreate 提供站点
必选下拉（site_id>0 时锁定显示站点名，对齐 APP-04 P-15 模式）。

## P-44 [SITE-03] 授权码仅 alert 展示一次 + 跳转丢失 site_id（P2，已解决 2026-09-28）

预生成激活模式下授权码需复制发放，alert 无法复制且只出现一次；保存成功跳转
authorizeList 不带 site_id → 掉到全量列表。

**修正**：成功后改为结果弹窗（授权码 select-all 展示 + 复制按钮，clipboard API
带 execCommand 兜底），确认后跳 `res.redirect`（后端已带 site_id）；同时修正旧
代码 `res.code===0` 的错误成功判断（框架 message() 的 code 恒 0）。

## P-45 [SITE-03] 授权列表无分页 + 日期格式粗糙（P2，已解决 2026-09-28）

仅显示总数无翻页链接；expire_at/created_at 全格式直出。

**修正**：补分页链接（site_id>0 时保留上下文）；到期时间取日期部分、创建时间取
到分钟。

## P-46 [SITE-04] 请求记录有数据即 500（P0，已解决 2026-09-28）

视图 `{{ $item['site'] ?? '-' }}` 直接输出关系对象——list 已 with('site')，同 P-40
机制（当前库内 0 条未触发，一旦有请求记录页面即 500）。

**修正**：改取 `$item['site']['name'] ?? '-'`（软删站点关系自动排除 → '-' 兜底）。

## P-47 [SITE-04] 筛选完全不可用 + 幽灵筛选列（P1，已解决 2026-09-28）

keyword/status_code/时间控件均无 name、无 form、按钮无事件；控制器/服务层也不支持
这些筛选；且服务层存在 `where('application_id', ...)` 筛选——cloud_request_record
表**无该列**（迁移核实），外部构造 URL 带 application_id 参数即 SQL 报错。

**修正**：视图重写为 GET 表单（关键词=api_url/source_url/source_ip like + 状态码
等值 + 请求日期单日范围 + 站点下拉 + 每页条数）；控制器接收（date 正则校验防
非法日期）；服务层支持并移除 application_id 幽灵筛选。

## P-48 [SITE-04] 无分页 + 状态码空值误导（P2，已解决 2026-09-28）

仅显示总数无翻页链接；status_code 为 null 时走 `<400` 分支显示绿色空徽章
（语义上"无记录"应中性显示）。

**修正**：补分页链接（保留全部筛选）；status_code null 显示灰色 '-'；api_url/
source_ip/duration_ms 空值统一 '-' 兜底；时间格式化。

---

# 以下为 KEY-01~04（秘钥组）审计问题（2026-09-28）

## P-49 [KEY-01] 管理端创建/刷新的 SecretKey 明文入库，验证链路必然失效（P0，已解决 2026-09-28）

`SecretKeyService::create()` 仅在 `key_id` 或 `secret_key` 为空时才 `encrypt()`，而
save()/refresh() 都显式传明文对 → 两条件均非空 → **跳过加密直接入库**。verify() 对
密文行 `decrypt()` 失败返回 null → 管理端创建的密钥 100% 无法通过验证（加密注释是
死分支）。库内实测 0 行，无存量影响。

**修正**：create() 改为恒加密语义（入参即明文，无则生成）；历史明文行（若有）verify
失败需走"刷新"重建，不另做迁移。

## P-50 [KEY-01] 列表行操作全部无事件 + 禁用/启用无后端端点（P0，已解决 2026-09-28）

编辑/刷新/禁用(启用)/删除四个按钮均为静态元素；delete/refresh/edit 端点存在但不可达；
禁用/启用完全没有后端入口（revoke 是注销≠禁用）。

**修正**：控制器新增 `toggle()`（status 白名单 active/disabled）；编辑改页内弹窗
（qps/剩余额度/到期时间）调 edit；刷新 confirm 后调 refresh 并用结果弹窗展示新密钥；
删除 confirm 后调 delete。

## P-51 [KEY-01] 服务层系统性列名错位（P1，已解决 2026-09-28）

`SecretKeyService::update()` 允许字段为 qps_limit/quota_remaining/domain_whitelist，
真实列为 qps/remain_quota/white_domains（迁移核实）→ edit 端点经 array_intersect_key
后**只剩 expire_at 生效**，qps/额度编辑静默丢失；同文件 verify()/consumeQuota() 引用
不存在的 `quota_remaining` 列（verify 额度检查恒跳过；consumeQuota 一旦被调用即 SQL
报错）。模型 $fillable 用的是正确列名，控制器 save 也用正确列名——唯独服务层一半用
了虚构列名。

**修正**：update 允许列改 qps/remain_quota/white_domains/expire_at；verify/
consumeQuota 对齐 remain_quota。

## P-52 [KEY-01] 筛选链路前后端双向缺失（P1，已解决 2026-09-28）

keyword/status 控件无 name、无 form、按钮无事件；服务层 list 只支持 user_id/status，
keyword（占位"搜索Key ID/用户"）完全未实现。

**修正**：index 重写为 GET 表单（keyword/status/page_size + 重置链接）；服务层支持
keyword（key_id like / 用户昵称 like（whereHas）/ 纯数字按 user_id 等值）。

## P-53 [KEY-01] 所属用户列恒显示 '-'（P1，已解决 2026-09-28）

list 未 eager load user，视图 `{{ $item['user'] ?? '-' }}` 走兜底（同 P-28 机制）。

**修正**：list 加 `with('user')`；视图改取 `$item['user']['nickname'] ?? '-'`。

## P-54 [KEY-01] refresh 重建秘钥丢上下文 + 新密钥无处可见（P1，已解决 2026-09-28）

refresh() 从请求取 user_id/total_quota（默认 0/10000）——行级刷新按钮不会传 → 新密钥
user_id=0 成孤儿、额度重置为 10000 与原额度无关；且新 key_id/secret_key 生成后无任何
展示，管理员永远拿不到新密钥。

**修正**：refresh 载入原记录，继承 user_id/total_quota/qps/white_domains/expire_at，
注销旧行后创建新行（remain=total），响应 data 返回新密钥对，前端结果弹窗展示+复制。

## P-55 [KEY-01] 列表无分页（P2，已解决 2026-09-28）

仅显示总数无翻页链接（同 P-21/P-30 机制）。

**修正**：补 download 同款分页链接（保留 keyword/status/page_size）。

## P-56 [KEY-01] create 表单假提交 + save 校验缺失 + white_domains 不接收（P1，已解决 2026-09-28）

create.blade.php 提交仅 alert('表单验证通过，即将提交数据')；save 不接收 white_domains[]
（域名白名单选了也丢，DB 有 JSON 列）；user_id 不校验存在性、total_quota/qps 无下限、
status 任意值可入库、expire_at 空串直写。

**修正**：视图改 fetch 真提交；save 校验 user_id>0 且用户存在（排除 banned）、
total_quota>=1、qps>=1、status 白名单 active/disabled、expire_at 空串→null；
white_domains 数组经服务层归一（trim/去空/过滤后 json_encode，空数组→null）。

## P-57 [KEY-01] 死代码：checkbox 列 + 自引用错误关系（P3，已解决 2026-09-28）

index 的复选框/全选列无任何批量操作配套（纯装饰）；`CloudSecretKey::key()` 是
belongsTo 自身（ownerKey 语义错乱）的死关系。

**修正**：移除 checkbox 列与全选 JS；删除 key() 幽灵关系。

## P-58 [KEY-01] 状态字典缺 revoked（P3，已解决 2026-09-28）

refresh/revoke 写 'revoked'（注销），视图字典只有 active/disabled 二值 → 注销的秘钥
显示"禁用"红标，语义混淆且筛选无法定位。

**修正**：字典补 revoked（已注销，灰色徽章），筛选下拉同步。

## P-59 [KEY-02] 新增/编辑/删除全为 alert 假操作（P0，已解决 2026-09-28）

bundle.blade.php：「新增套餐」alert('功能将在后续开发中实现')、编辑 alert(#id)、删除
confirm 后 alert('已删除')——bundleSave/bundleDelete 端点存在但完全不可达，且编辑无
表单载体（无回填可能）。

**修正**：新增/编辑统一页内弹窗表单（name/description/quota/validity_days/price/
first_price/status，编辑时 data-* 回填）提交 bundleSave；删除 confirm 后调 bundleDelete。

## P-60 [KEY-02] bundleSave 无校验（P1，已解决 2026-09-28）

name 可空入库、quota/validity_days/price 无数值与下限校验、status 任意值可入库
（DB 默认 offline 而控制器缺省 online）、first_price 空串直写 decimal 列。

**修正**：name 必填；quota>=0、validity_days>=1、price>=0 数值校验；status 白名单
online/offline；first_price/validity_days 空串→null。

## P-61 [KEY-02] 卡片缺描述展示 + 无分页（P2，已解决 2026-09-28）

description 字段表单可填但卡片不展示；仅凭 total 无翻页手段（卡片网格超一页后
不可达）。

**修正**：卡片补描述行（空值不占位）；底部补分页链接。

## P-62 [KEY-03] code_create 假提交 + 字段名三方错位（P0，已解决 2026-09-28）

表单提交 confirm 后仅 alert；且与 codeGenerate 三方错位：表单发 `quantity` 后端读
`count`（恒默认 100）、表单发 `code_type` 后端读 `type`（恒 application）、target_id
选项值 `app_5`/`bundle_2` 强转 int 恒 0——即便接上请求也会生成 type 恒 application、
target_id 恒 0 的脏数据。expire_at 输入框既不提交后端也不接收（纯死 UI）。

**修正**：视图重写——字段名对齐（type/count/target_id 裸值/face_value/sale_price/
expire_at）、fetch 真提交；codeGenerate 校验 count 1-10000、type 白名单 application/
bundle、按类型校验目标存在性、expire_at 空串→null。

## P-63 [KEY-03] 筛选链路缺失 + 字典不全（P1，已解决 2026-09-28）

keyword/type/status 控件无 name/无 form；服务层不支持 keyword；类型字典缺 goods
（T9 引入，库内实测存量 4 行全是 goods → 全部误显示为"套餐卡密"且筛选不可选）；
状态字典缺 voided（CodeService::void 写 'voided'，作废卡密显示原始值且筛选不可选）；
字典中 revoked 无写入方（空选项）。

**修正**：GET 筛选表单（keyword/type/status/page_size）；服务层 keyword（code/batch_no
like、用户昵称 whereHas、纯数字按 user_id）；类型字典 application/bundle/goods、状态
字典 unused/used/voided（移除 revoked）。

## P-64 [KEY-03] 撤销按钮无事件 + 后端无端点（P1，已解决 2026-09-28）

行级「撤销」按钮静态；CodeService::void（仅 unused 可作废，状态守卫齐全）存在但
控制器无任何调用入口。

**修正**：控制器新增 `codeVoid()` 调 CodeService::void；按钮 confirm 后接线，成功刷新。

## P-65 [KEY-03] 目标列恒空且关系指向错误模型（P1，已解决 2026-09-28）

`{{ $item['target'] }}`——CloudCode::target() belongsTo CloudWorkOrder（语义错误，
target_id 实为 application/bundle/goods 的 id），且 list 未 eager load → 恒空。

**修正**：删除错误关系；控制器按 type 分组批量取目标名（CloudApplication/CloudBundle/
CloudGoods），视图显示目标名，target_id=0/已删 → '-' 兜底。

## P-66 [KEY-03] 使用人列恒显示 '-'（P2，已解决 2026-09-28）

list 未 eager load user（同 P-53 机制）。

**修正**：with('user') + `$item['user']['nickname'] ?? '-'`。

## P-67 [KEY-03] 无分页 + batchCreate 无事务（P2，已解决 2026-09-28）

code 列表仅显示总数无翻页链接；batchCreate 循环逐张 insert 无事务——中途失败留半批
（数据一致性基准）。

**修正**：补分页链接；batchCreate 用 DB::transaction 包裹。

## P-68 [KEY-03] code_create 使用 ES2020 可选链（P3，已解决 2026-09-28）

`targetSelect.querySelector('#app-optgroup option')?.value`（2 处）——管理端 ES5
约定外语法，旧浏览器整段脚本报错。

**修正**：重写 optgroup 切换逻辑为 ES5。

## P-69 [KEY-04] 「Key/卡密」列字段名错位恒空（P1，已解决 2026-09-28）

视图取 `$item['key_or_code']`，真实字段为 `key_id_or_code_id` → 该列恒空（同 P-10
机制）。

**修正**：改取真实字段名，空值 '-' 兜底。

## P-70 [KEY-04] 无分页 + 时间全格式直出（P2，已解决 2026-09-28）

仅显示总数无翻页链接；created_at 全格式直出。

**修正**：补分页链接（保留 page_size）；时间格式化到分钟。

## P-71 [USR-01] 用户列表静态原型 + 字段系统性错位（P1，已解决 2026-09-28）

`views/user/index.blade.php`：筛选输入无 name/无 form（后端 keyword/user_type/status
全支持但 UI 不接）；表格取 `$item['username']`（cloud_users 无 username 列 → 恒
'-'）、`$item['role']`（无 role 列 → 恒显示普通用户）；"新增用户/编辑"按钮无端点无
事件（用户创建走 ucenter 注册，管理端无此服务）；封禁按钮死（后端 toggleBan 存在）；
无分页；无状态列（封禁不可见）。

**修正**：重写 index 视图——GET 筛选表单（keyword/user_type/status 下拉）、字段对齐
（user_id/nickname/phone/email/user_type 字典/login_at/created_at）、状态徽章、详情
链接（wurl user/detail）、封禁/解封 toggle 接线（confirm + 原因可选）、分页；移除死
"新增用户/编辑"按钮。

## P-72 [USR-01] 用户详情字段系统性错位 + 封禁按钮死链（P1，已解决 2026-09-28）

`views/user/detail.blade.php`：`username`（无此列）、`mobile`（无）、
`last_login ?? logintime`（真实 login_at）、开发者卡 `auth_type/auth_status/type`
（真实 cert_type/cert_status/developer_type）、订单 `$o->type`（真实 product_type）、
日志 `$l->content`（真实 detail）；封禁/解封按钮无事件（toggleBan 端点存在）；
ban_reason/ban_expire_at 不展示；开发者卡无字典徽章。

**修正**：字段全部对齐真实列；封禁（confirm + 原因可选）/解封接线；封禁信息行
（原因+到期，仅 banned 时）；开发者卡字典化 + 审核状态徽章；订单行补支付状态徽章。

## P-73 [USR-01] toggleBan action 无白名单 + expire_at 空串直写（P2，已解决 2026-09-28）

`$action` 非 ban 即执行 unban（误传任何值都解封）；ban_expire_at 输入未校验，
空串写入 timestamp 列依赖非严格会话兜底。

**修正**：action 白名单 ban/unban（非法值拒绝）；expire_at 空串→null。

## P-74 [USR-01] 建表迁移 060026 表名笔误：cloud_user vs 实际 cloud_users（P1，已解决 2026-09-28）

`2026_06_24_060026_create_cloud_users_table.php` 写 `Schema::create('cloud_user')`，
与模型 `$table='cloud_users'`、2026_09_16/09_20 两个 alter 迁移（cloud_users）、
实际库 `ims_cloud_users` 均不一致——全新环境按迁移链安装时 alter 不存在的表，
**安装必然中断**。本地迁移记录已含该条（不重跑），库表为历史手工/修正建立。

**修正**：直接修正迁移文件表名为 `cloud_users`（属修笔误非结构变更，已执行环境零
影响，修复全新安装链路）；无新增迁移，manifest 版本不动。

## P-75 [USR-02] 开发者列表把 user 关系对象当字符串输出——用户整行 JSON 泄露（P0，已解决 2026-09-28）

`views/user/developer.blade.php`：`{{ $item['user'] ?? '-' }}`——`$item` 为
CloudDeveloper 模型，ArrayAccess 取 'user' 返回已 eager load 的 CloudUser 模型对象，
echo 触发 `__toString`（toJson）**直接输出用户整行 JSON（含 api_token 明文）**；
`mb_substr($item['user'], 0, 1)` 同理取 JSON 首字符 `{` 作头像字。

**修正**：改 `$item['user']['nickname'] ?? '#' . user_id` 实绑；头像字取昵称首字符。

## P-76 [USR-02] 开发者审核链路无 UI 接线 + status 无白名单（P1，已解决 2026-09-28）

`developerAudit` 端点（pending→approved/rejected + remark 写 cert_data）存在但视图
无审核按钮/备注输入/无操作列——审核在管理端不可达；且 status 任何值直写 cert_status，
脏值破坏 api 年审状态机（`cert_status !== 'approved'` 判定）。

**修正**：操作列——pending 行"审核"按钮弹窗（通过/拒绝二选一 + 备注可选）接线
developerAudit；developerAudit() status 白名单 pending/approved/rejected（非法拒绝），
DeveloperService::review() 白名单兜底；已审核行展示 cert_data.review_remark。

## P-77 [USR-02] 开发者列表无筛选/分页 + 类型字段原始值直出（P2，已解决 2026-09-28）

后端 cert_status 筛选支持但视图无表单；无分页链接；developer_type/cert_type 原始值
直出（personal/manual/idcard）；expire_at/created_at 全格式直出。

**修正**：GET 筛选表单（status：pending/approved/rejected）；字典映射
（personal=个人/company=企业、manual=手动录入/idcard=实名认证，原始值兜底）；分页；
时间格式化到分钟。

## P-78 [USR-03] 客户池整页静态原型——真数据完全不可见（P0，已解决 2026-09-28）

`views/user/customer.blade.php` 无 @forelse 循环，两行张三/李四写死假数据；后端
list/customerSave/customerAssign 端点齐备但全裸；staff_options 传参未使用；筛选
"注册来源"控件对应表无 source 列（幽灵筛选）；"站点数"列无数据支撑；无分页。

**修正**：整页重写——真绑定列表（客户名+公司/邮箱、手机、负责人 staff 实绑、时间）、
GET keyword 筛选（闭包包裹）、分页、新增/编辑弹窗（data-* 回填）、分配弹窗
（staff_options 下拉 + 空态提示）、移除站点数/来源幽灵列与死 checkbox 列。

## P-79 [USR-03] customerSave/customerAssign 员工ID写进 user_id 列（P1，已解决 2026-09-28）

`'user_id' => (int) $request->input('staff_id', 0)`——把负责人（cloud_team_member.id）
写入 user_id（绑定平台用户语义，belongsTo CloudUser）；customerAssign 的 transfer
同样 update user_id。语义错位产生关联脏数据（且 name 必填无校验、staff 存在性不校验）。

**修正**：两端点统一写 staff_id（CustomerService::transfer 同步改 staff_id，注释
定案语义）；customerSave name 必填、staff_id>0 时存在性校验、补 landline 字段
（表既有列）；user_id 绑定语义保留（当前无 UI 入口，不暴露）。

## P-80 [USR-03] 客户列表 keyword orWhere 未闭包包裹（P2，已解决 2026-09-28）

`CustomerService::list` keyword 分支 `$query->where(name)->orWhere(phone)` 无闭包
（当前无前置条件未实际出错，后续任何前置 where 加入即全局 or 泄露）。

**修正**：闭包包裹；与 UserService::list 同款写法。

## P-81 [USR-04] 操作记录整页静态原型（P1，已解决 2026-09-28）

`views/user/log.blade.php` 无循环、三行写死假数据；控制器 keyword/action 筛选与
分页齐备但视图不渲染；with('user') 已加载但操作用户列写死。

**修正**：整页重写——真绑定（ID/操作用户（nickname 兜底 #uid）/操作类型徽章/
操作内容（detail JSON 解析 k=v 展示，空 '-'）/IP/时间格式化）、action 字典
（login=登录/register=注册，原始值兜底）、GET 筛选表单（keyword + action 下拉）、
分页。

## P-82 [USR-04] log() 不支持 user_id 筛选（P2，已解决 2026-09-28）

详情页"查看全部"链接 `user/log?user_id=x`，但 log() 无该筛选 → 语义死链。

**修正**：控制器补 user_id 精确筛选（与 keyword/action 叠加）。

## P-83 [USR-05] 购买记录无筛选表单/分页 + 时间全格式（P2，已解决 2026-09-28）

后端 keyword/pay_status 筛选支持但视图无表单；无翻页链接（仅总数）；created_at
全格式直出；product_type 原始值直出。

**修正**：GET 筛选表单（keyword/pay_status 下拉）、分页链接、时间到分钟、
product_type 字典（goods=商品/application=应用/bundle=套餐，原始值兜底）。

## P-84 [USR-05] order()/orderExport() 不支持 user_id 筛选（P2，已解决 2026-09-28）

详情页"查看全部"链接 `user/order?user_id=x` 语义死链；导出无法按用户过滤。

**修正**：order() 与 orderExport() 同步补 user_id 精确筛选（导出链接携带同条件）。

## P-85 [USR-05] 购买记录 CSV 导出公式注入（P3，已解决 2026-09-28）

fputcsv 直出 order_sn/product_name 等含用户可控文本的单元格，以 =/+/-/@ 开头的值
被 Excel/WPS 当公式执行（CSV Injection）。

**修正**：输出前对危险前缀单元格补 `'` 前缀（标准缓解），沿用 UTF-8 BOM。

## P-86 [USR-02] cert_data 三处写入链双重编码（P1，已解决 2026-09-28）

CloudDeveloper 模型声明 `cert_data => array` cast，但三处写入链在 update/create 前手动
`json_encode` → cast 再编一次 → 库内存"JSON 字符串的 JSON 字符串"（实测走查复现：审核
通过后 cert_data 变 JSON string 标量）。读取端单次 decode 只能得到字符串，视图/年审
merge（api `array_merge((array)$developer->cert_data ...)`）全部拿到垃圾值。三处：
① DeveloperService::review（update 前 encode）；② DeveloperService::save（api register
传入 encode 串，updateOrCreate 再编）；③ app/DeveloperController::apply（create 前
encode）。

**修正**：① review() 直接传数组由 cast 编码；② save() 对字符串入参 json_decode 归一
（兼容外部传串）；③ api register 改传数组、app apply 改 `is_array ? 原样 : decode ?: []`。
存量 38 行中 37 行为正常 JSON 对象（来自 idcard 路径），1 行双重编码为本次走查测试行，
已真删随测试清理。

---

## WO 组（工单列表/分类）问题清单（P-87~P-99，2026-09-28 执行）

## P-87 [WO-01] 工单列表/详情关系对象直接 echo 致用户整行 JSON 泄露（P0，已解决 2026-09-28）

index 视图 `{{ $item['user'] ?? '-' }}`/`{{ $item['category'] ?? '-' }}`、detail 视图
`{{ $order['user'] ?? '-' }}`/`{{ $order['category'] ?? '-' }}`/`{{ $order['executor'] ?? '-' }}`
——与 USR-02 P-75 同型：eager load 的模型对象被当字符串 echo（`__toString`=toJson），
每行输出用户/成员整行 JSON（**cloud_users 含 api_token 明文**；列表页 20 行 × 每行泄露）。

**修正**：全部改字段实绑——提交人 `$item['user']['nickname'] ?: '#'.user_id`、分类
`['category']['name']`、执行人 `['executor']['name']`（关系 NULL 安全短路）；浏览器实测
detail 页 body api_token 出现 0 次。

## P-88 [WO-01] addLog 写 'remark' 键致备注列全量丢失（P0，已解决 2026-09-28）

`WorkOrderService::addLog()` create 传 `'remark' => $remark`，而 cloud_work_log 备注列名
为 **note**（remark 非 fillable）→ 批量赋值静默丢弃，**全部工单日志备注丢失**（库内实测
77 行 note 全 NULL，created/assigned/verified 等含关键上下文的备注全部没有落库）。
api 端 feedback、app 端 reply/submit 共享此缺陷（服务层单点）。

**修正**：addLog 改写 `'note' => $remark`；浏览器端到端实测关闭工单备注
（walkthrough-close-test）正确落库并可展示。

## P-89 [WO-01] 全部工单 AJAX 按 res.code===0 判断成功（P1，已解决 2026-09-28）

index/detail 视图 7 处 fetch 按 `res.code === 0` 判断——message() 的 code **恒为 0**
（error 也是 0）→ 失败响应也走成功分支 alert 成功文案并刷新。reply 按 `res.msg` 取文案
（实际字段 message）恒 undefined。

**修正**：统一 `res.type === 'success'` 判断 + `res.message` 文案（C2 约定，USR 组同款）。

## P-90 [WO-01] 列表筛选/分页不可用（P1，已解决 2026-09-28）

筛选 input/select 无 name、按钮为 JS 读值拼 URLSearchParams——keyword/status 可用但
**category_id 无对应控件**（服务端支持）；**无分页链接**（43 条只显示 20 条，无翻页手段）。

**修正**：GET form 提交（keyword/status/category_id 三控件 + 重置链接）+ 分页
（pageQuery + http_build_query 模式，共 N 条/页码展示）；浏览器实测状态筛选
（pending_process→2 行）、order_sn 精确关键词（→1 行）、第 3 页翻页全通过。

## P-91 [WO-01] index 控制器 status_map 与 getStatusMap() 双源不一致（P2，已解决 2026-09-28）

index() 内联字符串版 status_map（'待验证' 等文案与 detail 页 getStatusMap() 徽章版
不一致），视图用 `is_array($v) ? $v['label'] : $v` 兜底——两处维护必然漂移。

**修正**：index() 统一传 `$this->getStatusMap()`；移除视图 is_array 兜底。

## P-92 [WO-01] detail/log 视图字段错位（P2，已解决 2026-09-28）

日志操作人绑 `$log['operator']`（不存在列/关系，恒空）；备注绑 `$log['note']` 但写入方
从来写不进（P-88）；变更前/后列绑 before_data/after_data（表列存在但全库无写入方，恒空，
页面两列永远是"—"占位）；action 原始英文值直出；报告人头像取 `mb_substr($report['user'],0,1)`
（对象转 JSON 后恒 "{"）。

**修正**：操作人/报告人改 user 关系昵称实绑（user_id=0 兜底「运营」）；action 中文字典
（created=创建工单/reported=处理反馈/verified=核查通过/closed=关闭工单 等 10 项，log 与
detail 右侧时间线共用）；日志页保留变更前/后列（读端兜底，写入侧若未来接入自动生效）；
时间格式化到分钟。

## P-93 [WO-01] transition/updateStatus 无状态白名单（P2，已解决 2026-09-28）

`updateStatus()` 接受任意字符串写入 status（varchar(20)）→ 可写脏状态值破坏状态机字典。

**修正**：服务层 `WorkOrderService::STATUSES` 常量（9 个合法值）+ updateStatus 白名单
校验 + 同值流转守卫；HTTP 实测 hacked_status 被拒。

## P-94 [WO-01] close 无重复关闭守卫 + detail 页无关闭入口（P2，已解决 2026-09-28）

`close()` 对已 closed/completed 工单可再次执行（重写状态+重复日志）；close 端点在全站
视图无任何调用方（死端点）——detail 页原只有「回复」，无关闭/验证/完成/通知操作入口。

**修正**：close 加状态守卫（已关闭/已完成拒绝重复关闭）；detail 页头补状态条件操作按钮组
（已验证/处理完成/通知反馈/关闭工单，按状态显隐，与列表行按钮同套 JS）；HTTP 实测重复
关闭被拒。

## P-95 [WO-01] verify/completeProcess 执行人无存在性校验 + 管理端回复归属错位（P2，已解决 2026-09-28）

① verify/completeProcess 手动指定 executor_id>0 时不校验团队成员存在性，不存在 id 直写
executor_id（执行人列显示 '#' + 幽灵ID）；② `report()` 默认 `user_id=1`——运营回复被挂到
user_id=1 的**真实用户**名下（用户端按 user_id 比对区分「我/客服」，运营回复会被显示为
用户自己的发言）；空内容可提交。

**修正**：① 手动指定时 CloudTeamMember 存在性校验（不存在抛错）；② 管理端回复归属
user_id=0（无账号即「运营」，用户端 `user_id==创建人` 比对天然区分客服）+ content 必填
trim 校验；HTTP 实测不存在执行人/空回复均被拦截。

## P-96 [WO-02] 工单分类整页静态原型（P1，已解决 2026-09-28）

`views/work_order/category.blade.php` 无循环，4 行写死假数据（功能问题/使用问题/建议反馈/
账号问题，工单数 23/15/8/12 全假）——真数据 2 行（功能咨询/Bug反馈）完全不可见；新增分类/
编辑/删除按钮全裸无任何功能。

**修正**：整页重写——真绑定列表（父级缩进+父级名解析/处理类型字典/工单数实算/排序/
需核查与部门属性徽章/停用标注）、新增/编辑页内弹窗（data-* 回填 + 上级分类下拉 +
部门下拉空态兜底「暂无部门，可留空」+ need_verify/is_open 开关 + 编辑时自身选项禁选）、
删除 confirm 接线（提示子分类/在用工单守卫）；AJAX type 判断。

## P-97 [WO-02] category() 死代码 $departments 查询（P2，已解决 2026-09-28）

`CloudTeamMember::select('name as department_name')->distinct('name')->pluck(...)` 查询
结果从未传入视图（死代码），且语义错位——「部门」实体是 cloud_team（页尾已有正确查询
传入），把成员姓名去重当部门列表是概念混淆。

**修正**：移除死代码；视图部门下拉统一用 CloudTeam 数据（team 组未执行，当前 0 行 →
空态兜底）。

## P-98 [WO-02] categorySave 全链无校验（P2，已解决 2026-09-28）

name 空名可建；parent_id 不校验存在性（幽灵父级ID）且**编辑时可自引用**（parent_id=自身
id → 树结构自引用，分类从树中错乱消失/重复显示）；handler_type 任意串入库（varchar(20)
无白名单）；default_department_id 不校验存在性（幽灵部门ID）。

**修正**：name 必填 trim 校验；handler_type 白名单 dev/staff（视图同步两选项）；parent_id
存在性 + 非自引用守卫；default_department_id 存在性守卫（0/null 放行=不指定）；HTTP 实测
6 分支（空名/bad handler/bad parent/自引用/bad department/在用删除）全拦截。

## P-99 [WO-02] 分类工单数无实算（P3，已解决 2026-09-28）

原型工单数为写死假数字；后端 categories() 也不带计数。分类列表「工单数」列是管理员判断
分类使用情况的关键指标。

**修正**：CloudWorkCategory 补 workOrders 关系（hasMany CloudWorkOrder，SoftDeletes 全局
scope 天然排除软删工单=在用口径）；控制器 selectRaw groupBy 实算 pluck 传视图；实测
功能咨询 44（42 工单+api-verify 新增 2）与库内一致。

## TEAM 组（部门/人员/事项/资产）问题清单（P-100~P-117，2026-09-28 执行）

## P-100 [TEAM-01] 部门管理整页静态原型（P0，已解决 2026-09-28）

views/team/index.blade.php 无 @foreach，写死 4 行假数据（技术部/前端组/后端组/客服部），
列表列「负责人/排序」为表不存在字段（cloud_team 仅 name/parent_id/code），真数据完全
不可见；新增/编辑/删除按钮全部无 JS 接线（save/delete 端点在视图零调用方）。

**修正**：整页重写——真绑定（树形两层级缩进/编码/人员数实算/时间到分钟）、新增/编辑
弹窗（data-* 回填 5 项）、「添加子部门」预选父级、删除确认接线（res.type 判断）；
控制器 member_count 逐行 count（N+1）改单查询分组实算。浏览器端到端实测：新增顶级/
子部门落库渲染、编辑改名+编码、删除成功路径、空态展示全通过。

## P-101 [TEAM-01] 部门 save 全链无校验（P2，已解决 2026-09-28）

save() 直接透传 name/parent_id：空名可建；parent_id 任意值接受（不存在父级、自引用、
子级作父级建三层均可行）——而 index() 只平铺两层，三层节点入库后**不可见且无法从
UI 管理**（幽灵节点）。code 超 32 字符在非严格会话静默截断。

**修正**：服务层 validateDepartment()——name 必填+64 长度、code 32 长度（空串归一
null）、parent_id=0 或存在的顶级部门（与两层 UI 自洽）、编辑时父级=自身拒绝；
deleteDepartment/updateDepartment findOrFail 改 find+中文报错。HTTP 实测 4 守卫分支
（空名/三层/自引用/有子部门删除）全部中文拒绝文案。UI 同步约束：编辑顶级部门时
父级下拉锁定「无」，防其子部门变三层不可见节点。

## P-102 [TEAM-02] 人员管理整页静态原型（P0，已解决 2026-09-28）

views/team/member.blade.php 无 @foreach，写死 3 行假数据；列「角色/状态」
（部门负责人/在职/已离职）为表不存在字段（实际 name/phone/email/position/job_number/
department_id/user_id/type）；「添加成员」按钮无接线（memberSave/memberDelete 零调用方）。

**修正**：整页重写——真绑定（成员卡/部门实绑/岗位/工号/类型徽章/绑定用户昵称/时间到
分钟）、GET 筛选表单（keyword/department/type）、新增编辑弹窗（10 项 data-* 回填）、
绑定用户弹窗（复用 SITE-02 P-38 模式，选人/清除/昵称搜索）、删除确认、分页。
浏览器端到端实测：新增（含选人回填）→ 列表渲染 → 编辑回填 10 项 → keyword/type 筛选
→ 删除链路全通过。

## P-103 [TEAM-02] members() 筛选参数死代码（P2，已解决 2026-09-28）

控制器接收 keyword/type 并传给服务层，服务层只处理 department_id——keyword/type
筛选完全无效（form 传了也被吞）。

**修正**：members() 补 type 精确筛选 + keyword 四字段（name/phone/email/job_number）
LIKE 闭包；department 关系预载（部门列实绑）。

## P-104 [TEAM-02] memberSave 全链无校验 + type 默认值三套词汇冲突（P2，已解决 2026-09-28）

memberSave 透传全部字段：空名可建；type 默认 'dev' 与表默认 'comprehensive' 不一致
（表里还有 DashboardService 在统计的 'admin'/'member'——四套词汇并存）；department_id/
user_id 无存在性校验；超长字段（phone 20/email 128/position 64/job_number 32）在非
严格会话静默截断。

**修正**：validateMember()——name 必填+64 长度、email 格式+128 长度、phone/position/
job_number 长度守卫（空串归一 null）、type 白名单 comprehensive/dev/staff（默认对齐
表默认 comprehensive）、department_id/user_id >0 时存在性校验。HTTP 实测 5 守卫分支
（空名/坏类型/不存在部门/不存在用户/坏邮箱）全部中文拒绝。**跨片待办**：DashboardService
按 type='admin'/'member' 统计的口径失真（现库恒 0），留 DAS-01 执行时对齐。

## P-105 [TEAM-02] removeMember 无在办事项守卫（P2，已解决 2026-09-28）

删除成员不检查其负责事项——删除后事项 assignee_id 悬挂（列表负责人列显示 '#id'）。

**修正**：removeMember 有 pending/processing/confirming 事项时拒绝（提示条数与转派
建议）；findOrFail 改 find+中文报错。HTTP 实测：成员挂 1 个 pending 事项时删除被拒，
事项删除后删除成功。**定案**：仅守卫本模块活跃事项；USR-03 客户 staff_id、SAL-02
商机负责人等跨模块引用删除后走各页既有 '#' 兜底展示（分配时各自有存在性校验）。

## P-106 [TEAM-03] addTaskLog 写 user_id/remark 键致操作人与备注全量丢失（P0，已解决 2026-09-28）

`TeamService::addTaskLog()` create 传 `'user_id' => ..., 'remark' => ...`，而
cloud_team_task_log 实际列为 **operator_id/note**（两键均不在 fillable）→ 批量赋值
静默丢弃，**库内实测 6 行存量 operator_id/note 双列 100% NULL**。P-88（工单 addLog）
同型第三例、KEY-01 服务层列名错位同族——TEAM 组第 3 处系统性键名错位。

**修正**：addTaskLog 改写 operator_id/note（签名同步重命名）；管理端动作
operator_id=0 表示运营（WO-01 user_id=0 定案同款，全部写入方均为管理端）；浏览器
实测转结链路 5 条新日志 operator_id=0 + note 全落库。存量 6 行 note 不可恢复
（从未落库），不做假回填，视图 '-' 展示。

## P-107 [TEAM-03] task_log 视图 echo operator 关系对象（P0 泄露隐患，已解决 2026-09-28）

`{{ $item['operator'] ?? '-' }}` 直接 echo 关系对象——当前因 operator_id 全 NULL
（P-106）暂未泄露，但 P-106 修复后此处将**懒加载并输出 cloud_users 整行 JSON
（含 api_token 明文）**。P-75/P-87 同型第四处。

**修正**：与 P-106 同片修复——控制器 with('operator') 预载，视图改昵称实绑
（operator_id>0 → nickname、=0 → '运营'、NULL → '-'、悬空 → '#id'）；
实测日志页 api_token 出现 0 次。

## P-108 [TEAM-03] task 视图 AJAX 按 res.code===0 判断成功（P1，已解决 2026-09-28）

转结/进度两处 fetch 按 `res.code === 0` 判断——message() 的 code 恒 0（error 也是
0）→ 失败响应也走成功分支 alert 成功并刷新（P-89 同型第五处）。

**修正**：统一 `res.type === 'success'`（isOk）+ `res.message` 文案；全部视图按此约定
重写。

## P-109 [TEAM-03] 事项管理端点视图零调用方（P1，已解决 2026-09-28）

taskSave（新增/编辑）、taskDelete、taskLog 三个端点在 task 视图无任何入口——页面
无新增按钮、无行内编辑/删除/日志链接；task_log 页成为不可达死页（taskDelete 唯一
调用方是走查脚本）。T10 只接了转结/进度两个动作。

**修正**：task 视图补齐——新增事项按钮 + 编辑弹窗（8 项 data-* 回填含 datetime-local
时间回填）、行内删除（确认文案注明日志一并删除）、行内「日志」链接（taskLog 页可达）；
弹窗状态下拉禁选 transferred（仅转结产生）。

## P-110 [TEAM-03] taskSave 全链无校验 + progress 无 clamp（P2，已解决 2026-09-28）

title 必填缺失；status/priority 任意字符串入库（无白名单）；assignee_id 无存在性
校验；progress 无 0-100 clamp（tinyint 列宽 127，非严格会话越界值静默变形）；
start_at/end_at 无格式校验；已转结事项可被编辑破坏只读语义。

**修正**：服务层 validateTask()——title 必填+255 长度、status 六态白名单、priority
三级白名单、assignee_id>0 存在性、progress clamp、时间 strtotime 归一 Y-m-d H:i:s、
completed 态 progress 强制 100、transferred 只读守卫（updateTaskProgress 同守卫）。
HTTP 实测 5 分支（空标题/坏状态/坏优先级/不存在负责人/越界进度联动）全拦截。

## P-111 [TEAM-03] updateTask 不写流水（P2，已解决 2026-09-28）

事项内容/状态变更不产生任何日志——状态与流水不同步（created/completed/transferred
有日志、updated 无）。

**修正**：updateTask 在事务内 diff 变更字段，写 'updated' 日志 + after_data 记录
变更前后值（该表 before_data/after_data 列首次有写入方）；库内实测 after_data JSON
`{"title":{"new":...,"old":...},"priority":{...}}` 正确落库，日志页 note 展示变更
字段清单。

## P-112 [TEAM-03] transferTask/createTask 跨写缺事务（P2，已解决 2026-09-28）

转结跨 4 写（新建+改状态+2 日志）、创建跨 2 写（新建+日志）无事务包裹——中途失败
致半程状态（如原事项已转结但新事项未建）。

**修正**：createTask/updateTask/updateTaskProgress/transferTask/deleteTask 全部
\DB::transaction 包裹（P-18/P-31 先例同款）。

## P-113 [TEAM-03] taskDelete 控制器直连模型 + 孤儿日志（P2，已解决 2026-09-28）

taskDelete 绕过服务层直接 `CloudTeamTask::findOrFail($id)->delete()`——日志不清理，
删除后留下孤儿日志行（task_log 页按 task_id 仍可访问已删事项日志，标题空）；not
found 抛英文 ModelNotFound。

**修正**：下沉服务层 deleteTask()——事务内先删该任务全部日志再软删任务；
findOrFail 改 find+中文报错。库内实测删除后孤儿日志 0 行。

## P-114 [TEAM-03] tasks() keyword 筛选死代码 + 视图无筛选表单/分页（P2，已解决 2026-09-28）

控制器 filters 带 keyword 但服务层不处理（title 搜索无效）；视图无筛选表单
（status/assignee_id 筛选能力存在但无入口）、无分页（>20 条不可见）。

**修正**：tasks() 补 title LIKE；视图补 GET 筛选表单（keyword/status/assignee_id
三控件 + 重置）+ 分页（pageQuery 模式）；实测 keyword=T10 精确 10 行。

## P-115 [TEAM-03] 负责人解析漏软删成员（P3，已解决 2026-09-28）

task() 的 $members 默认软删过滤——存量 10 行 assignee_id=1（成员已软删）负责人列
显示 '#1'。

**修正**：withTrashed 供名字解析（select 含 deleted_at），软删成员显示
「名称（已移除）」；实测种子 10 行正确显示「调度测试员（已移除）」。

## P-116 [TEAM-03] transferTask 用户时间输入未归一致 Carbon "Data missing"（P1，执行中新发现，已解决 2026-09-28）

transferTask 把用户输入的新结束时间直接写 `'end_at' => $newEndAt`——Laravel 6
datetime cast 走严格 `Carbon::createFromFormat('Y-m-d H:i:s', ...)`，**任何缺秒格式
（如 'YYYY-MM-DD HH:MM'）抛 InvalidFormatException: Data missing**，转结必失败。
T10 遗留（当时验收用完整秒格式未暴露）；strtotime 前置校验通过了短格式，故障点在
cast。浏览器转结 prompt 提示语含 "YYYY-MM-DD HH:MM:SS" 但用户输入短格式即触发。

**修正**：守卫后归一 `$newEndAt = date('Y-m-d H:i:s', strtotime($newEndAt))`；
tinker+HTTP 双实测 '2026-10-10 18:00' 转结成功（新事项生成/双日志/transferred_from
关联/end_at 归一落库）。

## P-117 [TEAM-04] 资产管理整页静态原型（P0，已解决 2026-09-28）

views/team/asset.blade.php 无 @foreach，写死 3 行假数据（MacBook Pro/SSH Key/阿里云
ECS）；列「归属部门/使用人/价值」为表不存在字段（实际 name/type/description/status/
owner_id，owner 为 cloud_users 用户非部门成员）；「新增资产」按钮无接线
（assetSave/assetDelete 零调用方）。

**修正**：整页重写——真绑定（名称/类型徽章/描述/状态徽章/负责人昵称实绑（owner
关系预载，不 echo 关系对象）/时间到分钟）、新增编辑弹窗（7 项 data-* 回填）、负责人
选择弹窗（选人/清除/昵称搜索）、删除确认、分页。浏览器端到端实测：新增（含选人）
→ 渲染 → 编辑回填 7 项 → 更新 → 删除 → 空态全通过。

## P-118 [TEAM-04] assetSave 字典错位 + 全链无校验（P2，已解决 2026-09-28）

type 默认 'physical' 与表默认 'virtual' 不一致、status 默认 'active' 与表默认
'available' 不一致（两键均无白名单，任意字符串入库）；owner_id 无存在性校验；
name 必填缺失（128 列宽非严格会话静默截断）；findOrFail 抛英文。

**修正**：validateAsset()——name 必填+128 长度、type 白名单 physical/virtual（默认
对齐表默认 virtual）、status 白名单 available/in_use/scrapped（默认对齐表默认
available）、owner_id>0 存在性校验、description 空串归一 null；findOrFail 改
find+中文报错。HTTP 实测 5 分支（空名/坏类型/坏状态/不存在负责人/删除不存在）全
中文拦截。**字典定案**：type=实物/虚拟、status=可用/使用中/报废（控制器与视图
badge 同源映射）。

## P-119 [SAL-01] orderDetail 模型整行 JSON 输出（api_token 泄露）+ 无转义 XSS 面（P0，已解决 2026-09-28）

orderDetail() 返回 `response()->json(['code'=>0,'data'=>$order])`——with('user') 预载的
CloudOrder 模型整体序列化，user 关系整行（**含 api_token 明文**）随响应输出；前端 JS
`for (var k in d)` 无转义拼接全部键值进 innerHTML（存储型 XSS 面）。P-75 同型。

**修正**：orderDetail 白名单字段化（order_sn/买家昵称/类型/商品名/原价/实付/状态/支付
时间/创建时间，金额带 ¥ 前缀规避 JSON_NUMERIC_CHECK 形状变化，时间 substr 到分钟）；
视图改固定标签 + escapeHtml 渲染。浏览器实测详情弹窗 9 字段渲染、无模型 JSON。

## P-120 [SAL-01] 详情/退款双链路 100% 断裂：前端传 id 后端读 order_sn（P0，已解决 2026-09-28）

order 视图详情/退款按钮均传 `id`，orderDetail()/refund() 却读 `order_sn` 输入——两
操作必然失败（详情恒"订单不存在"）。

**修正**：后端两方法改按 id 查订单（find），服务层 applyRefund($orderSn) 签名不动
（site.php/api/app 共享），控制器内解析。浏览器实测取消链路（pending→已取消）与
退款错误链路（支付服务"该记录未支付或已失效"中文反馈经统一 message() 返回）全通。

## P-121 [SAL-01] 销售概览整页静态假数据（P1，已解决 2026-09-28）

main() 写死总额 128960/月增 12.5%/总订单 156/今日订单 2 行假数据；视图另写死
应用/套餐销售排行各 3 行假数据与装饰性时间下拉（死控件）。

**修正**：全部实算——总额/月度与环比（环比除零防护：上月 0 且本月>0 记 100%）/
总订单与环比/待支付订单/待开票数/今日销售额/今日订单实查（limit 10）/商品·套餐
销售 TOP3（paid 订单按 product_name 分组 SUM 实付，selectRaw 常量无用户输入）；
移除假下拉与假排行，空态兜底。浏览器实测真实渲染（总销售额 ¥2,376.00/待支付 31/
待开票 33/发票测试套餐 36 单等）。

## P-122 [SAL-01] orderDetail 裸 response()->json 违反统一响应（P2，已解决 2026-09-28）

**修正**：改 `$this->message([...], '', 'success')` 统一结构；视图 AJAX 判定
`res.code === 0` 改 `res.type === 'success'`（P-89/P-108 同型第三组）。

## P-123 [SAL-01] 订单列表页无任何 UI 入口（孤儿页）（P2，已解决 2026-09-28）

菜单「订单管理」指向 main()（销售概览），订单列表 index() 页面全站无链接指向——
只能手输 URL 到达。销售概览亦无返回列表入口。

**修正**：销售概览「近期订单」卡头补「查看全部订单 →」链接（wurl
m/qingcloud/sales/index）。不改动菜单结构（概览保留作销售组首页）。

## P-124 [SAL-01] order 视图筛选/分页/时间/假列四项缺陷（P2，已解决 2026-09-28）

筛选输入无 name 属性、JS 用 `document.querySelector('select:nth-of-type(1)')` 脆弱
选择器取值；无分页块（仅总数）；「支付方式」列恒 '-'（cloud_order 无该列，假数据
列）；created_at（datetime cast）直接 echo 输出 ISO 格式（2026-09-28T22:31:39.000000Z）。

**修正**：筛选改 GET form + name 属性原生提交（TEAM-02 同款，输入回填保持）；补
筛选保持型分页块；移除支付方式假列（表无此数据不展示，流水备注中可查）；时间列
substr(0,16) 格式化（P-27 同款读端处理）。

## P-125 [SAL-01] cloud_user_flow.type 迁移注释与实际写入词汇不一致（P3，登记不修）

迁移 000002 注释「withdraw提现/refund退款/income收益」，实际写入方词汇为
withdraw（api 提现）/purchase（OrderService 购买）/refund（OrderService 退款）——
purchase 为注释缺失词汇。仅为列注释漂移，不改行为；避免为注释单独发 alter 迁移，
留待该表下次自然变更时顺带修正。

## P-126 [SAL-02] 商机页 staff 下拉 echo 模型对象（下拉渲染整行 JSON）（P0，已解决 2026-09-28）

`@foreach($staff_options) <option value="{{ is_numeric($k) ? $v : $k }}">{{ ... $v }}</option>`
——$staff_options 为 CloudTeamMember 模型集合，$v 是模型对象被 echo（__toString=toJson），
一旦有在职成员，下拉每个选项的 value 与文本都是成员整行 JSON（含 user_id/手机/邮箱）。
当前因成员全部软删暂为空态未实际泄露（P-75 同型第五处，潜伏态）。

**修正**：下拉改 `value={{ $member->id }}` + 文本 `{{ $member->name }}`；列表负责人列
预载 staff 关系实绑昵称（软删成员显示 #id 兜底、未分配显示「未分配」）。

## P-127 [SAL-02] 编辑回填错位三连：DOM 文本取值/select 回填昵称/状态不回填（P0，已解决 2026-09-28）

编辑弹窗从行 DOM 文本取值（td:nth-child 定位），staff select 的 value 被赋成负责人
昵称文本（必然匹配失败回填为空）；status 下拉完全不回填——编辑保存会把商机状态
静默重置为第一项 pending。负责人文本赋值还会把 '-' 兜底当真实值写入。

**修正**：编辑按钮改 data-* 全字段携带（id/title/customer/contact/value/source/
staff_id/staff_name/status/description），JS 按 dataset 回填；描述字段补入弹窗
（原表单缺该字段，模型 fillable 有列但管理端不可编辑）。

## P-128 [SAL-02] leadSave 全链无校验 + leadTransition 无状态白名单（P1，已解决 2026-09-28）

title/customer_name 必填缺失（128/64 列宽非严格会话静默截断）；estimated_value 无
数字/范围校验；status 任意字符串入库；staff_id 无存在性校验（软删成员不可再指派）；
update findOrFail 抛英文异常。P-118 同型。

**修正**：SaleLeadService 新增 validateLead()——create 全量校验、update 仅校验提交
的键（支持 transitionLead 单键流转）；title 必填 128/customer_name 必填 64/contact 64/
source 50 长度守卫（空串归 null）；estimated_value 数字≥0 且≤99999999.99（空串归
null）；status 白名单 pending/won/lost（STATUSES 常量）；staff_id>0 存在性校验（软删
自动排除）。HTTP 实测 7 分支中文拦截（不存在负责人/坏状态/坏金额/超长标题/空新增/
坏流转/删除不存在）。

**执行中新发现**：leadSave 控制器原来无条件构造全量键（缺省空串），部分更新（如仅
改负责人）会误触 title 必填——改为 $request->has() 仅收集实际提交的键，编辑语义改
为部分更新（全量表单提交行为不变）。

## P-129 [SAL-02] 推进按钮语义混乱 + 终态仍显示（P2，已解决 2026-09-28）

原「推进」按钮按状态数组顺序 pending→won→lost 逐步推进，won（已赢单）仍显示推进
按钮可"推进为已丢单"，语义错误；JS 注入 statuses 后 indexOf 定位脆弱。

**修正**：推进按钮定案语义「赢单」（仅 pending 显示，pending→won）；won/lost 为
终态，状态修改走编辑弹窗状态下拉（三态可选）。

## P-130 [SAL-02] deleteLead 裸 json + 无筛选表单 + 无分页 + 时间 ISO（P2，已解决 2026-09-28）

deleteLead 裸 response()->json({code,msg})；lead() 支持 status 筛选但视图无筛选表单；
无分页块；created_at（datetime cast）ISO 格式输出；lead() staff_options 未排除软删
（模型 SoftDeletes 默认作用域实际已排除，查询改 orderBy('id') 规范化）。

**修正**：deleteLead 改统一 message()（find+中文报错）；视图补 GET 筛选表单（status+
keyword，标题/客户名 LIKE 闭包）；补筛选保持分页；时间 substr(0,16)；AJAX 全部改
type 判定。

## P-131 [SAL-03] invoice_title 视图 echo user 关系对象（api_token 明文，全量泄露）（P0，已解决 2026-09-28）

`{{ $item['user'] }}` 对 with('user') 预载的 CloudInvoiceTitle 集合 echo——35 行抬头
每行输出 cloud_users 整行 JSON（**含 api_token 明文**），P-75/P-87/P-119 同型第 N 例，
本片为实际泄露量最大的一处（开票记录页在售 35 行全泄）。

**修正**：用户列改昵称/手机号/#id 三级兜底实绑。浏览器实测首行渲染「验证员A」，
无 JSON 特征字符。

## P-132 [SAL-03] invoice_record 视图引用不存在列 + echo title 关系对象（P0，已解决 2026-09-28）

视图引用 `$item['order_sn']`/`$item['user']`——cloud_invoice_record 实际列是 order_id
（归属经 order 关系间接关联），两列恒 null 渲染空白；`{{ $item['title'] }}` echo 预载
CloudInvoiceTitle 模型整行（含税号/地址/银行账号等开票敏感资料）。

**修正**：服务层 records() 预载改 with(['order.user','title'])；订单号经 order 关系
（order 已删显示 #order_id 兜底）、用户经 order.user 昵称实绑（无归属显示 '-'）、
抬头改 title_name 实绑（title_id=0 或抬头已删显示 '-'，税号入 title 属性悬浮）。
浏览器实测行渲染订单号/用户/抬头三列真实值。

## P-133 [SAL-03] 上传发票按钮状态字典错位——永不显示（P0，已解决 2026-09-28）

视图按钮组判断 `status === 'invoiced'` 显示「上传发票」，但 invoiceDo/complete() 写入
的状态是 'completed'——**开票完成后上传按钮永不出现**，uploaded 状态链路死锁。

**修正**：按钮组状态判定改 completed（pending→开票 / completed→上传发票 /
uploaded+invoice_file→下载），控制器 status_map 补徽章 class（pending 黄/completed
蓝/uploaded 绿）。浏览器实测开票后上传按钮出现。

## P-134 [SAL-03] invoiceDo 不收 invoice_no——发票号永不落库（P0，已解决 2026-09-28）

前端 prompt 收集发票号随请求提交，invoiceDo() 只读 id——弹窗输入的发票号被丢弃，
invoice_no 列全库无管理端写入方（32 行存量全 NULL）。

**修正**：invoiceDo() 接收 invoice_no（trim），complete($id, $invoiceNo) 落库（64 列宽
守卫；留空允许只标记开票）；complete 补 find+中文报错与状态守卫（仅 pending 可开票，
重复开票中文拒绝）。HTTP 实测发票号 INV-WALK-001 落库、uploaded 状态重复开票被拒。

## P-135 [SAL-03] uploadInvoice 前后端协议错位——上传 100% 失败（P0，已解决 2026-09-28）

前端 prompt 收集 URL 字符串放入 invoice_file 字段提交，后端 `$request->file('invoice_file')`
读上传文件——恒 null 报「请选择上传文件」，功能自始不可用；且原实现无文件类型/大小
校验（审计基准：文件上传校验）。

**修正**：视图改真文件上传（弹窗 input[type=file] + FormData multipart）；后端补四重
校验——记录存在（find 中文报错）/状态守卫（仅 completed 可传）/扩展名白名单
pdf|jpg|jpeg|png/大小≤10MB，store 落 public 磁盘后置 uploaded。页面内 FormData 实测：
pdf 上传成功（文件落盘 storage/app/public/invoices/202609/ + 状态 uploaded +
uploaded_at 落库）、exe/无扩展名拒绝、uploaded 状态重复上传拒绝，全中文反馈。

## P-136 [SAL-03] 建表迁移 060100 order_sn 与实库 order_id 漂移（P1，已解决 2026-09-28）

迁移定义 `cloud_invoice_record.order_sn` + index('order_sn')，实际库/模型 fillable/唯一
写入方（api DeveloperController invoiceApply）全部是 order_id——全新安装装出 order_sn
列后 apply()/records() 等全部读写崩坏。P-74 同型第二例（迁移与实库漂移）。

**修正**：迁移文件修正为 order_id + index('order_id')（含定案注释）；已执行环境迁移
记录不重跑零影响，无现库 schema 变更 → manifest 版本不提升（与 P-74 处理一致）。

## P-137 [SAL-03] 抬头编辑死按钮 + deleteInvoiceTitle 裸 json（P1，已解决 2026-09-28）

编辑按钮 alert('功能开发中')——api/app 端均无抬头创建/维护接口（invoiceApply 只校验
已有 title_id），管理端是抬头资料唯一维护入口，地址/银行账号等字段永久不可维护；
deleteInvoiceTitle 裸 response()->json 违反统一响应。

**修正**：新增 invoiceTitleSave 端点（InvoiceService::updateTitle/validateTitle 校验：
title_name 必填 128/tax_no 32/address 255/phone 20/bank_name 64/bank_account 32 长度
守卫、空串归 null、is_default 0|1 归一、user_id 归属不可改、$request->has 部分更新）+
编辑弹窗（7 项 data-* 回填）；deleteInvoiceTitle 改统一 message()（find+中文报错）。
浏览器实测编辑保存落库、keyword 筛选、删除软删全通过。

## P-138 [SAL-03] 开票/抬头页无筛选无分页 + 时间 ISO（P2，已解决 2026-09-28）

两页仅总数无分页块（开票记录 32 行已 2 页）、无筛选表单；apply_at/invoiced_at/
created_at（datetime casts）ISO 格式输出；records() 无任何筛选。

**修正**：records() 补 status 白名单筛选 + keyword（发票号/订单号 orWhereHas）；抬头页
补 keyword（抬头名称/税号 LIKE）；两页补筛选保持分页；时间 substr(0,16)；AJAX 改
type 判定。筛选实测 status/keyword 精确。

## P-139 [SAL-03] public/storage 软链指向失效旧路径（P2，登记待授权）

框架 `public/storage` 软链目标 `/d/developer/php/www/wwwroot/qingframe/storage/app/public`
不存在（历史部署路径遗留）——发票文件上传后下载链接（/storage/...）404。上传功能
本身正常（文件落 storage/app/public）。软链位于框架 public/ 下，超出 AGENTS.md 授权
的「public/addons/ 软链修复」范围，**待用户授权后执行 `php artisan storage:link` 重建**
（Windows 需管理员权限）。

## P-140 [SYS-01] 参数配置页明文暴露短信验证码+真实参数被临时 KV 淹没（P0，已解决 2026-09-28）

`cloud_config` 被 api AccountController 用作运行时 KV（`sms_code:{phone}` 存**明文短信
验证码** JSON、`sms_sent_at:{phone}` 防刷时间戳），`ConfigService::all()` 无任何排除 →
管理端参数配置列表把 OTP 明文直接展示给任意登录管理员（可接管任意近期请求验证码的
手机号账户，P-131 同级泄露）。实库 98 行 100% 为该类临时键，真实参数行 0 个——页面
既有安全暴露又零可用内容。过期未验证的验证码行永久累积（仅验证成功才删除）。

**修正**：`ConfigService::all()` 按 `$ephemeralPrefixes`（sms_code:/sms_sent_at:）排除
运行时临时键 + 补 keyword 筛选（key/description LIKE）+ total 口径同步 + 排序改
updated_at desc。api 短信链路直连 CloudConfig 模型不受影响（api-verify 回归通过）。
浏览器实测：列表 0 行空态（98 临时键全部隐去）、测试行可见。临时键清理策略登记
P3 不修（自动清理属新功能）；pay_secret 属真实敏感参数但当前 0 行，保留可见，
未来接入时建议走专门密钥配置页（登记不修）。

## P-141 [SYS-01] config/settings 两视图 AJAX `res.code === 0`/`res.msg` 错型（P1，已解决 2026-09-28）

message() 的 JSON 输出 `{redirect,type,code,message,data}` 中 code 恒 0（错误分支
也是 0）且字段名是 message 非 msg——错误被当成功 reload、成功提示读 undefined。
P-89/P-108/P-122/P-138 同型第七、八处（C2 约定：`res.type === 'success'` + `res.message`）。

**修正**：config.blade.php（保存/清除缓存）与 settings.blade.php（保存）全部改
type 判定 + res.message；config 保存成功 reload、settings 保存成功提示后 reload。

## P-142 [SYS-01] auto_approve_developer 开启后永久无法关闭（P1，已解决 2026-09-28）

checkbox 未勾选时浏览器不提交该键，settingsSave 只收 `$request->input($key)` 非 null
才写入 → 关闭操作静默失效（写 '1' 后永为 '1'）。

**修正**：checkbox 键改 `$request->boolean($key)` 归一 '1'/'0' 恒写入；顺带补数值键
校验（order_auto_cancel_minutes ≥0、quota_warning_threshold 0-100，空串归 '0'）与
contact_email 格式校验，全中文报错。浏览器实测：勾选落库 '1' → 刷新回显 checked →
取消勾选落库 '0'，双向闭环；四处守卫全拦截。

## P-143 [SYS-01] 基本设置页无菜单入口——settings 全链路不可达（P1，已解决 2026-09-28）

MenuService 系统组只有「参数设置/系统日志」，settings/settingsSave/saveSettings 端点
与视图齐全但从菜单不可达（孤儿页）。

**修正**：MenuService 系统组补「基本设置」入口（m/qingcloud/system/settings）。
浏览器实测菜单渲染与页面可达。

## P-144 [SYS-01] setMultiple 链 description 被无条件覆盖清空（P2，已解决 2026-09-28）

`ConfigService::set()` updateOrCreate 无条件写 description——setMultiple 调 set($key,
$value) 传 null → 保存设置会把库内既有描述抹掉。

**修正**：description 非 null 才写入 payload（null=保留既有，空串=显式清空）。
tinker 实测：null 保留 'first desc'、空串清除。

## P-145 [SYS-01] 配置页编辑链路四处缺陷（P2，已解决 2026-09-28）

①save() 支持创建但页面无「新增配置」入口（pay_secret 等真实参数无维护途径）；
②编辑弹窗 description textarea readonly 且 echo 循环外未定义的 $item（死代码）；
③编辑回填取 DOM 文本（值含 '-' 占位歧义），P-127 同型；④列表无分页链接（>20 行
无法翻页）、时间未格式化、超长值无 title 悬停。另 save() 无 key 格式/列宽守卫
（key varchar(64)/description varchar(255)，strict=false 静默截断坑，KEY-01 同款）。

**修正**：config.blade.php 重写——新增配置按钮（复用弹窗，key 编辑态可输入/编辑态
readonly 切换）、编辑改 data-* 全字段回填、说明可编辑、分页（筛选保持）、时间
Y-m-d H:i、值/说明 title 悬停全文；save() 补 key 格式白名单
（`^[A-Za-z0-9_\.\-:]{1,64}$`）与 description 列宽守卫。浏览器实测新增→落库渲染、
编辑回填 3 项→改值落库、坏键名中文拒绝、筛选保持分页。

## P-146 [SYS-01] clearCache 端点无调用方（P2，已解决 2026-09-28）

管理端唯一缓存清理入口（`\Artisan::call('cache:clear')`）在所有视图无按钮，不可达。
DashboardService::clearCache() 只清 dashboard 专属键（且无 system_key 前缀，DAS-01
范围）。

**修正**：config 页头加「清除缓存」按钮（confirm → POST clearCache → 提示）。
浏览器实测 type=success「清除缓存成功」。

## P-147 [SYS-02] cloud_system_log 全库无写入方——系统日志页是无数据源死视图（P2，登记遗留）

grep 全应用无任何写入方（框架自有日志走 `system_logs` 表 + Exceptions\Handler），
实库 0 行。页面筛选/级别字典（info/warning/error）均为无数据验证的推测口径。
读端展示缺陷已随 P-148 修正（保证未来有数据时正确展示）；**管理端操作打点（写入链）
属新功能，登记 ROADMAP 由后续任务立项，不在片内建 logger**（不做假功能）。

## P-148 [SYS-02] log 视图 user 列渲染关系名+筛选控件无 name+无分页（P2，已解决 2026-09-28）

`{{ $item['user'] ?? '-' }}`：items 为模型，'user' 是关系非列 → 恒 null '-'
（若未来 with 预载则成 P-75 同型整行 JSON 泄露隐患）；筛选 keyword/level 控件无
name 属性、JS querySelector 脆弱取值；无分页链接；时间未格式化；level 筛选无白名单。

**修正**：控制器 log() 补 with('user') + level 白名单 + keyword 空值防护；log.blade.php
按 USR-04 范式重写——操作人昵称实绑（user_id=0 显「系统」、幽灵 id 显
#id（已注销）、有效用户链详情页）、GET 表单 name 化（免 JS）、分页（筛选保持）、
时间 Y-m-d H:i。浏览器实测（3 条临时行：真实用户/系统/幽灵）：三种操作人形态
渲染正确、api_token 出现 0 次、keyword/level 筛选精确、空态正确；临时行已清理。

## P-149 [DAS-01] getRecentSites 引用不存在关系致仪表盘整页 500（P0，已解决 2026-09-29）

`with(['authorizes' => ...])`——CloudWebsite 模型关系实为 `authorizations()`（P-25 勘察
期定名），DashboardService 从未同步 → RelationNotFoundException（tinker 实测：
`Call to undefined relationship [authorizes]`），IndexController::main 直调 → **仪表盘
整页 500**（QC-005 走查仅判 200+模块引用未暴露——当时该页可能尚在旧代码期）。同函数
两处连带：expire_at `(object)` 脏转换（模型无 cast 时是字符串包 stdClass）；
`$app->name` 取授权行自有 name 列（实库恒空串）而非授权应用名。

**修正**：关系改 `authorizations`（嵌套 `with('application')`），应用名取
`authorizations.first()->application->name`（tinker 实测返回「测试应用」，无授权行/
无应用时 '-' 兜底）；expire_at 读端 `substr((string), 0, 10)` 格式化——**不加 datetime
cast**（CloudWebsite 被 api/app 直出，加 cast 改变 API 输出形状，USR-01 定案沿用）。

## P-150 [DAS-01] 工单状态字典整体错位——待处理/紧急/待审批/动态四链路统计全部失真（P1，已解决 2026-09-29）

DashboardService 用 `pending/processing/resolved/closed` 四词，真实字典是
WorkOrderService::STATUSES 九态（pending_access/pending_verify/pending_process/
processing/processed/pending_accept/internal_accepted/completed/closed）——**P-24
同型的字典漂移，且为全任务最重的一处**：①getStats/getTodoItems 按
`['pending','processing']` 统计「待处理」（'pending' 不存在，实库 53 开口单
[51 pending_access + 2 pending_process] 卡片显示 **0**）；②「紧急工单」查
`status='pending'` 恒 0；③getPendingItems 查 processing 标「待审批」（processing=处理中，
语义错位）；④getActivities 字典 4 键全不在真实字典，全部工单动态退化为「更新」灰点。

**修正**：定案待处理口径 `PENDING_WO_STATUSES = pending_access/pending_verify/
pending_process/processing`（等待运营动作+处理中；验收环节与终态不算）——实测卡片
0→53、紧急工单 35；待审批=pending_verify（核查即审批动作，对应 WO verify 端点）；
getActivities 九态 label/点色全量对齐 WorkOrderController::getStatusMap（实测
「待接入」+bg-yellow-500）。

## P-151 [DAS-01] 销售图表 product_type 字典错位——两柱状系列恒 0、合计线错标（P1，已解决 2026-09-29）

图表柱状查 `product_type=application/service`：真实字典 goods/application/bundle
（USR-05 P-83），'service' 不在字典（恒 0），库内实付 56 单**全部 goods**（应用系列
也恒 0）；折线取全类型合计却标「套餐销售额」（bundle 才是套餐）。

**修正**：柱状改「应用销售额(application)/商品销售额(goods)」+ 折线「合计」，返回键
改名 applicationSales/goodsSales/totalSales，视图 legend/series 同步（实测 HTTP 页面
含「应用销售额」，tinker goods 系列有真实金额）。

## P-152 [DAS-01] 团队成员统计 type 口径与归一字典不一致（P1，已解决 2026-09-29，P-104 跨片待办）

TEAM-02 P-104 已把成员 type 归一为 comprehensive/dev/staff（表默认 comprehensive），
DashboardService 仍按 `admin/member` 统计（两词均不存在，现库恒 0）。

**修正**：按 comprehensive/dev/staff 三计，sub_text 改「综合 X / 开发 Y / 运营 Z」
（标签与 TeamController type_map 一致）。现库两成员均软删 → 卡片 0 为正确模型行为。

## P-153 [DAS-01] 总应用数卡片 trend 误用销售额趋势 + 上架/下架写死（P2，已解决 2026-09-29）

复制粘贴错误：卡片 1 `trend => $salesTrend`（月销售环比挂在应用数上）；sub_text
「上架 {总数} / 下架 0」——上架位显示的是总数（tinker 实测「上架 48 / 下架 0」，
实际 48 在线上架+2 软删），下架位写死 0。

**修正**：trend 改累计口径实算（calcTrend(总数, 总数-本月新增)，devTrend 同法）；
sub_text 上架=status online 计、下架=status offline 计（P-24 归一字典）。

## P-154 [DAS-01] 总授权站点卡片 trend 恒 0 写死（P2，已解决 2026-09-29）

卡片 2 `trend => 0` 硬编码，环比信息位永久空转。

**修正**：同 P-153 累计口径实算（本月新增站点参与环比）。

## P-155 [DAS-01] 图表周期按钮（近7天/近30天/本季度）无处理器=死按钮（P2，已解决 2026-09-29）

视图三个 .chart-period 按钮无任何 JS 绑定，数据仅服务端内嵌 7 天（clearCache 却
预清 7/30/90 三键——意图未实现的半成品）。

**修正**：新增 IndexController@salesTrend GET 端点（只读免 CSRF；days 白名单
7/30/90，message() 统一响应数组进 data）；视图 ES5 fetch（X-Requested-With 触发
AJAX 判定）+ active 样式切换 + 主题重建（MutationObserver）保持当前周期数据。
HTTP 实测 days=30 → type=success 30 个日期；days=45 → type=error「无效的统计周期」。

## P-156 [DAS-01] 缓存键无模块前缀（P2，已解决 2026-09-29，P-146 跨片待办）

五组 Cache::remember + sales_trend 键均为裸键（dashboard_stats 等），无任何隔离
前缀。SYS-01 P-146 登记"无 system_key 前缀"待 DAS-01 对齐——但核实
`CacheService::system_key()` 依赖框架 `key_all()` 内建注册表逐键登记（key_all 为
框架 app/Services 硬编码数组），登记=改框架，超出授权范围。

**修正（定案）**：模块级前缀常量 `KEY_PREFIX = 'qingcloud:dashboard_'` + `key()`
辅助方法统一生成（remember/forget 全量走同一入口，clearCache 同步）——符合 AGENTS
"应用内重新实现而非改框架"边界；qingcloud 无其他 Cache 使用方，无旧键兼容负担。
tinker 实测同会话 getStats 后 has(前缀键)=true、clearCache 后 false（database 驱动）。

## P-157 [DAS-01] IndexController 传 ~25 个死 URL 变量 + 视图假 IP 死回退（P3，已解决 2026-09-29）

main() 构造 32 个 `xxxUrl` 传递变量，layout 主导航实际由菜单服务+JS wurl shim 渲染
（P-03），仅 7 个被 dashboard 视图消费；视图「最近登录IP」else 分支硬编码
192.168.1.1（$request->ip() 恒非空，死分支），且当前请求 IP 标「最近登录」语义不准。

**修正**：精简为视图实际使用 7 项 + 新增 salesTrendUrl；假 IP 死回退删除，标签改
「本次访问IP」诚实表达数据来源。
