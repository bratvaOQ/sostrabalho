<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class VagasController extends Controller
{
    public function vagas(Request $request)
    {
        $query = DB::table('vagas')
            ->join('categorias', 'vagas.categorias_id', '=', 'categorias.id')
            ->join('users', 'vagas.usuario_id', '=', 'users.id')
            ->select(
                'vagas.*',
                'categorias.titulo as categoria_nome',
                'users.name as anunciante_nome',
                'users.tipo as anunciante_tipo'
            );

        // Busca por palavra-chave
        if ($request->filled('busca')) {
            $termo = $request->busca;
            $query->where(function ($q) use ($termo) {
                $q->where('vagas.titulo', 'like', "%{$termo}%")
                    ->orWhere('vagas.descricao_completa', 'like', "%{$termo}%")
                    ->orWhere('vagas.descricao_resumida', 'like', "%{$termo}%");
            });
        }

        if ($request->filled('cidade')) {
            $query->where('vagas.cidade', $request->cidade);
        }

        if ($request->filled('categoria')) {
            $query->where('vagas.categorias_id', $request->categoria);
        }

        $vagas = $query->orderBy('vagas.id', 'desc')->get();
        $categorias = DB::table('categorias')->orderBy('titulo')->get();

        $cidadesDisponiveis = DB::table('vagas')
            ->select('cidade', 'sigla')
            ->distinct()
            ->orderBy('cidade')
            ->get();

        // Se está logado, verifica quais vagas o usuário já se candidatou
        $vagasCandidatadas = [];
        if (Auth::check()) {
            $vagasCandidatadas = DB::table('candidaturas')
                ->where('usuario_id', Auth::id())     // ✅ corrigido
                ->pluck('vaga_id')                     // ✅ corrigido
                ->toArray();
        }

        return view('vagas', compact('vagas', 'categorias', 'cidadesDisponiveis', 'vagasCandidatadas'));
    }
}
