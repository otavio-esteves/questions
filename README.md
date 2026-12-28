# Questions

Plataforma educacional gratuita para praticar questões e entender o raciocínio por trás das respostas. Aplicação web em Laravel, Blade, Livewire, Tailwind e PostgreSQL.

Visitantes podem filtrar o catálogo e praticar questões com feedback imediato. Uma conta de estudante acrescenta histórico, favoritos, caderno de erros, simulados, revisão espaçada e indicadores. O laboratório editorial dá acesso a importação, revisão independente, publicação e retirada. [Registro de decisões e progresso](docs/DECISOES_E_PROGRESSO.md)

Na prévia de desenvolvimento com autorização específica, visitantes também podem fazer simulados. A sessão HTTP da prévia usa um cookie persistente com sete dias de validade por inatividade. O visitante pode retomar o simulado no mesmo navegador até o vencimento da identidade temporária, sete dias após sua criação. A configuração de cada simulado mostra o prazo de retomada e limita o cronômetro ao tempo disponível. O catálogo, a correção e a mídia conferem a autorização vigente. [Regras da prévia](docs/06_PADRAO_DE_CONTEUDO.md#workflow)

Na prévia autorizada, **Fazer login** e **Criar conta** estão disponíveis para estudantes. Use dados fictícios. Com `MAIL_MAILER=array`, a prévia permite testar o cadastro, o acesso e a exclusão da própria conta após confirmação da senha. O envio de e-mail e a recuperação de senha estão indisponíveis nessa configuração. A prévia libera o estudo pessoal desde o cadastro, sem exigir confirmação de e-mail. Os demais ambientes exigem confirmação para o estudo pessoal. A sessão da conta segue `SESSION_LIFETIME`.

O visitante pode manter até três sessões ativas, somando treinos e simulados. Ao atingir o limite, a página Sessões permite retomar ou encerrar um treino e retomar um simulado para finalizá-lo.

O simulado personalizado admite até 50 questões e 180 minutos. As edições oficiais admitem até 90 questões e 330 minutos, com 112 questões para o INSS 2022. No ENEM, escolha o dia e, no primeiro dia, o idioma. [Provas e simulados](docs/ACERVO_PROVAS_COMPLETAS.md)

## Ambiente local com Docker

Na raiz do repositório, use Docker com o plugin `docker compose`.

```sh
sh docker/setup.sh
```

Abra [http://localhost:18080](http://localhost:18080/). O script instala as dependências pelos lockfiles, gera chaves ausentes, aplica as migrations e compila os assets. Pode ser executado de novo após mudanças de dependências ou migrations. O Compose usa `db` para desenvolvimento e `db-test` para testes, mantendo os hosts locais dos arquivos `.env` disponíveis para execução nativa.

O banco de desenvolvimento fica em um volume persistente. O banco de testes usa armazenamento temporário descartado ao desligar o contêiner. As portas publicadas escutam no loopback. Use `docker compose --profile '*' down` para encerrar os serviços. Para executar comandos Compose diretamente no Linux com UID ou GID diferente de `1000`, exporte `QUESTIONS_UID="$(id -u)"` e `QUESTIONS_GID="$(id -g)"`. Se a porta HTTP padrão estiver ocupada, defina `QUESTIONS_WEB_PORT` e ajuste `APP_URL` no `.env`.

Para exercitar exportações, expiração de simulados e tarefas agendadas no desenvolvimento, inicie o worker e o scheduler com `docker compose up -d worker scheduler`.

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
docker compose run --rm --no-deps php-test composer lint
docker compose run --rm php-test composer types
docker compose run --rm php-test composer test
docker compose run --rm --no-deps node npm run build
```

No ambiente nativo, execute diretamente os comandos `composer` e `npm` acima. Os testes aplicam migrations no banco isolado. Ajuste `.env.testing` antes de executá-los.

## Laboratório editorial

Use o PostgreSQL descartável para explorar a autoria, a revisão e a publicação com identidades fictícias.

```sh
docker compose run --rm php-test php artisan migrate
docker compose run --rm php-test php artisan db:seed --class=EditorialLaboratorySeeder
docker compose run --rm \
  -e SESSION_DRIVER=database -e SESSION_COOKIE=questions-editorial-lab \
  -p 127.0.0.1:18081:8000 php-test php artisan serve --host=0.0.0.0 --no-reload
```

Acesse [localhost:18081/editorial](http://localhost:18081/editorial). As contas fictícias são `author@editorial.example.test`, `reviewer@editorial.example.test` e `admin@editorial.example.test`. Todas usam a senha `senha-ficticia-do-laboratorio`. Comece com a conta de autoria, escolha o objetivo de teste e crie uma questão de duas alternativas. Em seguida, envie para revisão, faça o checklist na conta revisora e publique com a conta administrativa. A publicação fica registrada no banco de teste e aparece no catálogo.

### Importação e acervo descartável

Para reproduzir o acervo versionado em um banco de teste novo, use `questions:restore-archive` com o administrador do laboratório. A simulação é o padrão. [Procedimento de restauração](content/acervo/README.md#restauração-em-laboratório)

Informe o ID de uma conta administrativa verificada com identidade editorial. O laboratório cadastra os objetivos dos exemplos. Use o comando primeiro em modo de validação.

```sh
docker compose run --rm php-test php artisan questions:import content/examples/lote.json --actor=3 --dry-run
```

Substitua `3` pelo ID confirmado no banco de teste. O resultado JSON indica o hash, as possíveis duplicatas de conteúdo e os conflitos. Em ambiente local ou de teste, `--publish` pode publicar diretamente itens com direitos verificados. Nos demais ambientes, importe como rascunho, registre o parecer independente e use `questions:publish <ids> --actor=<id>` para publicar a revisão aprovada. Uma simulação com `--dry-run --publish` aplica os mesmos critérios de publicação sem gravar o lote.

Com `QUESTIONS_LOCAL_CONTENT=true` na instância local, o importador disponibiliza os itens no treino comum sem etapa de parecer. Use `--draft` para guardar o lote como rascunho. No comando `questions:publish`, a opção `--local` admite itens de prova oficial com direitos pendentes nesse ambiente. O lote local deve permanecer no banco de teste e fora de distribuições públicas.

Para testar o catálogo, a paginação e as trilhas do guia de interface, use o seeder restrito ao ambiente de teste. Ele prepara 67 questões fictícias.

```sh
docker compose run --rm php-test php artisan db:seed --class=StudyLaboratorySeeder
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

O código é licenciado sob MIT. Questões e mídias seguem os direitos e as condições de cada item. [Licença do código](LICENSE) · [Contrato de conteúdo](content/README.md) · [Acervo de provas](content/acervo/README.md)
