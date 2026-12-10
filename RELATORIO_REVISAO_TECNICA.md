# SOS Trabalho — relatório de revisão técnica

Data da revisão: 09/12/2026

## Resultado honesto

Esta entrega contém correções estáticas aplicadas ao pacote integrado Laravel + Flutter. Ela **não está certificada como pronta para produção**: o ambiente desta revisão não possui Composer, dependências `vendor`, Flutter/Dart SDK nem `node_modules` instalados. Portanto, testes Laravel/Pest, análise/compilação Flutter e build Vite não puderam ser concluídos aqui. Também não foi possível executar autenticação real com Firebase ou chamadas ao Dialogflow sem os serviços/credenciais configurados.

## Correções aplicadas

### Laravel
- Exceções técnicas do Firebase deixam de ser devolvidas diretamente ao cliente. Erros inesperados são registrados pelo Laravel e respondem com mensagem genérica.
- Erros de fluxo escritos para o usuário usam `FirebaseAuthFlowException`, mantendo as mensagens de validação funcionais.
- O verificador de ID token atualiza os certificados públicos uma vez quando recebe um `kid` desconhecido, cobrindo rotação de chaves do Google.
- Foi acrescentado teste Pest para garantir que detalhes internos de falha não sejam expostos.

### Flutter
- O fluxo SMS diferencia o timeout de recuperação automática do SMS do caso em que o Firebase não chegou a enviar o callback `codeSent`. Assim, o fim da recuperação automática não invalida o código digitado manualmente.
- O fluxo continua usando o token Firebase apenas para troca por token de API Laravel; os dados funcionais continuam no backend Laravel.

## Testes executados nesta revisão

| Verificação | Resultado |
|---|---|
| `php -l` em arquivos PHP do Laravel | **Aprovado:** 182 arquivos sem erro de sintaxe |
| `node --check` nos scripts JS em `resources/js` | **Aprovado:** 12 arquivos |
| Integridade dos ZIPs de origem | **Aprovado** |
| `php artisan test` | **Bloqueado:** `vendor/autoload.php` ausente; Composer não está instalado neste ambiente |
| `npm run build` | **Bloqueado:** Vite ausente; `npm ci` excedeu o tempo limite |
| `flutter analyze` / `flutter test` / `flutter build apk` | **Não executados:** Flutter/Dart SDK ausente |
| Firebase Google/SMS real | **Não executado:** requer projeto Firebase ativo, domínios/SHA configurados e credenciais |
| Dialogflow real | **Não executado:** requer agente ativo e JSON de conta de serviço fora do repositório |
| Fluxo integrado com dois usuários (candidatura, aprovação, chat) | **Não executado:** requer banco migrado e dois usuários de teste |

## Pendências para fechar a validação

1. No Windows, executar `composer install`, `php artisan test` e `php artisan migrate:status` na pasta Laravel.
2. Executar `npm ci` e `npm run build`.
3. Na pasta Flutter, executar `flutter pub get`, `dart format --set-exit-if-changed lib`, `flutter analyze`, `flutter test` e `flutter build apk --debug`.
4. Testar Google e SMS com Firebase; verificar login já cadastrado e primeiro acesso.
5. Testar Dialogflow com a credencial privada fora do repositório.
6. Com duas contas, testar candidatura, aprovação, abertura de conversa, envio/recebimento e bloqueio após rejeição.
7. Testar perfil, foto, favoritos, notificações, avaliações e sessão após fechar/reabrir o app.
8. Executar `npm audit` e avaliar vulnerabilidades individualmente. Não executar `npm audit fix --force` sem revisar possíveis atualizações incompatíveis.

## Cuidados de instalação

- Preserve o `.env`, `database/database.sqlite` e o JSON privado do Dialogflow existentes no seu computador.
- O ZIP não deve substituir seus dados locais. Faça backup antes de copiar os arquivos.
- O `google-services.json` é a configuração cliente Android do Firebase; confirme que pertence ao projeto e ao package `br.com.sostrabalho.app`.
- Para emulador Android, a API padrão usa `10.0.2.2`; para aparelho físico, configure `API_BASE_URL` com o IP/host do computador e use HTTPS em produção.
- O histórico do chatbot descrito no pacote é local ao navegador/aparelho; não é sincronizado entre dispositivos.

