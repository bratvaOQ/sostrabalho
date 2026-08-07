<?php

namespace App\Http\Controllers;

use App\Models\Notificacao;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificacaoController extends Controller
{
    public function index()
    {
        $notificacoes = Auth::user()->notificacoes()
            ->latest()
            ->paginate(15);

        return view('notificacoes.index', compact('notificacoes'));
    }

    public function marcarComoLida($id)
    {
        $notificacao = Notificacao::findOrFail($id);

        if ($notificacao->usuario_id !== Auth::id()) {
            return response()->json(['error' => 'Não autorizado'], 403);
        }

        $notificacao->lida = true;
        $notificacao->save();

        return response()->json(['success' => true]);
    }

    public function marcarTodasComoLidas()
    {
        Auth::user()->notificacoes()
            ->where('lida', false)
            ->update(['lida' => true]);

        return response()->json(['success' => true]);
    }

    public function destroy($id)
    {
        $notificacao = Notificacao::findOrFail($id);

        if ($notificacao->usuario_id !== Auth::id()) {
            return response()->json(['error' => 'Não autorizado'], 403);
        }

        $notificacao->delete();

        return response()->json(['success' => true]);
    }
}
