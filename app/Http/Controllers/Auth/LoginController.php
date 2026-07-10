<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = '/console';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $appSecurityEntrance = config('system.safe.security_entrance', "/");
        if (!empty($appSecurityEntrance) && $appSecurityEntrance!="/"){
            $securityEntrance = session()->get("securityEntrance");
            if (empty($securityEntrance)){
                abort(403, __('请通过安全入口访问控制台'));
            }
        }
        $this->middleware('app')->except('handle');
        $this->middleware('guest')->except('logout');
    }


    public function showLoginForm(Request $request){
        global $_GPC;
        if (empty($_GPC['referer'])){
            $_GPC['referer'] = 'console';
        }
        return $this->globalView(['auth/loginCustom', 'auth.login']);
    }

    /**
     * Defined username.
     *
     * @return string
     */
    public function username()
    {
        return 'username';
    }


}
