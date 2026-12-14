# Auditoria técnica do Questions

14/12/2026 · Base Git `c48f27d` com as alterações locais de interface e estudo presentes no início da auditoria. O escopo cobre o P0. Os testes usaram uma cópia de trabalho, bancos PostgreSQL descartáveis e contas fictícias. O código da aplicação foi avaliado sem alterações.

As seis correções posteriores e os resultados de sua validação estão no [registro de progresso](DECISOES_E_PROGRESSO.md#correções-dos-achados-da-auditoria-técnica).

## Parecer

O laboratório tem os percursos centrais funcionando. A rodada encontrou falhas de retenção operacional, lacunas na exportação e divergências no treino, no simulado e no catálogo que a suíte regular deixa passar. O piloto com pessoas reais continua condicionado à correção dos pontos críticos, à aprovação do acervo e à validação do ambiente de destino. [Requisitos](03_REQUISITOS.md) · [Checklist de lançamento](16_CHECKLIST_DE_LANCAMENTO.md)

## Achados confirmados

| Prioridade | Área | Evidência e impacto | Aceite da correção |
|---|---|---|---|
| Alta | Limpeza de privacidade · FR18/NFR06 | A falha de exclusão de um único arquivo expirado encerra `questions:resume-privacy` antes da exportação seguinte e de todo o expurgo de visitantes. Uma falha persistente no primeiro arquivo mantém os registros seguintes e pode ultrapassar os sete dias de retenção dos visitantes. O cenário foi confirmado em PostgreSQL com dois registros de exportação, um visitante expirado e uma falha de armazenamento simulada para o primeiro arquivo. [Comando](../app/Console/Commands/ResumePrivacyRequests.php#L33) · [Limite de retenção](13_CONTRATOS_E_ESTADOS.md#3-estados-de-estudo) | Processar os demais registros e visitantes quando um arquivo falhar. Sinalizar a falha parcial de forma observável, manter a entrada recuperável e testar a execução seguinte. |
| Alta | Exportação · FR18 | Um simulado ativo guardou a alternativa selecionada e a marca de revisão no banco. O JSON do titular ofereceu uma lista de tentativas vazia e omitiu a seleção persistida. Por inspeção, o exportador também omite as sessões, os itens e os resultados agregados que já estão armazenados. O aceite de exportação dos dados de estudo precisa especificar e cobrir esses registros próprios. [Exportador](../app/Jobs/ExportStudyData.php#L66) · [Requisito](03_REQUISITOS.md) | Definir os campos exportáveis no inventário, incluir o que se aplica ao titular e manter a projeção livre de gabaritos, segredos e dados de terceiros. Exercitar um simulado ativo e um concluído. |
| Alta | Variedade de treino · Q-007 | Com duas questões elegíveis, concluir um treino de uma questão e iniciar outro com os mesmos filtros selecionou novamente a mais recente. A seleção usa o ID da revisão em ordem decrescente, sem considerar o estudo anterior. A regra pedagógica pede uma questão diferente do mesmo objetivo antes da repetição. [Seleção](../app/Actions/Practice/StartStudySession.php#L56) · [Regra pedagógica](02_BASE_PEDAGOGICA.md#modos) | Priorizar questões diferentes dentro do recorte para conta e visitante. Sinalizar quando não houver questão inédita e manter a ação de praticar uma questão específica. |
| Média | Questão inválida tratada como branco no simulado · FR09/FR10 | Com uma resposta salva e a outra questão anulada, o mapa mostrou “1 em branco” e a finalização pediu confirmação. O resultado computou um acerto, zero brancos e um item inválido. A nota usa a classificação correta. A contagem prévia e a confirmação usam apenas a ausência de seleção. [Finalização](../app/Actions/Exam/ExamSession.php#L168) · [Contagem e aviso](../resources/views/livewire/exam-room.blade.php#L64) | Mostrar itens indisponíveis como estado próprio no mapa e pedir confirmação somente por brancos válidos. Cobrir retirada e anulação enquanto o simulado estiver aberto. |
| Média | Paginação do catálogo · FR01 | Ao abrir a página 2 de um filtro com dois resultados, a tela exibiu “2 questões disponíveis” junto de “Nenhuma questão disponível com esses filtros”. O ramo vazio elimina também a navegação de retorno. Uma URL compartilhada pode chegar nesse estado quando o acervo encolhe. [Catálogo](../resources/views/catalog/index.blade.php#L105) | Redirecionar para uma página válida ou oferecer retorno dentro do mesmo filtro. Cobrir redução do total após retirada e preservar busca e filtros. |
| Baixa | Retorno da denúncia contextual · FR16/FR19 | No Chrome a 390 CSS px, denunciar a questão 2 da correção e acionar “Voltar à sessão” abriu o resumo do simulado. O link de retorno e o redirecionamento após envio carregam o ID da sessão, sem a posição nem o estado de correção. [Controller](../app/Http/Controllers/Catalog/QuestionReportController.php#L42) | Retomar a correção autorizada na mesma questão e restaurar o foco em um ponto previsível. A posição continua sujeita à autorização da sessão e à disponibilidade da revisão. [Ordem do foco, W3C](https://www.w3.org/WAI/WCAG22/Understanding/focus-order.html) |

## Cobertura da revisão

| Área | Evidência desta rodada e limite |
|---|---|
| Arquitetura, autenticação e segurança | As operações inspecionadas resolvem o ator no servidor e usam Actions do domínio. Os testes cobriram autenticação, limites, CSRF por HTTP, ownership e projeções de estudo nos cenários executados. Composer e npm retornaram zero avisos conhecidos para as versões auditadas. |
| PostgreSQL, histórico e publicação | A suíte do projeto inclui locks pós-espera, operações idempotentes, publicação por hash, autoria independente com atores de teste, preservação da revisão fixada, retirada e reautorização de mídia. A aprovação de um acervo real segue no checklist. |
| Privacidade e operação | Foram revistos pedido, processamento, download, limpeza, armazenamento de exportação e reexecução após restauração. A injeção de falha foi restrita ao expurgo local. O backup, a cópia externa, os alertas, o HTTPS e o e-mail de destino continuam pendentes de verificação nesta rodada. |
| Desempenho | Com 10.007 questões e 100.000 tentativas sintéticas, `EXPLAIN (ANALYZE, BUFFERS)` mostrou varredura sequencial das 10.007 revisões na contagem sem filtro de taxonomia. Em duas observações com páginas do PostgreSQL em cache, o termo ausente levou 45,3 ms e o termo presente em 9.970 questões levou 70,0 ms no passo SQL. O p95 HTTP da busca nova segue pendente. [Predicado de busca](../app/Actions/Catalog/ListEligibleQuestions.php#L43) · [Fixture](../tooling/benchmark/fixture.sql) |
| Interface e acessibilidade | Playwright e Axe exercitaram os estados selecionados a 320 e 1.280 CSS px. A avaliação com leitor de tela, zoom nativo, dispositivo físico e estudantes segue pendente. |
| Conteúdo e pedagogia | Os vetores do contrato 1.1 e a paridade PHP/Python passaram. A independência humana, os direitos e a qualidade pedagógica do acervo real dependem da revisão de lançamento. |

## Verificações

| Estado | Comando ou percurso | Resultado |
|---|---|---|
| PASS | `php artisan test --compact` · PHP 8.5.13 / PostgreSQL 18.6 | 97 testes, 1.191 asserções. |
| PASS após ajuste de ambiente | Suíte completa do projeto em PHP 8.4.28 / PostgreSQL 18.6 e `composer check-platform-reqs --lock` | 97 testes, 1.191 asserções. A primeira imagem não tinha GD e registrou quatro falhas de mídia e concorrência. A repetição com GD passou em todos os casos e satisfez o lockfile. |
| FAIL no aceite | Sondagens adicionais com Pest, PostgreSQL 18.6 e Chrome | Cinco sondagens, com 23 asserções, confirmaram as divergências registradas. A sexta confirmou a perda de posição no retorno da denúncia a 390 CSS px. |
| PASS | `npm run test:browser` · Playwright 1.58.2 | Chrome 159.0.8154.58 e Firefox 146.0.1 a 320 e 1.280 CSS px, com Axe em estados selecionados. |
| PASS | `composer validate --strict`, `composer check-platform-reqs`, `composer lint`, `composer types`, `actionlint` e `git diff --check` | Validação dos manifestos e da plataforma, Pint em 162 arquivos, Larastan em 132 arquivos, workflow e diff. A primeira inicialização de testes e da análise estática foi bloqueada pelo guard de banco. A repetição usou o alias permitido em rede descartável. |
| PASS | `npm run build` em Node 24.21.0, `composer audit --locked` e `npm audit` | Build Vite e zero avisos conhecidos nas auditorias. |
| PASS | `python -m unittest discover -s tooling/tests` | 126 testes auxiliares, incluindo os cinco vetores de paridade executados com PHP em contêiner. |
| Medido | `EXPLAIN (ANALYZE, BUFFERS)` após aplicar `tooling/benchmark/fixture.sql` | Duas observações SQL da contagem para busca textual, com termo ausente e frequente. |
| NOT RUN | Carga HTTP de referência, recuperação integral, CI remoto desta árvore, WebKit, avaliação manual de acessibilidade e infraestrutura de destino | As evidências históricas documentadas referem-se às respectivas revisões e condições. |

O primeiro incremento sugerido é isolar a falha de um arquivo no expurgo e garantir que o PostgreSQL avance com o restante do lote. A mesma rodada deve verificar a retenção, a retomada e o código de retorno. O próximo corte do P0 cobre a exportação dos dados de estudo e a variedade do treino. [Backlog P0](14_BACKLOG_EXECUTAVEL.md)
