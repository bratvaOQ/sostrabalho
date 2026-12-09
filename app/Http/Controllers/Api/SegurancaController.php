<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SegurancaController extends Controller
{
    public function denunciar(Request $request)
    {
        $dados = $request->validate([
            'usuario_id' => 'nullable|integer|exists:users,id',
            'vaga_id' => 'nullable|integer|exists:vagas,id',
            'motivo' => 'required|string|in:fraude,assédio,discriminação,spam,informação falsa,outro',
            'descricao' => 'nullable|string|max:1500',
        ]);

        if (empty($dados['usuario_id']) && empty($dados['vaga_id'])) {
            return response()->json(['message' => 'Informe o usuário ou a vaga que deseja denunciar.'], 422);
        }
        if (!empty($dados['usuario_id']) && (int) $dados['usuario_id'] === (int) Auth::id()) {
            return response()->json(['message' => 'Você não pode denunciar sua própria conta.'], 422);
        }
        if (!empty($dados['vaga_id'])) {
            $vaga = DB::table('vagas')->where('id', $dados['vaga_id'])->first();
            if (!$vaga) return response()->json(['message' => 'Vaga não encontrada.'], 404);
            if ((int) $vaga->usuario_id === (int) Auth::id() && empty($dados['usuario_id'])) {
                return response()->json(['message' => 'Você não pode denunciar sua própria vaga.'], 422);
            }
        }

        $id = DB::table('denuncias')->insertGetId([
            'denunciante_id' => Auth::id(),
            'usuario_denunciado_id' => $dados['usuario_id'] ?? null,
            'vaga_id' => $dados['vaga_id'] ?? null,
            'motivo' => $dados['motivo'],
            'descricao' => $dados['descricao'] ?? null,
            'status' => 'pendente',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return response()->json(['message' => 'Denúncia recebida. Nossa equipe poderá analisá-la.', 'id' => $id], 201);
    }

    public function bloquear($usuarioId)
    {
        $eu = (int) Auth::id();
        $outro = (int) $usuarioId;
        if ($eu === $outro || !DB::table('users')->where('id', $outro)->exists()) {
            return response()->json(['message' => 'Usuário inválido para bloqueio.'], 422);
        }
        DB::table('usuario_bloqueios')->updateOrInsert(
            ['bloqueador_id' => $eu, 'bloqueado_id' => $outro],
            ['created_at' => now(), 'updated_at' => now()]
        );
        return response()->json(['message' => 'Usuário bloqueado.', 'bloqueado' => true]);
    }

    public function desbloquear($usuarioId)
    {
        DB::table('usuario_bloqueios')->where('bloqueador_id', Auth::id())->where('bloqueado_id', $usuarioId)->delete();
        return response()->json(['message' => 'Usuário desbloqueado.', 'bloqueado' => false]);
    }

    public function bloqueados()
    {
        $data = DB::table('usuario_bloqueios')->join('users', 'users.id', '=', 'usuario_bloqueios.bloqueado_id')
            ->where('usuario_bloqueios.bloqueador_id', Auth::id())
            ->select('users.id', 'users.name', 'users.tipo', 'users.foto')
            ->orderBy('users.name')->get()->map(fn ($u) => [
                'id' => (int) $u->id, 'nome' => $u->name, 'tipo' => $u->tipo,
                'foto_url' => $u->foto ? asset('storage/' . ltrim($u->foto, '/')) : null,
            ]);
        return response()->json(['data' => $data]);
    }

    public static function bloqueadoEntre($a, $b): bool
    {
        return DB::table('usuario_bloqueios')->where(function ($q) use ($a, $b) {
            $q->where('bloqueador_id', $a)->where('bloqueado_id', $b);
        })->orWhere(function ($q) use ($a, $b) {
            $q->where('bloqueador_id', $b)->where('bloqueado_id', $a);
        })->exists();
    }
}
