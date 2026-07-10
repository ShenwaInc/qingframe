<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;

class MigrateAddonsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'addons:migrate
                            {--force : 强制执行迁移，无需确认}
                            {--rollback : 将 addons/ 移回 public/addons}
                            {--dry-run : 仅预览，不执行实际迁移}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '将应用模块从 public/addons 迁移到 addons/ 目录（框架 1.9.22+ 新规范）';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $rollback = $this->option('rollback');
        $dryRun   = $this->option('dry-run');
        $force    = $this->option('force');

        // ── 检查 composer PSR-4 命名空间指向 ──
        $composerPath = base_path('composer.json');
        $composerJson = json_decode(file_get_contents($composerPath), true);
        $psr4Addons   = $composerJson['autoload']['psr-4']['Addons\\'] ?? null;

        if ($psr4Addons !== 'addons/') {
            if ($rollback && $psr4Addons === 'public/addons/') {
                $this->warn("composer.json 中 Addons\\ => '{$psr4Addons}'，已指向旧路径，无需回滚。");
                $this->checkConfig();
                return 0;
            }
            $this->warn("composer.json 中 Addons\\ 命名空间指向 '{$psr4Addons}'，与目标 'addons/' 不匹配，无须迁移。");
            $this->checkConfig();
            return 0;
        }

        $basePath = base_path();
        $oldDir   = $basePath . '/public/addons';
        $newDir   = $basePath . '/addons';

        // ── 回滚模式 ──
        if ($rollback) {
            return $this->handleRollback($newDir, $oldDir, $dryRun, $force);
        }

        // ── 检查源目录 ──
        if (!is_dir($oldDir)) {
            $this->warn("目录 public/addons 不存在，无须迁移。");
            $this->checkConfig();
            return 0;
        }

        // ── 列出可迁移的应用 ──
        $apps = array_filter(
            scandir($oldDir),
            function ($item) use ($oldDir) {
                return $item !== '.' && $item !== '..' && is_dir($oldDir . '/' . $item);
            }
        );

        if (empty($apps)) {
            $this->warn("public/addons 下无子目录，无须迁移。");
            $this->checkConfig();
            return 0;
        }

        // ── 检查目标冲突 ──
        $conflicts = [];
        foreach ($apps as $app) {
            if (is_dir($newDir . '/' . $app)) {
                $conflicts[] = $app;
            }
        }

        if (!empty($conflicts)) {
            foreach ($conflicts as $app) {
                $this->error("目标目录已存在：addons/{$app}，跳过迁移。如需覆盖请先手动删除。");
            }
            $apps = array_diff($apps, $conflicts);
            if (empty($apps)) {
                $this->warn('所有应用均有冲突，迁移中止。');
                return 1;
            }
        }

        // ── 确认 ──
        $this->info("以下应用将迁移至 addons/：");
        foreach ($apps as $app) {
            $size = $this->dirSize($oldDir . '/' . $app);
            $this->line("  - {$app} ({$size})");
        }

        if (!$force && !$dryRun) {
            if (!$this->confirm("确认迁移以上 " . count($apps) . " 个应用？", true)) {
                $this->warn('已取消。');
                return 0;
            }
        }

        if ($dryRun) {
            $this->info('[DRY RUN] 以上应用将被迁移，未执行实际操作。');
            return 0;
        }

        // ── 执行迁移 ──
        $moved = 0;
        $errors = [];
        foreach ($apps as $app) {
            $src = $oldDir . '/' . $app;
            $dst = $newDir . '/' . $app;
            $this->line("  移动 {$app} ...");
            if (@rename($src, $dst)) {
                $moved++;
                $this->info("  ✓ {$app}");
            } else {
                $errors[] = $app;
                $this->error("  ✗ {$app} 移动失败，请检查权限");
            }
        }

        // ── 清理空目录（如果所有应用都移走了） ──
        $remaining = array_diff(
            scandir($oldDir),
            ['.', '..', '.gitignore']
        );
        if (empty($remaining)) {
            @rmdir($oldDir);
            $this->info('已清理空的 public/addons 目录。');
        }

        // ── 更新配置 ──
        $this->updateConfig($force);

        // ── 结果输出 ──
        $this->newLine();
        if (!empty($errors)) {
            $this->error("迁移完成但有 " . count($errors) . " 个应用失败：");
            foreach ($errors as $app) {
                $this->line("  - {$app}");
            }
            return 1;
        }

        $this->info("✅ 成功迁移 {$moved} 个应用到 addons/ 目录。");
        $this->newLine();
        $this->line("下一步操作：");
        $this->line("  1. php artisan addons:migrate --check   - 验证迁移是否正确");
        $this->line("  2. 如果一切正常，可删除 public/addons 目录中的冗余 .gitignore");
        $this->line("  3. 若使用 .env 配置了 APP_ADDON_DIR，请手动更新为 'addons'");

        return 0;
    }

    /**
     * 处理回滚：将 addons/ 下的应用移回 public/addons
     */
    protected function handleRollback($newDir, $oldDir, $dryRun, $force)
    {
        // ── 检查 composer 命名空间是否仍指向 addons/ ──
        $composerPath = base_path('composer.json');
        $composerJson = json_decode(file_get_contents($composerPath), true);
        $psr4Addons   = $composerJson['autoload']['psr-4']['Addons\\'] ?? null;

        if ($psr4Addons !== 'addons/' && $psr4Addons !== null) {
            $this->warn("composer.json 中 Addons\\ => '{$psr4Addons}'，与回滚目标不匹配，中止回滚。");
            return 1;
        }

        if (!is_dir($newDir)) {
            $this->warn('addons/ 目录不存在，无法回滚。');
            return 1;
        }

        $apps = array_filter(
            scandir($newDir),
            function ($item) use ($newDir) {
                return $item !== '.' && $item !== '..' && is_dir($newDir . '/' . $item);
            }
        );

        if (empty($apps)) {
            $this->warn('addons/ 下无应用目录，无须回滚。');
            return 0;
        }

        // 确保 public/addons 存在
        if (!is_dir($oldDir)) {
            if ($dryRun) {
                $this->line('[DRY RUN] 将创建 public/addons 目录');
            } else {
                File::makeDirectory($oldDir, 0755, true);
            }
        }

        $this->info("以下应用将回滚至 public/addons/：");
        foreach ($apps as $app) {
            $this->line("  - {$app}");
        }

        if (!$force && !$dryRun) {
            if (!$this->confirm("确认回滚以上 " . count($apps) . " 个应用？", false)) {
                $this->warn('已取消。');
                return 0;
            }
        }

        if ($dryRun) {
            $this->info('[DRY RUN] 以上应用将被回滚，未执行实际操作。');
            return 0;
        }

        $moved = 0;
        foreach ($apps as $app) {
            if (@rename($newDir . '/' . $app, $oldDir . '/' . $app)) {
                $moved++;
                $this->info("  ✓ {$app}");
            } else {
                $this->error("  ✗ {$app} 回滚失败");
            }
        }

        // 回转配置
        $this->updateConfig($force, 'public/addons');

        $this->info("✅ 成功回滚 {$moved} 个应用到 public/addons/。");
        return 0;
    }

    /**
     * 更新 .env 中的 APP_ADDON_DIR 配置
     */
    protected function updateConfig($force, $targetDir = 'addons')
    {
        $envPath = base_path('.env');
        if (!file_exists($envPath)) {
            $this->warn('.env 不存在，无法自动更新配置。');
            return;
        }

        $content = file_get_contents($envPath);

        if (preg_match('/^APP_ADDON_DIR=.*/m', $content, $matches)) {
            // 已存在配置
            if (strpos($matches[0], "=$targetDir") !== false) {
                $this->info(".env 中 APP_ADDON_DIR 已设置为 '{$targetDir}'。");
                return;
            }
            if (!$force) {
                $this->comment(".env 中 APP_ADDON_DIR={$targetDir}，但当前值为：{$matches[0]}。使用 --force 覆盖。");
                return;
            }
            $newContent = preg_replace('/^APP_ADDON_DIR=.*/m', "APP_ADDON_DIR={$targetDir}", $content);
            file_put_contents($envPath, $newContent);
            $this->info("已更新 .env: APP_ADDON_DIR={$targetDir}");
        } else {
            // 不存在则追加
            file_put_contents($envPath, rtrim($content) . PHP_EOL . "APP_ADDON_DIR={$targetDir}" . PHP_EOL);
            $this->info("已写入 .env: APP_ADDON_DIR={$targetDir}");
        }
    }

    /**
     * 检查当前配置状态
     */
    protected function checkConfig()
    {
        $envPath = base_path('.env');
        if (file_exists($envPath)) {
            $content = file_get_contents($envPath);
            if (preg_match('/^APP_ADDON_DIR=(.*)/m', $content, $m)) {
                $current = trim($m[1]);
                $this->info("当前配置: .env 中 APP_ADDON_DIR='{$current}'");

                // 同时检查 config 回退值
                $configPath = config_path('system.php');
                if (file_exists($configPath)) {
                    $cfg = file_get_contents($configPath);
                    if (preg_match("/'addon_dir'\s*=>\s*env\('APP_ADDON_DIR',\s*'([^']+)'/", $cfg, $cm)) {
                        $this->info("配置回退值: config/system.php 中 addon_dir => '{$cm[1]}' (未设 .env 时的默认值)");
                    }
                }
            }
        }
    }

    /**
     * 计算目录大小（人类可读）
     */
    protected function dirSize($path)
    {
        $total = 0;
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \RecursiveDirectoryIterator::SKIP_DOTS)
        );
        foreach ($iterator as $file) {
            $total += $file->getSize();
        }
        if ($total < 1024) return $total . ' B';
        if ($total < 1048576) return round($total / 1024, 1) . ' KB';
        return round($total / 1048576, 1) . ' MB';
    }
}
