# Auditoria do Questions em 26/12/2026

**Parecer.** Manter o P0 em validação. A revisão `9fe4cd82ee89fba125de2036ba30879e033c2995` passou nas suítes regulares. A auditoria identificou uma falha de retomada na prévia local, dois problemas nos registros de estudo e dois avisos de dependência que interrompem a verificação do CI. A prioridade é preservar o acesso do visitante durante o prazo informado.

Usei uma cópia do Git, instalações pelos lockfiles, bancos PostgreSQL descartáveis e conteúdo fictício. As sondagens adicionais foram executadas na cópia. A configuração da prévia reproduz o comportamento do código com o tempo padrão de sessão. A configuração do serviço público ficou fora do escopo. [Backlog](14_BACKLOG_EXECUTAVEL.md) · [Critérios de lançamento](16_CHECKLIST_DE_LANCAMENTO.md)

| Prioridade | Resultado | Evidência | Fatias |
|---|---|---|---|
| Alta | FAIL | Visitante perde acesso a um simulado ativo após 121 minutos de inatividade na configuração padrão | Q-009, Q-010 |
| Média | FAIL | O histórico e o desempenho atribuem respostas ao dia errado nas transições de horário de verão | Q-008, Q-013 |
| Média | FAIL | O Composer aponta dois avisos no Carbon e retorna código 1 | Q-015 |
| Média | FAIL | Histórico, favoritos e caderno de erros oferecem treino recusado pelo catálogo | Q-008 |

## 1. A sessão HTTP pode expirar antes do prazo de retomada

Em `APP_ENV=preview`, com autorização fictícia, sessão em PostgreSQL e duração padrão, abri um simulado de 330 minutos em Chromium. O cookie tinha validade de 120 minutos. A tela de configuração informava a data de retomada sete dias à frente. Salvei a primeira resposta, voltei à lista e retomei na posição 2 de 3.

Para simular 121 minutos de inatividade, retrocedi o campo `sessions.last_activity` do visitante em 7.260 segundos no banco isolado. Mantive o cookie no navegador. O mesmo endereço retornou HTTP 404 e a lista apresentou zero simulados para retomar. O PostgreSQL ainda registrava o visitante válido, o simulado ativo e o prazo de prova no futuro. Um ensaio separado com expiração simulada do cookie produziu o mesmo resultado.

