# SM-019 — 加量包管理完善：复制 / 备注调整 / 按包筛选 / 概览统计（1.12.4）

## 背景

SM-014 已实现加量包三页（定义 CRUD / 购买记录 / 使用记录）与 SM-018 修复连环 Fatal 后，
按「完整 CRUD + 配套管理」目标审查差距：

| 页面 | 已有 | 缺口 |
|------|------|------|
| 定义（boost） | 增删改查/上下架/删除保护/用量统计 | 复制定义（快速建相似包） |
| 购买记录（boost_buy） | 4 卡 6 口径/作废恢复删除/发放弹窗 | 按加量包筛选；备注维护（U 的「改」） |
| 使用记录（boost_use） | 只读账本/3 卡/关键词/uid 深链 | 按加量包筛选 |
| 概览（dashboard） | 套餐统计与预警 | 加量包统计（与套餐不对称） |

## 实现（四项配套）

### 1. 复制定义（boost opt=copy）
后端读原定义 → 去掉 id → title 追加「（副本）」（mb_substr 截到 100）→ status=0（副本默认下架，
避免直接复制出可被发放的在架包）→ insert 返回 `{id, editUrl}`；前端复制后跳编辑页改价格再上架。

### 2. 购买记录：按加量包筛选 + 调整备注
- json 加 `boost_id` 过滤（运营看「这个包卖/发出去多少单」）；工具栏加下拉（SSR 注入
  `boostOptions` 全部状态，历史记录按快照标题展示）。
- `opt=update` 调整备注（金额/分钟/来源是交易快照**不可改**，只有备注可维护），
  操作列新增「备注」→ 弹窗保存。补齐购买记录的「U」。

### 3. 使用记录：按加量包筛选
json 加 `boost_id` 过滤 + 工具栏下拉 + 可清除的「仅看 xx」chip（与 uid 深链 chip 同款）；
保持只读账本设计（无任何写入口）。

### 4. 概览：加量包统计卡组（4 卡）
dashboard json 新增 `boost` 段（定义总数/在架/累计到账分钟/到账笔数/今日到账）；
额度流水卡组上方插入 4 小卡。模板 `v-if="stats.boost"` 兜底，防「新 JS + 旧后端」部署错位。

## 版本与文件

- 后端：`ConsoleManageController`（copy / update / boost_id 过滤 ×2 / boostOptions 注入 ×2 / dashboard boost 段）
- JS 升版：boost 1.0.1、boost-buy 1.0.1、boost-use 1.0.1、dashboard 1.0.2（旧版已删）
- Blade：boost / boost_buy / boost_use / dashboard（page_json 注入 boostOptions）

## 验证

- 后端接口冒烟（console-json-smoke-test.php）扩到 **25 项全绿**（新增 copy/筛选/备注/概览段）；
  修脚本两处自身问题：`value('id')` 无序取到副本行 → 清副本+固定取 status=1；迁移文件名笔误。
- boost 页测试 38→**47 项全绿**（新增 A9/A10 复制、B21-B25 筛选+备注、C11/C12 筛选）
- dashboard 29 全绿（stats 补 boost 段）；user 55 / package-record 40 全绿
- Blade 15/15、契约 41/0、路由检查通过

## 待实机确认

1. 加量包列表点「复制」→ 生成「xx（副本）」且为下架态 → 自动跳编辑页
2. 购买记录：选「全部加量包」下拉过滤；点「备注」改完保存列表即时刷新
3. 使用记录：下拉过滤 + 「仅看 xx」chip 可清除
4. 概览出现「加量包到账（累计）/ 到账笔数 / 今日到账 / 在架加量包」4 卡
