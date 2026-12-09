<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\User;
use App\Services\FirebaseIdTokenVerifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class FirebaseAuthController extends Controller
{
    public function exchange(Request $request, FirebaseIdTokenVerifier $verifier)
    {
        $data = $request->validate([
            'id_token' => ['required', 'string', 'min:100', 'max:10000'],
            'provider' => ['required', 'in:google,phone'],
            'profile.name' => ['nullable', 'string', 'max:1000'],
            'profile.email' => ['nullable', 'email', 'max:60'],
        ]);

        try {
            $claims = $verifier->verify($data['id_token'], $data['provider']);
            $user = $this->findOrCreateUser($claims, $data['provider'], $data['profile'] ?? []);
            $this->assertCanLogin($user);
            $token = ApiToken::emitir($user, 'firebase-' . $data['provider'] . ':app');

            return response()->json([
                'token' => $token,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'tipo' => $user->tipo,
                ],
            ]);
        } catch (Throwable $e) {
            if ($e instanceof RuntimeException && str_starts_with($e->getMessage(), 'PROFILE_REQUIRED:')) {
                return response()->json([
                    'requires_profile' => true,
                    'message' => trim(substr($e->getMessage(), strlen('PROFILE_REQUIRED:'))),
                ], 409);
            }
            report($e);
            $status = $e instanceof RuntimeException ? 422 : 503;
            return response()->json(['message' => $e->getMessage() ?: 'Não foi possível validar o acesso Firebase.'], $status);
        }
    }

    public function webLogin(Request $request, FirebaseIdTokenVerifier $verifier)
    {
        $data = $request->validate([
            'id_token' => ['required', 'string', 'min:100', 'max:10000'],
            'provider' => ['required', 'in:google,phone'],
            'profile.name' => ['nullable', 'string', 'max:1000'],
            'profile.email' => ['nullable', 'email', 'max:60'],
        ]);

        try {
            $claims = $verifier->verify($data['id_token'], $data['provider']);
            $user = $this->findOrCreateUser($claims, $data['provider'], $data['profile'] ?? []);
            $this->assertCanLogin($user);
            Auth::login($user);
            $request->session()->regenerate();
            return response()->json(['ok' => true, 'redirect' => route('home')]);
        } catch (Throwable $e) {
            if ($e instanceof RuntimeException && str_starts_with($e->getMessage(), 'PROFILE_REQUIRED:')) {
                return response()->json([
                    'requires_profile' => true,
                    'message' => trim(substr($e->getMessage(), strlen('PROFILE_REQUIRED:'))),
                ], 409);
            }
            report($e);
            return response()->json(['message' => $e->getMessage() ?: 'Não foi possível validar o acesso Firebase.'], 422);
        }
    }

    /**
     * Localiza a conta existente ou cria uma conta básica após validar o token
     * assinado pelo Firebase. O Firebase nunca decide permissões do SOS Trabalho.
     */
    private function findOrCreateUser(array $claims, string $provider, array $profile = []): User
    {
        if ($provider === 'google') {
            $email = Str::lower(trim((string) ($claims['email'] ?? '')));
            if ($email === '' || strlen($email) > 60) {
                throw new RuntimeException('O e-mail da conta Google é inválido ou excede o limite aceito pelo SOS Trabalho.');
            }

            $matches = User::whereRaw('LOWER(email) = ?', [$email])->limit(2)->get();
            if ($matches->count() > 1) {
                throw new RuntimeException('Há mais de uma conta com esse e-mail. Entre com o login tradicional e fale com o suporte.');
            }
            $user = $matches->first();
            if ($user) return $user;

            // Cadastro automático Google: conta básica de pessoa, com e-mail verificado.
            // Empresas que precisam informar CNPJ continuam podendo usar o cadastro completo.
            return DB::transaction(function () use ($claims, $email) {
                $existing = User::whereRaw('LOWER(email) = ?', [$email])->lockForUpdate()->first();
                if ($existing) return $existing;

                $user = User::create([
                    'tipo' => 'pessoa',
                    'name' => trim((string) ($claims['name'] ?? '')) ?: Str::before($email, '@'),
                    'email' => $email,
                    'password' => Str::random(64),
                ]);
                $user->forceFill(['email_verified_at' => now()])->save();
                return $user;
            });
        }

        $phone = preg_replace('/\D+/', '', (string) ($claims['phone_number'] ?? ''));
        // O cadastro do SOS Trabalho armazena telefones brasileiros sem DDI.
        if (str_starts_with($phone, '55') && in_array(strlen($phone), [12, 13], true)) {
            $phone = substr($phone, 2);
        }
        if (!in_array(strlen($phone), [10, 11], true)) {
            throw new RuntimeException('Informe um telefone brasileiro válido com DDD.');
        }

        $matches = User::where('telefone', $phone)->limit(2)->get();
        if ($matches->count() > 1) {
            throw new RuntimeException('Há mais de uma conta com esse telefone. Entre com o login tradicional e fale com o suporte.');
        }
        $user = $matches->first();
        if ($user) return $user;

        $name = trim((string) ($profile['name'] ?? ''));
        $email = Str::lower(trim((string) ($profile['email'] ?? '')));
        if ($name === '' || $email === '') {
            throw new RuntimeException('PROFILE_REQUIRED: Para criar sua conta pelo telefone, informe seu nome e um e-mail de contato.');
        }
        if (strlen($email) > 60) {
            throw new RuntimeException('O e-mail informado excede o limite aceito pelo SOS Trabalho.');
        }

        return DB::transaction(function () use ($phone, $name, $email) {
            $existingPhone = User::where('telefone', $phone)->lockForUpdate()->first();
            if ($existingPhone) return $existingPhone;

            $existingEmail = User::whereRaw('LOWER(email) = ?', [$email])->lockForUpdate()->first();
            if ($existingEmail) {
                throw new RuntimeException('Este e-mail já pertence a outra conta. Entre com Google ou com sua senha para vincular o telefone.');
            }

            return User::create([
                'tipo' => 'pessoa',
                'name' => $name,
                'email' => $email,
                'telefone' => $phone,
                'password' => Str::random(64),
            ]);
        });
    }

    private function assertCanLogin(User $user): void
    {
        if ($user->is_suspended) throw new RuntimeException('Esta conta está temporariamente suspensa. Entre em contato com o suporte.');
        if ($user->ehAdmin()) throw new RuntimeException('Contas administrativas devem continuar usando senha e código autenticador.');
    }
}
