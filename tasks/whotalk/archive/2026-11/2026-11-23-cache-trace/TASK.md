# [WT-002] 缓存追踪与临期自动重建（第一、二期）

- **任务ID**：WT-002
- **状态**：已完成
- **创建日期**：2026-11-23
- **完成日期**：2026-11-23
- **关联任务**：无

## 背景与目标

用户需求（原话要点）：

1. 建表追踪缓存创建（key、失效时间、创建类名/方法名/参数）+ ORM
2. 所有缓存创建调整为纯函数 Service 方法（仅收签名参数，禁止 session/全局变量）
   - **澄清**：不是重写现有方法，而是把「取数 + 写缓存」从现有方法抽到新纯函数，原方法一行替换
3. 统一入口 + 追踪表记录，便于定时回收重建
4. 减少永久缓存
5. `app/Commands` 下创建 Artisan 常驻进程工具

用户决策：
- 追踪范围由 AI 定（优先客户端路由缓存）
- 缓存驱动需兼容（生产量级站点用 redis，但不强制）
- 梳理五档 TTL 策略（常量定义在 `app/const.php`）
- 评估「同 key 异参」危害

## 范围

- **涉及**：`addons/whotalk/app/`（Services、Controllers、Models、Commands、const.php、setup）
- **不涉及**：框架本体；插件 11 个独立仓库（第三期）
- **详细方案与实施记录**：`addons/whotalk/docs/缓存追踪功能-方案与成本评估.md`（§10）

## 交付摘要

### 第一期（commit `d7a49a8f`）

- `whotalk_cache_trace` 建表 + `WhotalkCacheTrace` ORM
- `CacheStore`（`remember` / `rememberUntraced` / `rebuild` / `forget`）
- 五档 TTL 常量；试点接入 MemberService / LocaleService / MenuService
- `appWhotalk:cacheRebuild` 命令 + `setup.php::publishCommand()`

### 第二期（commit `de58d3c0`）

- 主应用 12 处三明治读缓存接入 `CacheStore`（UtilService 4、AccountService 3、PluginService 4、GroupService 1、CommonService 1、MenuService 1、Controller 2）
- 永久缓存收敛：`DialogController:445` forever → L3
- 修复：`UtilService` 绝对时间戳当 TTL（≈50 年）、`GroupController` 读写 key 不一致、`getSubTitle` 缺 `global $_W`、`touch` 未同步 `expire_at`
- 常驻命令：CLI 引导补齐、失败不删缓存、`--retry-after` 抑制重试

### 明确排除

HookService / AdvsService / TemplateController / TtappService / WxappService（特殊语义或动态 TTL）；
NoticeService / DialogService:103 / GroupService:216,459（写驱动状态缓存）；
CommonService::cacheWrite/cacheRead（主动刷新语义与 CacheStore 模型不匹配）。

## 验证

| 场景 | 结果 |
|---|---|
| 7 个改造方法功能回归 | 7/7 通过，追踪记录正确 |
| 临期重建（3 个 key） | 成功，`expire_at` 正确顺延 |
| 必失败 loader | 失败 1、**缓存保留**、status=1、抑制重试生效 |

## 遗留（第三期方向）

- loader 自包含化（剥离 `$_W`/`$_S`/请求上下文），扩大常驻进程可覆盖范围
- 插件 11 仓 ~35 处按插件迁移
- redis 驱动下 `SCAN` 孤儿 key 回收（可选增强）
