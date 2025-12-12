<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use App\Models\User;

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
     * Ensure only users with status 'active' can authenticate by adding
     * the status requirement to the credentials used by the guard.
     *
     * This keeps the default guard->attempt behavior but restricts it to
     * active accounts.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    protected function credentials(Request $request)
    {
        // Support login using either email or username.
        $login = $request->input('emailOrUsername');

        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        return [
            $field => $login,
            'password' => $request->input('password'),
            'status' => 'active',
        ];
    }

    /**
     * Return the form field name used for login so validation and old() keep working.
     *
     * @return string
     */
    public function username()
    {
        return 'emailOrUsername';
    }

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = '/home';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    /**
     * Override failed login response to provide specific error messages for
     * "account not found" and "incorrect password" and pass them back to view.
     *
     * @param  \Illuminate\Http\Request  $request
     * @throws \Illuminate\Validation\ValidationException
     */
    protected function sendFailedLoginResponse(Request $request)
    {
        $emailOrUsername = $request->input('emailOrUsername');
        $field = filter_var($emailOrUsername, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $user = User::where($field, $emailOrUsername)->first();

        if (! $user) {
            // Account not found
            throw ValidationException::withMessages([
                'emailOrUsername' => ['Akun tidak ditemukan.']
            ]);
        }

        // Account exists — first check password. If password is wrong, return that error.
        if (! Hash::check($request->input('password'), $user->password)) {
            throw ValidationException::withMessages([
                'password' => ['Password salah.']
            ]);
        }

        // Password matches — now check status. If not active, inform the user.
        if (isset($user->status) && $user->status !== 'active') {
            throw ValidationException::withMessages([
                'emailOrUsername' => ['Akun tidak aktif. Silakan hubungi administrator.']
            ]);
        }

        // Fallback generic message
        throw ValidationException::withMessages([
            'emailOrUsername' => [trans('auth.failed')],
        ]);
    }
}
