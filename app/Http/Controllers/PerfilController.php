<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PerfilController extends Controller
{
    public function perfil(Request $request)
    {
        $user = Auth::user();
        $aba = $request->get('aba', 'vagas');

        // Minhas Vagas
        $minhasVagas = DB::table('vagas')
            ->join('categorias', 'vagas.categorias_id', '=', 'categorias.id')
            ->where('vagas.usuario_id', $user->id)
            ->select(
                'vagas.*',
                'categorias.titulo as categoria_nome'
            )
            ->orderBy('vagas.id', 'desc')
            ->get();

        // Minhas Candidaturas
        $minhasCandidaturas = DB::table('candidaturas')
            ->leftJoin('vagas', 'candidaturas.vaga_id', '=', 'vagas.id')
            ->leftJoin('users', 'vagas.usuario_id', '=', 'users.id')
            ->leftJoin('categorias', 'vagas.categorias_id', '=', 'categorias.id')
            ->where('candidaturas.usuario_id', $user->id)
            ->select(
                'candidaturas.id as candidatura_id',
                'candidaturas.status',
                'candidaturas.created_at as candidatura_data',
                'vagas.titulo as vaga_titulo',
                'vagas.salario as vaga_salario',
                'vagas.cidade as vaga_cidade',
                'vagas.sigla as vaga_sigla',
                'vagas.descricao_resumida as vaga_descricao_resumida',
                'vagas.descricao_completa as vaga_descricao_completa',
                'categorias.titulo as vaga_categoria',
                'users.name as anunciante_nome',
                'users.tipo as anunciante_tipo',
                'users.id as anunciante_id'
            )
            ->orderBy('candidaturas.id', 'desc')
            ->get();

        return view('perfil', compact('user', 'aba', 'minhasVagas', 'minhasCandidaturas'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'name' => 'required|max:255',
            'cargo' => 'nullable|max:100',
            'biografia' => 'nullable|max:1000',
            'cidade' => 'nullable|max:100',
            'estado' => 'nullable|max:60',
            'sigla' => 'nullable|max:2',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $dados = [
            'name' => $request->name,
            'cargo' => $request->cargo,
            'biografia' => $request->biografia,
            'cidade' => $request->cidade,
            'estado' => $request->estado,
            'sigla' => $request->sigla ? strtoupper($request->sigla) : null,
        ];

        // Upload de foto
        if ($request->hasFile('foto')) {
            // Deletar foto antiga
            if ($user->foto && Storage::disk('public')->exists($user->foto)) {
                Storage::disk('public')->delete($user->foto);
            }
            $path = $request->file('foto')->store('perfis', 'public');
            $dados['foto'] = $path;
        }

        DB::table('users')->where('id', $user->id)->update($dados);

        return redirect()->route('perfil')->with('sucesso', 'Perfil atualizado com sucesso!');
    }

    public function perfilPublico($id)
    {
        $user = DB::table('users')->where('id', $id)->first();

        if (!$user) {
            return redirect()->route('home')->with('erro', 'Usuário não encontrado.');
        }

        // Vagas anunciadas por esse usuário
        $vagas = DB::table('vagas')
            ->join('categorias', 'vagas.categorias_id', '=', 'categorias.id')
            ->where('vagas.usuario_id', $id)
            ->select(
                'vagas.*',
                'categorias.titulo as categoria_nome'
            )
            ->orderBy('vagas.id', 'desc')
            ->get();

        return view('perfil-publico', compact('user', 'vagas'));
    }
}
