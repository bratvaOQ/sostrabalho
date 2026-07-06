<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>SOS Trabalho - Perfil de {{ $user->name }}</title>
    @vite(['resources/css/mainPer.css'])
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
                <li><a href="{{ route('perfil') }}">Perfil</a></li>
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
            <a href="javascript:history.back()" class="btn-voltar-perfil">← Voltar</a>

            <h1>Perfil de {{ $user->name }}</h1>

            {{-- Card do perfil (só visualização) --}}
            <div class="perfil-card">
                {{-- Avatar --}}
                <div class="perfil-avatar-container sem-hover">
                    @if ($user->foto)
                        <img class="perfil-avatar" src="{{ asset('storage/' . $user->foto) }}"
                            alt="Foto de {{ $user->name }}" />
                    @else
                        <div class="perfil-avatar-iniciais">
                            {{ strtoupper(substr($user->name, 0, 1)) }}{{ strtoupper(substr(explode(' ', $user->name)[1] ?? '', 0, 1)) }}
                        </div>
                    @endif
                </div>

                <p class="perfil-tipo">
                    {{ $user->tipo === 'empresa' ? '🏢 Empresa' : '👤 Pessoa Física' }}
                    @if ($user->cnpj)
                        <br><small>CNPJ: {{ $user->cnpj }}</small>
                    @endif
                </p>

                <div class="dados-publicos">
                    <div class="dado-item">
                        <strong>Nome:</strong>
                        <p>{{ $user->name }}</p>
                    </div>

                    @if ($user->cargo)
                        <div class="dado-item">
                            <strong>{{ $user->tipo === 'empresa' ? 'Área de atuação:' : 'Cargo / Profissão:' }}</strong>
                            <p>{{ $user->cargo }}</p>
                        </div>
                    @endif

                    @if ($user->cidade)
                        <div class="dado-item">
                            <strong>📍 Localização:</strong>
                            <p>{{ $user->cidade }}/{{ $user->sigla }}</p>
                        </div>
                    @endif

                    @if ($user->biografia)
                        <div class="dado-item">
                            <strong>Sobre:</strong>
                            <p>{{ $user->biografia }}</p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Vagas anunciadas por esse usuário --}}
            <div class="abas-container">
                <div class="abas-botoes">
                    <div class="aba-btn ativa">
                        📢 Vagas anunciadas ({{ $vagas->count() }})
                    </div>
                </div>

                <div class="aba-conteudo">
                    @if ($vagas->isEmpty())
                        <div class="sem-conteudo">
                            <p>{{ $user->name }} ainda não anunciou nenhuma vaga.</p>
                        </div>
                    @else
                        @foreach ($vagas as $vaga)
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
                                    <a href="{{ route('vagas') }}" class="btn-editar">Ver na lista de vagas</a>
                                </div>
                            </div>
                        @endforeach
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
