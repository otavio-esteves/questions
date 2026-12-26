# Auditoria do Questions após as correções de 25/12/2026

**Revisão** `f7e892350b97f3e7d327715af1319ae5f96bb1d9` em `main`. A árvore estava limpa. Examinei o P0, com foco nas sete correções da rodada anterior, no fluxo editorial, nos simulados, na aprendizagem e na recuperação de dados. Executei os ensaios em uma cópia de `git archive HEAD`, com PostgreSQL descartável e contas e questões fictícias.

**Parecer** — manter o uso em laboratório. A suíte regular passou em ambas as versões de PHP. Cinco comportamentos reproduzidos exigem atenção, incluindo dois de prioridade alta. Há também uma divergência entre o limite documentado e o limite aplicado aos simulados personalizados. As condições externas do beta seguem pendentes. [Auditoria anterior](AUDITORIA_2026-12-25.md) · [Checklist de lançamento](16_CHECKLIST_DE_LANCAMENTO.md)

## 1. Alta — uma falha individual interrompe a cópia dos registros de recuperação

O scheduler chama a sincronização a cada minuto. A consulta seleciona até 100 registros ainda sem `mirrored_at`, do mais antigo para o mais novo. Uma exceção na cópia interrompe o lote. O próximo ciclo volta ao primeiro registro. A cópia imediata após o commit tem tratamento próprio de falhas. O cenário afeta registros que já ficaram pendentes. [Sincronização](../app/Actions/Privacy/RecoveryLedger.php#L39) · [Comando](../app/Console/Commands/SyncRecoveryLedger.php#L14) · [Agendamento](../routes/console.php#L6)

**Reprodução.** Inserir duas decisões fictícias de exclusão pendentes, com cinco e quatro minutos de idade. Simular falha de `move` apenas para o destino da mais antiga. Em duas chamadas a `sync()`, ambas lançaram exceção, os dois registros permaneceram pendentes e o arquivo da segunda decisão continuou ausente. Após restaurar o armazenamento, `questions:sync-recovery-ledger --drain` copiou os dois.

A perda do banco antes da sincronização pode deixar decisões fora da recuperação. O ensaio simulou a falha de armazenamento e verificou o atraso. A perda do banco e a restauração ficaram fora desse ensaio. [Procedimento operacional](09_SEGURANCA_PRIVACIDADE_OPERACAO.md#procedimento-de-operação-e-restauração)

**Aceite.** Com uma falha persistente, copiar os demais registros, sinalizar a falha e manter a decisão afetada disponível para nova tentativa. Verificar também 100 falhas seguidas de um registro saudável. O modo `--drain` precisa terminar com erro se houver pendências, sem repetir indefinidamente o mesmo lote.

## 2. Alta — a atribuição pública desaparece no estudo

A publicação verifica a atribuição e a inclui no hash. O padrão editorial exige que ela seja exibida. A projeção de correção do treino e a do simulado enviam título e localizador da referência. O componente compartilhado recebe esses campos sem a atribuição. [Padrão editorial](06_PADRAO_DE_CONTEUDO.md#direitos-e-licenças) · [Validação](../app/Editorial/EditorialRevision.php#L98) · [Treino](../app/Actions/Practice/PracticeQuestionView.php#L30) · [Simulado](../app/Actions/Exam/ExamSession.php#L71) · [Correção](../resources/views/components/question-feedback.blade.php#L34)

**Reprodução.** Importar em teste uma questão fictícia com licença `CC-BY-4.0` e marcadores diferentes para `rights.attribution` e `rights.evidence`. Conferir o catálogo, responder “Não sei” e abrir a explicação. Finalizar um simulado de um item em branco e abrir a correção. A alternativa correta apareceu nos dois fluxos. O marcador de atribuição ficou ausente nas três telas, assim como o da evidência privada.

**Aceite.** Exibir a atribuição aprovada junto ao conteúdo correspondente e verificar os créditos de mídia nos contextos autorizados. Testar a ausência da evidência privada e de dados de solução antes da liberação, inclusive nos snapshots. A prioridade decorre do critério editorial do projeto. O teste usou uma licença fictícia.

## 3. Média — provas homônimas de anos diferentes entram no mesmo simulado

O contrato exige organizador, nome, ano e número para provas oficiais. A listagem agrupa apenas pelo nome e os links de `/provas` passam somente `exam`. A seleção por número aceita itens de anos diferentes quando o nome coincide. [Contrato 1.1](../content/schema/question.schema.json#L213) · [Agrupamento](../app/Actions/Catalog/ListEligibleQuestions.php#L43) · [Links](../resources/views/exam/papers.blade.php#L14) · [Seleção](../app/Actions/Practice/StartStudySession.php#L83)

**Reprodução.** Importar dois itens oficiais fictícios da mesma banca, ambos com `source.exam` igual a “Prova anual” e número 1, um de 2024 e outro de 2025. A página mostrou uma entrada com duas questões. O simulado sugeriu dois itens e fixou as duas questões de número 1. O filtro adicional de ano no catálogo retornou um item.

**Aceite.** Definir como a edição é identificada na importação e preservar essa identidade na listagem, nos links, nos totais e na seleção. Cobrir anos e bancas diferentes com o mesmo título. Validar também o tratamento de bancos de questões como a CNH e a retomada de simulados já iniciados.

## 4. Média — a agenda ainda considera uma tentativa excluída dos indicadores

A fila verifica a elegibilidade da revisão atual. A reconstrução considera a validade, o acesso e as gerações de cada tentativa. O desempenho e o caderno de erros também filtram a licença da revisão respondida. [Fila](../app/Actions/Review/ReviewAgenda.php#L120) · [Reconstrução](../app/Actions/Review/ReviewAgenda.php#L186) · [Indicadores](../app/Actions/Study/StudyPerformance.php#L31) · [Erros](../app/Actions/Study/PersonalStudyRecords.php#L160)

**Reprodução.** Ativar o acervo local e responder “Não sei” em uma questão oficial fictícia com licença pendente. Publicar uma segunda revisão editorial com licença `CC0-1.0`, mantendo a geração 1. Desativar o acervo local e abrir a agenda para provocar a reconstrução. A fila exibiu uma ficha no estágio 0. O desempenho e o caderno de erros ficaram vazios. A ficha usou a revisão licenciada.

**Aceite.** Definir se o efeito pedagógico dessa tentativa deve permanecer. Se a política exigir exclusão, aplicar o mesmo critério na reconstrução e na atualização incremental, inclusive ao alternar a configuração sem publicar nova revisão. Testar reativação, suspensão e preservação da tentativa histórica. O contrato já explicita a exclusão nos indicadores. [Base pedagógica](02_BASE_PEDAGOGICA.md#fórmulas-e-caderno-de-erros)

## 5. Baixa — a 251ª edição fica fora das listas de seleção

**Reprodução.** Importar 251 edições oficiais fictícias com um item cada, de “Edição 001” a “Edição 251”. A página de provas exibiu até a edição 250. A última também ficou ausente do seletor do catálogo. A consulta direta com `exam=Edição 251` encontrou a questão. Os dois pontos de entrada limitam a consulta a 250 nomes em ordem alfabética. [Provas](../app/Actions/Catalog/ListEligibleQuestions.php#L48) · [Catálogo](../app/Http/Controllers/Catalog/CatalogController.php#L34)

**Aceite.** Oferecer paginação ou busca por edição com resultados limitados por página. Conferir a primeira e a última edição e a manutenção dos filtros ao navegar.

## Divergência de especificação

FR08 e FR09 descrevem até 50 itens e 180 minutos. A ampliação para provas completas usa 90 itens e 330 minutos para qualquer simulado. Com 51 questões disponíveis, o formulário sem filtro aceitou 51 itens e 181 minutos. O servidor recusou 331 minutos e recusou um treino de 51 itens. A OAB justifica a ampliação para provas completas. Falta explicitar a decisão para os simulados personalizados e alinhar os requisitos e o backlog. [Requisitos](03_REQUISITOS.md) · [Limites](../app/Actions/Practice/StartStudySession.php#L20) · [Backlog](14_BACKLOG_EXECUTAVEL.md)

## Revalidação das sete correções

| Área | Evidência nesta revisão |
|---|---|
| Dependências | PASS em `composer audit --locked` e `npm audit`, ambos com zero avisos. |
| Retomada das exportações | PASS para o 101º pedido e para a recuperação após falha de despacho. [Testes](../tests/Feature/AccountPrivacyTest.php#L105) |
| Fechamento em lote | PASS nos limites de 18 consultas para 80 brancos e 22 para 40 respostas e 40 brancos. O teste verifica zero e 40 fichas, respectivamente. [Teste](../tests/Feature/QuestionImportTest.php#L248) |
| Padrões por edição | PASS nas duas entradas com 80 itens da OAB 46, 79 da OAB 47 e 117 da CNH. As sugestões foram 80/300, 79/300 e 30/60 em questões e minutos. |
| Origem oficial | PASS para itens oficiais, originais e adaptados com o mesmo nome de edição. [Teste](../tests/Feature/QuestionImportTest.php#L210) |
| Indicadores | PASS para a exclusão da tentativa de licença pendente ao desativar o acervo local. O achado 4 trata da agenda após uma nova revisão. [Teste](../tests/Feature/CatalogTest.php#L149) |
| Worker | PASS na leitura da configuração, com timeout de 90 segundos e reentrega após 120. NOT RUN para interrupção com dois workers nesta rodada. [Worker](../compose.yaml#L41) · [Fila](../config/queue.php#L43) |

## Execução e limites

| Verificação | Resultado |
|---|---|
| `composer install`, `composer validate --strict`, `npm ci`, `npm run build` | PASS com os lockfiles da revisão e Node 24.24.0 |
| `composer lint` e `composer types` | PASS em PHP 8.5.14, com 172 arquivos no Pint e 142 na análise Larastan/PHPStan |
| `php artisan test --compact` em PostgreSQL 18.7 | PASS em PHP 8.5.14 com 123 testes e 1.645 asserções. PASS em PHP 8.4.29 com 128 testes e 1.695 asserções, incluindo as cinco primeiras sondagens temporárias. |
| `php artisan test --filter=AuditProbeTest` em PHP 8.5.14 | PASS em sete sondagens e 88 asserções. As sondagens verificaram o comportamento observado, inclusive os problemas descritos acima. |
| `python3 -m unittest discover -s tooling/tests` | PASS em 126 verificações auxiliares, incluindo paridade com PHP. |
| Playwright 1.58.2 e Axe, `tests/Browser/study-smoke.mjs` | PASS em Chromium 145 e Firefox 146, a 320 e 1.280 CSS px. |

**Interferência na primeira execução.** Iniciei o PHP 8.4 antes do término do PHP 8.5. As duas suítes disputaram as migrations do banco descartável. A rodada inicial teve FAIL em 8.5 e foi interrompida em 8.4. Repeti em sequência. Durante a repetição em 8.5, criei o arquivo temporário das cinco sondagens na cópia. A execução seguinte em 8.4 já incluiu essas cinco. Os dois últimos cenários entraram na rodada focada em 8.5. As sondagens ficaram na cópia de auditoria.

**NOT RUN** para acervo real, comprovação de direitos e pareceres humanos, leitor de tela, dispositivo físico, carga, restauração integral, e-mail externo, CI remoto e infraestrutura de destino. Os resultados locais cobrem os casos executados. A primeira correção indicada é permitir que a sincronização avance após falha individual, com teste de recuperação e sinalização de pendências. [Critérios de lançamento](16_CHECKLIST_DE_LANCAMENTO.md)
