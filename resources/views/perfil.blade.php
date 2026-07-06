<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>SOS Trabalho - Perfil</title>
    @vite(['resources/css/mainPer.css', 'resources/js/mainPer.js'])
</head>

<body>
    <header class="navbar">
        <div class="logo">
            <a href="{{ route('home') }}">
                <img src="{{ asset('assets/img/logotipo-sos-trabalho-sem-fundo.png') }}" alt="SOS Trabalho Logo">
            </a>
        </div>
        <nav>
            <ul>
                <li><a href="{{ route('home') }}">Início</a></li>
                <li><a href="{{ route('vagas') }}">Vagas</a></li>
                <li><a href="{{ route('empresas') }}">Empresas</a></li>
                <li><a href="{{ route('perfil') }}" class="ativo">Perfil</a></li>
                <li><a href="{{ route('anunciar') }}">Anunciar Vaga</a></li>
                @auth
                    <li>
                        <form action="{{ route('logout') }}" method="POST" style="display:inline;">
                            @csrf
                            <button type="submit" class="btn-logout">Sair</button>
                        </form>
                    </li>
                @else
                    <li><a href="{{ route('login') }}">Login</a></li>
                    <li><a href="{{ route('cadastro') }}" class="btn-cadastrar">Cadastre-se</a></li>
                @endauth
            </ul>
        </nav>
    </header>

    <main class="main-container">
        <section class="perfil-section">
            <h1>Meu Perfil</h1>

            @if (session('sucesso'))
                <div class="msg-sucesso">{{ session('sucesso') }}</div>
            @endif

            @if ($errors->any())
                <div class="msg-erro">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Card do perfil (dados + foto) --}}
            <div class="perfil-card">
                <form id="form-perfil" action="{{ route('perfil.update') }}" method="POST"
                    enctype="multipart/form-data" class="perfil-form">
                    @csrf

                    {{-- Avatar --}}
                    <div class="perfil-avatar-container">
                        @if ($user->foto)
                            <img class="perfil-avatar" src="{{ asset('storage/' . $user->foto) }}"
                                alt="Foto de {{ $user->name }}" />
                        @else
                            <div class="perfil-avatar-iniciais">
                                {{ strtoupper(substr($user->name, 0, 1)) }}{{ strtoupper(substr(explode(' ', $user->name)[1] ?? '', 0, 1)) }}
                            </div>
                        @endif
                        <label class="avatar-overlay">
                            <input type="file" name="foto" id="perfil-imagem" accept="image/*" />
                            <span class="avatar-icon">✎</span>
                        </label>
                    </div>

                    <p class="perfil-tipo">
                        {{ $user->tipo === 'empresa' ? '🏢 Empresa' : '👤 Pessoa Física' }}
                        @if ($user->cnpj)
                            <br><small>CNPJ: {{ $user->cnpj }}</small>
                        @endif
                    </p>

                    <label>Nome
                        <input name="name" type="text" value="{{ old('name', $user->name) }}" required />
                    </label>

                    <label>Email (não editável)
                        <input type="email" value="{{ $user->email }}" disabled />
                    </label>

                    <label>{{ $user->tipo === 'empresa' ? 'Área de atuação' : 'Cargo / Profissão' }}
                        <input name="cargo" type="text" value="{{ old('cargo', $user->cargo) }}"
                            placeholder="Ex: Pedreiro, Designer, Restaurante..." />
                    </label>

                    <div class="localizacao-perfil">
                        <label>Cidade
                            <input name="cidade" type="text" value="{{ old('cidade', $user->cidade) }}"
                                placeholder="Ex: Brasília" />
                        </label>

                        <label>Estado
                            <input name="estado" type="text" value="{{ old('estado', $user->estado) }}"
                                placeholder="Ex: Distrito Federal" />
                        </label>

                        <label>Sigla
                            <input name="sigla" type="text" value="{{ old('sigla', $user->sigla) }}"
                                placeholder="DF" maxlength="2" />
                        </label>
                    </div>

                    <label>Biografia
                        <textarea name="biografia" rows="4" placeholder="Fale um pouco sobre você ou sua empresa...">{{ old('biografia', $user->biografia) }}</textarea>
                    </label>

                    <div class="perfil-actions">
                        <button type="submit">Salvar Alterações</button>
                    </div>
                </form>
            </div>

            {{-- Abas: Minhas Vagas | Minhas Candidaturas --}}
            <div class="abas-container">
                <div class="abas-botoes">
                    <a href="{{ route('perfil', ['aba' => 'vagas']) }}"
                        class="aba-btn {{ $aba === 'vagas' ? 'ativa' : '' }}">
                        📢 Minhas Vagas ({{ $minhasVagas->count() }})
                    </a>
                    <a href="{{ route('perfil', ['aba' => 'candidaturas']) }}"
                        class="aba-btn {{ $aba === 'candidaturas' ? 'ativa' : '' }}">
                        📩 Minhas Candidaturas ({{ $minhasCandidaturas->count() }})
                    </a>
                </div>

                <div class="aba-conteudo">
                    @if ($aba === 'vagas')
                        {{-- ABA: MINHAS VAGAS --}}
                        @if ($minhasVagas->isEmpty())
                            <div class="sem-conteudo">
                                <p>Você ainda não anunciou nenhuma vaga.</p>
                                <a href="{{ route('anunciar') }}" class="btn-acao">Criar minha primeira vaga</a>
                            </div>
                        @else
                            @foreach ($minhasVagas as $vaga)
                                <div class="item-lista">
                                    <h3>{{ $vaga->titulo }}</h3>
                                    <p class="item-info">
                                        <span class="tag-categoria">{{ $vaga->categoria_nome }}</span>
                                        📍 {{ $vaga->cidade }}/{{ $vaga->sigla }}
                                    </p>
                                    <p class="item-desc">
                                        {{ $vaga->descricao_resumida ?? Str::limit($vaga->descricao_completa, 120) }}
                                    </p>
                                    <p class="item-salario">
                                        💰
                                        {{ $vaga->salario ? 'R$ ' . number_format($vaga->salario, 2, ',', '.') : 'A combinar' }}
                                    </p>
                                    <div class="item-btns">
                                        <a href="{{ route('anunciar.candidatos', $vaga->id) }}" class="btn-candidatos">
                                            👥 Ver candidatos
                                        </a>
                                        <a href="{{ route('anunciar.edit', $vaga->id) }}" class="btn-editar">Editar</a>

                                        <form action="{{ route('anunciar.destroy', $vaga->id) }}" method="POST"
                                            onsubmit="return confirm('Tem certeza que deseja excluir esta vaga?');"
                                            style="display:inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-excluir">Excluir</button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                            <div class="footer-lista">
                                <a href="{{ route('anunciar') }}" class="btn-acao">+ Criar nova vaga</a>
                            </div>
                        @endif
                    @else
                        {{-- ABA: MINHAS CANDIDATURAS --}}
                        {{-- Botão "Limpar todas" (só se tiver candidaturas) --}}
                        @if ($minhasCandidaturas->isNotEmpty())
                            <div class="header-limpar">
                                <form action="{{ route('candidaturas.limpar') }}" method="POST"
                                    onsubmit="return confirm('Tem certeza que deseja cancelar TODAS as suas candidaturas? Esta ação não pode ser desfeita.');"
                                    style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-limpar-todas">🗑️ Apagar e Cancelar todas as
                                        candidaturas</button>
                                </form>
                            </div>
                        @endif

                        @if ($minhasCandidaturas->isEmpty())
                            <div class="sem-conteudo">
                                <p>Você ainda não se candidatou a nenhuma vaga.</p>
                                <a href="{{ route('vagas') }}" class="btn-acao">Ver vagas disponíveis</a>
                            </div>
                        @else
                            @foreach ($minhasCandidaturas as $vaga)
                                <div class="item-lista">
                                    <div class="item-header">
                                        <h3>{{ $vaga->vaga_titulo }}</h3>
                                        @if ($vaga->status === 'pendente')
                                            <span class="status-badge status-pendente">⏳ Aguardando resposta</span>
                                        @elseif ($vaga->status === 'aprovado')
                                            <span class="status-badge status-aprovado">✓ Aprovado!</span>
                                        @else
                                            <span class="status-badge status-rejeitado">✗ Não selecionado</span>
                                        @endif
                                    </div>

                                    <p class="item-info">
                                        @if ($vaga->anunciante_nome)
                                            <strong>
                                                <a href="{{ route('perfil.publico', $vaga->anunciante_id) }}"
                                                    class="link-usuario">
                                                    {{ $vaga->anunciante_tipo === 'empresa' ? '🏢' : '👤' }}
                                                    {{ $vaga->anunciante_nome }}
                                                </a>
                                            </strong>
                                        @else
                                            <strong>⚠️ Anunciante removeu a vaga</strong>
                                        @endif
                                        • 📍 {{ $vaga->vaga_cidade }}/{{ $vaga->vaga_sigla }}
                                    </p>

                                    <p class="item-desc">
                                        <span class="tag-categoria">{{ $vaga->vaga_categoria }}</span>
                                    </p>

                                    @if ($vaga->vaga_descricao_resumida)
                                        <p class="item-desc">{{ $vaga->vaga_descricao_resumida }}</p>
                                    @endif

                                    <p class="item-salario">
                                        💰
                                        {{ $vaga->vaga_salario ? 'R$ ' . number_format($vaga->vaga_salario, 2, ',', '.') : 'A combinar' }}
                                    </p>

                                    <p class="item-data">
                                        Candidatou-se em:
                                        {{ \Carbon\Carbon::parse($vaga->candidatura_data)->format('d/m/Y') }}
                                    </p>

                                    @if ($vaga->status === 'pendente')
                                        <div class="item-btns">
                                            <form action="{{ route('candidatura.destroy', $vaga->candidatura_id) }}"
                                                method="POST"
                                                onsubmit="return confirm('Tem certeza que deseja cancelar esta candidatura?');"
                                                style="display:inline;">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-excluir">Cancelar
                                                    candidatura</button>
                                            </form>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        @endif
                    @endif
                </div>
            </div>
        </section>
    </main>

    <footer class="footer">
        <div class="footer-content">
            <div class="footer-left">
                <img src="{{ asset('assets/img/logotipo-sos-trabalho-sem-fundo.png') }}" alt="SOS Trabalho Logo"
                    class="footer-img">
            </div>
            <div class="footer-center">
                <p>© 2025 SOS Trabalho. Todos os direitos reservados.</p>
            </div>
        </div>
    </footer>
</body>

</html>
