# 问题记录 · [QC-012] T9 商品三表改造

> 每个问题一节，编号递增。

## P-01 Bash heredoc 内嵌 python 污染 PHP 文件（已解决，教训固化）

- **现象**：heredoc python 补丁后，CloudApplication/CloudOrder/DashboardService 出现语法错误——
  命名空间 `\Addons\qingcloudpp` 中的 `` 被转成 BEL 控制字符（ASCII 7），产生 `qingcloud^Gpp`。
- **原因**：Bash 工具对 heredoc 内容做了类 echo -e 的转义处理（含反斜杠序列时不可靠）；
  且无 assert 的 replace 静默失败（首次发现 DashboardService"已更新"实未生效）。
- **解决**：grep -rlP 扫描全库  定位污染文件，python 文件脚本（Write 工具写入）替换修复；
  DashboardService use 行单独 Edit 修复（main 500 根因）。
- **影响/遗留**：**规程固化：含反斜杠/控制字符风险的 python 补丁一律 Write 到临时 .py 执行，
  且所有 replace 必须带 assert 验证匹配。**

## P-02 旧关联名残留导致 detail/structure 500（已解决）

- **现象**：api-verify 两 FAIL：Call to undefined relationship [goods]（goods 改名 goodsSkus 后）。
- **解决**：ApplicationService::detail 预加载改 goodsSkus.plans。
