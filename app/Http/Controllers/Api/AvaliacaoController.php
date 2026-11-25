<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\NotificacaoController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AvaliacaoController extends Controller
{
    // POST /api/v1/avaliacoes/{avaliadoId}
    public function store(Request $request, $avaliadoId)
    {
        $dados = $request->validate([
            'nota' => 'required|integer|min:1|max:5',
            'comentario' => 'nullable|string|max:1000',
            'vaga_id' => 'required|exists:vagas,id',
            'tipo' => 'required|in:trabalhador,empresa',
        ]);

        $eu = Auth::id();

        if ((int) $avaliadoId === (int) $eu) {
            return response()->json([
                'message' => 'Você não pode se auto-avaliar.'
            ], 422);
        }

        $avaliado = DB::table('users')->where('id', $avaliadoId)->first();

        if (!$avaliado) {
            return response()->json([
                'message' => 'Usuário não encontrado.'
            ], 404);
        }

        // Confere se o tipo corresponde ao usuário avaliado
        $tipoCorreto = $avaliado->tipo === 'empresa' ? 'empresa' : 'trabalhador';

        if ($dados['tipo'] !== $tipoCorreto) {
            return response()->json([
                'message' => 'O tipo da avaliação não corresponde ao usuário.'
            ], 422);
        }

        // Confere a candidatura aprovada na vaga específica
        $podeAvaliar = DB::table('candidaturas')
            ->join('vagas', 'candidaturas.vaga_id', '=', 'vagas.id')
            ->where('candidaturas.vaga_id', $dados['vaga_id'])
            ->where('candidaturas.status', 'aprovado')
            ->where(function ($query) use ($eu, $avaliadoId) {
                $query->where(function ($q) use ($eu, $avaliadoId) {
                    $q->where('candidaturas.usuario_id', $eu)
                        ->where('vagas.usuario_id', $avaliadoId);
                })->orWhere(function ($q) use ($eu, $avaliadoId) {
                    $q->where('candidaturas.usuario_id', $avaliadoId)
                        ->where('vagas.usuario_id', $eu);
                });
            })
            ->exists();

        if (!$podeAvaliar) {
            return response()->json([
                'message' => 'Você só pode avaliar uma vaga em que houve candidatura aprovada entre vocês.'
            ], 403);
        }

        // Impede avaliação repetida para a mesma vaga
        $jaAvaliou = DB::table('avaliacoes')
            ->where('avaliador_id', $eu)
            ->where('avaliado_id', $avaliadoId)
            ->where('vaga_id', $dados['vaga_id'])
            ->exists();

        if ($jaAvaliou) {
            return response()->json([
                'message' => 'Você já avaliou essa pessoa nessa vaga.'
            ], 422);
        }

        DB::table('avaliacoes')->insert([
            'avaliador_id' => $eu,
            'avaliado_id' => $avaliadoId,
            'vaga_id' => $dados['vaga_id'],
            'tipo' => $dados['tipo'],
            'nota' => $dados['nota'],
            'comentario' => $dados['comentario'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        NotificacaoController::criar(
            $avaliadoId,
            'nova_avaliacao',
            Auth::user()->name . ' te avaliou com ' . $dados['nota'] . ' estrelas ⭐',
            '⭐',
            route('perfil.publico', $eu)
        );

        return response()->json([
            'message' => 'Avaliação enviada com sucesso!'
        ], 201);
    }

    // DELETE /api/v1/avaliacoes/{id}
    public function destroy($id)
    {
        $avaliacao = DB::table('avaliacoes')
            ->where('id', $id)
            ->where('avaliador_id', Auth::id())
            ->first();

        if (!$avaliacao) {
            return response()->json([
                'message' => 'Avaliação não encontrada.'
            ], 404);
        }

        DB::table('avaliacoes')->where('id', $id)->delete();

        return response()->json([
            'message' => 'Avaliação removida.'
        ]);
    }
}
