<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Support\Facades\Auth;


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
    protected $redirectTo = '/accounts/dashboard';

    /**
     * Create a new controller instance.
     *
     * @return void
     */

    public function __construct()
    {
        $this->middleware('guest:customer')->except('logout');
        $this->middleware('verified')->only('create');
       
    }


    /**
     * The login page also contains the registration form, so it needs the captcha.
     */
    public function showLoginForm()
    {
        return view('auth.login', RegisterController::newCaptcha());
    }

    protected function guard()
    {
        return Auth::guard('customer');
    }
    
    protected function redirectTo()
    {
        return '/accounts/dashboard'; 
    }

 
    
}
