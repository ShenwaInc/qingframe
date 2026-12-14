<?php

use App\Http\Controllers\App\ModuleController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

$appSecurityEntrance = config('system.safe.security_entrance');
if (!empty($appSecurityEntrance) && $appSecurityEntrance!="/"){
    Route::get("/$appSecurityEntrance", function (Request $request){
        $request->session()->put("securityEntrance", random(12));
        return redirect("/login");
    });
    Route::get("/{$appSecurityEntrance}/{uniacid}", function (Request $request, $uniacid){
        $request->session()->put("securityEntrance", random(12));
        return redirect("/login/" . $uniacid);
    })->where('uniacid','[0-9]+');
}

Route::get('/', 'HomeController@index');

Route::group(['prefix' => 'auth','namespace'=>'Auth', 'middleware'=>['app']],function (){
    Route::post('/login', 'AuthController@Login');
    Route::post('/logout', 'AuthController@Logout');
});

Route::group(['namespace'=>'Auth', 'middleware'=>['app']],function (){
    Route::get('/login/{uniacid}', 'AuthController@Entry')->where('uniacid','[0-9]+');
});

Route::group(['prefix' => 'wem','namespace' => 'App', 'middleware'=>['app','runtime']],function (){
    Route::match(['get', 'post'],'/{module}/{do?}', 'ModuleController@entry');
    Route::match(['get', 'post'],'/m/{module}/{segment1}/{segment2}', 'ModuleController@HttpRequest');
    Route::post('/subscribe/{action}', 'ModuleController@subscribe');
});

Route::group(['prefix' => 'console', 'namespace' => 'Console', 'middleware'=>['auth', 'app', 'permission']], function () {
    Route::get('/', 'PlatformController@index');
    Route::get('/util/{op?}', 'UtilController@index');
    Route::post('/util/{op?}', 'UtilController@save');
    Route::post('/setting', 'SettingController@save');
    Route::match(['get', 'post'],'/active', 'SettingController@active');
    Route::match(['get', 'post'], '/setting/{op?}', 'SettingController@index');
    Route::get('/account/{uniacid}', 'PlatformController@checkout')->where('uniacid','[0-9]+');
    Route::match(['get', 'post'],'/account/{action}', 'AccountController@index')->where('action','[a-z]+');
    Route::match(['get', 'post'],'/user/{op?}', 'UserController@index');
    Route::match(['get', 'post'],'/m/{module}/{segment1?}', 'ModuleController@entry');
    Route::match(['get', 'post'],'/m/{module}/{segment1}/{segment2}', 'ModuleController@HttpRequest');
    Route::match(['get', 'post'],'/module/{option?}', 'ModuleController@index');
    Route::get('/server', 'ServerController@index');
    Route::get('/server/account', 'ServerController@checkout');
    Route::post('/server/upload', 'ServerController@upload');
    Route::get('/server/apis/{server}', 'ServerController@Apis');
    Route::get('/server/methods/{server}', 'ServerController@Methods');
    Route::match(['get', 'post'], '/report/{option?}', 'ReportController@httpReq');
    Route::get('/logs', 'LogController@index');
    Route::get('/log/export', 'LogController@export');
    Route::get('/log/{id}', 'LogController@show');
    Route::get('/openclaw', 'PlatformController@openclaw');
});

Route::group(['prefix'=>'server', 'namespace' =>'Console', 'middleware'=>['auth', 'app', 'permission']],function (){
    Route::any('/{server}/{segment1?}/{segment2?}', 'ServerController@HttpRequest');
});

Route::group(['prefix'=>'payment', 'namespace' => 'App', 'middleware'=>['app']],function (){
    Route::any('/{payment}', 'PaymentController@notify')->where('payment','[a-z]+');
    Route::match(['get', 'post', 'option'], '/return/{payment}', 'PaymentController@response');
});

Route::group(['prefix'=>'installer', 'middleware'=>['app']],function (){
    Route::get('/', 'InstallController@index');
    Route::post('/agreement', 'InstallController@agreement');
    Route::get('/database', 'InstallController@database');
    Route::post('/database', 'InstallController@dbDetect');
    Route::get('/render', 'InstallController@render');
    Route::post('/render', 'InstallController@install');
});

Route::group(['prefix' => 'market', 'middleware' => ['app']], function () {
    Route::match(['get', 'post'], '/', 'MarketController@index');
    Route::match(['get', 'post'], '/search', 'MarketController@search');
});

Auth::routes();

Route::get('/home', 'HomeController@index')->name('home');

Route::get('/admin/{modulename}', 'HomeController@module');

// 调试端点仅在开发环境注册：APP_DEBUG 与 development 同时开启才允许访问，
// 避免生产环境误留 /debug 把请求参数等信息直接输出（DebugController 为本地 gitignore 文件，
// 但文件存在即注册路由，必须在路由层兜底）。
if (config('app.debug') && config('system.setting.development') && file_exists(app_path('Http/Controllers/DebugController.php'))){
    Route::match(['get', 'post'], '/debug', 'DebugController@index')->middleware(['app']);
}

Route::get('/show/addons/{name}/logo/{path}', [ModuleController::class, 'show'])
    ->where('name', '[A-Za-z0-9\-_]+')
    ->name('admin.addons.logo')->middleware(['app']);
