<?php

namespace App\Services;

use App\Models\UniAccount;
use App\Models\Modules;
use App\Models\SystemLogs;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ModuleService
{

    static function getManifest($module, $isFile=false){
        $path = config('system.setting.addon_dir', 'addons');
        $manifestFile = $isFile ? $module : base_path("$path/$module/manifest.json");
        if(!file_exists($manifestFile)) return error(-404, __('无法解析模块安装包'));
        $JSON = file_get_contents($manifestFile);
        $result = json_decode($JSON, true);
        if (empty($result) || !isset($result['application'])) return error(-1,__('无效的模块安装包'));
        $moduleId = $result['application']['identifier'] ?? $result['application']['identifie'];
        $result['installed'] = false;
        if (DB::table('modules')->where('name', $moduleId)->exists()){
            $result['installed'] = true;
        }
        return $result;
    }

    static function getLogoUrl($url, $name): string
    {
        if (Str::startsWith($url, 'http://') || Str::startsWith($url, 'https://')){
            return $url;
        }
        if (Str::startsWith($url, '/') && file_exists(public_path($url))){
            return asset($url);
        }
        $logo = str_replace(['/addons/'.$name.'/', 'addons/'.$name.'/'], '', $url);
        return route('admin.addons.logo', ['name'=>$name, 'path'=>str_replace('/', '||', $logo)]);
    }

    static function maintenance($identity, $maintenance=1){
        $cloudIdentity = self::SysPrefix($identity);
        return DB::table('gxswa_cloud')->where('identity', $cloudIdentity)->update(['maintenance'=>intval($maintenance)]);
    }

    static function install($identity, $from='cloud'){
        $path = config('system.setting.addon_dir', 'addons');
        $startTime = time();
        $ManiFest = self::getManifest($identity);
        if (is_error($ManiFest)) return $ManiFest;
        if ($ManiFest['installed']) return true;
        $application = $ManiFest['application'];
        MSService::TerminalSend(['mode'=>'info', 'message'=>"即将安装应用模块【{$application['name']}^{$application['version']}】"]);
        //执行安装脚本
        if (!empty($ManiFest['install'])){
            try {
                MSService::TerminalSend(['mode'=>'info', 'message'=>"正在运行应用安装脚本..."]);
                define('MODULE_INSTALL', 1);
                script_run($ManiFest['install'], base_path("{$path}/{$identity}/"));
                MSService::TerminalSend(['mode'=>'success', 'message'=>"应用安装脚本运行完成!"]);
            } catch (\Exception $exception){
                SystemLogs::systemRunning(
                    '模块安装脚本执行异常',
                    'service:ModuleService',
                    "执行模块安装脚本时发生异常：{$exception->getMessage()}",
                    false,
                    [
                        'exception_file' => $exception->getFile(),
                        'exception_line' => $exception->getLine(),
                        'exception_code' => $exception->getCode(),
                        'module_identity' => $identity,
                        'path' => $path,
                    ]
                );
                return error(-1,__('installFailed', ['reason'=>DEVELOPMENT?$exception->getMessage():__('installFailedRender')]));
            }
        }
        //运行数据库迁移
        $migrationPath = base_path("$path/$identity/database/migrations");
        if (is_dir($migrationPath)){
            MSService::TerminalSend(['mode'=>'info', 'message'=>"即将进行数据结构迁移..."]);
            try {
                Artisan::call('migrate', ['--force' => true, '--path' => "$path/$identity/database/migrations"]);
                MSService::TerminalSend(['mode'=>'success', 'message'=>"数据结构迁移完成!"]);
            }catch (\Exception $exception){
                SystemLogs::systemRunning(
                    '模块数据库迁移异常',
                    'service:ModuleService',
                    "执行模块数据库迁移时发生异常：{$exception->getMessage()}",
                    false,
                    [
                        'exception_file' => $exception->getFile(),
                        'exception_line' => $exception->getLine(),
                        'exception_code' => $exception->getCode(),
                        'module_identity' => $identity,
                        'path' => $path,
                    ]
                );
                return error(-1,__('installFailed', ['reason'=>DEVELOPMENT?$exception->getMessage():__('运行数据库迁移时出现异常')]));
            }
        }
        //写入模块数据表
        $subscribes = $ManiFest['subscribes'] ?: array();
        $handles = $ManiFest['handles'] ?: array();
        $module = self::ModuleData($application,$subscribes,$handles);
        if (!empty($ManiFest['permissions'])){
            $module['permissions'] = serialize($ManiFest['permissions']);
        }
        $module['from'] = $from;
        if (!DB::table('modules')->insert($module)){
            return error(-1, __('无法解析模块安装包'));
        }
        //创建软链接
        if (!Str::startsWith($path, 'public') && is_dir(base_path("$path/$identity/public"))){
            MSService::TerminalSend(['mode'=>'info', 'message'=>"即将创建公共资源软链接..."]);
            @Artisan::call('make:appLink', ['module'=>$identity, '--force' => 1]);
        }
        //写入组件表
        if ($from=='cloud'){
            $comData = array(
                'name'=>$module['title'],
                'modulename'=>$identity,
                'type'=>1,
                'logo'=>$module['logo'],
                'website'=>$module['url'],
                'version'=>$application['version'],
                'version_code'=>$application['version_code']??$application['releasedate'],
                'updatetime'=>TIMESTAMP,
                'addtime'=>TIMESTAMP,
                'dateline'=>TIMESTAMP
            );
            DB::table('gxswa_cloud')->updateOrInsert(array(
                'identity'=>self::SysPrefix($identity),
                'rootpath'=>"public/$path/$identity/"
            ),$comData);
        }
        if (!empty($ManiFest['servers'])){
            try {
                $MSS = new MSService();
                $MSS->checkRequire($ManiFest['servers']);
            }catch (\Exception $exception){
                SystemLogs::systemRunning(
                    '模块依赖服务检查异常',
                    'service:ModuleService',
                    "检查模块依赖服务时发生异常：{$exception->getMessage()}",
                    false,
                    [
                        'exception_file' => $exception->getFile(),
                        'exception_line' => $exception->getLine(),
                        'exception_code' => $exception->getCode(),
                        'module_identity' => $identity,
                    ]
                );
                return error(-1,__('installFailed', ['reason'=>$exception->getMessage()]));
            }
        }
        $stopTime = time();
        $timeOut = $from=='cloud' ? '' : __('takesTime', ['time'=>$stopTime-$startTime]);
        MSService::TerminalSend(['mode'=>'success', 'message'=>__('installSuccessfully').$timeOut], true);
        return true;
    }

    static function installCheck($identity){
        $ManiFest = self::getManifest($identity);
        if (is_error($ManiFest)) return $ManiFest;
        if (!$ManiFest['installed']) return error(-3,__('applicationNotInstall'));
        return $ManiFest;
    }

    /**
     * 获取模块列表（已安装）
     * @param int $recycle 0正常1停用2删除-1所有
     * @param int $issystem 0普通应用1系统应用
     * @return array 模块列表
    */
    static function moduleList($recycle=0, $issystem=0){
        $modules = DB::table('modules')->select(['mid','name','title','version','logo','from','status','permissions'])->where('issystem', intval($issystem))->get()->keyBy('name')->toArray();
        if (empty($modules)) return [];
        if ($recycle==-1) return $modules;
        $recycles = DB::table('modules_recycle')->select('type')->get()->keyBy('name')->toArray();
        foreach ($modules as $key=>$module){
            if ($recycle>0){
                if ($recycle!=intval($recycles[$module['name']])){
                    unset($modules[$key]);
                }
            }elseif (isset($recycles[$key])){
                unset($modules[$key]);
            }
        }
        return $modules;
    }

    static function localExists($identity){
        $path = config('system.setting.addon_dir', 'addons');
        return file_exists(base_path("$path/$identity/manifest.json"));
    }

    static function upgrade($identity, $from=''){
        $basePath = config('system.setting.addon_dir', 'addons');
        $startTime = time();
        $ManiFest = self::installCheck($identity);
        if (is_error($ManiFest)) return $ManiFest;
        $application = $ManiFest['application'];
        $identifier = $application['identifier'] ?? $identity;
        MSService::TerminalSend(['mode'=>'info', 'message'=>"即将升级应用模块【{$application['name']}^{$application['version']}】"]);
        $component = self::SysComponent($identifier);
        if (!empty($component)){
            //已经是最新版本
            if ($component['version_code']>=$application['version_code']){
                return true;
            }
        }
        //执行升级脚本
        if (!empty($ManiFest['upgrade'])){
            try {
                MSService::TerminalSend(['mode'=>'info', 'message'=>"正在运行应用升级脚本..."]);
                define('MODULE_UPGRADE', 1);
                script_run($ManiFest['upgrade'], base_path("$basePath/$identity/"));
                MSService::TerminalSend(['mode'=>'success', 'message'=>"应用升级脚本运行完成！"]);
            } catch (\Exception $exception){
                SystemLogs::systemRunning(
                    '模块升级脚本执行异常',
                    'service:ModuleService',
                    "执行模块升级脚本时发生异常：{$exception->getMessage()}",
                    false,
                    [
                        'exception_file' => $exception->getFile(),
                        'exception_line' => $exception->getLine(),
                        'exception_code' => $exception->getCode(),
                        'module_identity' => $identity,
                    ]
                );
                return error(-1,__('installFailed', ['reason'=>$exception->getMessage()]));
            }
        }
        //运行数据库迁移
        $migrationPath = base_path("$basePath/$identity/database/migrations");
        if (is_dir($migrationPath)){
            MSService::TerminalSend(['mode'=>'info', 'message'=>"即将进行数据结构迁移..."]);
            try {
                Artisan::call('migrate', ['--force' => true, '--path' => "$basePath/$identity/database/migrations"]);
                MSService::TerminalSend(['mode'=>'success', 'message'=>"数据结构迁移完成！"]);
            }catch (\Exception $exception){
                SystemLogs::systemRunning(
                    '模块数据库迁移异常',
                    'service:ModuleService',
                    "执行模块数据库迁移时发生异常：{$exception->getMessage()}",
                    false,
                    [
                        'exception_file' => $exception->getFile(),
                        'exception_line' => $exception->getLine(),
                        'exception_code' => $exception->getCode(),
                        'module_identity' => $identity,
                        'path' => base_path("$basePath/$identity/"),
                    ]
                );
                return error(-1,__('installFailed', ['reason'=>DEVELOPMENT?$exception->getMessage():__('运行数据库迁移时出现异常')]));
            }
        }
        //更新本地模块数据
        $subscribes = $ManiFest['subscribes'] ?: array();
        $handles = $ManiFest['handles'] ?: array();
        $moduleData = self::ModuleData($application,$subscribes,$handles);
        $moduleData['permissions'] = empty($ManiFest['permissions']) ? "" : serialize($ManiFest['permissions']);
        DB::table('modules')->where('name', $identifier)->update($moduleData);
        //更新云端模块数据
        if (!empty($component) || $from=='cloud'){
            $cloudInfo = empty($component['online']) ? array() : unserialize($component['online']);
            $cloudInfo['isnew'] = false;
            $cloudInfo['version_code'] = $application['version_code'] ?? $application['releasedate'];
            $cloudInfo['version'] = $application['version'];
            $cloudIdentity = self::SysPrefix($identity);
            $comInfo = array(
                'name'=>$application['name'],
                'logo'=>$application['logo'],
                'website'=>$application['url'],
                'online'=>serialize($cloudInfo),
                'version'=>$application['version'],
                'updatetime'=>TIMESTAMP,
                'version_code'=>$cloudInfo['version_code'],
                'dateline'=>TIMESTAMP
            );
            if (empty($component)){
                $comInfo['modulename'] = $identity;
                $comInfo['type'] = 1;
                $comInfo['rootpath'] = $basePath . "/$identity/";
                $comInfo['addtime'] = TIMESTAMP;
                DB::table('gxswa_cloud')->insert($comInfo);
            }else{
                DB::table('gxswa_cloud')->where('identity', $cloudIdentity)->update($comInfo);
            }
        }
        //更新租户模块信息
        $extraModules = DB::table('uni_account_extra_modules')->where('modules', 'like', "%$identity%")->get();
        foreach ($extraModules as $item){
            $modules = unserialize($item->modules);
            if (!is_array($modules)){
                continue;
            }
            foreach ($modules as $key=>$module){
                if ($module['identity']==$identity){
                    $modules[$key] = [
                        'name'=>$application['name'],
                        'identity'=>$identity,
                        'logo'=>$application['logo'],
                        'profile'=>'default'
                    ];
                    break;
                }
            }
            DB::table('uni_account_extra_modules')->where('id', $item->id)->update([
                'modules'=>serialize($modules)
            ]);
        }
        //创建软链接
        if (!Str::startsWith($basePath, 'public') && is_dir(base_path("$basePath/$identity/public"))){
            MSService::TerminalSend(['mode'=>'info', 'message'=>"即将创建公共资源软链接..."]);
            @Artisan::call('make:appLink', ['module'=>$identity, '--force' => 1]);
        }
        //安装模块依赖服务
        if (!empty($ManiFest['servers'])){
            try {
                $MSS = new MSService();
                $MSS->checkRequire($ManiFest['servers']);
            }catch (\Exception $exception){
                SystemLogs::systemRunning(
                    '模块升级依赖服务检查异常',
                    'service:ModuleService',
                    "检查模块升级依赖服务时发生异常：{$exception->getMessage()}",
                    false,
                    [
                        'exception_file' => $exception->getFile(),
                        'exception_line' => $exception->getLine(),
                        'exception_code' => $exception->getCode(),
                        'module_identity' => $identity,
                    ]
                );
                return error(-1,__('installServerFailed', ['reason'=>$exception->getMessage()]));
            }
        }
        $stopTime = time();
        MSService::TerminalSend(['mode'=>'success', 'message'=>"模块升级完成！耗时".($stopTime-$startTime)."秒"]);
        return true;
    }

    static function uninstall($identity){
        $ManiFest = self::installCheck($identity);
        if (is_error($ManiFest)){
            if ($ManiFest['errno'] == -404){
                // 模块不存在，直接删除已安装
                self::clearModule($identity);
                return true;
            }
            return $ManiFest;
        }
        $from = config('system.setting.addon_dir', 'addons');
        $identifier  = $ManiFest['application']['identifier'] ?? $identity;
        //执行卸载脚本
        if (!empty($ManiFest['uninstall'])){
            try {
                MSService::TerminalSend(['mode'=>'info', 'message'=>"正在运行应用卸载脚本..."]);
                define('MODULE_UNINSTALL', 1);
                script_run($ManiFest['uninstall'], base_path("$from/$identifier/"));
            } catch (\Exception $exception){
                SystemLogs::systemRunning(
                    '模块卸载脚本执行异常',
                    'module.uninstall.' . $identifier,
                    "执行模块卸载脚本时发生异常：{$exception->getMessage()}",
                    false,
                    [
                        'exception_file' => $exception->getFile(),
                        'exception_line' => $exception->getLine(),
                        'exception_code' => $exception->getCode(),
                        'module_identity' => $identifier,
                    ]
                );
                return error(-1,__('uninstallFailed', array('reason'=>DEVELOPMENT?$exception->getMessage():__('installFailedRender'))));
            }
        }
        self::clearModule($identifier);
        return true;
    }

    static function clearModule($identifier)
    {
        // 更新本地模块数据表
        DB::table('modules')->where('name', $identifier)->delete();
        // 更新云端模块数据表
        $component = self::SysComponent($identifier);
        if (!empty($component)){
            DB::table('gxswa_cloud')->where('id',$component['id'])->delete();
            if (!DEVELOPMENT){
                // 删除本地模块源码
                Storage::deleteDirectory(base_path($component['rootpath']));
            }
        }
        //删除软链接
        $link = base_path("public/addons/$identifier");
        if (is_link($link)){
            @unlink($link);
        }
        //删除已分配给租户的模块信息
        $extraModules = DB::table('uni_account_extra_modules')->where('modules', 'like', "%$identifier%")->get();
        foreach ($extraModules as $item){
            $modules = unserialize($item->modules);
            if (!is_array($modules)){
                // modules 字段反序列化失败（数据损坏/为空/历史遗留格式），跳过并记录，避免 foreach 报错
                SystemLogs::systemRunning(
                    '模块卸载清理异常数据',
                    'module.uninstall.' . $identifier,
                    "租户额外模块表存在无法反序列化的 modules 数据，已跳过（id: {$item->id}）",
                    false,
                    ['module_identity' => $identifier, 'extra_module_id' => $item->id]
                );
                continue;
            }
            foreach ($modules as $key=>$module){
                if ($module['identity']==$identifier){
                    unset($modules[$key]);
                    break;
                }
            }
            DB::table('uni_account_extra_modules')->where('id', $item->id)->update([
                'modules'=>serialize($modules)
            ]);
        }
        CacheService::flush();
    }

    static function fetch($name, $enabled = true) {
        global $_W;
        $cacheKey = CacheService::system_key('module_info', array('module_name' => $name));
        $module = Cache::get($cacheKey,array());
        if (empty($module)) {
            $module_info = Modules::where('name',$name)->first();
            if (empty($module_info)) {
                return array();
            }
            $module_info['isdisplay'] = 1;
            //$module_info['logo'] = tomedia($module_info['logo']);
            $module_info['preview'] = tomedia(IA_ROOT . '/addons/' . $module_info['name'] . '/preview.jpg', '', true);
            if (file_exists(IA_ROOT . '/addons/' . $module_info['name'] . '/preview-custom.jpg')) {
                $module_info['preview'] = tomedia(IA_ROOT . '/addons/' . $module_info['name'] . '/preview-custom.jpg', '', true);
            }
            $module_info['is_receive_ban'] = false;
            $module_info['is_ban'] = false;
            $module_upgrade = (array)SettingService::Load('module_upgrade');
            if (!empty($module_upgrade['module_upgrade']) && in_array($name, array_keys($module_upgrade['module_upgrade']))) {
                $module_info['is_upgrade'] = true;
            }

            $module_info['recycle_info'] = array();
            $module_info['base_path'] = config('system.setting.addon_dir', 'addons');
            $module_info['is_deleted'] = !is_dir(base_path($module_info['base_path'] . '/' . $name));
            if (!$module_info['is_deleted']){
                $recycle_info = DB::table('modules_recycle')->where('name', $name)->first();
                if (!empty($recycle_info)) {
                    $module_info['is_deleted'] = true;
                    $account_support = array(
                        'account_support' => array(
                            'type' => 'account',
                            'type_name' => '公众号',
                            'support' => 2,
                            'not_support' => 1,
                            'store_type' => 1,
                        )
                    );
                    foreach ($account_support as $support => $value) {
                        if (!empty($recycle_info[2][$support])) {
                            $module_info['recycle_info'][$support] = 2; 				} else {
                            $module_info['recycle_info'][$support] = empty($recycle_info[1][$support]) ? 0 : 1;
                        }
                        if ($module_info[$support] == $value['support'] && empty($module_info['recycle_info'][$support])) {
                            $module_info['is_deleted'] = false;
                        }
                    }

                }
            }

            $module = $module_info;
            cache_write($cacheKey, $module_info);
        }

        if (!$enabled && !empty($module['is_deleted'])) {
            return array();
        }

        if (!empty($module) && !empty($_W['uniacid'])) {
            $setting_cacheKey = CacheService::system_key('module_setting', array('module_name' => $name, 'uniacid' => $_W['uniacid']));
            $setting = Cache::get($setting_cacheKey,array());
            if (!isset($setting['settings'])) {
                $setting = DB::table('uni_account_modules')->where(array('module'=>$name,'uniacid'=>$_W['uniacid']))->first();
                $setting = empty($setting) ? array('module' => $name, 'shortcut'=>'', 'module_shortcut'=>'', 'displayorder'=>0, 'uniacid'=>$_W['uniacid'], 'settings'=>'') : $setting;
                Cache::put($setting_cacheKey, $setting, 86400*7);
            }
            $module['config'] = unserialize($setting['settings']);
            $module['enabled'] = $module['issystem'] || !isset($setting['enabled']) ? 1 : $setting['enabled'];
            $module['displayorder'] = empty($setting['displayorder'])?0:$setting['displayorder'];
            $module['shortcut'] = empty($setting['shortcut'])?'':$setting['shortcut'];
            $module['module_shortcut'] = empty($setting['module_shortcut'])?'':$setting['module_shortcut'];
        }
        return $module;
    }

    static function ModuleData($application,$subscribes=array(),$handles=array()): array
    {
        return array(
            'name'=>$application['identifier'] ?? $application['identifie'],
            'application_type'=>$application['module_type']??1,
            'type'=>$application['type'],
            'title'=>$application['name'],
            'version'=>$application['version'],
            'ability'=>$application['ability'],
            'description'=>$application['description'],
            'author'=>$application['author'],
            'url'=>$application['url'],
            'logo'=>$application['logo'],
            'subscribes'=>serialize($subscribes),
            'handles'=>serialize($handles),
            'isrulefields'=>0,
            'issystem'=>0,
            'title_initial'=>'W',
            'wxapp_support'=>1,
            'welcome_support'=>1,
            'oauth_type'=>1,
            'webapp_support'=>1,
            'phoneapp_support'=>1,
            'account_support'=>2,
            'xzapp_support'=>1,
            'aliapp_support'=>1,
            'baiduapp_support'=>1,
            'toutiaoapp_support'=>1
        );
    }

    static function SupportType(): array
    {
        return array(
            'account_support' => array(
                'type' => 'account',
                'type_name' => '公众号',
                'support' => 2,
                'not_support' => 1,
                'store_type' => 1,
            )
        );
    }

    static function UniModules($uniacidOrAccount, $apptype=null): array
    {
        $account_info = is_numeric($uniacidOrAccount) ? UniAccount::getByUniacid($uniacidOrAccount) : $uniacidOrAccount;
        $uni_account_type = AccountService::GetType(1);
        $owner_uid = DB::table('uni_account_users')->where(array('uniacid' => $account_info['uniacid'], 'role' => array('owner', 'vice_founder')))->select(array('uid', 'role'))->get()->keyBy('role')->toArray();
        $owner_uid = !empty($owner_uid['owner']) ? $owner_uid['owner']['uid'] : (!empty($owner_uid['vice_founder']) ? $owner_uid['vice_founder']['uid'] : 0);

        $cachekey = CacheService::system_key('unimodules',array('uniacid'=>$account_info['uniacid']));
        $modules = Cache::get($cachekey,array());
        if (empty($modules)){
            $enabled_modules = self::NonRecycleModules();
            if (!empty($owner_uid) && !UserService::isFounder($owner_uid, true)) {
                $group_modules = AccountService::GroupModules($account_info['uniacid']);

                $user_modules = UserService::GetModules($owner_uid);
                if (!empty($user_modules)) {
                    $group_modules = array_unique(array_merge($group_modules, array_keys($user_modules)));
                    $group_modules = array_intersect(array_keys($enabled_modules), $group_modules);
                }
            } else {
                $group_modules = array_keys($enabled_modules);
            }
            Cache::put($cachekey, $group_modules, 7*86400);
            $modules = $group_modules;
        }
        if (empty($apptype)){
            $modules = array_merge($modules, self::SysModules());
        }

        $module_list = array();
        if (!empty($modules)) {
            foreach ($modules as $name) {
                if (empty($name)) {
                    continue;
                }
                $module_info = self::fetch($name);
                if ($module_info[$uni_account_type['module_support_name']] != $uni_account_type['module_support_value']) {
                    continue;
                }
                if (!empty($module_info['recycle_info'])) {
                    if ($module_info['recycle_info']['account'] > 0 && $module_info['account'] == 2) {
                        $module_info['account'] = 1;
                    }
                }
                if ($module_info['account_support'] != 2 && in_array($account_info['type'], array(1, 3))) {
                    continue;
                }
                if (!empty($module_info)) {
                    $module_list[$name] = $module_info;
                }
            }
        }
        if (empty($apptype)){
            $module_list['core'] = array('title' => '系统事件处理模块', 'name' => 'core', 'issystem' => 1, 'enabled' => 1, 'isdisplay' => 0);
        }
        return $module_list;
    }

    static function NonRecycleModules(): array
    {
        $modules = Modules::where('issystem' , 0)->orderBy('mid', 'DESC')->get()->keyBy('name')->toArray();
        if (empty($modules)) {
            return array();
        }
        foreach ($modules as &$module) {
            $module_info = self::fetch($module['name']);
            if (empty($module_info)) {
                unset($module);
            }
            if (!empty($module_info['recycle_info'])) {
                if ($module_info['recycle_info']['account_support'] > 0 && $module_info['account_support'] == 2) {
                    $module['account_support'] = 1;
                }
            }
        }
        return $modules;
    }

    static function SysModules(): array
    {
        return array('basic', 'news', 'music', 'service', 'userapi', 'recharge', 'images', 'video', 'voice', 'wxcard', 'custom', 'chats', 'paycenter', 'keyword', 'special', 'welcome', 'default', 'apply', 'reply', 'core', 'store', 'wxapp');
    }

    static function SysPrefix($identity=""): string
    {
        return config('system.setting.addon_prefix', 'laravel_module_') . $identity;
    }

    static function SysComponent($identity){
        $component = DB::table('gxswa_cloud')->where('identity',self::SysPrefix($identity))->first();
        if (empty($component)) return $component;
        $component['version_code'] = $component['version_code'] ?? $component['releasedate'];
        return $component;
    }

}
