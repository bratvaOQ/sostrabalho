<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>SOS Trabalho - Login</title>
    @vite(['resources/css/mainLog.css', 'resources/js/mainLog.js', 'resources/js/components.js', 'resources/css/components.css', 'resources/css/notificacoes.css', 'resources/js/notificacoes.js'])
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
                @auth
                    <li class="nav-notificacoes">
                        <a href="{{ route('notificacoes') }}" id="btn-notificacoes" title="Notificações">
                            🔔 <span class="badge-notificacoes" id="badge-notif" style="display:none;">0</span>
                        </a>
                        <div class="dropdown-notificacoes" id="dropdown-notif">
                            <div class="dropdown-header">
                                <strong>Notificações</strong>
                                <a href="{{ route('notificacoes') }}">Ver todas</a>
                            </div>
                            <div class="dropdown-body" id="dropdown-notif-body">
                                <p class="dropdown-vazio">Carregando...</p>
                            </div>
                        </div>
                    </li>
                @endauth

                <li><a href="{{ route('home') }}">Início</a></li>
                <li><a href="{{ route('vagas') }}">Vagas</a></li>
                <li><a href="{{ route('empresas') }}">Empresas</a></li>
                <li><a href="{{ route('perfil') }}">Perfil</a></li>
                <li><a href="{{ route('anunciar') }}">Anunciar Vaga</a></li>

                @auth
                    <li><a href="{{ route('favoritos') }}">Favoritos</a></li>
                    <li><a href="{{ route('mensagens') }}">Mensagens</a></li>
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
                    <p><a href="{{ route('password.request') }}">Esqueci minha senha</a></p>

                    <div class="perfil-actions">
                        <button type="submit">Entrar</button>
                        <a href="{{ route('cadastro') }}" class="link-criar">Criar conta</a>
                    </div>
                </form>

                <div class="firebase-login-divider" style="display:flex;align-items:center;gap:12px;margin:22px 0;color:#667085">
                    <span style="height:1px;background:#dce3ee;flex:1"></span><span>ou entre com</span><span style="height:1px;background:#dce3ee;flex:1"></span>
                </div>
                <div style="display:grid;gap:10px">
                    <button type="button" id="firebase-google-login" class="btn-firebase-login">Continuar com Google</button>
                    <button type="button" id="firebase-phone-login" class="btn-firebase-login">Entrar com telefone (SMS)</button>
                </div>
                <div id="firebase-recaptcha-container"></div>
                <p id="firebase-login-message" role="status" aria-live="polite" style="margin-top:12px"></p>
                <style>.btn-firebase-login{width:100%;padding:12px;border:1px solid #cbd5e1;border-radius:10px;background:#fff;color:#203b67;font-weight:700;cursor:pointer}.btn-firebase-login:disabled{opacity:.6;cursor:wait}</style>
                <script src="https://www.gstatic.com/firebasejs/10.14.1/firebase-app-compat.js"></script>
                <script src="https://www.gstatic.com/firebasejs/10.14.1/firebase-auth-compat.js"></script>
                <script>
                (() => {
                    const config = {
                        apiKey: @json(config('services.firebase.web_api_key')),
                        authDomain: @json(config('services.firebase.auth_domain')),
                        projectId: @json(config('services.firebase.project_id')),
                        appId: @json(config('services.firebase.web_app_id'))
                    };
                    const googleButton = document.getElementById('firebase-google-login');
                    const phoneButton = document.getElementById('firebase-phone-login');
                    const message = document.getElementById('firebase-login-message');
                    let phoneVerifier = null;
                    let phoneVerifierReady = null;
                    let phoneRecaptchaWidgetId = null;
                    if (!googleButton || !phoneButton) return;
                    if (!config.apiKey || !config.projectId || !config.appId) {
                        googleButton.disabled = phoneButton.disabled = true;
                        message.textContent = 'Login Firebase ainda não configurado neste site.';
                        return;
                    }
                    if (!firebase.apps.length) firebase.initializeApp(config);
                    const auth = firebase.auth();
                    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
                    function getPhoneVerifier() {
                        // O Firebase mantém o widget vinculado ao elemento. Cria
                        // e renderiza uma única instância por carregamento da página.
                        if (!phoneVerifierReady) {
                            phoneVerifier = new firebase.auth.RecaptchaVerifier(
                                'firebase-recaptcha-container',
                                {size: 'invisible'}
                            );
                            phoneVerifierReady = phoneVerifier.render().then(widgetId => {
                                phoneRecaptchaWidgetId = widgetId;
                                return phoneVerifier;
                            }).catch(error => {
                                phoneVerifier = null;
                                phoneVerifierReady = null;
                                phoneRecaptchaWidgetId = null;
                                throw error;
                            });
                        }
                        return phoneVerifierReady;
                    }
                    function resetPhoneRecaptcha() {
                        try {
                            if (phoneRecaptchaWidgetId !== null && window.grecaptcha) {
                                window.grecaptcha.reset(phoneRecaptchaWidgetId);
                            }
                        } catch (error) {
                            console.debug('Não foi possível reiniciar o widget reCAPTCHA.', error);
                        }
                    }
                    async function exchange(user, provider, profile = null) {
                        const idToken = await user.getIdToken(true);
                        const payload = {id_token:idToken, provider};
                        if (profile) payload.profile = profile;
                        const response = await fetch(@json(route('firebase.web-login')), {
                            method: 'POST',
                            headers: {'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},
                            body: JSON.stringify(payload)
                        });
                        const data = await response.json();
                        if (response.status === 409 && data.requires_profile && provider === 'phone') {
                            const name = window.prompt('Vamos criar sua conta SOS Trabalho. Qual é seu nome completo?');
                            if (!name || !name.trim()) throw new Error('Cadastro cancelado. Nenhuma conta SOS Trabalho foi criada.');
                            const email = window.prompt('Informe um e-mail de contato para sua conta:');
                            if (!email || !email.trim()) throw new Error('Cadastro cancelado. Nenhuma conta SOS Trabalho foi criada.');
                            return exchange(user, provider, {name:name.trim(), email:email.trim()});
                        }
                        if (!response.ok) throw new Error(data.message || 'Não foi possível vincular sua conta SOS Trabalho.');
                        window.location.href = data.redirect || '/';
                    }
                    function busy(value) { googleButton.disabled = phoneButton.disabled = value; }
                    googleButton.addEventListener('click', async () => {
                        busy(true); message.textContent = 'Conectando ao Google...';
                        try { const result = await auth.signInWithPopup(new firebase.auth.GoogleAuthProvider()); await exchange(result.user, 'google'); }
                        catch (e) { message.textContent = e.message || 'Falha no login com Google.'; await auth.signOut(); }
                        finally { busy(false); }
                    });
                    phoneButton.addEventListener('click', async () => {
                        const phone = window.prompt('Informe seu telefone com DDI e DDD (ex.: +5511999999999):');
                        if (!phone) return;
                        busy(true); message.textContent = 'Enviando código SMS...';
                        try {
                            const verifier = await getPhoneVerifier();
                            const confirmation = await auth.signInWithPhoneNumber(phone.trim(), verifier);
                            const code = window.prompt('Digite o código de 6 dígitos recebido por SMS:');
                            if (!code) {
                                resetPhoneRecaptcha();
                                await auth.signOut();
                                return;
                            }
                            const result = await confirmation.confirm(code.trim());
                            await exchange(result.user, 'phone');
                        } catch (e) {
                            resetPhoneRecaptcha();
                            message.textContent = e.message?.includes('already been rendered')
                                ? 'O verificador do Firebase ficou duplicado. Atualize esta página (Ctrl+F5) e tente novamente.'
                                : (e.message || 'Falha na autenticação por SMS.');
                            await auth.signOut();
                        }
                        finally { busy(false); }
                    });
                })();
                </script>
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
                @include('partials.footer-links')
            </div>
        </div>
    </footer>
    @include('partials.toasts')
    @include('partials.chatbot-widget')
</body>

</html>
