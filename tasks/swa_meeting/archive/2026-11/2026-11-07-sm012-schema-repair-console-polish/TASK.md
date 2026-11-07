# SM-012 控制台细节修复 + 数据库结构幂等自检（1.9.2 / version_code 2026110702）

- 日期：2026-11-07
- 版本：1.9.1 → 1.9.2（应用仓库 commit `ded23c17`，已推送 `dev-main`）
- 关联：SM-010（控制台改造）、SM-011（新增会议 uid）

## 用户反馈的 6 项

1. 【控制台】更名为【概览】
2. 控制台页显示用户量为 10，但会员管理看不到人
3. 新增用户接口报错：viptime 字段缺少，需要检查安装升级脚本是否实现幂等补全字段
4. 新增套餐后在列表页找不到
5. 去掉【录制管理】菜单后的【预留】文案
6. 顶部导航栏的下拉菜单项改为新窗口打开，提交工单、OpenClaw 等链接也是，仅返回首页保持原样

## 根因

### 第 2、3 项同一个根因：数据库结构落后于代码

换代码目录不等于升级数据库。老环境里 `swa_meet_user` 缺 `viptime` / `mobile` /
`credit` / `gift_credit` 等后期新增列（`2026_05_08_000005_add_viptime_password_to_meet_user.php`
等迁移在库里被标记执行过但列实际不存在，或数据库由旧环境搬迁而来）。

- **概览正常**：`count(*)` 不需要引用这些列，能出数（10 个用户）。
- **会员管理空白**：列表 `select` 显式带了 `viptime` → `Unknown column` → SQL 异常 →
  前端 catch 后表格空、只剩一条 toast，看起来就是「看不到人」。
- **新增用户报错**：`insert` 同样带了 `viptime` → 直接报错。

### 第 4 项：列表被浏览器缓存 + 缺写入校验

新增保存成功后 `location.href` 跳回列表，列表 GET 的 URL 与新增前完全一致，浏览器
复用上一份「空列表」响应 → 看着像没保存。另外新增写库后没有回读，`uniacid` 万一
不符也会静默成功。

## 改动

### 新增 `app/Services/SchemaRepairService.php`

- `report()`：只读检测，返回缺失的表（9 张）与缺失的列（user/room/credit_pack/package）
- `repair()`：按文件名顺序 `require` 并执行每个迁移的 `up()`。**幂等性来自迁移自身的
  `hasTable` / `hasColumn` 守卫**，可重复执行；单个迁移失败不阻断后续，错误一并返回
- `columns($table)`：一次 `information_schema` 查询取列清单，供"按实际列裁剪"复用
- 不在正常请求链路里偷偷跑 DDL，只由「参数设置 → 数据结构自检」或 `upgrade.php` 触发

### 结构补全的三个入口

| 入口 | 行为 |
| --- | --- |
| `upgrade.php`（新增，manifest 已声明） | 升级时调用 `repair()` 并写日志，升级后仍缺则 warning 记录 |
| `install.php` | 迁移文件预期数 14 → 17（实际 17 个）；新增「必备字段」检测项，缺列给出明确补全路径 |
| 参数设置页 | 页首提示条：检测到缺 N 项 → 列明细 →【立即修复】→ 自动复检（仅创始人可修复） |

### 代码层「缺列也不崩」

`MeetingWebController::filterExistingColumns()`：写入前按实际列裁剪；列表 `select`
同样 `array_intersect` 实际列，关键词搜索里的 `mobile` 也做了存在性判断。
这样即使环境没修复，列表与新增也能用，缺失字段由自检补回。

### 第 4 项

- `console-core-1.0.0.js` → `1.0.1.js`：GET 统一追加 `_t=Date.now()`，并加
  `cache: 'no-store'` + `Cache-Control: no-cache`
- 套餐新增写库后**回读校验**：按 `id + 当前 uniacid` 查，查不到直接返回错误
  （提示去数据结构自检查 `uniacid`），不再静默成功
- 套餐列表「表未初始化」提示条补上跳转到参数设置的链接

### 第 1、5、6 项

- 侧栏 `['dashboard','控制台']` → `概览`；`dashboard.blade.php` 的 `pageTitle` 同步
- 删除 `record` 菜单项的【预留】角标（页面内仍有功能说明文案，属正常说明）
- 顶栏：账户管理、系统激活、系统管理 4 项、提交工单、OpenClaw → `target="_blank" rel="noopener"`；
  返回首页（`$_W['consolePage']`）与返回控制台（`/console`）保持原样

## 验证

| 检查 | 结果 |
| --- | --- |
| `php -l`（服务/两个控制器/upgrade/install）+ `node --check`（2 个 JS）+ manifest JSON | 全通过 |
| Blade 编译预检 | 10 / 10 |
| 页面契约检查（模板↔JS↔后端 opt） | 25 / 25 |
| 列表页行为测试（真实模板 + Vue3） | 20 / 20 |
| **设置页自检行为测试（新增）** | **16 / 16** |
| 会议页 JS 仿真 | 37 / 37 |
| 会议页模板编译 | 13 / 13 |
| 控制台路由白名单反射检查 | 全部通过（2 项已知提示） |

## 待实机确认

1. 打开「参数设置」，若顶部出现结构缺失提示条 → 点【立即修复】，再回「用户管理」应能看到数据；
   或走应用升级（`upgrade.php` 会自动 repair）
2. 新增用户应不再报 `viptime` 错误
3. 新增套餐 → 自动跳回列表应立即可见
