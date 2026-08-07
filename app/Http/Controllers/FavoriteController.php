<?php

namespace App\Http\Controllers;

use App\Models\Favorito;
use App\Models\Vaga;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FavoritoController extends Controller
{
    public function toggle($vagaId)
    {
        $vaga = Vaga::findOrFail($vagaId);
        $userId = Auth::id();

        $favorito = Favorito::where('usuario_id', $userId)
            ->where('vaga_id', $vagaId)
            ->first();

        if ($favorito) {
            $favorito->delete();
            return response()->json([
                'success' => true,
                'favorited' => false,
                'message' => 'Removido dos favoritos'
            ]);
        } else {
            Favorito::create([
                'usuario_id' => $userId,
                'vaga_id' => $vagaId
            ]);
            return response()->json([
                'success' => true,
                'favorited' => true,
                'message' => 'Adicionado aos favoritos'
            ]);
        }
    }

    public function index()
    {
        $favoritos = Auth::user()->favoritos()
            ->with('vaga.categoria', 'vaga.usuario')
            ->latest()
            ->paginate(12);

        return view('favoritos.index', compact('favoritos'));
    }
}
