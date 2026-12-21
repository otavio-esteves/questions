# Auditoria do Questions em `29db879`

14/12/2026 · Escopo P0. A revisão usou a árvore versionada, contas fictícias e bancos PostgreSQL 18.6 descartáveis. O acervo local, os serviços existentes e os dados de desenvolvimento ficaram fora do ensaio.

As correções e sua validação estão no [registro de progresso](DECISOES_E_PROGRESSO.md#correções-da-auditoria-de-29db879-e-ambiente-docker).

## Parecer

O laboratório tem cobertura automatizada de conta, catálogo, treino, simulado, editorial, privacidade e concorrência. Há divergências reproduzíveis nos fluxos de revisão, seleção de questões, importação e limpeza de exportações. O beta público também depende de evidência de direitos e revisão independente do acervo, avaliação manual de acessibilidade, governança de dados e validação da infraestrutura de destino. [Requisitos P0](03_REQUISITOS.md) · [Checklist de lançamento](16_CHECKLIST_DE_LANCAMENTO.md)

## Achados confirmados

| Prioridade | Achado e impacto | Critério de correção |
|---|---|---|
| Alta · FR18 | **Uma sequência de falhas pode bloquear o expurgo de outras exportações.** O comando seleciona sempre os primeiros 100 arquivos expirados. Em duas execuções com 100 falhas persistentes simuladas no armazenamento, o 101º arquivo ficou fora das duas rodadas. O expurgo de visitantes prosseguiu. | Reservar capacidade para itens ainda não tentados e reagendar falhas com atraso limitado. Em teste com 101 registros e falhas persistentes nos primeiros 100, o último deve ser processado. [Comando](../app/Console/Commands/ResumePrivacyRequests.php#L35) |
| Média · FR11 | **A agenda oferece uma revisão que a pessoa não consegue iniciar.** Uma ficha vencida de questão autoral publicada aparece na fila, mas iniciar a revisão retorna erro de indisponibilidade quando `official_catalog_only` está ativo, como na configuração padrão fora dos testes. Essas fichas também podem ocupar as dez vagas que antecedem a seleção do lote. | Usar o mesmo critério efetivo para contar, exibir e selecionar fichas ou explicitar no contrato que a revisão tem elegibilidade própria. Cobrir a fila com fichas oficiais e autorais. [Fila](../app/Actions/Review/ReviewAgenda.php#L58) · [Início](../app/Actions/Practice/StartStudySession.php#L37) · [Configuração](../config/questions.php#L6) |
| Média · FR01/FR03 | **ENEM por área inclui questões de outras provas oficiais.** A opção Matemática usa só a área da taxonomia. A atividade anunciou uma questão de um concurso fictício e o treino a serviu sob o título ENEM. As opções por edição já usam o nome da prova. | Aplicar a identificação do ENEM junto com a área na contagem e nos fluxos que partem da trilha. Cobrir duas provas com a mesma área. [Trilhas](../app/Study/StudyPaths.php#L28) · [Atividade](../app/Http/Controllers/Study/StudySelectionController.php#L83) |
| Média · FR14/FR15 | **A simulação de importação anuncia publicação que o comando real recusa.** No PostgreSQL, uma revisão 2 rotulada como editorial, mas com enunciado diferente, retornou `publicaria` em `--dry-run --publish`. A execução retornou `publicacao_recusada` e manteve só a revisão anterior. | Validar no planejamento as regras de publicação que podem ser decididas sem persistir o lote. Fazer o erro indicar o item e a regra contrariada. [Simulação](../app/Actions/Editorial/ImportQuestionBatch.php#L166) · [Regra de revisão](../app/Editorial/EditorialRevision.php#L118) |

### Publicação para piloto

O README e o fluxo de conteúdo preveem publicação direta via CLI para lotes com direitos verificados. O teste de importação confirma que essa operação publica sem parecer mesmo com a opção de conteúdo local desligada. O checklist de piloto exige revisão humana independente por item. A aplicação pode registrar o operador e a revisão publicada, enquanto a comprovação da independência para lotes diretos depende hoje do processo de lançamento. A inclusão direta de questões oficiais na instância local é uma decisão registrada do mantenedor. [README](../README.md#L80) · [Fluxo de conteúdo](06_PADRAO_DE_CONTEUDO.md#workflow) · [Teste](../tests/Feature/QuestionImportTest.php#L64) · [Checklist](16_CHECKLIST_DE_LANCAMENTO.md)

## Evidências e limites

| Estado | Verificação |
|---|---|
| PASS | `php artisan test --compact` no PostgreSQL 18.6 com PHP 8.5.13 e PHP 8.4.28, com 109 testes e 1.422 asserções em cada versão. A suíte inclui concorrência real, revogação de conta, autorização de mídia e resultado de simulado com 80 questões. |
| FAIL nos quatro comportamentos esperados | Quatro sondagens temporárias com Pest e PostgreSQL confirmaram os achados em 24 asserções. As sondagens foram escritas para observar o comportamento atual e executadas na cópia descartável. |
| PASS | `composer lint`, `composer types`, `composer validate --strict`, `composer check-platform-reqs`, validação de instalação pelo lockfile com `composer install --dry-run`, `npm ci`, `npm run build` em Node 24.20.0 e `actionlint`. |
| PASS | `npm run test:browser` e `QUESTIONS_BROWSER=firefox npm run test:browser`. Chromium e Firefox a 320 e 1.280 CSS px, com Axe, teclado, foco e reflow nos estados exercitados. |
| PASS | `python -m unittest discover -s tooling/tests`, 126 verificações auxiliares, incluindo cinco vetores de paridade com PHP. |
| PASS | `composer audit --locked` e `npm audit` retornaram zero avisos conhecidos. Gitleaks 8.30.1 retornou quatro alertas já registrados, todos triados como falsos positivos. Eram dois checksums e um trecho documental repetido no diff histórico. [Triagem anterior](AUDITORIA_DO_PROJETO.md#verificações-da-publicação-de-referência) |
| NOT RUN | Leitor de tela manual, zoom e dispositivo físico, carga de referência, restauração, deploy e verificações de HTTPS, e-mail, fila e monitoramento no ambiente de destino. A rodada também não verificou direitos, pareceres ou qualidade pedagógica do acervo privado. |
