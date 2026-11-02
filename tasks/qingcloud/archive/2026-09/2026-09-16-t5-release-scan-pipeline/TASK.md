# [QC-008] 版本发布扫描流水线 + 测试/正式区分 + 卡密并发锁回归（T5）

- **任务ID**：QC-008（ROADMAP 槽位 T5，P1，依赖无；G4 缺口闭合）
- **状态**：已完成
- **创建日期**：2026-09-16
- **完成日期**：2026-09-16
- **关联任务**：QC-002（G4 登记）；ROADMAP 菜单 #5/#14

## 背景与目标

G4：应用迭代发布无"解压+扫描MD5+统计"、无测试/正式区分；连带卡密并发核销锁未验证。
计划文档决策 6：文件扫描用队列任务处理。

## 实施内容

1. **扫描 Job**：`app/Jobs/ScanVersionPackage`（新增）——ZipArchive 流式读取（不落盘，规避
   zip-slip），逐文件 hash_init/fupdate 计算 MD5+大小，生成 file_structure
   （files + meta{count,total_size,scanned_at,package}）；外链包（http）记日志跳过。
2. **VersionService 重写**：create/update 有本地包即 dispatch 扫描（QUEUE_CONNECTION=sync
   本地同步执行，异步队列下发布时未扫完则拒绝）；publish 统一 status='released' + released_at
   + release_type（**顺带修复原 publish 写 'published' 而 latestVersion 查 'released' 的
   状态值不一致死方法**）；normalizeReleaseType 归一化（beta/test→test，其余→formal）。
3. **管理端**：saveVersion 支持安装包上传（zip 校验，store versions/{appId}，public 盘）；
   新增 publishVersion 动作；versions 视图补安装包上传/发布类型字段、发布按钮、
   发布类型标签、扫描文件数显示；表单提交改 multipart（原 urlencoded 会丢文件）。
4. **API**：latestVersion 增 channel 参数（formal 默认排除 test；test 含全部）；
   developer/publishVersion 的 release_type 经 service 归一化。
5. **卡密并发锁**：CodeService::redeem 改原子条件 UPDATE（原先查后改存在并发双核销竞态）。
6. 模型：CloudApplicationVersion 补 file_structure=array / released_at=datetime cast。

## 验收结果

- [x] CLI 功能验证 13/13：zip 构造→自动扫描→file_count=3→MD5 正确→beta→test 归一化→
      无包发布被拒→发布 released+released_at+formal→formal 通道过滤正确
- [x] 真并发核销：两并发 curl 同码，1 成功（code=0，user 901）1 被拒（code=1），库内单一归属
- [x] api-verify 全量重跑 54 PASS / 0 FAIL
- [x] versions 页走查 200，新元素（发布/发布类型/安装包）x8 确认
- [x] php -l 全过；改动仅限 addons/qingcloud；无数据库结构变更（列均已存在，manifest 不提升）

## 结果摘要

- 提交（见 git log）：ScanVersionPackage Job + VersionService 重写（publish 语义修正）+
  CodeService::redeem 原子化 + 管理端上传/发布链路 + latestVersion channel + 视图增强。
- 发现并修复隐藏 bug：VersionService::publish 写 'published' 与 latestVersion 查 'released'
  值域不一致（原方法无人调用，本任务接线时统一为 released）。