## Validação final atualizada — 10/12/2026

O trecho de validação acima registra o estado de uma revisão anterior (09/12/2026). Nesta revisão, no computador do projeto, foram executados:

| Verificação | Resultado |
|---|---|
| `php artisan test --compact` | **Aprovado:** 40 testes, 149 assertions |
| Sintaxe PHP (`php -l`) | **Aprovado:** 92 arquivos, nenhum erro |
| `npm run build` | **Aprovado:** build Vite concluído |
| `npm audit` | **Aprovado:** 0 vulnerabilidades |
| `composer audit --locked --no-interaction --ignore-unreachable` | **Aprovado:** nenhum aviso de vulnerabilidade |
| `flutter test` | **Aprovado:** 4 testes |
| `flutter analyze` | **Aprovado:** nenhum problema |
| Build Android Flutter debug | **Aprovado** |
| Build Android Flutter release | **Aprovado:** APK de release gerado; assinatura de debug conforme configuração atual do projeto |

As correções adicionais desta revisão incluem limitação de dados pessoais nas listagens e perfis públicos, recuperação de senha compartilhada entre site e app com revogação de tokens, limitação de tentativas de autenticação, correções contra XSS em conteúdo dinâmico, remoção de contagens internas do endpoint ping, reparo da rota de bairros e atualização de dependências vulneráveis.

A validação real de Firebase/SMS, envio de e-mail e Dialogflow ainda depende das credenciais e serviços do proprietário. Não foram executadas migrations contra o banco de produção; a suíte usa banco isolado de testes. Antes de publicar o APK em loja, configure assinatura Android de produção.

## Fechamento da revisão — 10/12/2026

Atualização desta rodada: a tela de redefinição de senha do Flutter aceita o link completo recebido por e-mail ou o token, chama o endpoint compartilhado do Laravel e limpa a sessão local; tokens de API existentes migram para armazenamento seguro no dispositivo sem exigir novo login. O formulário web de recuperação agora tem apresentação em português e e-mail transacional com instruções em português. Cadastro passou a exigir oito caracteres em ambos os clientes e recebe limite de tentativas. No Android, tráfego HTTP para demonstração local fica habilitado apenas nos manifests debug/profile; o manifest release exige HTTPS e o backup de dados do app foi desabilitado.

| Validação | Resultado mais recente |
|---|---|
| Testes Laravel | **42 passaram (158 assertions)** |
| Testes Flutter | **6 passaram** |
| Flutter analyze | **Sem problemas** |
| APK Android debug | **Build concluído** |
| APK Android release | **Build concluído (52,5 MB)** |
| Build Vite | **Concluído** |
| `npm audit` | **0 vulnerabilidades** |
| `composer audit` | **Nenhum aviso de vulnerabilidade** |
| `git diff --check` nos dois projetos | **Aprovado** |

Limites de publicação pública: o domínio de produção da API não é requisito para este projeto do curso. O host mencionado no código (`sostrabalho.com`) não resolveu; portanto, não use o APK release para produção. Para uma apresentação local, use as variantes debug/profile em emulador ou celular na mesma rede. A assinatura release permanece debug. O `.env` local usa `MAIL_MAILER=log`, suficiente para desenvolvimento, mas não entrega e-mail real; não alterei `.env` nem o banco. Firebase/SMS e Dialogflow não foram chamados ao vivo.

### Uso local acadêmico

Este projeto é destinado à demonstração local do curso; não é necessário publicar domínio ou contratar assinatura de loja. O APK de perfil/debug pode apontar para o servidor Laravel na rede local. Inicie o backend com `php artisan serve --host 0.0.0.0 --port 8000`, escolha a URL do emulador (`10.0.2.2`) ou o IP Wi-Fi do computador, e confirme que celular e computador compartilham a rede. A observação sobre domínio HTTPS e keystore refere-se apenas a distribuição pública.
