<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AdminTotp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    private function audit(string $action, ?string $type = null, ?int $id = null, array $details = []): void
    {
        $row = [
            'admin_id' => auth()->id(),
            'action' => $action,
            'target_type' => $type,
            'target_id' => $id,
            'created_at' => now(),
        ];
        if (DB::getSchemaBuilder()->hasColumn('admin_audit_logs', 'details')) {
            $row['details'] = $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null;
        }
        if (DB::getSchemaBuilder()->hasColumn('admin_audit_logs', 'ip_address')) {
            $row['ip_address'] = request()->ip();
            $row['user_agent'] = substr((string) request()->userAgent(), 0, 500);
        }
        DB::table('admin_audit_logs')->insert($row);
    }

    public function dashboard()
    {
        return response()->json([
            'usuarios' => User::count(),
            'usuarios_suspensos' => User::where('is_suspended', true)->count(),
            'vagas' => DB::table('vagas')->count(),
            'candidaturas' => DB::table('candidaturas')->count(),
            'denuncias_pendentes' => DB::table('denuncias')->where('status', 'pendente')->count(),
            'administradores' => User::whereIn('role', ['admin', 'superadmin'])->count(),
        ]);
    }

    public function users(Request $request)
    {
        $users = User::query()
            ->select(['id', 'name', 'email', 'tipo', 'role', 'is_suspended', 'created_at'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . addcslashes($request->string('q')->toString(), '%_\\') . '%';
                $q->where(fn ($s) => $s->where('name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->latest('id')->paginate(20);
        return response()->json($users);
    }

    public function toggleSuspension(Request $request, User $user)
    {
        if ($user->ehAdmin()) {
            return response()->json(['message' => 'Contas administrativas não podem ser suspensas por esta ação.'], 422);
        }
        DB::transaction(function () use ($user) {
            $user->is_suspended = !$user->is_suspended;
            $user->save();
            if ($user->is_suspended) {
                DB::table('api_tokens')->where('user_id', $user->id)->delete();
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
            $this->audit($user->is_suspended ? 'suspendeu_usuario' : 'reativou_usuario', 'user', (int) $user->id);
        });
        return response()->json(['message' => $user->is_suspended ? 'Usuário suspenso.' : 'Usuário reativado.', 'is_suspended' => (bool) $user->is_suspended]);
    }

    public function vacancies(Request $request)
    {
        $rows = DB::table('vagas')->leftJoin('users', 'users.id', '=', 'vagas.usuario_id')
            ->select('vagas.id', 'vagas.titulo', 'vagas.empresa', 'vagas.cidade', 'vagas.sigla', 'vagas.created_at', 'users.name as anunciante', 'users.email as email_anunciante')
            ->when($request->filled('q'), fn ($q) => $q->where('vagas.titulo', 'like', '%' . addcslashes($request->string('q')->toString(), '%_\\') . '%'))
            ->latest('vagas.id')->paginate(20);
        return response()->json($rows);
    }

    public function deleteVacancy($id)
    {
        $vaga = DB::table('vagas')->where('id', $id)->first();
        if (!$vaga) return response()->json(['message' => 'Vaga não encontrada.'], 404);
        DB::transaction(function () use ($id) {
            DB::table('vagas')->where('id', $id)->delete();
            $this->audit('removeu_vaga', 'vaga', (int) $id);
        });
        return response()->json(['message' => 'Vaga removida.']);
    }

    public function reports()
    {
        $rows = DB::table('denuncias')
            ->leftJoin('users as denunciantes', 'denunciantes.id', '=', 'denuncias.denunciante_id')
            ->leftJoin('users as alvos', 'alvos.id', '=', 'denuncias.usuario_denunciado_id')
            ->select('denuncias.*', 'denunciantes.name as denunciante', 'alvos.name as denunciado')
            ->latest('denuncias.id')->paginate(20);
        return response()->json($rows);
    }

    public function updateReport(Request $request, $id)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['pendente', 'em_analise', 'resolvida', 'improcedente'])]]);
        $updated = DB::table('denuncias')->where('id', $id)->update(['status' => $data['status'], 'updated_at' => now()]);
        if (!$updated) return response()->json(['message' => 'Denúncia não encontrada ou sem alteração.'], 404);
        $this->audit('atualizou_denuncia_' . $data['status'], 'denuncia', (int) $id);
        return response()->json(['message' => 'Denúncia atualizada.', 'status' => $data['status']]);
    }

    public function admins()
    {
        return response()->json(['data' => User::whereIn('role', ['admin', 'superadmin'])
            ->orderBy('name')->get(['id', 'name', 'email', 'role', 'is_suspended', 'created_at'])]);
    }

    public function createAdmin(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:60|unique:users,email',
            'password' => 'required|string|min:12|confirmed',
            'role' => ['required', Rule::in(['admin', 'superadmin'])],
        ]);
        $secret = AdminTotp::generateSecret();
        $user = DB::transaction(function () use ($data, $secret) {
            $user = User::create([
                'tipo' => 'pessoa', 'name' => $data['name'], 'email' => strtolower($data['email']),
                'password' => Hash::make($data['password']), 'role' => $data['role'],
                'admin_totp_secret' => Crypt::encryptString($secret),
            ]);
            $this->audit('criou_conta_administrativa', 'user', (int) $user->id, ['role' => $data['role']]);
            return $user;
        });
        return response()->json([
            'message' => 'Administrador criado. Cadastre o autenticador antes de encerrar esta tela.',
            'admin' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $user->role],
            'totp' => ['secret' => $secret, 'uri' => AdminTotp::provisioningUri($user->email, $secret)],
        ], 201);
    }

    public function revokeAdmin(User $user)
    {
        if (!$user->ehAdmin()) return response()->json(['message' => 'Conta não é administrativa.'], 404);
        if ((int) $user->id === (int) auth()->id()) return response()->json(['message' => 'Você não pode remover sua própria permissão.'], 422);
        $blocked = DB::transaction(function () use ($user) {
            if ($user->ehSuperAdmin() && User::where('role', 'superadmin')->lockForUpdate()->count() <= 1) {
                return true;
            }
            $user->forceFill(['role' => 'user', 'admin_totp_secret' => null])->save();
            DB::table('api_tokens')->where('user_id', $user->id)->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $this->audit('removeu_permissao_administrativa', 'user', (int) $user->id);
            return false;
        });
        if ($blocked) return response()->json(['message' => 'Não é possível remover o último superadministrador.'], 422);
        return response()->json(['message' => 'Permissão administrativa removida.']);
    }

    public function auditLogs()
    {
        $rows = DB::table('admin_audit_logs')->leftJoin('users', 'users.id', '=', 'admin_audit_logs.admin_id')
            ->select('admin_audit_logs.*', 'users.name as admin_name', 'users.email as admin_email')
            ->latest('admin_audit_logs.id')->paginate(30);
        return response()->json($rows);
    }
}
