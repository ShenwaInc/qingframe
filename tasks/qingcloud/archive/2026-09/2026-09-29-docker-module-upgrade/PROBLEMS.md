# PROBLEMS — QC-016 qingcloud Docker 内应用升级

| 编号 | 现象 | 原因分析 | 解决方式 | 状态 |
| --- | --- | --- | --- | --- |
| U-01 | 页面 `/console/module` 点击"本地升级"似乎无效 | 前端 `js-terminal` 按钮流程：layui confirm → `Swaws.init()` 连 WebSocket 信令服务（SwaSocket，`$socket['server']`）→ **onConnect 回调内才发** `module/upgrade` 请求（terminal.blade.php:69-88）。本地 docker-compose 仅 nginx/php/mysql 三容器，**未部署 WebSocket 信令服务** → 连接永不成 → 升级请求从未发出（库中 version 停留 1.0.3 佐证从未执行成功）。后端链路本身完好（tinker 直调返回 true） | 本次绕开页面：容器内 tinker 直调 `ModuleService::upgrade('qingcloud','local')` 完成升级。页面要可用需部署 SwaSocket 信令服务（属框架 servers/，超出本任务范围） | 已定案 |
| U-02 | 排查中 `/api/m/qingcloud/*` 直访 404（易误判为升级破坏） | `AppRuntime` 中间件要求平台上下文：`$uniacid = $request->input('i', SITEACID)`，为空时 `abort(404,'找不到该平台')`（AppRuntime.php:29-35）。`.env APP_UNIACID=0` 不提供默认值，直访必须带 `?i=<平台ID>` | 留痕：api 端点验证须带 `?i=1`（带后 200 + 全量 JSON），与升级无关的既有行为 | 已定案 |
| U-03 | api-verify 回归脚本一度找不到 | 初次 find -maxdepth 3 深度不足（脚本在 addons/qingcloud/devtools/ 下为第 4 层）误判丢失 | 定位后按规程跑通：MSYS_NO_PATHCONV=1 docker exec -e QC_BASE=http://nginx ... devtools/api-verify.php → **78 PASS / 0 FAIL** 无回退 | 已定案 |
