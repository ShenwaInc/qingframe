# SM-018 — 套餐管理列表空白：PDO::FETCH_ASSOC 引发的连环 Fatal（1.12.3）

## 背景

用户在线上测试站新增 2 个套餐：提示添加成功、概览显示 2 套餐，但套餐管理列表页空白。

## 根因

**不是一个 bug，是一族 bug，全部源自同一个事实：框架 DB 连接是 `PDO::FETCH_ASSOC`（微擎惯例）。**

Query Builder 的 `get()`/`first()` 返回的元素是**关联数组**，不是 Laravel 教科书里的 stdClass。
而控制台代码大量按教科书写法使用，三种姿势全部踩雷：

| # | 错误写法 | 触发条件 | 表现 |
|---|---------|---------|------|
| 1 | `array_map(fn, $list)` —— `$list` 是 Collection（对象） | 列表非空且持包表存在 | PHP 8 TypeError → 500 |
| 2 | `foreach ($list as $row) { $row->field }` | 列表非空 | "Trying to get property of non-object" Fatal |
| 3 | `success($list)` —— Collection 传给 `is_array()` 为 false | 任何时候 | 数据落进 `msg` 字段，前端 `data` 拿到空 |

**为什么"添加成功 + 概览正常 + 列表空白"三症状完美自洽：**
- 概览统计走 `count()`，不经过任何逐行加工 → 正常显示 2；
- 新增走 update 分支，insert 成功且回读校验通过 → 提示成功；
- 列表 json 走持有数派生段 → `array_map` 直接 TypeError → 500 → 前端空列表。

**为什么一直没暴露：** foreach/array_map 只在「列表有数据」时执行。此前线上套餐表一直是空的；
用户第一次真正录入套餐数据，地雷才炸。同理还埋着：加量包列表、开通记录（列表+调整）、
购买记录、使用账本、发放弹窗三个数据源、会员编辑（手机号同步）、会员列表（avatar_url 派生）——
**全部是"有数据就崩"的地雷**。

另注意区分：**Eloquent（`MeetUser::find()` 等）不受影响**，模型 hydrate 自己的属性，`$model->field` 依然安全；
site.php 客户端链路早已按数组式写（`$order['status']`），所以前台一直正常。

## 修复

### 1. 基类新增归一工具（BaseMeetingController）

`rowsToArrays($rows)`：把 Collection/数组的元素统一 `(array)$row` 归一为「数组的数组」。
`json_encode` 对数组/stdClass 输出结构一致，前端无感。统一约定：**行级加工前先归一，之后一律 `$row['field']`**。

### 2. ConsoleManageController（8 处加工段 + 2 处 first 读取）

- `package json`：持有数派生（array_map + foreach → array_column + 索引式赋值）
- `packageRecord json`：state/days_left/expiretime_text/user_name 等 7 个派生字段
- `packageRecord update`：`$rec->` 读取（调整弹窗提交）
- `boost json`：用量派生
- `boostBuy json`：user_name/status_text 等派生
- `boostBuy user_packages`：expiretime_text 派生
- `boostBuy grant`：`$boost->`/`$pkg->` 读取（发放三写事务）
- `boostUse json`：user_name/createtime_text 派生
- `user_search` / `boost_options`：`success($list)` → `success(rowsToArrays($list))`（修复 msg/data 错位）

### 3. MeetingWebController（4 处）

- `user json`：avatar_url 派生（SM-017 引入的回归——会员列表页有数据即崩，一并修复）
- `user update`：`$user->mobile`/`$user->userid`（SM-016 手机号同步链路，编辑用户即崩）
- `package_grant`：`$pkg->` 读取（发放套餐）
- `attachment_list`：`$row->` 读取（SM-017 附件库列表）
- `admins` / `package_options` / `packages`：`success($list)` → `rowsToArrays`（创建者下拉、
  发放套餐下拉、持包列表此前全是静默空数据）

### 4. 新增回归工具

`tasks/swa_meeting/tools/console-json-smoke-test.php`：本地建全表 + 造数据，
直接调用控制器方法实测 20 个控制台 json 接口（列表/调整/发放/数据源），
幂等可重复跑。**以后凡是改控制台后端，跑它一次**——jsdom 测试模拟的是前端数据，
测不出这类「后端有数据才崩」的问题。

## 验证

- 冒烟测试 20/20 全绿（含 grant/调整等写路径真实落库）
- Blade 15/15、契约 42/42、路由检查通过
- 页面 jsdom 回归：user 55 / image-picker 17 / boost 38 / package-record 40 / dashboard 29 全绿

## 待实机确认

1. 套餐管理列表显示 2 个套餐，持有人数列正常
2. 套餐新增/编辑/删除/上下架全链路
3. 会员管理 → 发放套餐：下拉能列出在架套餐（此前是静默空）
4. 加量包管理：列表、发放弹窗三段联动（搜用户→选包→选充入套餐）
5. 会员编辑提交（含改手机号）不再 500
