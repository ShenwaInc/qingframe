# 问题记录 · [QC-008] T5 版本发布扫描流水线

> 每个问题一节，编号递增。

## P-01 publish 状态值不一致（已解决）

- **现象**：VersionService::publish 写 status='published'，而 API latestVersion 与管理端
  versions 视图 status_map 均用 'released'；该方法此前无调用方（死方法）。
- **解决**：T5 接线时统一为 'released'（publish 同时写 released_at/release_type）。
- **影响/遗留**：无（无存量 published 数据——该方法从未被调用）。

## P-02 版本表单提交会丢文件（已解决）

- **现象**：versions.blade.php 表单脚本把 FormData 转成 URLSearchParams 提交，文件字段被丢弃。
- **解决**：改为直接 fetch FormData（multipart）。本任务新增的安装包上传依赖此修复。
