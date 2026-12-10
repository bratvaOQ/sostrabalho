# SOS Trabalho — Laravel recuperado e atualizado

Esta pasta foi recuperada do arquivo `SOS_TRABALHO_COMPLETO_ATUALIZADO_GOOGLE_CHATBOT.zip` enviado em 09/12/2026 nas conversas anteriores. O pacote contém somente o projeto Laravel; o Flutter não foi incluído.

## Alterações aplicadas nesta cópia

1. **Erros de autenticação Firebase:** `FirebaseAuthController` agora diferencia erros de fluxo escritos para o usuário de falhas técnicas. Mensagens internas de exceções, certificados, OpenSSL ou infraestrutura não são mais devolvidas diretamente nas respostas de `exchange` e `webLogin`; detalhes técnicos são enviados ao log por `report($e)`.
2. **Mensagens legítimas preservadas:** erros de cadastro/validação e o fluxo `requires_profile` usam `FirebaseAuthFlowException`, mantendo as mensagens destinadas ao usuário e o status HTTP 409 para cadastro por telefone que ainda precisa de nome/e-mail.
3. **Rotação de certificados Firebase:** `FirebaseIdTokenVerifier` descarta o cache e busca os certificados públicos novamente uma única vez quando o `kid` do token não está na lista armazenada. A lista renovada é guardada no cache por 50 minutos.
4. **Teste de regressão:** foi acrescentado um teste Pest para verificar que uma falha interna do verificador não vaza sua mensagem para o cliente.

Não alterei as regras de candidaturas, chat, banco de dados ou Dialogflow nesta cópia. O objetivo foi limitar as mudanças às duas correções de segurança/robustez que puderam ser fundamentadas no código recuperado.

## Configuração local

1. Instale PHP 8.2 ou superior, Composer, Node.js e npm.
2. Na pasta do projeto, execute `composer install`.
3. Copie `.env.example` para `.env` e configure as variáveis locais. Gere a chave com `php artisan key:generate`.
4. O `.env.example` usa SQLite. Crie `database/database.sqlite` se ainda não existir e execute `php artisan migrate`.
5. Execute `npm install` e `npm run build` para gerar `public/build/manifest.json` e os assets do site.
6. Configure `FIREBASE_PROJECT_ID`, `FIREBASE_WEB_API_KEY` e as demais opções Firebase conforme o projeto. Para Dialogflow, mantenha o JSON da conta de serviço fora do repositório e configure `DIALOGFLOW_CREDENTIALS` com o caminho local.
7. Inicie com `composer run dev` ou `php artisan serve`.

## Importante sobre o pacote

- Não contém `.env`, credenciais JSON do Dialogflow, chaves privadas, banco SQLite, `vendor/` ou `node_modules/`.
- Não substitua o banco de dados que já existe no seu computador. Faça cópia de segurança antes de aplicar migrations em uma instalação existente.
- `public/build/` não está incluído; gere-o com `npm run build`.
- O arquivo `composer.lock` e `package-lock.json` foram preservados para instalar as versões travadas.

## Validação feita ao preparar este ZIP

- Integridade do ZIP de origem: válida.
- Sintaxe PHP dos arquivos alterados: validada com `php -l`.
- Testes Laravel/Pest: não executados neste ambiente porque o pacote não inclui `vendor/` e este ambiente não tem as dependências PHP do projeto instaladas.
- Build Vite: não executado nesta cópia. O histórico anterior registra um `npm run build` concluído no computador local em 09/12/2026.

## Validação atualizada em 10/12/2026

A cópia local foi ampliada e revisada além das quatro correções Firebase inicialmente descritas. Foram aprovados 40 testes Laravel (149 assertions), sintaxe PHP em 92 arquivos, build Vite, auditoria Composer sem avisos, auditoria npm sem vulnerabilidades, 4 testes Flutter, `flutter analyze` sem problemas e builds Android debug/release.

A revisão também tratou privacidade de dados pessoais em perfis e candidatos, recuperação de senha site/app com invalidação de sessões de API, proteção contra enumeração de e-mails, limitação de tentativas, conteúdo dinâmico seguro contra XSS, endpoint de status sem dados internos e autocomplete de bairros.

Os serviços externos Firebase/SMS, e-mail e Dialogflow precisam de credenciais/configuração e não foram testados ao vivo. O APK release gerado usa a assinatura de debug configurada no projeto; configure uma chave de release antes de publicar. Não rode migrations em produção sem backup e revisão do estado do banco.

### Complemento de fechamento — 10/12/2026

A revisão final adicionou tela de troca de senha no Flutter (colando o link completo ou token), armazenamento seguro para tokens com migração das sessões anteriores, configuração do Android que libera HTTP só em debug/profile para demonstração local, senha mínima alinhada em 8 caracteres e proteção de limite de tentativas no cadastro web. A recuperação de senha web ganhou formulário e e-mail de instruções em português.

Resultados atuais: Laravel 42 testes (158 assertions), Flutter 6 testes e análise limpa; APK debug, profile e release compilados; build Vite concluído; Composer e npm sem alertas reportados. Este projeto acadêmico pode ser demonstrado inteiramente local; domínio e assinatura de loja só entram se houver publicação pública. O ambiente local usa `MAIL_MAILER=log`, então e-mails não saem para a internet; para a apresentação, a mensagem de recuperação fica no log. Não foram modificados banco nem `.env` local.

### Apresentação do projeto do curso

Não é necessário domínio público. Para demonstrar, rode o site/API local e compile o app em `debug` ou `profile` apontando para `10.0.2.2` no emulador ou para o IP Wi-Fi do computador no celular. A configuração release/HTTPS é apenas para publicação externa.
