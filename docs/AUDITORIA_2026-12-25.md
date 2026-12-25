# Auditoria do Questions · 25/12/2026

**Revisão auditada** `633fcc4bda159aebb4ad7f812a27b26a36b2d146`, branch `main`. O escopo foi o P0, com atenção às mudanças de provas e entrevistas, às correções de 20/12 e às dependências. A árvore estava limpa no início. Usei uma cópia de `git archive HEAD`, bancos PostgreSQL descartáveis e contas fictícias. Os ensaios adicionais ficaram na cópia de teste.

**Parecer** — manter o uso em laboratório. O CI tem uma falha reproduzível na auditoria do Composer. A retomada de exportações pode deixar pedidos sem atendimento. O fechamento de simulados faz trabalho proporcional ao número de questões mesmo quando todas estão em branco. As condições externas de lançamento continuam pendentes. [Checklist](16_CHECKLIST_DE_LANCAMENTO.md)

## Achados por prioridade

### 1. Alta — dois avisos de dependências bloqueiam o CI

`composer audit --locked` retornou código 1. O [workflow](../.github/workflows/ci.yml#L74) executa esse comando na matriz PHP 8.5 antes dos testes. Os dois avisos têm severidade média. A prioridade alta decorre do bloqueio da verificação automatizada.

| Pacote em uso | Aviso | Primeira versão corrigida | Resolução testada |
|---|---|---|---|
| `league/commonmark` 2.10.12 | Consumo excessivo de memória em tabelas e sumário. [GHSA-3jp3-hwvj-8g9p](https://github.com/thephpleague/commonmark/security/advisories/GHSA-3jp3-hwvj-8g9p) | 2.11.1 | 2.11.5 |
| `spomky-labs/pki-framework` 1.6.4 | Custo excessivo de validação de restrições de nomes em cadeias de certificados. [GHSA-p4fv-3wh4-fgcj](https://github.com/Spomky-Labs/pki-framework/security/advisories/GHSA-p4fv-3wh4-fgcj) | 1.6.5 | 1.7.0 |

O [renderizador editorial](../app/Editorial/EditorialMarkdown.php#L26) usa CommonMark Core e Inlines Only. O [Fortify](../config/fortify.php#L34) habilita autenticação em duas etapas e o pacote PKI vem da cadeia de dependências de passkeys. A inspeção desses fluxos não demonstrou exposição direta aos cenários dos avisos.

Em uma cópia dos manifestos, `composer update league/commonmark spomky-labs/pki-framework --no-install --no-scripts` alterou dois pacotes. A repetição de `composer audit --locked` retornou zero avisos. A próxima correção deve instalar a resolução, executar a matriz completa e registrar o lockfile validado.

### 2. Alta — a retomada de exportações pode deixar pedidos expirarem

O [comando de manutenção](../app/Console/Commands/ResumePrivacyRequests.php#L29) seleciona as 100 exportações pendentes mais antigas, com pelo menos 15 minutos de espera. O reenvio não atualiza a posição na fila. Com o worker atrasado, a execução seguinte volta a escolher os mesmos registros. O [pedido de exportação](../app/Actions/Privacy/AccountPrivacy.php#L25) também impede novo pedido enquanto houver um pendente dentro da validade.

**Reprodução** — inseri 101 registros pendentes de teste, com duas horas de idade e 22 horas de validade restante. Com `Queue::fake()`, executei `questions:resume-privacy` duas vezes, avançando uma hora entre elas. Houve 200 despachos e zero para o último registro. O cenário representa a retomada com processamento atrasado. O ensaio não mediu o tempo de processamento de um worker real.

**Aceite** — reservar cada lote em transação curta e usar o horário da próxima tentativa para ordenar a retomada, como já ocorre nas exclusões. Com os primeiros 100 ainda pendentes, o pedido 101 deve entrar na segunda rodada. Conferir também a recuperação após falha de despacho e a revogação durante a espera.

### 3. Média — o fechamento de um simulado de 80 itens executa 654 consultas

O [fechamento](../app/Actions/Exam/ExamSession.php#L251) insere as tentativas em lote e depois chama [ReviewAgenda::record](../app/Actions/Review/ReviewAgenda.php#L20) para cada tentativa. Na primeira tentativa por questão, a agenda busca a ficha, reconstrói o estado e grava uma linha mesmo para um branco. O [contrato](13_CONTRATOS_E_ESTADOS.md#finalizeexam) exclui brancos e invalidados da aprendizagem.

**Reprodução** — importei 80 itens fictícios usando o cenário de [prova completa](../tests/Feature/QuestionImportTest.php#L209). Para cada tamanho, criei uma conta nova e ativei o log de consultas do Laravel somente em torno de `ExamSession::finalize`, com todos os itens em branco. Os resultados foram gravados corretamente.

| Itens | Consultas | Consultas que mencionam `review_cards` | Fichas novas |
|---:|---:|---:|---:|
| 1 | 22 | 3 | 1 |
| 2 | 30 | 6 | 2 |
| 10 | 94 | 30 | 10 |
| 80 | 654 | 240 | 80 |

**Aceite** — evitar reconstruções e fichas vazias para itens sem efeito pedagógico. Agrupar operações de agenda preservando sequência, idempotência, suspensão e geração observada. Medir novamente as consultas com 80 itens brancos e com respostas mistas. A contagem de SQL não mede a latência no destino.

### 4. Média — a escolha da edição muda os padrões do simulado

Em [Provas e simulados](../resources/views/exam/papers.blade.php#L14), o link envia apenas `exam`. O [controlador](../app/Http/Controllers/Exam/ExamController.php#L34) usa a quantidade disponível até 90 e deixa a duração em branco nessa entrada. Pela [trilha](../app/Study/StudyPaths.php#L44), a CNH tem 30 questões e 60 minutos e a OAB 44/45 tem 80 questões e 300 minutos.

Com 117 itens fictícios da CNH, o caminho por edição ofereceu 90 questões sem tempo. A trilha ofereceu 30. Com as edições fictícias 44, 46 e 47, as três apareceram em `/provas`, mas somente a 44 apareceu entre elas em `/estudar/oab`. O [inventário local](ACERVO_PROVAS_COMPLETAS.md#edições-no-banco-local) registra quatro edições da OAB.

**Aceite** — definir os padrões por edição em um ponto comum e identificar explicitamente a diferença entre simulado padrão e seleção personalizada, caso ambas sejam desejadas. Verificar o acesso às quatro edições pelos dois caminhos, inclusive a edição com 79 itens válidos.

### 5. Média — o catálogo de provas aceita itens originais como edição

O [schema](../content/schema/question.schema.json#L141) permite `source.exam` em itens originais. A [consulta de edições](../app/Actions/Catalog/ListEligibleQuestions.php#L33) agrupa pelo nome sem exigir origem oficial. Com o modo de teste, importei um exemplo original de licença CC0 com `source.exam` igual a “Edição fictícia”. A edição apareceu em `/provas` e a busca por edição retornou a questão original. O [padrão editorial](06_PADRAO_DE_CONTEUDO.md#L5) exige distinção entre autoria própria e prova real.

**Aceite** — restringir a listagem e a seleção de provas oficiais à origem correspondente. Cobrir uma edição de mesmo nome em itens originais, adaptados e oficiais. Verificar os totais e os itens fixados no simulado.

### 6. Média — indicadores mantêm uma tentativa excluída das demais telas

Após importar uma questão oficial fictícia com licença pendente no modo local, respondi “Não sei” e desliguei `questions.local_content`. O catálogo, o histórico e o caderno de erros ocultaram o enunciado. O desempenho continuou mostrando “0 de 1 respostas corretas”. A [consulta de desempenho](../app/Actions/Study/StudyPerformance.php#L25) considera validade, acesso e visibilidade, enquanto o [caderno de erros](../app/Actions/Study/PersonalStudyRecords.php#L160) também aplica a condição de licença.

**Aceite** — definir a política para agregados históricos ao desativar o acervo local. Se a tentativa ficar fora dos indicadores, aplicar a condição antes de identificar a primeira resposta por questão. O cenário demonstrou uma diferença de contagem na mesma instância, sem exposição do enunciado.

### 7. Baixa — o worker opera sem margem entre timeout e nova tentativa

O [Compose](../compose.yaml#L41) define `--timeout=90` e a [fila de banco](../config/queue.php#L43) usa `retry_after=90` por padrão. Com workers simultâneos, uma tarefa longa pode voltar à fila enquanto o primeiro worker ainda encerra a execução. A [documentação do Laravel 13](https://laravel.com/docs/13.x/queues#job-expirations-and-timeouts) orienta deixar alguns segundos de margem. Este achado é de configuração. A execução simultânea não foi reproduzida.

**Aceite** — garantir que o tempo de execução permitido seja menor que o intervalo de reentrega e conferir a recuperação de uma tarefa interrompida com dois workers.

## Evidências de execução

As sete sondagens temporárias somaram 70 asserções. O PASS dessas sondagens indica que os comportamentos descritos foram observados. A suíte regular foi executada separadamente com os lockfiles da revisão auditada.

| Verificação | Resultado |
|---|---|
| Instalação por `composer install` e `npm ci`, Node 24.20.0 | PASS |
| `composer lint`, `composer types`, Actionlint e `npm run build` | PASS |
| `composer audit --locked` | FAIL · dois avisos na revisão auditada. PASS na resolução isolada descrita no achado 1 |
| `npm audit` | PASS · zero avisos |
| `php artisan test --compact`, PHP 8.5.13 e 8.4.28, PostgreSQL 18.6 | PASS · 119 testes, 1.541 asserções por versão |
| `python -m unittest discover -s tooling/tests` com PHP 8.5.13 via Docker | PASS · 126 verificações, incluindo paridade de hashes |
| Sondagens de integração em PHP 8.5.13 e PostgreSQL 18.6 | PASS · 7 cenários, 70 asserções |
| `npm run test:browser` em Chromium e `QUESTIONS_BROWSER=firefox npm run test:browser`, com Axe | PASS · 320 e 1.280 CSS px por navegador |
| Playwright adicional em `/provas`, Chromium | PASS · 320 e 1.280 CSS px. Axe, largura da página, seleção de edição no catálogo e retorno do login ao simulado com o filtro preservado |

Os testes de integração incluíram concorrência entre processos, expiração após espera por bloqueio, retirada de mídia, reenvio de respostas e eliminação de conta. O ensaio de PHP 8.4 usou a imagem local `questions-php:8.4-m5` após a verificação de requisitos do Composer. A imagem `8.4-check` não tinha GD. O build separado do Dockerfile com PHP 8.4.29 passou em `composer check-platform-reqs`. A suíte dessa versão específica ficou NOT RUN.

## Limites e próxima etapa

O [inventário](ACERVO_PROVAS_COMPLETAS.md) registra 772 questões locais. NOT RUN para revisão dos lotes reais, direitos, pareceres, leitor de tela, dispositivo físico, carga, backup, restauração, e-mail, infraestrutura de destino e CI remoto. Os resultados desta rodada se referem às fixtures do projeto. A primeira correção proposta é a atualização direcionada das duas dependências, seguida pela retomada de exportações.
