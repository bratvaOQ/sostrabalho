# SOS Trabalho — alterações e verificações no Laravel

## Alteração realizada
- Adicionada migration `2026_12_01_000001_add_unique_user_job_to_candidaturas.php` para remover duplicatas antigas de cada par usuário/vaga (preservando a candidatura mais antiga) e criar índice único em `usuario_id + vaga_id`.
- O endpoint de candidatura trata colisões da restrição única e responde HTTP 422 com mensagem clara, protegendo contra duas requisições simultâneas de candidatura duplicada.

## Segurança revisada no código
- As rotas privadas da API estão agrupadas sob middleware `auth.token`.
- Cancelamento de candidatura filtra pelo usuário autenticado.
- Alteração de status filtra pela propriedade da vaga.
- Edição/exclusão/renovação de vaga filtra pelo anunciante autenticado.
- Conversas e envio de mensagens verificam vínculo por candidatura aprovada.
- Favoritos e notificações são filtrados pelo usuário autenticado.

## Observações
- A migration nova precisa ser aplicada no banco do ambiente de execução (`php artisan migrate`). Faça backup do banco antes de aplicar migrations em produção.
- O `vendor/` não está incluído no ZIP e o Composer não está instalado neste ambiente; por isso `php artisan route:list`, `php artisan migrate:status` e testes Laravel não puderam ser executados.
- A revisão estática não comprova o funcionamento em produção nem substitui testes com banco real.
