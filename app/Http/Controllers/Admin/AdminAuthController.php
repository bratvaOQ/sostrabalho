<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AdminTotp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AdminAuthController extends Controller
{
    public function form()
    {
        return view('admin.login');
    }

    public function password(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $key = 'admin-login:' . Str::lower($data['email']) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['email' => 'Muitas tentativas. Aguarde alguns minutos.'])->onlyInput('email');
        }

        $user = User::where('email', $data['email'])->first();
        if (!$user || !$user->ehAdmin() || $user->is_suspended || !\Hash::check($data['password'], $user->password) || !$user->admin_totp_secret) {
            RateLimiter::hit($key, 300);
            return back()->withErrors(['email' => 'Credenciais administrativas inválidas.'])->onlyInput('email');
        }

        RateLimiter::clear($key);
        $request->session()->put('admin_pending_id', $user->id);
        $request->session()->put('admin_pending_until', now()->addMinutes(5)->timestamp);
        return redirect()->route('admin.otp');
    }

    public function otpForm(Request $request)
    {
        if (!$request->session()->has('admin_pending_id') || $request->session()->get('admin_pending_until', 0) < time()) {
            $request->session()->forget(['admin_pending_id', 'admin_pending_until']);
            return redirect()->route('admin.login');
        }
        return view('admin.otp');
    }

    public function verifyOtp(Request $request)
    {
        $request->validate(['code' => 'required|digits:6']);
        $id = $request->session()->get('admin_pending_id');
        if (!$id || $request->session()->get('admin_pending_until', 0) < time()) {
            $request->session()->forget(['admin_pending_id', 'admin_pending_until']);
            return redirect()->route('admin.login')->withErrors(['code' => 'Etapa expirada. Entre novamente.']);
        }

        $user = User::find($id);
        if (!$user || !$user->ehAdmin() || $user->is_suspended || !$user->admin_totp_secret) {
            $request->session()->forget(['admin_pending_id', 'admin_pending_until']);
            return redirect()->route('admin.login');
        }

        $key = 'admin-otp:' . $user->id . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $request->session()->forget(['admin_pending_id', 'admin_pending_until']);
            return redirect()->route('admin.login')->withErrors(['code' => 'Muitas tentativas. Entre novamente mais tarde.']);
        }

        try {
            $secret = Crypt::decryptString($user->admin_totp_secret);
        } catch (\Throwable $e) {
            abort(500, 'Não foi possível validar o autenticador. Contate o superadministrador.');
        }

        $demoCode = config('services.sos_admin_demo_totp_code');
        $isLocalDemoCode = app()->environment('local')
            && is_string($demoCode)
            && preg_match('/^\d{6}$/', $demoCode) === 1
            && hash_equals($demoCode, $request->code);

        if (!$isLocalDemoCode && !AdminTotp::verify($secret, $request->code)) {
            RateLimiter::hit($key, 300);
            return back()->withErrors(['code' => 'Código inválido ou expirado.']);
        }

        RateLimiter::clear($key);
        $request->session()->forget(['admin_pending_id', 'admin_pending_until']);
        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->route('admin.dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('admin.login');
    }
}
