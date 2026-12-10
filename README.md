# SOS Trabalho — site e API Laravel

Site e backend oficial do SOS Trabalho. O aplicativo Flutter consome `/api/v1`; site, app e administração compartilham o banco Laravel, as regras de negócio e as contas.

## Funcionalidades

- Cadastro/login, autenticação Firebase para Google e telefone, recuperação de senha e sessões por token.
- Busca de vagas, anúncios e edição, candidaturas e acompanhamento de status.
- Perfis de trabalhadores e empresas, favoritos, notificações, avaliações e mensagens liberadas conforme as regras de candidatura.
- Denúncias, bloqueios e área de administração com autenticação adicional.
- Páginas institucionais e assistente conectado ao Dialogflow.

## Executar localmente (Windows/PowerShell)

```powershell
composer install
if (!(Test-Path .env)) { Copy-Item .env.example .env }
php artisan key:generate
if (!(Test-Path database/database.sqlite)) { New-Item -ItemType File database/database.sqlite }
php artisan migrate
npm ci
npm run build
php artisan serve --host 0.0.0.0 --port 8000
```

Se o banco já tem dados, **não substitua o `.env` nem o arquivo SQLite**. Configure o `.env` existente e revise `php artisan migrate:status` antes de qualquer migration.

No emulador Android, o app acessa o servidor por `http://10.0.2.2:8000/api/v1/`. Para celular físico, conecte ambos à mesma rede, permita a porta 8000 no firewall e compile com o endereço LAN do computador:

```powershell
flutter run --dart-define=API_BASE_URL=http://192.168.0.10:8000/api/v1/
```

Troque o IP pelo endereço real. Em produção, configure domínio HTTPS e gere o app com `--dart-define=API_BASE_URL=https://SEU-DOMINIO/api/v1/`.

## Serviços externos

- **E-mail:** `MAIL_MAILER=log` no ambiente de desenvolvimento apenas grava mensagens no log. Para que recuperação de senha chegue às pessoas, configure SMTP ou outro provedor no `.env` (`MAIL_MAILER`, host, porta, usuário, senha, criptografia e remetente). Nunca coloque credenciais reais no Git.
- **Firebase:** configure `FIREBASE_PROJECT_ID` e a chave web correta; use o mesmo projeto de `android/app/google-services.json` e `lib/firebase_options.dart`. Ative provedores Google e telefone e cadastre SHA-1/SHA-256 do certificado usado.
- **Dialogflow:** mantenha a chave JSON fora do repositório; informe `DIALOGFLOW_PROJECT_ID` e o caminho protegido em `DIALOGFLOW_CREDENTIALS`.

## Verificar

```powershell
php artisan test --compact
composer audit --locked
npm audit
npm run build
php artisan migrate:status
```

Na pasta Flutter:

```powershell
flutter analyze
flutter test
flutter build apk --debug --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1/
```

Build release atual está configurado com assinatura debug para validação. Antes de publicar, configure keystore de release, `APP_ENV=production`, `APP_DEBUG=false`, HTTPS, remetente de e-mail verificado e credenciais externas protegidas. Faça backup e ensaie migrations em cópia antes de atualizar produção.
