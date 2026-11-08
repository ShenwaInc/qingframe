# SM-014 加量包管理（CRUD）+ 购买记录 + 使用记录（1.11.0 / version_code 2026110801）

- 日期：2026-11-08
- 版本：1.10.0 → 1.11.0（应用仓库 commit `15e1d4f9`，已推送 `dev-main`）
- 关联：SM-010（套餐体系）、SM-012（结构自检）、SM-013（开通记录）

## 需求

后台增加加量包管理功能（CRUD）、加量包购买记录、加量包使用记录。

## 核心模型决策

**加量包 = 给"已持有套餐"的时长充值，不是独立的余额账户。**

购买 / 获赠后，把 N 分钟直接加进用户某一条生效中的持包记录
（`swa_meet_user_package.minutes_left`）。加量包本身**不带有效期、不带人数上限** ——
它依附于所充入的套餐，到期随套餐。

这样做的理由：如果加量包另立余额，就会和持包额度形成两套账，到期时间、
扣减顺序、退款回收全部要写两遍，必然出现"两处数字不一样"的运维问题。
（同 SM-013 的判断：同一笔账只落一张表。）

**购买记录与使用记录分开两张表。**
"买了几次"和"到账几次"不是一回事：作废/退款不改到账历史，
账本式追加才能追溯。两表通过 `buy_id` 关联。

## 数据表（三张，均 `hasTable` 幂等）

| 表 | 用途 | 关键字段 |
|---|---|---|
| `swa_meet_boost` | 加量包定义 | title / minutes / price / member_price / status / displayorder |
| `swa_meet_boost_buy` | 购买记录 | uid / boost_id / minutes（快照）/ price / source(buy\|gift) / status(0待支付 1已完成 2已作废) |
| `swa_meet_boost_use` | 使用（到账）账本 | buy_id / package_id（充入的持包）/ minutes / minutes_before / minutes_after |

快照字段（`boost_title` / `minutes` / `package_title`）是刻意的：加量包改名、
改价、甚至删除后，历史记录仍然能显示当时的真实内容。

## 页面（侧栏新增「加量包」菜单组）

### 1. 加量包列表 `/console/m/swa_meeting/boost`
- 关键词（名称/备注）、上下架筛选
- 每行显示：名称、加量时长、价格（现价 + 原价划线）、累计售出/发放、状态、排序
- 操作：编辑、上架/下架（`opt=toggle`）、删除（`opt=delete`）

### 2. 加量包编辑 `/console/m/swa_meeting/boost?opt=add|edit`
- 名称、加量分钟、原价、现价、会员价、排序、状态、备注
- **删除保护**：存在未作废的购买记录时拒绝删除，提示改为下架（避免历史记录指向不存在的包）

### 3. 购买记录 `/console/m/swa_meeting/boost_buy`
- 4 张统计卡：购买记录总数 / 已完成（附累计到账时长）/ 待支付 / 已作废，点击即按该口径筛选
- 口径（scope）：`all` / `done` / `pending` / `revoked` / `gift` / `buy`
- 关键词：用户昵称·手机·用户名 / 加量包名称 / 记录 ID / 用户 ID
- 列表列：用户、加量包（+分钟）、金额、来源、状态、到账套餐、时间、备注
- **发放弹窗**（后台赠送）：搜用户 → 选加量包 → 选充入套餐 → 备注 → 发放
- 操作：作废 / 恢复、删除（仅限已作废）、「到账」按钮跳到使用记录并带 uid 过滤

### 4. 使用记录 `/console/m/swa_meeting/boost_use`
- 只读账本，3 张统计卡（到账笔数 / 累计到账时长 / 涉及用户数），不做点击筛选
- 列表：用户、加量包、充入套餐、到账分钟、到账前/后余额、时间、备注
- 支持 `?uid=` 深链过滤（从购买记录「到账」跳入）
- 明确提示：**回收额度请到「开通记录 → 调整」**，不在此处改账本

## 后端 `ConsoleManageController`

- `boost()` — `opt=json / update / delete / toggle / add|edit`
- `boostBuy()` — `opt=json / user_search / user_packages / boost_options / grant / revoke / delete`
- `boostUse()` — `opt=json` 只读

**发放（`opt=grant`）走 `DB::transaction`**：购买记录 + 持包加量 + 到账账本三处
原子完成，任一步失败全回滚，杜绝"扣了记录没加额度"。

校验：
- 用户存在且 `status=1`
- 加量包存在且在架
- 充入的套餐属于该用户、生效中且未过期（否则拒绝，提示先开通套餐）
- 作废/恢复**不回滚已到账额度**（账本不回改），需要回收走开通记录调整

容错：
- 老环境缺 `swa_meet_user.mobile` 时按实际列降级，关联查询不报错
- 三张表任一缺失 → `migrated=false`，页面引导去「参数设置 → 数据结构自检」

## 登记点

- `site.php`：`$consoleActions` 白名单 `boost` / `boost_buy` / `boost_use` + 三个 `doWeb` 入口
- `views/site/console/_layout.blade.php`：新增「加量包」菜单组（含 3 项）
- `_menu_icon.blade.php`：新增 `zap-plus` / `list` 图标
- `SchemaRepairService`：必备表 9 → 12、必备列同步
- `install.php`：迁移文件预期数 17 → 20
- `manifest.json`：1.10.0 → 1.11.0（version_code 2026110801），permissions 增 3 条

## 验证

| 检查 | 结果 |
|---|---|
| Blade 编译预检 | 15 / 15 |
| 页面契约检查 | 40 / 40 |
| 控制台路由白名单 | 全部通过 |
| **加量包三页行为测试（新增）** | **38 / 38** |
| 列表页 / 设置页 / 开通记录页 | 20 / 20、16 / 16、40 / 40 |
| 会议页仿真 / 模板 | 37 / 37、13 / 13 |

新增 `tools/console-boost-pages-test.js`：真实 Blade 模板 + 真实 Vue3 + 真实 MeetCore +
fetch 桩，覆盖三页首屏加载、统计卡、口径切换、增删改查请求参数、发放弹窗联动
（搜用户 → 选包 → 选套餐 → 发放 payload）。

## 边界（后续任务）

- `source=buy` 依赖支付闭环；目前购买记录主要来自后台发放，`pending` 状态暂无自动产生入口
- 加量包到账后不区分"哪几分钟来自加量包"，扣减时按持包总额扣 —— 如需精细核销需另设消耗明细
- 与之相关：会议按时长扣减 `minutes_left` 仍未实现（同 SM-013 边界）

## 实机确认项

1. 加量包 → 新增 → 列表可见；上架/下架/编辑生效
2. 购买记录 → 发放：搜用户、选包、选其生效套餐 → 发放成功，持包剩余额度立增
3. 使用记录出现对应到账行，前后余额差 = 加量分钟
4. 对有未作废购买记录的加量包点删除，应被拒绝并提示下架
