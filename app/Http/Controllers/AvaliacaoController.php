<?php

namespace App\Http\Controllers;

use App\Models\Avaliacao;
use App\Models\Notificacao;
use App\Models\Vaga;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AvaliacaoController extends Controller
{
    public function store(Request $request, $avaliadoId)
    {
        $validated = $request->validate([
            'nota' => 'required|integer|min:1|max:5',
            'comentario' => 'nullable|string|max:1000',
            'tipo' => 'required|in:trabalhador,empresa',
            'vaga_id' => 'nullable|exists:vagas,id',
        ]);

        Avaliacao::create([
            'avaliador_id' => Auth::id(),
            'avaliado_id' => $avaliadoId,
            'vaga_id' => $validated['vaga_id'] ?? null,
            'tipo' => $validated['tipo'],
            'nota' => $validated['nota'],
            'comentario' => $validated['comentario'] ?? null,
        ]);

        // Criar notificação
        Notificacao::create([
            'usuario_id' => $avaliadoId,
            'tipo' => 'nova_avaliacao',
            'mensagem' => 'Você recebeu uma nova avaliação',
            'icone' => 'star',
            'vaga_id' => $validated['vaga_id'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Avaliação enviada!'
        ]);
    }
}
