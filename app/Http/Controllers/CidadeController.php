<?php

namespace App\Http\Controllers;

use App\Models\Cidade;
use Illuminate\Http\Request;

class CidadeController extends Controller
{
    public function buscar(Request $request)
    {
        $termo = $request->input('q', '');

        $cidades = Cidade::query()
            ->when($termo, function ($query) use ($termo) {
                $query->where('cidade', 'like', "%{$termo}%");
            })
            ->orderBy('cidade')
            ->limit(20)
            ->get(['id', 'cidade', 'sigla']);

        return response()->json($cidades);
    }
}
