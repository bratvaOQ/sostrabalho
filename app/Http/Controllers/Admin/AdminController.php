<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AdminTotp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    private function audit(string $action, ?string $type = null, ?int $id = null): void
    {
        DB::table('admin_audit_logs')->insert([
            'admin_id' => auth()->id(),
            'action' => $action,
            'target_type' => $type,
            'target_id' => $id,
            'ip_address' => request()->ip(),
            'user_agent' => substr((string) request()->userAgent(), 0, 500),
            'created_at' => now(),
        ]);
    }

    public function dashboard()
    {
        return view('admin.dashboard', [
            'usuarios' => User::count(),
            'vagas' => DB::table('vagas')->count(),
            'candidaturas' => DB::table('candidaturas')->count(),
            'denunciasPendentes' => DB::table('denuncias')->where('status', 'pendente')->count(),
            'ultimasDenuncias' => DB::table('denuncias')->latest()->limit(6)->get(),
        ]);
    }

    public function users(Request $request)
    {
        $users = User::query()->when($request->filled('q'), function ($q) use ($request) {
            $term = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $request->q) . '%';
            $q->where(fn ($sub) => $sub->where('name', 'like', $term)->orWhere('email', 'like', $term));
        })->latest()->paginate(20)->withQueryString();

        return view('admin.users', compact('users'));
    }

    public function toggleSuspension(User $user)
    {
        abort_if($user->ehAdmin(), 422, 'Não é permitido suspender uma conta administrativa por esta tela.');
        $user->is_suspended = !$user->is_suspended;
        $user->save();
        if ($user->is_suspended) {
            DB::table('api_tokens')->where('user_id', $user->id)->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }
        $this->audit($user->is_suspended ? 'suspendeu_usuario' : 'reativou_usuario', 'user', (int) $user->id);
        return back()->with('success', $user->is_suspended ? 'Usuário suspenso.' : 'Usuário reativado.');
    }

    public function vacancies(Request $request)
    {
        $vagas = DB::table('vagas')->leftJoin('users', 'users.id', '=', 'vagas.usuario_id')
            ->select('vagas.*', 'users.name as anunciante', 'users.email as email_anunciante')
            ->when($request->filled('q'), fn ($q) => $q->where('vagas.titulo', 'like', '%' . $request->q . '%'))
            ->latest('vagas.id')->paginate(20)->withQueryString();
        return view('admin.vacancies', compact('vagas'));
    }

    public function deleteVacancy($id)
    {
        $vaga = DB::table('vagas')->where('id', $id)->first();
        abort_unless($vaga, 404);
        DB::table('vagas')->where('id', $id)->delete();
        $this->audit('removeu_vaga', 'vaga', (int) $id);
        return back()->with('success', 'Vaga removida.');
    }

    public function reports()
    {
        $denuncias = DB::table('denuncias')
            ->leftJoin('users as denunciantes', 'denunciantes.id', '=', 'denuncias.denunciante_id')
            ->leftJoin('users as alvos', 'alvos.id', '=', 'denuncias.usuario_denunciado_id')
            ->select('denuncias.*', 'denunciantes.name as denunciante', 'alvos.name as denunciado')
            ->latest('denuncias.id')->paginate(20);
        return view('admin.reports', compact('denuncias'));
    }

    public function updateReport(Request $request, $id)
    {
        $data = $request->validate(['status' => 'required|in:pendente,em_analise,resolvida,improcedente']);
        DB::table('denuncias')->where('id', $id)->update(['status' => $data['status'], 'updated_at' => now()]);
        $this->audit('atualizou_denuncia_' . $data['status'], 'denuncia', (int) $id);
        return back()->with('success', 'Denúncia atualizada.');
    }

    public function auditLogs()
    {
        $logs = DB::table('admin_audit_logs')
            ->leftJoin('users', 'users.id', '=', 'admin_audit_logs.admin_id')
            ->select('admin_audit_logs.*', 'users.name as admin_name', 'users.email as admin_email')
            ->latest('admin_audit_logs.id')->paginate(30);
        return view('admin.audit', compact('logs'));
    }

    public function admins()
    {
        $admins = User::whereIn('role', ['admin', 'superadmin'])->orderBy('name')->get();
        return view('admin.admins', compact('admins'));
    }


    public function revokeAdmin(User $user)
    {
        abort_if($user->id === auth()->id(), 422, 'Você não pode remover sua própria conta administrativa.');
        abort_unless($user->ehAdmin(), 404);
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
        if ($blocked) return back()->withErrors(['admin' => 'Não é possível remover o último superadministrador.']);
        return back()->with('success', 'Permissão administrativa removida.');
    }

    public function createAdmin(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:1000',
            'email' => 'required|email|max:60|unique:users,email',
            'password' => 'required|string|min:12|confirmed',
            'role' => 'required|in:admin,superadmin',
        ]);

        $secret = AdminTotp::generateSecret();
        $user = User::create([
            'tipo' => 'pessoa', 'name' => $data['name'], 'email' => $data['email'],
            'password' => Hash::make($data['password']), 'role' => $data['role'],
            'admin_totp_secret' => Crypt::encryptString($secret),
        ]);

        $this->audit('criou_conta_administrativa', 'user', (int) $user->id);

        return redirect()->route('admin.admins')->with('new_admin_setup', [
            'email' => $user->email,
            'secret' => $secret,
            'uri' => AdminTotp::provisioningUri($user->email, $secret),
        ]);
    }
}
