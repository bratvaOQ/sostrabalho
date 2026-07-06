<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>SOS Trabalho - Login</title>
    @vite(['resources/css/mainLog.css', 'resources/js/mainLog.js'])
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
                    <li><a href="{{ route('login') }}" class="ativo">Login</a></li>
                    <li><a href="{{ route('cadastro') }}" class="btn-cadastrar">Cadastre-se</a></li>
                @endauth
            </ul>
        </nav>
    </header>

    <main class="main-content">
        <section class="form-section">
            <div class="form-container">
                <h2>Entrar</h2>

                @if (session('sucesso'))
                    <p class="msg-sucesso">{{ session('sucesso') }}</p>
                @endif

                @if ($errors->any())
                    <p class="msg-erro">Email ou senha incorretos.</p>
                @endif

                <form id="form-login" action="{{ route('login.submit') }}" method="POST">
                    @csrf
                    <label>Email
                        <input id="login-email" name="email" type="email" placeholder="Digite seu email"
                            value="{{ old('email') }}" required />
                    </label>
                    <label>Senha
                        <input id="login-senha" name="password" type="password" placeholder="Digite sua senha"
                            required />
                    </label>

                    <div class="perfil-actions">
                        <button type="submit">Entrar</button>
                        <a href="{{ route('cadastro') }}" class="link-criar">Criar conta</a>
                    </div>
                </form>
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
