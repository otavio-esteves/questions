# Reauditoria do Questions após as correções de 20/12/2026

A revisão cobre os cinco achados da auditoria anterior na árvore de trabalho sobre `29db879`. Os ensaios usaram bancos PostgreSQL 18.6 separados e dados fictícios. A revisão incluiu a migração operacional, a instalação pelo novo lockfile e os percursos afetados. [Auditoria anterior](AUDITORIA_2026-12-20.md)

Os cinco achados ficaram corrigidos nos cenários verificados. A matriz final incluiu PHP 8.4 e 8.5 e confirmou a correção da precisão dos horários de nova tentativa, identificada durante a reauditoria.

## Verificação dos achados

| Achado | Resultado da reauditoria |
|---|---|
| Dependências de runtime | **PASS.** `composer audit --locked` retornou zero avisos. A resolução alterou 22 pacotes, levou Guzzle a 8.8.1 e `guzzlehttp/psr7` a 3.7.0 e alinhou os componentes Symfony que seguiam as séries 7.4 e 8.0 à série 7.4 LTS. Laravel 13.46.0, Fortify 1.45.0 e Livewire 4.4.12 mantiveram suas versões. [Lockfile](../composer.lock) · [Versões mantidas do Symfony](https://symfony.com/releases) |
| Retomada de exclusões | **PASS.** O teste com 101 pedidos confirmou que os primeiros 100 voltam a ficar disponíveis após a janela de uma hora e que a próxima execução imediata encaminha o 101º. Um ensaio com a fila `database` confirmou 100 e depois 101 jobs pendentes enquanto o worker estava parado. Depois de iniciar o worker, os 101 pedidos foram concluídos. [Comando](../app/Console/Commands/ResumePrivacyRequests.php) · [Teste](../tests/Feature/AccountPrivacyTest.php) |
| Expiração de simulados | **PASS.** Com falha de gravação nos 100 simulados mais antigos, a execução seguinte fechou o 101º. Após liberar as reservas e remover a falha simulada, o comando concluiu os 100 anteriores. A repetição manteve 101 tentativas e 101 resultados. [Comando](../app/Console/Commands/ExpireExams.php) · [Teste](../tests/Feature/ExamTest.php) |
| Opções de prova no catálogo do ENEM | **PASS.** O catálogo da trilha oferece edições do ENEM. Uma prova de outra série voltou a aparecer ao abrir o catálogo sem o filtro de série. A consulta do acervo, a contagem e a escolha de itens mantêm o recorte. [Controller](../app/Http/Controllers/Catalog/CatalogController.php) · [Teste](../tests/Feature/CatalogTest.php) |
| Cursor de retomada no simulado | **PASS.** A navegação ativa atualiza a posição de retomada. O teste de integração conferiu recarga, posição fora dos limites, ausência de tentativa ou resposta gravada por navegação e preservação do cursor ao percorrer a correção. [Domínio](../app/Actions/Exam/ExamSession.php) · [Livewire](../app/Livewire/ExamRoom.php) · [Teste](../tests/Feature/ExamTest.php) |

### Reservas e concorrência

Os dois comandos reservam itens elegíveis em transações curtas com `FOR UPDATE SKIP LOCKED`, e liberam esses bloqueios antes de enfileirar ou finalizar. A próxima execução ordena pelo momento em que cada item voltou a ficar disponível. Uma interrupção após reservar pode adiar o processamento até o vencimento da reserva, de uma hora para exclusões e cinco minutos para simulados. O fechamento de simulado mantém a decisão de prazo após os bloqueios de negócio. [Migração](../database/migrations/2026_12_20_000100_schedule_erasure_and_exam_retries.php) · [Operação](09_SEGURANCA_PRIVACIDADE_OPERACAO.md#controles-confirmados-nesta-rodada)

Na primeira rodada integral em PHP 8.4, o teste de reprocessamento encontrou apenas um resultado onde aguardava 101. A coluna de nova tentativa havia sido criada com precisão de segundos. O arredondamento podia colocar uma data de retomada recém-atualizada uma fração de segundo à frente da consulta. A migração passou a preservar microssegundos nos dois campos novos. A regressão grava um instante fracionário e confere a precisão antes de reprocessar os simulados. [Migração](../database/migrations/2026_12_20_000100_schedule_erasure_and_exam_retries.php) · [Regressão](../tests/Feature/ExamTest.php)

## Evidências

| Estado | Verificação |
|---|---|
| PASS | Matriz final do Pest e Livewire em PostgreSQL 18.6 com PHP 8.4.28 e 8.5.13. Em cada versão, os dois grupos complementares executaram os 117 testes da suíte e 1.513 asserções, sem duplicação de casos ou falhas. |
| PASS | Rodada focada em PHP 8.5.13 com cinco testes e 57 asserções. |
| PASS | Fila real no PostgreSQL e `php artisan queue:work database --stop-when-empty --tries=1` com 101 pedidos fictícios. Aplicação, rollback isolado da última migração e reaplicação passaram. |
| PASS | `sh docker/setup.sh` em cópia limpa e resposta HTTP no catálogo. A primeira inicialização encontrou o pool de redes Docker do host esgotado. A repetição passou após encerrar a rede de um ensaio já concluído. |
| PASS | `composer validate --strict`, `composer check-platform-reqs`, `composer audit --locked`, Pint, Larastan, Actionlint e `docker compose config --quiet`. |
| PASS | `npm ci`, build Vite e `npm audit`, com zero avisos. Gitleaks não encontrou segredos no diff de código examinado. |
| PASS | Playwright com Axe em Chromium e Firefox a 320 e 1.280 CSS px. O roteiro usa o mapa, recarrega na questão visitada, navega pela seta e confere a posição novamente. |
| PASS | As 126 verificações auxiliares de conteúdo passaram, incluindo a paridade com PHP. |
| NOT RUN | Validação de direitos, atribuição e parecer humano do acervo privado. Avaliação manual com leitor de tela e dispositivo físico, carga de referência, restauração de backup, deploy e verificações de operação no destino. |

## Condições de lançamento

O inventário de piloto continua precisando comprovar direitos e parecer independente por hash para o acervo que será servido, inclusive para revisões oficiais publicadas diretamente em uma base local. A validação de infraestrutura e acessibilidade manual segue no checklist. [Checklist de lançamento](16_CHECKLIST_DE_LANCAMENTO.md)
