<?php

namespace App\Http\Controllers;

use App\Models\Mensagem;
use App\Models\Notificacao;
use App\Models\Vaga;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MensagemController extends Controller
{
    public function index()
    {
        $userId = Auth::id();

        // Todas as conversas do usuário (agrupadas por outro usuário)
        $conversas = Mensagem::where('remetente_id', $userId)
            ->orWhere('destinatario_id', $userId)
            ->with(['remetente', 'destinatario', 'vaga'])
            ->latest()
            ->get()
            ->groupBy(function ($msg) use ($userId) {
                return $msg->remetente_id === $userId
                    ? $msg->destinatario_id
                    : $msg->remetente_id;
            });

        return view('mensagens.index', compact('conversas'));
    }

    public function show($outroUsuarioId, $vagaId = null)
    {
        $userId = Auth::id();

        $query = Mensagem::where(function ($q) use ($userId, $outroUsuarioId) {
            $q->where('remetente_id', $userId)
                ->where('destinatario_id', $outroUsuarioId);
        })->orWhere(function ($q) use ($userId, $outroUsuarioId) {
            $q->where('remetente_id', $outroUsuarioId)
                ->where('destinatario_id', $userId);
        });

        if ($vagaId) {
            $query->where('vaga_id', $vagaId);
        }

        $mensagens = $query->orderBy('created_at')->get();

        // Marcar como lidas
        Mensagem::where('remetente_id', $outroUsuarioId)
            ->where('destinatario_id', $userId)
            ->where('lida', false)
            ->update(['lida' => true]);

        return response()->json($mensagens);
    }

    public function enviar(Request $request)
    {
        $validated = $request->validate([
            'destinatario_id' => 'required|exists:users,id',
            'mensagem' => 'required|string|max:5000',
            'vaga_id' => 'nullable|exists:vagas,id',
        ]);

        $mensagem = Mensagem::create([
            'remetente_id' => Auth::id(),
            'destinatario_id' => $validated['destinatario_id'],
            'vaga_id' => $validated['vaga_id'] ?? null,
            'mensagem' => $validated['mensagem'],
        ]);

        // Criar notificação
        Notificacao::create([
            'usuario_id' => $validated['destinatario_id'],
            'tipo' => 'nova_mensagem',
            'mensagem' => 'Você recebeu uma nova mensagem',
            'icone' => 'message-circle',
            'vaga_id' => $validated['vaga_id'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'mensagem' => $mensagem
        ]);
    }
}
