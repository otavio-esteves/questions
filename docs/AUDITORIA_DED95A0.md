# Auditoria do Questions em 27/12/2026

**Revisão** `ded95a0e67e0ca473821ba59ebce52d6f93081fa` em `main`, com árvore limpa no início. Examinei os fluxos P0, os sete achados de 25/12, a restauração do acervo e a prévia de desenvolvimento. As sondagens com escrita usaram duas instâncias descartáveis de PostgreSQL com contas fictícias. Na prévia, consultei páginas e alterei filtros sem iniciar sessões de estudo.

**Parecer** — manter o uso em desenvolvimento. A suíte regular passou nas duas versões de PHP. Cinco cenários adicionais revelaram falhas. A prioridade é impedir que uma questão com alternativas indistinguíveis chegue ao estudante. O beta continua condicionado à avaliação humana do acervo, à acessibilidade manual, à governança e aos ensaios no ambiente de destino. [Backlog](14_BACKLOG_EXECUTAVEL.md) · [Checklist](16_CHECKLIST_DE_LANCAMENTO.md)

## Achados reproduzidos

### 1. Alta · Alternativas iguais recebem resultados opostos

No laboratório, criei uma questão original com duas alternativas “Mesmo texto”, explicações distintas e a primeira marcada como correta. Submeti o rascunho, registrei o parecer de outra identidade fictícia com o checklist completo e publiquei com o administrador. O banco guardou `published` e os valores `true` e `false` para os dois textos iguais.

Em Chromium e Firefox, o treino ofereceu dois rádios com o mesmo texto. A escolha do segundo produziu “Resposta incorreta”. A correção exibiu “Alternativa correta · Mesmo texto” e “Sua resposta · Mesmo texto”. O erro afeta a validade da avaliação e pode alimentar o caderno de erros e a agenda com uma resposta ambígua. A sondagem usou uma questão fictícia criada para este caso.

