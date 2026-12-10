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
    private function audit(string $action, ?string $type = null, ?int $id = null, array $details = []): void
    {
        $entry = [
            'admin_id' => auth()->id(),
            'action' => $action,
            'target_type' => $type,
            'target_id' => $id,
            'ip_address' => request()->ip(),
            'user_agent' => substr((string) request()->userAgent(), 0, 500),
            'created_at' => now(),
        ];
        if (DB::getSchemaBuilder()->hasColumn('admin_audit_logs', 'details')) {
            $entry['details'] = $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null;
        }
        DB::table('admin_audit_logs')->insert($entry);
    }

    private function reportTarget(object $report): ?User
    {
        $userId = $report->usuario_denunciado_id;
        if (! $userId && $report->vaga_id) {
            $userId = DB::table('vagas')->where('id', $report->vaga_id)->value('usuario_id');
        }

        return $userId ? User::find($userId) : null;
    }

    private function notifyUser(User $user, string $message, ?int $vagaId = null): void
    {
        DB::table('notificacoes')->insert([
            'usuario_id' => $user->id,
            'tipo' => 'aviso_moderacao',
            'mensagem' => $message,
            'icone' => '⚠️',
            'link' => route('notificacoes'),
            'vaga_id' => $vagaId,
            'lida' => false,
            'created_at' => now(),
            'updated_at' => now(),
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
            $term = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $request->q).'%';
            $q->where(fn ($sub) => $sub->where('name', 'like', $term)->orWhere('email', 'like', $term));
        })->latest()->paginate(20)->withQueryString();

        return view('admin.users', compact('users'));
    }

    public function toggleSuspension(User $user)
    {
        abort_if($user->ehAdmin(), 422, 'Não é permitido suspender uma conta administrativa por esta tela.');
        $user->is_suspended = ! $user->is_suspended;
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
            ->when($request->filled('q'), fn ($q) => $q->where('vagas.titulo', 'like', '%'.$request->q.'%'))
            ->latest('vagas.id')->paginate(20)->withQueryString();

        return view('admin.vacancies', compact('vagas'));
    }

    public function deleteVacancy($id)
    {
        DB::transaction(function () use ($id) {
            $vaga = DB::table('vagas')->where('id', $id)->lockForUpdate()->first();
            abort_unless($vaga, 404);
            $owner = User::find($vaga->usuario_id);
            if ($owner && ! $owner->ehAdmin()) {
                $this->notifyUser($owner, "Sua vaga ‘{$vaga->titulo}’ foi removida pela moderação. Consulte as notificações para obter informações.");
            }
            DB::table('vagas')->where('id', $id)->delete();
            $this->audit('removeu_vaga', 'vaga', (int) $id, ['titulo' => $vaga->titulo]);
        });

        return back()->with('success', 'Vaga removida.');
    }

    public function reports()
    {
        $denuncias = DB::table('denuncias')
            ->leftJoin('users as denunciantes', 'denunciantes.id', '=', 'denuncias.denunciante_id')
            ->leftJoin('users as alvos', 'alvos.id', '=', 'denuncias.usuario_denunciado_id')
            ->leftJoin('vagas', 'vagas.id', '=', 'denuncias.vaga_id')
            ->leftJoin('users as anunciantes', 'anunciantes.id', '=', 'vagas.usuario_id')
            ->select(
                'denuncias.*',
                'denunciantes.name as denunciante',
                'denunciantes.email as email_denunciante',
                'alvos.name as denunciado',
                'alvos.email as email_denunciado',
                'vagas.titulo as titulo_vaga',
                DB::raw('COALESCE(alvos.id, anunciantes.id) as alvo_usuario_id'),
                DB::raw('COALESCE(alvos.name, anunciantes.name) as nome_alvo'),
                DB::raw('COALESCE(alvos.email, anunciantes.email) as email_alvo'),
                DB::raw('COALESCE(alvos.is_suspended, anunciantes.is_suspended, 0) as alvo_suspenso'),
                DB::raw("COALESCE(alvos.role, anunciantes.role, 'user') as alvo_role")
            )
            ->latest('denuncias.id')->paginate(20);

        return view('admin.reports', compact('denuncias'));
    }

    public function warnReportTarget(Request $request, $id)
    {
        $data = $request->validate([
            'message' => 'required|string|min:10|max:500',
        ]);
        $report = DB::table('denuncias')->where('id', $id)->first();
        abort_unless($report, 404);
        $target = $this->reportTarget($report);
        abort_unless($target, 422, 'Não foi possível identificar a conta responsável pela denúncia.');
        abort_if($target->ehAdmin(), 422, 'A ação não pode ser aplicada a uma conta administrativa.');

        DB::transaction(function () use ($target, $data, $report) {
            $this->notifyUser(
                $target,
                "Aviso da moderação sobre a denúncia #{$report->id}: {$data['message']}"
            );
            $this->audit('enviou_aviso_moderacao', 'user', (int) $target->id, [
                'denuncia_id' => (int) $report->id,
                'mensagem' => $data['message'],
            ]);
        });

        return back()->with('success', 'Aviso enviado à conta envolvida.');
    }

    public function moderateReportTarget(Request $request, $id)
    {
        $data = $request->validate([
            'acao' => 'required|in:suspender,reativar',
            'motivo' => 'required|string|min:5|max:500',
        ]);
        $report = DB::table('denuncias')->where('id', $id)->first();
        abort_unless($report, 404);
        $target = $this->reportTarget($report);
        abort_unless($target, 422, 'Não foi possível identificar a conta responsável pela denúncia.');
        abort_if($target->ehAdmin(), 422, 'A ação não pode ser aplicada a uma conta administrativa.');

        DB::transaction(function () use ($target, $data, $report) {
            $suspend = $data['acao'] === 'suspender';
            $target->is_suspended = $suspend;
            $target->save();
            if ($suspend) {
                DB::table('api_tokens')->where('user_id', $target->id)->delete();
                DB::table('sessions')->where('user_id', $target->id)->delete();
            }
            $action = $suspend ? 'suspendeu_usuario_por_denuncia' : 'reativou_usuario_por_denuncia';
            $state = $suspend ? 'suspensa' : 'reativada';
            $this->notifyUser(
                $target,
                "Sua conta foi {$state} pela moderação após análise da denúncia #{$report->id}. Motivo: {$data['motivo']}"
            );
            $this->audit($action, 'user', (int) $target->id, [
                'denuncia_id' => (int) $report->id,
                'motivo' => $data['motivo'],
            ]);
        });

        return back()->with('success', $data['acao'] === 'suspender'
            ? 'Conta suspensa; sessões e tokens ativos foram invalidados e o usuário foi notificado.'
            : 'Conta reativada e usuário notificado.');
    }

    public function removeReportedVacancy($id)
    {
        DB::transaction(function () use ($id) {
            $report = DB::table('denuncias')->where('id', $id)->lockForUpdate()->first();
            abort_unless($report, 404);
            abort_unless($report->vaga_id, 422, 'Esta denúncia não está vinculada a uma vaga.');
            $vaga = DB::table('vagas')->where('id', $report->vaga_id)->lockForUpdate()->first();
            abort_unless($vaga, 404, 'A vaga já foi removida.');

            $owner = User::find($vaga->usuario_id);
            if ($owner && ! $owner->ehAdmin()) {
                $this->notifyUser(
                    $owner,
                    "Sua vaga ‘{$vaga->titulo}’ foi removida após análise da denúncia #{$report->id}."
                );
            }
            $reporter = User::find($report->denunciante_id);
            if ($reporter) {
                $this->notifyUser(
                    $reporter,
                    "A denúncia #{$report->id} foi analisada e a vaga denunciada foi removida."
                );
            }

            DB::table('vagas')->where('id', $vaga->id)->delete();
            DB::table('denuncias')->where('id', $report->id)->update([
                'status' => 'resolvida',
                'updated_at' => now(),
            ]);
            $this->audit('removeu_vaga_por_denuncia', 'vaga', (int) $vaga->id, [
                'denuncia_id' => (int) $report->id,
                'titulo' => $vaga->titulo,
            ]);
        });

        return back()->with('success', 'Vaga removida, denúncia resolvida e envolvidos notificados.');
    }

    public function updateReport(Request $request, $id)
    {
        $data = $request->validate([
            'status' => 'required|in:pendente,em_analise,resolvida,improcedente',
            'observacao' => 'nullable|string|max:500',
        ]);
        $report = DB::table('denuncias')->where('id', $id)->first();
        abort_unless($report, 404);
        DB::transaction(function () use ($data, $report) {
            DB::table('denuncias')->where('id', $report->id)->update([
                'status' => $data['status'],
                'updated_at' => now(),
            ]);
            $reporter = User::find($report->denunciante_id);
            if ($reporter) {
                $statusLabels = [
                    'pendente' => 'pendente',
                    'em_analise' => 'em análise',
                    'resolvida' => 'resolvida',
                    'improcedente' => 'considerada improcedente',
                ];
                $note = trim((string) ($data['observacao'] ?? ''));
                $message = "A denúncia #{$report->id} foi atualizada. Status: ".$statusLabels[$data['status']].'.';
                if ($note !== '') {
                    $message .= " Observação: {$note}";
                }
                $this->notifyUser($reporter, $message);
            }
            $this->audit('atualizou_denuncia_'.$data['status'], 'denuncia', (int) $report->id, [
                'observacao' => $data['observacao'] ?? null,
            ]);
        });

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
        if ($blocked) {
            return back()->withErrors(['admin' => 'Não é possível remover o último superadministrador.']);
        }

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