O navegador depende de um token guardado na sessão HTTP para recuperar a identidade de visitante. A criação do simulado limita o cronômetro pela validade dessa identidade. A sessão HTTP tem seu próprio prazo de inatividade. O relógio do simulado pode continuar enquanto a identidade fica inacessível ao navegador. [Configuração](../config/session.php#L35) · [Exemplo](../.env.example#L18) · [Identidade](../app/Http/StudyActorFromRequest.php#L33) · [Prazo](../app/Actions/Practice/StartStudySession.php#L144) · [Mensagem](../resources/views/exam/index.blade.php#L41)

**Aceite.** Alinhar o prazo informado e a retomada à validade efetiva do vínculo com o navegador. Testar 121 minutos de inatividade, o limite do cronômetro e o fim dos sete dias, com e sem cronômetro. Preservar o isolamento entre visitantes e a duração das sessões autenticadas. Conferir a configuração efetiva do destino antes de avaliar o impacto externo. [Contrato](13_CONTRATOS_E_ESTADOS.md#L42)

## 2. O último dia do filtro pode perder ou incluir uma hora

Usei uma conta fictícia em `America/New_York` e uma tentativa por cenário, com o horário fixado pela fixture `reviewEvent`. Consultei `/historico` e `/desempenho` com `from` e `through` iguais. Os dois endpoints retornaram as mesmas contagens incorretas. Um dia comum passou nos dois controles de inclusão e exclusão.

| Dia consultado | Instante UTC | Hora local da tentativa | Esperado | Observado em cada tela |
|---|---|---|---:|---:|
| 08/03/2026 | 09/03 04:30 | 09/03 00:30 | 0 | 1 |
| 01/11/2026 | 02/11 04:30 | 01/11 23:30 | 1 | 0 |

As duas consultas convertem a meia-noite do último dia para UTC e depois acrescentam 24 horas. O primeiro dia da tabela dura 23 horas locais e o segundo dura 25. Isso também afeta a primeira resposta registrada quando ela cai na hora excedente ou omitida. [Histórico](../app/Actions/Study/PersonalStudyRecords.php#L49) · [Desempenho](../app/Actions/Study/StudyPerformance.php#L24) · [Critério pedagógico](02_BASE_PEDAGOGICA.md#L52)

**Aceite.** Calcular o início do dia seguinte no fuso da conta antes de converter para UTC. Usar o mesmo limite exclusivo nas duas consultas. Testar os dois casos e a meia-noite exata, mantendo a seleção da primeira tentativa global antes do filtro de período.

## 3. O CI encontra avisos no Carbon

O `composer audit --locked` retornou código 1 para `nesbot/carbon` 3.15.2. Os avisos tratam de custo quadrático de CPU em `Carbon::translateTimeString()` e `CarbonInterval::createFromFormat()`. O Composer classificou os avisos como média e baixa severidade, respectivamente. A busca em `app/` encontrou chamadas de parsing de datas, sem chamadas diretas aos dois métodos citados. A exposição pelos caminhos indiretos ficou por verificar. [GHSA-5cvh-686p-h46c](https://github.com/CarbonPHP/carbon/security/advisories/GHSA-5cvh-686p-h46c) · [GHSA-3hfg-7jjg-93f8](https://github.com/CarbonPHP/carbon/security/advisories/GHSA-3hfg-7jjg-93f8)

O fluxo em PHP 8.5 executa o audit antes do Pest e do Playwright. A mesma resposta da base de avisos interrompe essa etapa. Executei os demais checks separadamente. A simulação `composer update nesbot/carbon --dry-run --no-scripts` resolveu somente a atualização para 3.17.0, fora do intervalo afetado. [Lockfile](../composer.lock) · [CI](../.github/workflows/ci.yml#L74)

**Aceite.** Atualizar a resolução em uma etapa própria e repetir as verificações de dependências, as duas versões de PHP e os casos de datas, prazos e agenda. A simulação preservou os lockfiles auditados.

## 4. Três telas oferecem uma ação indisponível

Com uma questão original fictícia já respondida com “Não sei” e favoritada, ativei `questions.official_catalog_only` e mantive o acervo local desativado. O catálogo excluiu a questão. Histórico, favoritos e caderno de erros continuaram oferecendo o botão de prática. O POST para `/treino` com o mesmo identificador retornou erro de validação em `practice` e a contagem de sessões permaneceu em uma.

O início do treino aplica a elegibilidade do catálogo. As consultas de histórico e erros usam uma condição própria para `can_practice`. Favoritos decide pelo texto disponível. A configuração padrão de `local` com acervo local desativado também usa o filtro de provas oficiais. [Configuração](../config/questions.php#L12) · [Elegibilidade](../app/Models/QuestionRevision.php#L64) · [Registros](../app/Actions/Study/PersonalStudyRecords.php#L18) · [Favoritos](../resources/views/study/bookmarks.blade.php#L14)

**Aceite.** Calcular a possibilidade de iniciar treino com a mesma regra de elegibilidade da revisão atual nas três telas. Preservar a leitura histórica autorizada e a opção de remover o favorito. Verificar a alternância do acervo local e a substituição da revisão.

## Revalidação da auditoria anterior

Os testes regulares passaram nos cinco casos de 25/12. O prazo de identidade e o prazo de inatividade HTTP são limites distintos. [Auditoria anterior](AUDITORIA_ARVORE_2026-12-25.md)

| Caso | Evidência |
|---|---|
| Troca de autorização | O reenvio preserva uma única tentativa. A correção e a mídia do lote anterior ficam indisponíveis. A nota original permanece. [Treino](../tests/Feature/EditorialMediaTest.php#L23) · [Simulado](../tests/Feature/ExamTest.php#L32) |
| Prazo do visitante | Rejeição do cronômetro maior que o tempo restante, limite exclusivo e opção sem cronômetro. [Pest](../tests/Feature/ExamTest.php#L73) |
| Denúncia no INSS | Posições 99, 100 e 112 aceitas. Posição 113 e outro titular recebem 404. [Pest](../tests/Feature/QuestionImportTest.php#L434) |
| Dias do ENEM | Seleção dos dias, idioma e troca de filtros. [Pest](../tests/Feature/QuestionImportTest.php#L368) |
| Caderno tipo 2 | Busca preserva o tipo e o simulado segue a ordem 15, 4, 1. Repeti as duas primeiras posições em Chromium na prévia fictícia. [Pest](../tests/Feature/CatalogTest.php#L68) |

## Verificações executadas

| Comando ou cenário | Resultado |
|---|---|
| `composer install`, `composer validate --strict`, `composer check-platform-reqs --lock`, `npm ci`, `npm run build` | PASS. Instalação limpa com PHP 8.5.14, Node 24.24.0 e Vite 8.4.2. A verificação de plataforma também passou em PHP 8.4.29. |
| `composer lint` e `composer types` | PASS. Pint 1.32.3 em 177 arquivos. PHPStan 2.4.0 e Larastan 3.16.0 em 147 arquivos. |
| `php artisan test --compact --no-ansi` | PASS em PHP 8.5.14 e 8.4.29. Cada rodada teve 137 testes e 1.873 asserções, com PostgreSQL 18.7 isolado, Laravel 13.46.0, Livewire 4.4.12 e Pest 4.7.8. |
| `npm run test:browser` e `QUESTIONS_BROWSER=firefox npm run test:browser` | PASS em Chromium e Firefox, Playwright 1.58.2 e Axe, a 320 e 1.280 CSS px. Repeti o Chromium em base separada com os 67 itens do seeder após a primeira rodada coincidir com a importação de três itens de teste. |
| `composer audit --locked` e `npm audit` | FAIL no Composer, dois avisos. PASS no npm, zero avisos. |
| `python -m unittest discover -s tooling/tests` | PASS em 121 verificações. Cinco casos de paridade ficaram em SKIP no contêiner Python. Executei os cinco vetores separadamente com `php tooling/canonical.php` e comparei bytes e hashes com os valores esperados. PASS em 5/5. |
| `vendor/bin/pest --filter=AuditProbeTest --colors=never` | Sondagens temporárias com 4 testes aprovados e 2 falhas de data. Uma das quatro verificações confirmou a recusa do treino depois de identificar os três botões. O critério de consistência da interface fica em FAIL. |
| `pg_dump -Fc`, `pg_restore --exit-on-error` e recuperação de 09 | PASS no laboratório. O dump levou 0,26 s e o restore 0,50 s. Após o backup, excluí a conta fictícia, retirei uma questão e uma imagem e removi o texto de uma denúncia. A restauração recuperou o estado anterior. A reaplicação dos quatro registros privados eliminou a conta e sua exportação, reduziu as tentativas de 20 para 8, preservou o hash da imagem e restabeleceu as restrições. A revogação deixou zero sessões. Uma segunda reaplicação manteve uma única retirada da questão. |

## Carga HTTP local

**PASS** em `tooling/benchmark/study.cjs 20 300`. A fixture preparou 10.007 questões e 100.000 tentativas. O roteiro aqueceu o catálogo, executou 20 usuários por 300 segundos e concluiu as iterações iniciadas. Foram 199 submissões aceitas e zero erros. O PostgreSQL confirmou 100.199 tentativas em 100.199 itens distintos, com 2.199 sessões finalizadas. As leituras ficaram abaixo de 500 ms no p95 e a submissão abaixo de 800 ms. [Metas](09_SEGURANCA_PRIVACIDADE_OPERACAO.md#orçamento-de-desempenho-hipótese-a-testar) · [Roteiro](../tooling/benchmark/study.cjs)

O host tinha um Intel Core i7-3770, oito CPUs lógicas e 15,5 GiB de RAM. O servidor HTTP de laboratório usou PHP 8.5.14, cinco workers, OPcache CLI e `php artisan optimize`, com limite de 2 vCPU e 4 GiB. O PostgreSQL 18.7 usou 2 vCPU e 2 GiB, com armazenamento temporário em memória. O cliente Node 24.24.0 acessou o servidor por loopback. Cada operação teve 199 amostras. Os valores abaixo estão em milissegundos.

| Operação | p50 | p95 | p99 |
|---|---:|---:|---:|
| catalog | 116,0 | 147,9 | 169,7 |
| start | 113,4 | 143,6 | 158,4 |
| prompt | 74,0 | 101,8 | 154,1 |
| submit | 109,8 | 140,6 | 151,8 |
| finish | 83,9 | 107,5 | 115,4 |
| performance | 86,1 | 108,0 | 116,6 |
| history | 81,7 | 106,5 | 117,3 |

**Ajustes do laboratório.** As duas primeiras tentativas de carga pararam antes da medição. O servidor iniciou fora de `public` e o manifesto do Vite ficou um nível acima do destino. Corrigi o diretório de execução e a cópia de `public/build`. A base ainda tinha exatamente 100.000 tentativas antes da rodada válida. Na auditoria de dependências, repeti a consulta ao Packagist em um contêiner com rede externa após a falha de DNS na rede isolada.

**NOT RUN.** CI remoto, verificação da prévia pública, acervo real, direitos, pareceres humanos, governança, leitor de tela, zoom nativo, dispositivos físicos, e-mail externo, restauração integral da infraestrutura e medição de RPO/RTO no destino. O ensaio de restauração usou uma base pequena e registros privados do laboratório. [Procedimento](09_SEGURANCA_PRIVACIDADE_OPERACAO.md#procedimento-de-operação-e-restauração)
