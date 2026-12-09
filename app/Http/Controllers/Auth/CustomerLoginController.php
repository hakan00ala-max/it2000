<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\OtpException;
use App\Http\Controllers\Controller;
use App\Services\OtpService;
use App\Support\Mobile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

/** Customer sign-in/sign-up: mobile number + SMS code. There is no customer password. */
class CustomerLoginController extends Controller
{
    public function __construct(private OtpService $otp)
    {
    }

    public function showMobile()
    {
        return view('auth.customer-mobile');
    }

    public function sendCode(Request $request)
    {
        $request->validate(['mobile' => 'required|string|max:20']);

        try {
            $this->otp->issue($request->string('mobile')->toString(), $request->ip());
        } catch (OtpException $e) {
            return back()->withErrors(['mobile' => $e->getMessage()])->onlyInput('mobile');
        }

        $request->session()->put('otp_mobile', Mobile::normalize($request->string('mobile')->toString()));

        return redirect()->route('login.code');
    }

    public function showCode(Request $request)
    {
        if (! $request->session()->has('otp_mobile')) {
            return redirect()->route('login');
        }

        return view('auth.customer-code', ['mobile' => $request->session()->get('otp_mobile')]);
    }

    public function verify(Request $request)
    {
        $request->validate(['code' => 'required|string|max:12']);
        $mobile = $request->session()->get('otp_mobile');
        if (! $mobile) {
            return redirect()->route('login');
        }

        $key = 'otp-verify:'.$mobile.'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            return back()->withErrors(['code' => 'تلاش‌های زیاد. چند دقیقه بعد دوباره امتحان کنید.']);
        }

        try {
            $customer = $this->otp->verify($mobile, $request->string('code')->toString());
        } catch (OtpException $e) {
            RateLimiter::hit($key, 600);

            return back()->withErrors(['code' => $e->getMessage()]);
        }

        RateLimiter::clear($key);
        $guestToken = $request->session()->get('cart_token');
        Auth::guard('web')->login($customer);
        $request->session()->regenerate();
        app(\App\Services\CartService::class)->mergeGuest($guestToken, $customer);
        $request->session()->forget('otp_mobile');

        return redirect()->intended(route('account'));
    }

    public function logout(Request $request)
    {
        // an admin acting as this customer: leave the customer only, keep the admin's own session
        if (\App\Support\Impersonation::active('customer')) {
            $c = \App\Support\Impersonation::stop();

            return redirect()->route('admin.customers.show', $c['target'])->with('status', 'به حساب خودتان برگشتید.');
        }
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