O importador rejeita repetições após normalizar Unicode, espaços e caixa. O editor confere preenchimento e índice da resposta. A validação compartilhada de revisão e publicação conta as alternativas corretas e aceita os dois textos iguais. [Importador](../app/Editorial/Import/QuestionBatch.php#L76) · [Editor](../app/Actions/Editorial/SaveQuestionDraft.php#L143) · [Validação editorial](../app/Editorial/EditorialRevision.php#L75)

**Aceite Q-003 e Q-004** — aplicar a mesma regra de unicidade na autoria e na validação anterior à publicação. Testar a repetição literal, variantes de caixa, espaços e Unicode, rascunhos preexistentes e opções distintas. Devolver o erro no campo correspondente. Manter o parecer humano para a equivalência de sentido.

### 2. Média · O placar do treino inclui questões indisponíveis

No Chromium, acertei a primeira questão e deixei as outras nove em branco. O resultado inicial mostrou `1 / 10`. Anulei as nove revisões no laboratório e recarreguei a mesma sessão. A tela exibiu uma respondida, zero em branco, nove indisponíveis e `1 / 10`. Uma segunda sondagem com dois itens confirmou que a projeção já distingue o item indisponível.

O componente recebe o tamanho original do lote como denominador. A regra documentada para as provas usa os itens válidos e o simulado já os calcula. [Regra do acervo](ACERVO_PROVAS_COMPLETAS.md) · [Projeção do treino](../app/Actions/Practice/PracticeItem.php#L88) · [Placar](../resources/views/livewire/practice-session.blade.php#L145) · [Simulado](../resources/views/components/exam-score.blade.php)

**Aceite Q-007** — exibir o denominador válido no resultado atual, incluindo os brancos válidos. Cobrir anulação, retirada, indisponibilidade de mídia e ausência de itens válidos. Preservar as tentativas e a quantidade original da sessão.

### 3. Média · Uma sessão abandonada aparece como concluída

Abri um treino de uma questão, saí para Sessões e usei **Encerrar sessão** antes de responder. Ao voltar ao endereço do treino, Chromium e Firefox mostraram “Treino concluído” sem placar. O banco registrou `abandoned`. O título da tela trata apenas `expired` de forma específica e aplica o rótulo de conclusão aos demais estados terminais. [Encerramento](../app/Actions/Practice/PracticeItem.php#L29) · [Título](../resources/views/livewire/practice-session.blade.php#L136)

**Aceite Q-007** — identificar o encerramento voluntário e testar a reabertura do endereço nas três situações terminais, inclusive com respostas anteriores e uma segunda aba aberta.

### 4. Média · A leitura de treino vencido deixa o registro ativo

Criei um treino de conta, coloquei o vencimento um minuto no passado e consultei `PracticeItem::view`. A resposta informou `expired`. A releitura do PostgreSQL mostrou `status=active` e `finalized_at=null`. O filtro da lista de sessões exclui o treino pelo horário e a mutação tardia grava a expiração. O problema é a divergência de estado persistido quando a pessoa só consulta o treino. [Leitura](../app/Actions/Practice/PracticeItem.php#L60) · [Mutação](../app/Actions/Practice/PracticeItem.php#L205) · [Sessões ativas](../app/Study/StudyActor.php#L49)

**Aceite Q-007** — persistir a transição sob bloqueio na leitura vencida ou por manutenção limitada. Conferir a leitura repetida, a disputa com envio e a preservação das tentativas já aceitas. O contrato estabelece 24 horas para treino e revisão. [Estados](13_CONTRATOS_E_ESTADOS.md#3-estados-de-estudo)

### 5. Baixa · O treino individual perde a referência do segundo caderno

No catálogo de Motorista II, selecionei o caderno tipo 2 e a questão 1. A prévia exibiu “Questão 1 · Tipo 1, questão 15” nos dois navegadores. Na cópia restaurada, a descrição da sessão conservou “Caderno tipo 2 · Questão 1”. A projeção da questão no treino trouxe apenas “Aplicação de 14/01/2024 · Tipo 1 · Página 3 · Questão 15”. O cabeçalho omite visualmente a posição interna quando há um único item com localizador.

**Aceite Q-005 e Q-007** — manter a identificação do número escolhido e a referência original ao abrir, retomar e corrigir a questão. Verificar também uma seleção filtrada, na qual a posição no lote pode diferir do número no caderno. [Mapeamento](../app/Actions/Catalog/ListEligibleQuestions.php#L77) · [Projeção](../app/Actions/Practice/PracticeQuestionView.php#L13) · [Cabeçalho](../resources/views/components/question-context.blade.php#L6)

## Reavaliação de 25/12

| Achado anterior | Evidência desta rodada |
|---|---|
| Avisos de dependências | PASS em `composer audit --locked` e `npm audit`, com zero avisos reportados. |
| Retomada de exportações | PASS no teste do pedido 101, falha no despacho, retomada e revogação. [Testes](../tests/Feature/AccountPrivacyTest.php#L133) |
| Consultas no fechamento | PASS no limite de 18 consultas para 80 brancos e 22 para 80 itens com 40 respostas. Medi 18 e 22 respectivamente com 112 itens do INSS, primeiro todos em branco e depois com 56 respostas corretas. A contagem cobre a chamada de finalização. [Teste](../tests/Feature/QuestionImportTest.php#L478) |
| Padrões por edição | PASS nos caminhos por edição e trilha. Na cópia restaurada, o sorteio de 30 itens da CNH distribuiu 8, 8, 7 e 7 entre os módulos. O ENEM 2024, primeiro dia em espanhol, incluiu 85 itens comuns e cinco de espanhol. [Testes](../tests/Feature/CatalogTest.php#L225) |
| Origem de provas | PASS para a separação de itens oficiais, adaptados e originais homônimos. [Teste](../tests/Feature/QuestionImportTest.php#L289) |
| Indicadores e licença | PASS na alternância do acervo local. A consulta aplica a autorização antes de identificar a primeira tentativa. [Teste](../tests/Feature/QuestionImportTest.php#L248) · [Consulta](../app/Actions/Study/StudyPerformance.php#L25) |
| Margem de reentrega do worker | Configuração padrão de 90 segundos para execução e 120 para reentrega. NOT RUN para interrupção com dois workers. [Compose](../compose.yaml#L41) · [Fila](../config/queue.php#L43) |

## Verificações

Usei `git archive HEAD` e uma chave de teste gerada na cópia. O banco de cada laboratório tinha o alias `db-test`, armazenamento temporário e rede própria. A matriz de testes usou as dependências instaladas no projeto. A instalação limpa e o segundo build usaram outra cópia dos arquivos versionados.

| Verificação | Resultado |
|---|---|
| `composer validate --strict`, `composer check-platform-reqs --lock` | PASS. Composer 2.11.4, requisitos PHP 8.4.29 e 8.5.14. |
| `composer install --no-interaction --prefer-dist`, `npm ci`, `php artisan view:cache` | PASS na cópia limpa. Laravel 13.46.0, Fortify 1.45.0, Livewire 4.4.12, Pest 4.7.8, Node 24.24.0. |
| `composer lint`, `composer types` | PASS em 179 arquivos no Pint, zero erros no PHPStan com Larastan. |
| `php artisan test --compact --no-ansi` | PASS em PHP 8.5.14 e 8.4.29, 150 testes e 2.091 asserções em cada execução com PostgreSQL 18.7. Incluiu concorrência, controle de acesso, replays, mídia e privacidade. |
| `npm run build` | PASS em Vite 8.4.2 e Tailwind 4.3.5. O manifesto e os cinco assets coincidiam com a cópia da prévia. |
| `npm run test:browser` e `QUESTIONS_BROWSER=firefox npm run test:browser` | PASS com Playwright 1.58.2, Chromium e Firefox em 320 e 1.280 px, incluindo as regras selecionadas do Axe, teclado, foco e reenvios. [Roteiro](../tests/Browser/study-smoke.mjs) |
| `sha256sum -c --quiet SHA256SUMS` em `content/acervo` | PASS nos 687 arquivos. |
| `questions:restore-archive --actor=3 --apply`, duas vezes | PASS. Primeira execução com 3.729 publicações, 3.078 questões, 3.729 projeções e 650 mídias. Segunda com 3.729 registros sem mudança e zero novas publicações. |

### Prévia de desenvolvimento

Por HTTPS, as páginas de entrada, estudo, provas, catálogo, sessões e simulados responderam 200. Conta e editorial responderam 404. O catálogo enviou CSP, `private, no-store` e cookie de sessão com `Secure`, `HttpOnly`, `SameSite=Lax` e validade de 604.800 segundos. Os cinco assets servidos coincidiram com os arquivos locais do manifesto.

O JavaScript fonte `resources/js/interface.js` na pasta da prévia é anterior ao da revisão auditada. O arquivo compilado servido por HTTPS coincide com o build limpo. Em Chromium a 390 px e Firefox a 1.280 px, a troca de dia do ENEM conservou nove questões e a escolha sem cronômetro. A troca de edição limpou o número e levou à escolha do dia. A cópia da prévia também omite o comando de restauração exclusivo do laboratório. Uma recompilação a partir da pasta publicada pode perder os ajustes do JavaScript. Usar a revisão versionada como origem do próximo build. [Fonte](../resources/js/interface.js) · [Comando de laboratório](../app/Console/Commands/RestoreArchive.php#L31)

O primeiro acesso do Playwright por rede Docker isolada recebeu conexão recusada. A repetição pela rede do host passou. Uma leitura auxiliar da taxonomia tratou a chave de área como objeto e falhou. A repetição com o campo textual confirmou as contagens. Na primeira sondagem, a anulação afetou o próprio conjunto do INSS e a seleção de 112 itens informou 111 disponíveis. Repeti com a anulação em outra edição, em transação revertida.

**NOT RUN** — revisão humana independente e conferência de direitos por item, leitor de tela, zoom nativo, dispositivos físicos, carga de referência, restauração de backup operacional, entrega de e-mail, infraestrutura de destino e CI remoto. A restauração do acervo mede a importação dos lotes versionados. A auditoria alterou somente a documentação. A prévia foi verificada sem deploy.
