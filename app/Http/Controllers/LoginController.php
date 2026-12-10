<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginController extends Controller
{
    // Mostra o formulário de login
    public function showLoginForm()
    {
        return view('login');
    }

    // Valida email/senha e faz o login
    public function login(Request $request)
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }

        $credenciais = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $limiterKey = 'web-login:' . Str::lower($credenciais['email']) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($limiterKey, 5)) {
            return back()->withErrors([
                'email' => 'Muitas tentativas. Aguarde um minuto e tente novamente.',
            ])->onlyInput('email');
        }

        if (Auth::attempt($credenciais, $request->boolean('remember'))) {
            if (Auth::user()->is_suspended) {
                Auth::logout();
                RateLimiter::hit($limiterKey, 60);
                return back()->withErrors(['email' => 'Esta conta está temporariamente suspensa. Entre em contato com o suporte.'])->onlyInput('email');
            }
            if (Auth::user()->ehAdmin()) {
                Auth::logout();
                RateLimiter::clear($limiterKey);
                return redirect()->route('admin.login')->with(
                    'status',
                    'Conta administrativa detectada. Confirme sua senha e o código de acesso para abrir o painel.'
                );
            }
            RateLimiter::clear($limiterKey);
            $request->session()->regenerate();
            return redirect()->route('vagas')->with('sucesso', 'Login realizado com sucesso!');
        }

        RateLimiter::hit($limiterKey, 60);

        return back()->withErrors([
            'email' => 'Email ou senha incorretos.',
        ])->onlyInput('email');
    }

    // Desloga o usuário
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home')->with('sucesso', 'Você saiu da sua conta.');
    }
}
