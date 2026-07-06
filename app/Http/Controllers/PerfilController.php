<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;

class PerfilController extends Controller
{
    // Exibe o perfil do usuário logado
    public function perfil(Request $request)
    {
        $user = Auth::user();

        // Aba ativa (padrão: vagas)
        $aba = $request->get('aba', 'vagas');

        // Minhas Vagas
        $minhasVagas = DB::table('vagas')
            ->join('categorias', 'vagas.categorias_id', '=', 'categorias.id')
            ->where('vagas.usuario_id', $user->id)
            ->select('vagas.*', 'categorias.titulo as categoria_nome')
            ->orderBy('vagas.id', 'desc')
            ->get();

        // Minhas Candidaturas
        // Minhas Candidaturas (dados congelados da vaga no momento da candidatura)
        $minhasCandidaturas = DB::table('candidaturas')
            ->leftJoin('vagas', 'candidaturas.vagas_id', '=', 'vagas.id')
            ->leftJoin('users', 'vagas.usuario_id', '=', 'users.id')
            ->where('candidaturas.usuarios_id', $user->id)
            ->select(
                'candidaturas.id as candidatura_id',
                'candidaturas.status as status',
                'candidaturas.created_at as candidatura_data',
                'candidaturas.vaga_titulo',
                'candidaturas.vaga_categoria',
                'candidaturas.vaga_salario',
                'candidaturas.vaga_cidade',
                'candidaturas.vaga_sigla',
                'candidaturas.vaga_descricao_resumida',
                'candidaturas.vaga_descricao_completa',
                'users.name as anunciante_nome',
                'users.tipo as anunciante_tipo',
                'users.id as anunciante_id'
            )
            ->orderBy('candidaturas.id', 'desc')
            ->get();

        return view('perfil', compact('user', 'aba', 'minhasVagas', 'minhasCandidaturas'));
    }

    // Atualiza os dados do perfil
    public function update(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'name' => 'required|max:1000',
            'cargo' => 'nullable|max:100',
            'biografia' => 'nullable|max:3000',
            'cidade' => 'nullable|max:100',
            'estado' => 'nullable|max:60',
            'sigla' => 'nullable|max:2',
            'foto' => 'nullable|image|max:2048', // máx 2MB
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
            // Apaga foto antiga se existir
            if ($user->foto && Storage::disk('public')->exists($user->foto)) {
                Storage::disk('public')->delete($user->foto);
            }

            // Salva a nova foto
            $caminho = $request->file('foto')->store('perfil', 'public');
            $dados['foto'] = $caminho;
        }

        DB::table('users')->where('id', $user->id)->update($dados);

        return redirect()->route('perfil')->with('sucesso', 'Perfil atualizado com sucesso!');
    }

    // Mostra o perfil público de qualquer usuário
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
            ->select('vagas.*', 'categorias.titulo as categoria_nome')
            ->orderBy('vagas.id', 'desc')
            ->get();

        return view('perfil-publico', compact('user', 'vagas'));
    }
}
