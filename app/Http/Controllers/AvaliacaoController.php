<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AvaliacaoController extends Controller
{
    // Salvar nova avaliação
    public function store(Request $request, $avaliadoId)
    {
        $dados = $request->validate([
            'nota' => 'required|integer|min:1|max:5',
            'comentario' => 'nullable|string|max:1000',
            'vaga_id' => 'required|exists:vagas,id',
            'tipo' => 'required|in:trabalhador,empresa',
        ]);

        $userId = Auth::id();

        if ((int) $avaliadoId === (int) $userId) {
            return response()->json([
                'error' => 'Você não pode se auto-avaliar.'
            ], 400);
        }

        $avaliado = DB::table('users')->where('id', $avaliadoId)->first();

        if (!$avaliado) {
            return response()->json([
                'error' => 'Usuário não encontrado.'
            ], 404);
        }

        // Confere se o tipo enviado corresponde ao usuário avaliado
        $tipoCorreto = $avaliado->tipo === 'empresa' ? 'empresa' : 'trabalhador';

        if ($dados['tipo'] !== $tipoCorreto) {
            return response()->json([
                'error' => 'O tipo da avaliação não corresponde ao usuário.'
            ], 422);
        }

        // Confere se a vaga pertence à relação aprovada entre os dois usuários
        $podeAvaliar = DB::table('candidaturas')
            ->join('vagas', 'candidaturas.vaga_id', '=', 'vagas.id')
            ->where('candidaturas.vaga_id', $dados['vaga_id'])
            ->where('candidaturas.status', 'aprovado')
            ->where(function ($query) use ($userId, $avaliadoId) {
                $query->where(function ($q) use ($userId, $avaliadoId) {
                    $q->where('candidaturas.usuario_id', $userId)
                        ->where('vagas.usuario_id', $avaliadoId);
                })->orWhere(function ($q) use ($userId, $avaliadoId) {
                    $q->where('candidaturas.usuario_id', $avaliadoId)
                        ->where('vagas.usuario_id', $userId);
                });
            })
            ->exists();

        if (!$podeAvaliar) {
            return response()->json([
                'error' => 'Você só pode avaliar uma vaga em que houve candidatura aprovada entre vocês.'
            ], 403);
        }

        // Impede avaliação repetida para a mesma vaga
        $jaAvaliou = DB::table('avaliacoes')
            ->where('avaliador_id', $userId)
            ->where('avaliado_id', $avaliadoId)
            ->where('vaga_id', $dados['vaga_id'])
            ->exists();

        if ($jaAvaliou) {
            return response()->json([
                'error' => 'Você já avaliou essa pessoa nessa vaga.'
            ], 400);
        }

        DB::table('avaliacoes')->insert([
            'avaliador_id' => $userId,
            'avaliado_id' => $avaliadoId,
            'vaga_id' => $dados['vaga_id'],
            'tipo' => $dados['tipo'],
            'nota' => $dados['nota'],
            'comentario' => $dados['comentario'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Notifica o usuário que recebeu a avaliação
        NotificacaoController::criar(
            $avaliadoId,
            'nova_avaliacao',
            Auth::user()->name . ' te avaliou com ' . $dados['nota'] . ' estrelas ⭐',
            '⭐',
            route('perfil.publico', $userId)
        );

        return response()->json([
            'success' => true,
            'message' => 'Avaliação enviada com sucesso!'
        ]);
    }

    // Deletar avaliação (somente quem avaliou)
    public function destroy($id)
    {
        $avaliacao = DB::table('avaliacoes')
            ->where('id', $id)
            ->where('avaliador_id', Auth::id())
            ->first();

        if (!$avaliacao) {
            return response()->json([
                'error' => 'Avaliação não encontrada.'
            ], 404);
        }

        DB::table('avaliacoes')->where('id', $id)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Avaliação removida.'
        ]);
    }
}
