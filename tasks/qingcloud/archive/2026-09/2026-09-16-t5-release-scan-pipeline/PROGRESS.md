# 进度日志 · [QC-008] T5 版本发布扫描流水线

> 追加式时间线，**最新条目写在最上方**。

---

### 2026-09-16 —— 任务完结
- 实施：扫描 Job（流式 MD5）/ VersionService 重写 / 管理端上传+发布 / latestVersion channel /
  redeem 原子化 / 视图增强（含表单 multipart 修复）。
- 验证：CLI 13/13（扫描→MD5→归一化→发布→通道）；真并发核销 1成1拒；
  api-verify 54 PASS/0 FAIL；versions 页走查 200+新元素 x8。
- 归档，INDEX/ROADMAP 同步（菜单 #5 ⚠️→✅、#14 并发锁已验证），git 提交。

### 2026-09-16 —— 任务创建
- 模板初始化，登记 INDEX.md，ROADMAP T5 置进行中。
- 勘察：版本表已有 source_package_path/file_structure(json)/release_type 列但全未用；
  saveVersion 纯文本；VersionService::publish 是写错状态值的死方法（published vs released）；
  CodeService::redeem 查后改有并发洞；zip 扩展可用；QUEUE_CONNECTION=sync。
