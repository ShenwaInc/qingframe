# 进度日志 · [QC-014] T11 API 鉴权加固

> 追加式时间线，**最新条目写在最上方**。

---

### 2026-09-20 —— 任务完结
- 实施：迁移 000005（api_token 列）+ register/login token 落库 + site.php::ApiRequest 统一鉴权
  （白名单 3 组/401 三态/归属校验）+ 分发复刻 + api-verify token 注入与 5 用例。
- 验证：全量 76 PASS / 0 FAIL（鉴权用例全过 + 71 既有用例兼容）；console 三页回归 200。
- manifest 1.0.5。归档，INDEX/ROADMAP 同步（G6 闭合，九大缺口全部处理完毕），git 提交。

### 2026-09-20 —— 任务创建
- 勘察：ModuleController::Api 检测 site::ApiRequest 存在即接管（应用层统一鉴权不动框架）；
  makeToken 此前只返回不存库（无从校验）；确认白名单与 F 组买方 token 切换点。
