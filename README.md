# Questions

Plataforma educacional gratuita da Esteves Foundation para praticar questões e entender o raciocínio por trás das respostas. Aplicação web em Laravel, Blade, Livewire, Tailwind e PostgreSQL.

O ambiente local permite criar uma conta, confirmar o e-mail, entrar, alterar o fuso horário e recuperar a senha. A página inicial mostra o estado do acervo. O laboratório editorial permite criar uma questão, revisar e publicar sua primeira versão com contas separadas. [Registro de decisões e progresso](docs/DECISOES_E_PROGRESSO.md).

## Ambiente local com Docker

Os serviços usam bancos separados. O banco de desenvolvimento é persistente, e o banco de testes é descartado quando seu contêiner é desligado. Os serviços publicados pela configuração abaixo escutam no loopback. As contas e senhas dos exemplos são próprias para este ambiente local.

```sh
cp -n .env.example .env
cp -n .env.testing.example .env.testing
sed -i 's/^DB_HOST=.*/DB_HOST=db/; s/^DB_PORT=.*/DB_PORT=5432/' .env
sed -i 's/^DB_HOST=.*/DB_HOST=db-test/; s/^DB_PORT=.*/DB_PORT=5432/' .env.testing
docker compose build php
docker compose up -d --wait db db-test
docker compose run --rm --no-deps php composer install
docker compose run --rm --no-deps php php artisan key:generate
docker compose run --rm --no-deps php php artisan key:generate --env=testing
docker compose run --rm --no-deps php php artisan migrate
docker compose run --rm --no-deps node npm ci
docker compose run --rm --no-deps node npm run build
docker compose up -d php
```

Abra [http://localhost:18080](http://localhost:18080/). Em Linux, se seu UID/GID diferir de `1000:1000`, exporte `QUESTIONS_UID="$(id -u)"` e `QUESTIONS_GID="$(id -g)"` antes de usar o Compose. Durante edições de CSS, `npm run watch` atualiza os arquivos compilados.

No laboratório, o mailer `log` grava os links de confirmação e redefinição de senha em `storage/logs/laravel.log`. Use endereços fictícios para testar esses fluxos.

## Ambiente nativo

Use PHP 8.5 com `pdo_pgsql` e suporte a Argon2id, Composer 2, Node 24 e PostgreSQL. PHP 8.4 é o mínimo da resolução do Composer. Copie os dois arquivos de exemplo, ajuste as conexões e mantenha o PostgreSQL de teste dedicado em `127.0.0.1:55433`, com banco e usuário `questions_test`. Com os valores de exemplo, os contêineres `db` e `db-test` também servem para o PHP nativo. No exemplo, a porta HTTP é 18080.

```sh
composer install
php artisan key:generate
php artisan key:generate --env=testing
php artisan migrate
npm ci
npm run build
php artisan serve --port=18080
```

## Verificações

```sh
docker compose up -d --wait db-test
docker compose run --rm --no-deps php composer lint
docker compose run --rm --no-deps php composer types
docker compose run --rm --no-deps php composer test
docker compose run --rm --no-deps node npm run build
```

No ambiente nativo, execute diretamente os comandos `composer` e `npm` acima. Os testes aplicam migrations no banco isolado. Ajuste `.env.testing` antes de executá-los.

## Laboratório editorial

Use o PostgreSQL descartável para explorar a autoria, a revisão e a publicação com identidades fictícias.

```sh
docker compose up -d --wait db-test
docker compose run --rm --no-deps php php artisan migrate --env=testing
docker compose run --rm --no-deps php php artisan db:seed --env=testing --class=EditorialLaboratorySeeder
docker compose run --rm --no-deps \
  -e APP_ENV=testing -e SESSION_DRIVER=database -e SESSION_COOKIE=questions-editorial-lab \
  -p 127.0.0.1:18081:8000 php php artisan serve --host=0.0.0.0 --no-reload
```

Acesse [localhost:18081/editorial](http://localhost:18081/editorial). As contas fictícias são `author@editorial.example.test`, `reviewer@editorial.example.test` e `admin@editorial.example.test`. Todas usam a senha `senha-ficticia-do-laboratorio`. Comece com a conta de autoria, escolha o objetivo de teste e crie uma questão de duas alternativas. Em seguida, envie para revisão, faça o checklist na conta revisora e publique com a conta administrativa. A publicação fica registrada no banco de teste. O catálogo público será implementado em Q-005.

## Especificação v0.2

A revisão de 12/12/2026 está preservada em `docs/`, com os exemplos e esquemas em `content/` e os verificadores auxiliares em `tooling/`. O banco de questões e o aplicativo Android seguem a ordem do [backlog](docs/14_BACKLOG_EXECUTAVEL.md).

## Mapa de leitura

| Arquivo em docs/ | Finalidade |
|---|---|
| 01_VISAO_E_ESCOPO.md | produto, público, prioridades e exclusões |
| 02_BASE_PEDAGOGICA.md | evidências, ciclos, revisão e métricas |
| 03_REQUISITOS.md | requisitos rastreáveis e critérios |
| 04_ARQUITETURA.md | stack, domínio e limites |
| 05_MODELO_DE_DADOS.md | entidades, constraints e histórico |
| 06_PADRAO_DE_CONTEUDO.md | autoria, revisão, importação e direitos |
| 07_UX_ACESSIBILIDADE.md | telas, fluxos, estados e componentes |
| 08_PLANO_DE_DESENVOLVIMENTO.md | marcos e definição de pronto |
| 09_SEGURANCA_PRIVACIDADE_OPERACAO.md | proteção, dados e operação |
| 10_TESTES_E_QUALIDADE.md | matriz de testes e CI |
| 11_API_E_ANDROID.md | direção futura, não tarefa de P0 |
| 12_REFERENCIAS.md | fontes e limites da verificação |
| 13_CONTRATOS_E_ESTADOS.md | transações, prazo, projeções e reconstrução |
| 14_BACKLOG_EXECUTAVEL.md | fatias pequenas e critérios de conclusão |
| 15_RELATORIO_DE_REVISAO.md | achados, alterações e riscos restantes |
| 16_CHECKLIST_DE_LANCAMENTO.md | bloqueios humanos e técnicos |
| DECISOES_E_PROGRESSO.md | decisões e execução efetiva |

`content/` usa contrato **1.1**, distinto da versão **0.2 do pacote**. A migração está em `content/README.md`. Os exemplos continuam com direitos `pending` e não autorizam publicação. `tooling/` verifica partes da especificação; Python não será dependência do runtime Laravel. Comandos e resultados realmente executados estão em `validation/RESULTADOS.md`.

## Precedência e status

Instruções do mantenedor > ADRs aceitos > requisitos/invariantes > detalhes e exemplos. Regras transacionais desta revisão estão em 13, persistência em 05 e contrato de importação em content/README. Divergências devem ser resolvidas por registro explícito, não por enfraquecimento de segurança. Exemplos nunca substituem regras.

As escolhas novas são **propostas técnicas desta revisão**, registradas em ADR-009–016, não aprovações atribuídas ao usuário. P1/P2 não foram antecipados. Titularidade, revisão humana, enquadramento legal e deploy continuam decisões reais pendentes.
