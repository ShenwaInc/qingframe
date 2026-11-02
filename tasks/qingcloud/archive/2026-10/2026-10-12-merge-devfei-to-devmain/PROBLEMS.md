# PROBLEMS — QC-020

## P1：Windows 下 chmod 提交导致工作区恒脏、merge 被拒

- **现象**：切到 dev-main 后 `git status` 显示 205 个文件 modified（0 insertions/0 deletions，
  全部为 `old mode 100755 / new mode 100644`），`git merge dev-fei` 报
  "Index was not unstashed. Merge with strategy ort failed."。
- **原因**：dev-main 提交 90a3cf4（"chmod"）在 Linux 侧将大量文件标为 100755；
  Windows/NTFS 不维护 POSIX 执行位，Git（core.filemode=true）比较索引时认为文件被改回 100644。
- **解决**：`git config core.filemode false`（仓库本地配置，不入库、不影响远程）。
  此后该仓库在 Windows 上应保持此配置；若未来在 Linux 侧需要保留执行位语义，需另议
  （可考虑 .gitattributes `*.sh text eol=lf` 等按文件类型的精确控制）。
- **经验**：Git Bash 直接向 `docker exec` 传 `/var/www/...` 参数会被 MSYS 路径转换改写为
  `C:/Program Files/Git/var/www/...`，需用 `sh -c "..."` 包裹路径。
