# SA-002 命令行能力扩充 + 【Agent自动记账】技能

- 应用：`addons/swa_account`，提交 `51ced73`
- 技能：`C:\Users\oux\.workbuddy\skills\agent-accounting`（用户级，已通过 skill 校验）
- 版本：1.0.16 → 1.0.17（version_code 2026112302）

## 需求

为该命令行工具创建技能，覆盖：
1. 管理侧：账本/用户使用情况（频率、近期使用、账单/资产/成员数）、禁用账本、禁用用户
2. 使用侧：记账、成员管理、资产管理、报表（周/月/年）、导出 Excel、汇报资产

## 关键决策

- **报表不内置于系统**：按用户要求，命令只做取数（`booksList --json` 支持区间/月份/关键字），
  周报/月报/年报由 Agent 取数后自行计算，避免统计口径写死在代码里（原 `ReportService` 已移除）。
- **禁用用户**：`mc_members` 无状态字段，新建应用级 `account_user_bans` 表承载，并在
  `UserService::uniAuth()`、`AccountController::checkAuth()`、命令行三处统一拦截；
  对未跑迁移的站点做表存在性探测，缺表时按「无禁用记录」处理。
- **禁用账本**：沿用既有 `account_families.status`（1=启用 0=禁用，`FamilyController::display` 本来就在用），
  补齐默认账本解析与切换账本的 status 过滤，CLI 写操作拦截并给出明确提示。
- **成员状态 vs 账本状态**：命令行上下文里 `status` 代表账本状态，成员状态改用 `member_status`。

## 新增命令（14 个方法 / 16 个操作）

管理：platformStat、familyList、familyDetail、familyDisable/Enable、userList、userDetail、userDisable/Enable
使用：booksList、bookRemove、assetUpdate、assetTransfer、memberRole、export

## 验证

本地站点（uniacid=1 / family_id=1 / uid=1）实机跑通：
- 读：platformStat、familyList（含 --status 筛选）、familyDetail、userList、userDetail、booksList（含 --from/--to/--json）、assetDisplay、typeDisplay、memberDisplay、familyDisplay
- 写：createBook→bookRemove（余额回滚正确）、assetUpdate、assetTransfer（两条 is_included=0 记录 + 双向余额）、memberRole（临时成员）、familyDisable/Enable、userDisable/Enable
- 拦截：禁用用户后记账被拒；禁用账本后记账被拒、只读仍可用
- 导出：全部/指定月份 + `--output` 均成功生成 xlsx
- 测试数据已全部清理，余额/备注/成员/禁用记录恢复到测试前状态

## 未覆盖

- H5/API 端的禁用拦截未做真实 HTTP 请求验证（本地站点未配置访问入口），仅做代码路径与语法校验。
- 报表改由 Agent 计算后，没有回归「原先 Web 端导出/统计」逻辑（本就不依赖 ReportService）。
