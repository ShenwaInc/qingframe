# PROGRESS — WT-005

## 2026-11-23

### 代码改动

| 文件 | 改动 |
| --- | --- |
| `views/plugin/market.blade.php` | 删除站点 ID 展示与「配置密钥」按钮；`!configured \|\| error` 时渲染内联手机号验证表单（发送验证码带 60 秒倒计时）；文案改为「首次使用插件市场请完成手机号验证，用于查询此手机号的插件购买记录等信息」 |
| `views/plugin/config.blade.php` | 删除（配置页下线） |
| `app/Controllers/web/PluginController.php` | `market()` 去掉 config 入参、新增 `has_site`；删除 `config()`/`configSave()`，新增 `bindSite()`（POST + CSRF + 手机号/验证码校验 → `register/bind` → 写 `.env`，失败如实返回） |
| `app/Services/DistributeService.php` | 重写 `saveConfig()`；新增 `writeEnv()` / `replaceEnvVars()` / `formatEnvValue()`；新增 `ENV_BAK_SUFFIX` |
| `manifest.json` / `app/const.php` | 3.5.10 → 3.5.11，`MODULE_RELEASE_DATE` → 2026112303 |

### 验证

用例脚本 `G:/WorkBuddy/2026-11-23-12-20-54/.workbuddy/tmp/verify_env_and_view.php`，25 项断言全部通过：

- 追加新键：CRLF 保持、原有配置不动；
- 替换已有键：行数不变、旧值消失、`.bak` 为修改前内容；
- 特殊字符 `ab$1cd\1ef $2` 被加引号按字面量写入（旧实现会当成反向引用）；
- 空文件、缺失 `APP_KEY` 均拒绝写入且原文件不变；
- 同键多行全部改写为新值、不删行；
- 真实 `.env` 副本：100 行 → 101 行，`APP_KEY`、`DB_DATABASE` 完好；
- `saveConfig` 非法密钥/空配置被拒；
- 页面渲染：未登记只见表单、已登记只见列表、凭证失效回到表单并带原因、缺 `APP_SITEID` 有明确提示。

补充回归：进程内临时注入密钥后 `marketList()` 仍返回 9 个插件（未改动站点 `.env`）。

### 说明

- 站点 `.env` 当前不含 `WHOTALK_CLOUD_SECRET_KEY`（上一次写坏的残留），属于「未登记」状态，
  用户在新表单完成一次手机号验证即会自动写回；同一站点 + 同一手机号在云端返回同一把密钥，可反复重试。
- 写入加固后首次保存会在站点根目录留下 `.env.bak`（最近一次修改前副本），便于人工核对。
