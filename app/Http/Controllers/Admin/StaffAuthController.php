<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoginAttempt;
use App\Models\StaffUser;
use App\Support\Audit;
use App\Support\Mobile;
use App\Support\QrSvg;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/** Admin panel sign-in: mobile/e-mail + password, then a 6-digit authenticator code (2FA). */
class StaffAuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.staff-login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['identifier' => 'required|string|max:150', 'password' => 'required|string|max:200']);
        $id = Mobile::normalize($data['identifier']) ?? Str::lower(trim($data['identifier']));
        $key = 'staff-login:'.$id.'|'.$request->ip();

        $idKey = 'staff-login-id:'.$id; // same account from many IPs (botnet / proxy rotation)
        if (RateLimiter::tooManyAttempts($key, config('it2000.staff.login_max_attempts'))
            || RateLimiter::tooManyAttempts($idKey, config('it2000.staff.login_max_attempts_per_account'))) {
            $s = max(RateLimiter::availableIn($key), RateLimiter::availableIn($idKey));

            return back()->withErrors(['identifier' => "تلاش‌های ناموفق زیاد بود. {$s} ثانیه دیگر دوباره امتحان کنید."])->onlyInput('identifier');
        }

        $user = StaffUser::where('mobile', $id)->orWhere('email', $id)->first();
        // always run one hash check so response time does not reveal whether the account exists
        static $dummy = null;
        $passwordOk = Hash::check($data['password'], $user->password ?? ($dummy ??= Hash::make(Str::random(16))));
        $ok = $user && $user->isActive() && $passwordOk;

        LoginAttempt::create(['identifier' => $id, 'ip' => $request->ip(), 'success' => $ok, 'user_agent' => substr((string) $request->userAgent(), 0, 250), 'created_at' => now()]);

        if (! $ok) {
            RateLimiter::hit($key, 300);
            RateLimiter::hit($idKey, 900);
            Audit::log('login_failed', $user?->id);

            return back()->withErrors(['identifier' => 'اطلاعات ورود درست نیست.'])->onlyInput('identifier');
        }

        RateLimiter::clear($key);

        if ($user->two_factor_confirmed_at) {
            $request->session()->put(['staff_2fa_user' => $user->id, 'staff_2fa_at' => now()->timestamp]);

            return redirect()->route('staff.2fa');
        }

        return $this->finish($request, $user);
    }

    public function showTwoFactor(Request $request)
    {
        if (! $request->session()->has('staff_2fa_user')) {
            return redirect()->route('staff.login');
        }

        return view('auth.staff-2fa');
    }

    public function verifyTwoFactor(Request $request)
    {
        $request->validate(['code' => 'required|string|max:10']);
        $uid = $request->session()->get('staff_2fa_user');
        $started = (int) $request->session()->get('staff_2fa_at', 0);
        if (! $uid || now()->timestamp - $started > 300) {
            $request->session()->forget(['staff_2fa_user', 'staff_2fa_at']);

            return redirect()->route('staff.login')->withErrors(['identifier' => 'زمان ورود تمام شد. دوباره وارد شوید.']);
        }

        // per account, not per IP: changing IP must not give an attacker who knows the password more guesses
        $key = 'staff-2fa:'.$uid;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['code' => 'تلاش‌های زیاد. چند دقیقه بعد امتحان کنید.']);
        }

        $user = StaffUser::findOrFail($uid);
        $code = preg_replace('/\D+/', '', $request->string('code')->toString());
        // a code works once: a code seen over the shoulder or phished cannot be replayed in its 90 s window
        if (! Totp::verify((string) $user->two_factor_secret, $code) || ! Cache::add('staff-totp-used:'.$user->id.':'.$code, 1, 120)) {
            RateLimiter::hit($key, 300);
            Audit::log('login_2fa_failed', $user->id);

            return back()->withErrors(['code' => 'کد درست نیست.']);
        }

        RateLimiter::clear($key);
        $request->session()->forget(['staff_2fa_user', 'staff_2fa_at']);

        return $this->finish($request, $user);
    }

    private function finish(Request $request, StaffUser $user)
    {
        Auth::guard('staff')->login($user);
        $request->session()->regenerate();
        $request->session()->put('staff_fp', $user->sessionFingerprint());
        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->save();
        Audit::log('login_success', $user->id);

        return redirect()->intended(route('staff.dashboard'));
    }

    public function showPassword()
    {
        return view('auth.staff-password');
    }

    public function updatePassword(Request $request)
    {
        $user = $request->user('staff');
        $data = $request->validate([
            'current_password' => 'required|string',
            'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()],
        ], [], ['current_password' => 'رمز فعلی', 'password' => 'رمز جدید']);

        if (! Hash::check($data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'رمز فعلی درست نیست.']);
        }
        if (Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['password' => 'رمز جدید باید با رمز فعلی فرق داشته باشد.']);
        }

        $user->forceFill(['password' => $data['password'], 'must_change_password' => false])->save();
        $request->session()->put('staff_fp', $user->fresh()->sessionFingerprint()); // keep this session, end the others
        Audit::log('password_changed', $user->id);

        return redirect()->route('staff.dashboard')->with('status', 'رمز عبور تغییر کرد.');
    }

    public function showTwoFactorSetup(Request $request)
    {
        $user = $request->user('staff');
        if ($user->two_factor_confirmed_at) {
            return redirect()->route('staff.dashboard');
        }
        $secret = $request->session()->get('staff_2fa_new') ?? tap(Totp::generateSecret(), fn ($s) => $request->session()->put('staff_2fa_new', $s));

        $uri = Totp::uri($secret, $user->mobile);

        return view('auth.staff-2fa-setup', ['secret' => $secret, 'uri' => $uri, 'qr' => QrSvg::make($uri)]);
    }

    public function confirmTwoFactorSetup(Request $request)
    {
        $request->validate(['code' => 'required|string|max:10']);
        $secret = $request->session()->get('staff_2fa_new');
        if (! $secret || ! Totp::verify($secret, $request->string('code')->toString())) {
            return back()->withErrors(['code' => 'کد درست نیست. ساعت گوشی را هم بررسی کنید.']);
        }

        $request->user('staff')->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()])->save();
        $request->session()->put('staff_fp', $request->user('staff')->fresh()->sessionFingerprint());
        $request->session()->forget('staff_2fa_new');
        Audit::log('two_factor_enabled', $request->user('staff')->id);

        return redirect()->route('staff.dashboard')->with('status', 'ورود دومرحله‌ای فعال شد.');
    }

    public function logout(Request $request)
    {
        if (\App\Support\Impersonation::staffSession()) {
            return app(ImpersonateController::class)->stop($request); // "sign out" while viewing as someone = back to your own account
        }
        Audit::log('logout', $request->user('staff')?->id);
        Auth::guard('staff')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('staff.login');
    }
}
