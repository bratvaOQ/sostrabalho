<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ApiHelpers;
use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Services\AdminTotp;
use App\Models\User;
use App\Rules\CnpjValido;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules;

class AuthController extends Controller
{
    use ApiHelpers;

    // POST /api/v1/auth/register  (mesmas regras do cadastro do site)
    public function register(Request $request)
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }

        $regras = [
            'tipo' => 'required|in:pessoa,empresa',
            'name' => 'required|max:1000',
            'email' => 'required|email|max:60|unique:users,email',
            'password' => 'required|min:8|confirmed',
            'cidade' => 'nullable|max:100',
            'estado' => 'nullable|max:60',
            'sigla' => 'nullable|max:2',
        ];

        if ($request->tipo === 'empresa') {
            $regras['cnpj'] = ['required', 'max:18', new CnpjValido()];
        } else {
            $regras['cpf'] = ['required', 'digits:11', 'unique:users,cpf'];
        }

        $regras['telefone'] = ['required', 'regex:/^\\d{10,11}$/'];

        $dados = $request->validate($regras, [
            'cnpj.required' => 'O CNPJ é obrigatório para empresas.',
            'password.confirmed' => 'As senhas não coincidem.',
            'password.min' => 'A senha deve ter pelo menos 8 caracteres.',
            'email.unique' => 'Este email já está cadastrado.',
        ]);

        if ($request->tipo === 'pessoa') {
            $dados['cnpj'] = null;
        } else {
            $dados['cnpj'] = preg_replace('/\\D/', '', $dados['cnpj']);
            $dados['cpf'] = null;
        }
        $dados['telefone'] = preg_replace('/\\D/', '', $dados['telefone']);
        if (!empty($dados['sigla'])) {
            $dados['sigla'] = strtoupper($dados['sigla']);
        }

        $user = User::create($dados);
        $token = ApiToken::emitir($user, $request->input('dispositivo', 'app'));

        return response()->json([
            'token' => $token,
            'user' => $this->formatarUsuario($user, true),
        ], 201);
    }

    // POST /api/v1/auth/login
    public function login(Request $request)
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }

        $dados = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $dados['email'])->first();

        if (!$user || !Hash::check($dados['password'], $user->password)) {
            return response()->json(['message' => 'Email ou senha incorretos.'], 422);
        }
        if ($user->is_suspended) {
            return response()->json(['message' => 'Esta conta está temporariamente suspensa. Entre em contato com o suporte.'], 403);
        }
        if ($user->ehAdmin()) {
            if (!$user->admin_totp_secret) {
                return response()->json([
                    'message' => 'Esta conta administrativa ainda não tem o Authenticator configurado. Peça ajuda ao superadministrador.',
                ], 403);
            }

            return response()->json([
                'message' => 'Informe o código do Authenticator para concluir o acesso.',
                'requires_admin_totp' => true,
            ], 403);
        }

        $token = ApiToken::emitir($user, $request->input('dispositivo', 'app'));

        return response()->json([
            'token' => $token,
            'user' => $this->formatarUsuario($user, true),
        ]);
    }


    // POST /api/v1/auth/admin-login — senha + TOTP obrigatório para administradores do app.
    public function adminLogin(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'code' => 'required|digits:6',
        ]);
        $key = 'api-admin-login:' . Str::lower($data['email']) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return response()->json(['message' => 'Muitas tentativas. Aguarde alguns minutos.'], 429);
        }
        $user = User::where('email', strtolower($data['email']))->first();
        if (!$user || !$user->ehAdmin() || $user->is_suspended || !Hash::check($data['password'], $user->password) || !$user->admin_totp_secret) {
            RateLimiter::hit($key, 300);
            return response()->json(['message' => 'Credenciais administrativas inválidas.'], 422);
        }
        try {
            $secret = Crypt::decryptString($user->admin_totp_secret);
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Não foi possível validar o autenticador.'], 500);
        }
        $demoCode = config('services.sos_admin_demo_totp_code');
        $isLocalDemoCode = app()->environment('local')
            && is_string($demoCode)
            && preg_match('/^\d{6}$/', $demoCode) === 1
            && hash_equals($demoCode, $data['code']);

        if (!$isLocalDemoCode && !AdminTotp::verify($secret, $data['code'])) {
            RateLimiter::hit($key, 300);
            return response()->json(['message' => 'Código autenticador inválido ou expirado.'], 422);
        }
        RateLimiter::clear($key);
        $token = ApiToken::emitir($user, 'admin-2fa:SOS Trabalho Flutter', 1);
        return response()->json(['token' => $token, 'user' => $this->formatarUsuario($user, true)]);
    }

    // POST /api/v1/auth/forgot-password (envia o link de redefinição do Laravel)
    public function forgotPassword(Request $request)
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }

        $data = $request->validate(['email' => 'required|email|max:60']);

        // A resposta é igual para contas existentes, inexistentes e solicitações
        // limitadas pelo broker, para não permitir enumeração de e-mails.
        Password::sendResetLink($data);

        return response()->json([
            'message' => 'Se o e-mail estiver cadastrado, enviaremos um link para redefinir sua senha.',
        ]);
    }

    // POST /api/v1/auth/reset-password (usa o mesmo broker e token do site)
    public function resetPassword(Request $request)
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }

        $data = $request->validate([
            'token' => 'required|string',
            'email' => 'required|email|max:60',
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $status = Password::reset(
            $data,
            function (User $user) use ($data) {
                DB::transaction(function () use ($user, $data) {
                    $user->forceFill([
                        'password' => Hash::make($data['password']),
                        'remember_token' => Str::random(60),
                    ])->save();

                    DB::table('api_tokens')->where('user_id', $user->id)->delete();
                });

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json([
                'message' => 'Não foi possível redefinir a senha. Confira o link ou solicite outro.',
            ], 422);
        }

        return response()->json(['message' => 'Senha redefinida. Faça login novamente.']);
    }

    // POST /api/v1/auth/logout  (invalida só o token deste aparelho)
    public function logout(Request $request)
    {
        $token = $request->attributes->get('api_token');
        if ($token) {
            $token->delete();
        }

        return response()->json(['message' => 'Você saiu da sua conta.']);
    }

    // GET /api/v1/me
    public function me(Request $request)
    {
        return response()->json(['user' => $this->formatarUsuario(Auth::user(), true)]);
    }

    // PUT /api/v1/me   (aceita JSON ou multipart com "foto")
    public function update(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'name' => 'required|max:255',
            'cargo' => 'nullable|max:100',
            'biografia' => 'nullable|max:1000',
            'cidade' => 'nullable|max:100',
            'estado' => 'nullable|max:60',
            'sigla' => 'nullable|max:2',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $dados = [
            'name' => $request->name,
            'cargo' => $request->cargo,
            'biografia' => $request->biografia,
            'cidade' => $request->cidade,
            'estado' => $request->estado,
            'sigla' => $request->sigla ? strtoupper($request->sigla) : null,
        ];

        if ($request->hasFile('foto')) {
            if ($user->foto && Storage::disk('public')->exists($user->foto)) {
                Storage::disk('public')->delete($user->foto);
            }
            $dados['foto'] = $request->file('foto')->store('perfis', 'public');
        }

        DB::table('users')->where('id', $user->id)->update($dados + ['updated_at' => now()]);

        return response()->json(['user' => $this->formatarUsuario(User::find($user->id), true)]);
    }
}
