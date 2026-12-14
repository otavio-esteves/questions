# Questions

Plataforma educacional gratuita para praticar questões e entender o raciocínio por trás das respostas. Aplicação web em Laravel, Blade, Livewire, Tailwind e PostgreSQL.

Visitantes podem filtrar o catálogo e praticar questões com feedback imediato. Uma conta verificada acrescenta histórico, favoritos, caderno de erros, simulados, revisão espaçada e indicadores. O laboratório editorial dá acesso a importação, revisão independente, publicação e retirada. [Registro de decisões e progresso](docs/DECISOES_E_PROGRESSO.md)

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

Use PHP 8.5 com `pdo_pgsql`, GD com JPEG/PNG/WebP e suporte a Argon2id, Composer 2, Node 24 e PostgreSQL. PHP 8.4 é o mínimo da resolução do Composer. Copie os dois arquivos de exemplo, ajuste as conexões e mantenha o PostgreSQL de teste dedicado em `127.0.0.1:55433`, com banco e usuário `questions_test`. Com os valores de exemplo, os contêineres `db` e `db-test` também servem para o PHP nativo. No exemplo, a porta HTTP é 18080.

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

Acesse [localhost:18081/editorial](http://localhost:18081/editorial). As contas fictícias são `author@editorial.example.test`, `reviewer@editorial.example.test` e `admin@editorial.example.test`. Todas usam a senha `senha-ficticia-do-laboratorio`. Comece com a conta de autoria, escolha o objetivo de teste e crie uma questão de duas alternativas. Em seguida, envie para revisão, faça o checklist na conta revisora e publique com a conta administrativa. A publicação fica registrada no banco de teste e aparece no catálogo.

### Importação e acervo descartável

Informe o ID de uma conta administrativa verificada com identidade editorial. O laboratório cadastra os objetivos dos exemplos. Use o comando primeiro em modo de validação.

```sh
docker compose run --rm --no-deps php php artisan questions:import content/examples/lote.json --actor=3 --dry-run --env=testing
```

Substitua `3` pelo ID confirmado no banco de teste. O resultado JSON indica o hash, as possíveis duplicatas de conteúdo e os conflitos. A opção `--publish` publica diretamente um lote com direitos verificados, sob responsabilidade administrativa. Para itens já cadastrados, use `questions:publish <ids> --actor=<id>`.

Com `QUESTIONS_LOCAL_CONTENT=true` na instância local, o importador disponibiliza os itens no treino comum sem etapa de parecer. Use `--draft` para guardar o lote como rascunho. No comando `questions:publish`, a opção `--local` admite itens de prova oficial com direitos pendentes nesse ambiente. O lote local deve permanecer no banco de teste e fora de distribuições públicas.

Para testar o catálogo, a paginação e as trilhas do guia de interface, use o seeder restrito ao ambiente de teste. Ele prepara 67 questões fictícias.

```sh
docker compose run --rm --no-deps php php artisan db:seed --env=testing --class=StudyLaboratorySeeder
```

O percurso começa em [localhost:18081/estudar](http://localhost:18081/estudar). O catálogo com filtros está em [localhost:18081/questoes](http://localhost:18081/questoes). Para simular um estudante, use `estudante@estudo.example.test` com a senha `senha-ficticia-do-laboratorio`. A fila privada fica em [localhost:18081/editorial/denuncias](http://localhost:18081/editorial/denuncias) para revisores e administradores.

Para repetir o percurso no navegador, semeie o banco descartável após o Pest e mantenha o servidor do laboratório aberto. Os testes usam as contas fictícias e gravam tentativas nesse banco.

```sh
npx playwright install chromium firefox
npm run test:browser
QUESTIONS_BROWSER=firefox npm run test:browser
```

## Operação

O Laravel usa a fila em PostgreSQL e o scheduler para expirar simulados e manter os pedidos de privacidade. Os procedimentos de backup, restauração e retorno de versão estão no guia operacional. [Operação e restauração](docs/09_SEGURANCA_PRIVACIDADE_OPERACAO.md#procedimento-de-operação-e-restauração)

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
| AUDITORIA_DO_PROJETO.md | avaliação por área, evidências e pendências do P0 |
| AUDITORIA_VISUAL_UI_UX.md | auditoria dos percursos, interface, acessibilidade e prioridades de melhoria |
| DECISOES_E_PROGRESSO.md | decisões e execução efetiva |

`content/` usa contrato **1.1**, distinto da versão **0.2 do pacote**. A migração está em `content/README.md`. Os exemplos continuam com direitos `pending` e não autorizam publicação. `tooling/` verifica partes da especificação; Python não será dependência do runtime Laravel. Comandos e resultados realmente executados estão em `validation/RESULTADOS.md`.

## Precedência e status

Instruções do mantenedor > ADRs aceitos > requisitos/invariantes > detalhes e exemplos. Regras transacionais desta revisão estão em 13, persistência em 05 e contrato de importação em content/README. Divergências devem ser resolvidas por registro explícito, não por enfraquecimento de segurança. Exemplos nunca substituem regras.

As escolhas novas são **propostas técnicas desta revisão**, registradas em ADR-009–016, não aprovações atribuídas ao usuário. P1/P2 não foram antecipados. Direitos do acervo, revisão humana, enquadramento legal e deploy continuam decisões reais pendentes.

## Licença

O código é licenciado sob MIT. Questões e mídias seguem os direitos e as condições de cada item. [Licença do código](LICENSE) · [Contrato de conteúdo](content/README.md)
