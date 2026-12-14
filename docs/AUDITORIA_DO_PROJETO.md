# Auditoria por área do Questions

[Auditoria técnica de 14/12/2026](AUDITORIA_TECNICA_2026-12-14.md) da árvore com as alterações locais de interface e estudo, com achados, critérios de correção e verificações executadas.

**Referência de 13/12/2026.** A linha de base é `44e7659`. As notas atuais correspondem à revisão de código `5910982` e às evidências do laboratório e do CI. [Histórico da revisão](DECISOES_E_PROGRESSO.md#reavaliação-das-16-áreas-do-p0)

**Parecer de lançamento.** O projeto segue em desenvolvimento, com o laboratório local disponível. A abertura do beta depende da avaliação manual de acessibilidade, dos direitos e da revisão do acervo, da governança e da validação do ambiente de destino. [Requisitos P0](03_REQUISITOS.md) · [Checklist de lançamento](16_CHECKLIST_DE_LANCAMENTO.md)

## Como ler as notas

| Nota | Significado |
|---:|---|
| 5 | A área atende aos critérios avaliados e tem evidência suficiente para seu escopo. |
| 4 | A implementação é sólida no laboratório. Faltam cenários ou evidências específicas de lançamento. |
| 3 | A área funciona, com uma lacuna técnica ou de validação relevante para o P0. |
| 2 | Há infraestrutura ou processo inicial. Uma condição essencial continua pendente. |
| 1 | A área está na especificação, com pouca implementação verificável. |
| 0 | A área está ausente do escopo avaliado. |

As notas são um parecer técnico fundamentado no código, nos testes e nos ensaios registrados. Cada área tem critérios próprios. Os bloqueios de lançamento são avaliados individualmente.

## Qualificação por área

Notas de referência correspondem ao estado de `44e7659`. As notas atuais consideram a cobertura da aplicação e as verificações da rodada descritas abaixo. As condições do beta têm registro próprio. [Matriz T01–T20](10_TESTES_E_QUALIDADE.md#rastreabilidade-da-reavaliação-do-p0) · [Checklist](16_CHECKLIST_DE_LANCAMENTO.md)

| Área | Anterior | Atual | Critérios cumpridos, regressão e evidência faltante |
|---|---:|---:|---|
| Arquitetura e manutenção | 4 | 5 | NFR11/T15. Controllers e Livewire compartilham Actions. A identidade HTTP fica no adaptador, a agenda calcula intervalos sem banco e a atualização de fuso tem Action testável sem Livewire. Persistência Eloquent e erros do Laravel seguem no monólito P0. [Arquitetura](04_ARQUITETURA.md) · [Identidade HTTP](../app/Http/StudyActorFromRequest.php) · [Regra e fronteiras](../tests/Unit/ReviewScheduleTest.php) |
| PostgreSQL, histórico e concorrência | 4 | 4 | NFR02/T06/T07/T09/T17/T20. Locks preservam ordem de save/finalize, decisão pós-espera, histórico original, retirada, sequência de revisão e bloqueio de conta. Os testes usam processos independentes e comprovam a espera no banco. A matriz remota passou em PHP 8.4 e 8.5. Falta tornar recorrente o ensaio da migração com dados históricos em volume. [Contrato](13_CONTRATOS_E_ESTADOS.md#6-ordem-de-locks-e-isolamento) · [Corridas](../tests/Feature/PostgresConcurrencyTest.php) |
| Contas e autenticação | 4 | 4 | FR02/T02/T12. Fortify usa a mesma exclusão mútua da revogação para token, verificação, login e MFA. O teste comprova que o cookie/sessão tardia não devolve o acesso. Faltam entrega e revogação no destino. [Fortify](../app/Http/Middleware/LockFortifyAccount.php) · [Sessões](../app/Http/ActiveAccountSessionHandler.php) · [Credenciais revogadas](../tests/Feature/AccountPrivacyTest.php) |
| Segurança da aplicação e dependências | 3 | 4 | NFR01/T02/T03/T11/T16. Criação de treino limitada por sessão e IP ou conta verificada. CSRF verificado por HTTP, CSP exercitada no navegador, mídia e replays reautorizados, no-store nas respostas privadas e lockfiles auditados. Faltam proxy e cache de destino, MFA administrativo exposto e verificação no ambiente autorizado. [Limites](../app/Providers/AppServiceProvider.php) · [CSRF e CSP](../tests/Browser/study-smoke.mjs) · [Mídia](../tests/Feature/EditorialMediaTest.php) |
| Catálogo, filtros e denúncias | 4 | 4 | FR01/FR14/FR16, T01/T11. Filtragem, paginação, retirada e triagem privada têm cobertura. A triagem registra remoção antecipada do texto e bloqueia cache. Falta confirmar utilidade e coerência dos filtros e da triagem com dados do piloto. [Catálogo](../tests/Feature/CatalogTest.php) · [Retenção e redação](../tests/Feature/AccountPrivacyTest.php) |
| Treino e feedback | 4 | 4 | FR03/FR04, T03/T16. A identidade nova confirma junto com o treino. Quando a seleção é menor que o pedido, a pessoa confirma a quantidade mantendo os filtros. Seleção local, tentativa única, feedback autorizado e reenvio idempotente têm cobertura. Faltam redes e dispositivos reais do piloto. [Início](../app/Http/Controllers/Practice/PracticeController.php) · [Treino](../tests/Feature/PracticeTest.php) · [Navegador](../tests/Browser/study-smoke.mjs) |
| Simulado e correção | 4 | 5 | FR08–FR10, T05/T06/T17. Revisões pinadas, versão otimista, prazo exclusivo após locks, expiração sem cliente, avanço entre lotes, recuperação de falha e correção sem alterar resultado original. Foco, teclado e cronômetro têm gate próprio de acessibilidade. [Ação](../app/Actions/Exam/ExamSession.php) · [Lotes e resultados](../tests/Feature/ExamTest.php) · [Concorrência](../tests/Feature/PostgresConcurrencyTest.php) |
| Revisão, caderno de erros e indicadores | 4 | 4 | FR05–FR07/FR11/FR12, T04/T07/T08/T18. Cobertura de primeira tentativa global, gerações, ações manuais e horários de revisão. Concorrência entre duas sessões confirma a sequência dos eventos. Falta medir a interpretação e retenção tardia com itens distintos no piloto. [Regra](../app/Study/ReviewSchedule.php) · [Agenda e métricas](../tests/Feature/ReviewAgendaTest.php) · [Caderno](../tests/Feature/PersonalStudyRecordsTest.php) |
| Editorial, importação e mídia | 4 | 4 | FR13–FR17, T09–T11/T16/T19. Importação 1.1 atômica, parecer de outra identidade vinculado ao hash, direitos, retirada e corridas com mídia. Falta validar aprovação humana, direitos e mídia do lote efetivamente escolhido. [Importação](../tests/Feature/QuestionImportTest.php) · [Fluxo e manifesto](06_PADRAO_DE_CONTEUDO.md#evidências-do-acervo-de-piloto) · [Corridas](../tests/Feature/PostgresConcurrencyTest.php) |
| Acervo, direitos e pedagogia | 2 | 2 | NFR08 e T09/T11. O inventário, a evidência privada, a atribuição e o parecer por hash têm roteiro. Há fixtures de trabalho. Ainda faltam recorte, conteúdo autorizado por item e mídia e revisão de pessoa independente. [Contrato](../content/README.md) · [Aceite do acervo](06_PADRAO_DE_CONTEUDO.md#evidências-do-acervo-de-piloto) |
| Privacidade técnica e governança | 3 | 4 | FR18, NFR06/NFR09, T12/T20. Exportação do dono, revogação na confirmação, bloqueio sob lock, pedido interrompido retomado, texto desvinculado por até 30 dias, remoção antecipada e reaplicação. Faltam política pública, responsável, avaliação jurídica e revisão dos registros legados desvinculados. [Regra de retenção](../app/Actions/Privacy/ReportPrivacy.php) · [Testes](../tests/Feature/AccountPrivacyTest.php) · [Inventário técnico](09_SEGURANCA_PRIVACIDADE_OPERACAO.md#controles-confirmados-nesta-rodada) |
| Experiência, acessibilidade e localização | 3 | 4 | FR19/NFR04/NFR10, T13. Axe e Playwright exercitam login, catálogo, treino, resultado, correção, privacidade, foco, reflow a 320 px, cronômetro e respostas em pt-BR. O fuso tem teste de persistência e verificação. Faltam leitor de tela, zoom nativo e contraste/foco manuais no conjunto dos estados críticos. [Acessibilidade](07_UX_ACESSIBILIDADE.md) · [Navegadores](../tests/Browser/study-smoke.mjs) · [Fuso](../tests/Feature/AccountTimezoneTest.php) |
| Desempenho | 4 | 4 | NFR03/T14. Carga local com PostgreSQL em volume de referência, latência HTTP e integridade verificadas no registro da rodada. Faltam infraestrutura de destino e métricas de campo. [Cenário](09_SEGURANCA_PRIVACIDADE_OPERACAO.md#orçamento-de-desempenho-hipótese-a-testar) · [Resultados](DECISOES_E_PROGRESSO.md#ensaios-de-carga-e-recuperação-da-reavaliação) |
| Testes, build e CI | 4 | 4 | NFR05/NFR11, T01–T20. Pest com PostgreSQL, nova cobertura de concorrência na suíte recorrente, lockfiles, build, auditorias, Axe e Playwright. A matriz remota passou nas duas versões. O ensaio integral de restauração e as verificações manuais de lançamento seguem fora da suíte recorrente. [Workflow](../.github/workflows/ci.yml) · [Rastreabilidade](10_TESTES_E_QUALIDADE.md#rastreabilidade-da-reavaliação-do-p0) |
| Operação, backup e recuperação | 3 | 4 | NFR06/NFR09/T14/T20. Lotes avançam com donos inelegíveis e falhas isoladas. Backup e restauração de mídia e PostgreSQL medidos, reaplicação e retorno de artefato demonstrados. Faltam supervisão, cópia externa, alertas, RPO/RTO e retorno de versão no destino. [Comando](../app/Console/Commands/ExpireExams.php) · [Ensaio e tempos](DECISOES_E_PROGRESSO.md#ensaios-de-carga-e-recuperação-da-reavaliação) |
| Licença do código | 5 | 5 | Titular e ano confirmados pelo mantenedor. MIT consistente no Composer e no arquivo de licença. [LICENSE](../LICENSE) · [Metadados](../composer.json) |

Android, API pública e contribuição aberta seguem no escopo P1/P2. [Escopo](01_VISAO_E_ESCOPO.md) · [Backlog](14_BACKLOG_EXECUTAVEL.md)

## Verificações da publicação de referência

| Estado | Verificação |
|---|---|
| PASS | Instalação limpa com `composer install` e `npm ci`, `npm run build` e validação estrita do Composer. |
| PASS | `composer test` em PHP 8.5.13 com PostgreSQL 18.6 isolado, com 70 testes e 686 asserções. A verificação anterior em PHP 8.4.28 também registrou 70 testes e 686 asserções. |
| PASS | Percurso Playwright reexecutado em Chromium e Firefox a 320 e 1.280 px. |
| PASS | Pint, Larastan, `actionlint`, `git diff --check`, `composer audit --locked` e `npm audit`. Os gerenciadores retornaram zero avisos conhecidos. |
| PASS após triagem | Gitleaks 8.30.1 varreu a árvore candidata à publicação e o histórico anterior. Os quatro alertas em cada varredura correspondiam a dois checksums SHA-256 e a um trecho de documentação repetido num diff histórico. [Gitleaks](https://github.com/gitleaks/gitleaks) |
| NOT RUN nesta rodada | Leitor de tela manual, segurança e operação na infraestrutura de destino e publicação de acervo de piloto. Os ensaios locais anteriores de carga, concorrência e restauração estão no [registro de validação](DECISOES_E_PROGRESSO.md#correções-após-a-auditoria-de-13122026). |

Os jobs remotos podem ser consultados pelo SHA da `main` em [GitHub Actions](https://github.com/otavio-esteves/questions/actions/workflows/ci.yml). Na inspeção, a branch estava sem proteção clássica e sem regras ativas que exigissem a aprovação de checks.

## Verificações desta reavaliação

| Estado | Escopo executado |
|---|---|
| PASS | Pest com PostgreSQL 18.6 descartável. Suíte completa final em PHP 8.5.13 com 95 testes e 1.170 asserções. PHP 8.4.28 passou na suíte de 92 testes antes do fechamento e nos 12 testes finais focados, com 68 asserções. |
| PASS | GitHub Actions em `5910982` com PHP 8.4 e 8.5, PostgreSQL real e percursos em Chromium e Firefox no job de PHP 8.5. [Execução](https://github.com/otavio-esteves/questions/actions/runs/49171572328) |
| PASS | Instalação limpa pelos lockfiles, Pint, Larastan, Composer estrito, requisitos de plataforma, build, lint do workflow e revisão de diff. Auditorias Composer/npm sem avisos conhecidos. |
| PASS | Chromium e Firefox a 320 e 1.280 CSS px. CSRF via HTTP, teclado, foco, reenvio, KaTeX, cronômetro, reflow e Axe nos estados críticos exercitados. |
| PASS | Login HTTPS completo atrás de proxy confiável, cookies seguros, CSP e recusa CSRF. Backup, restore separado, reaplicação, SHA-256 de mídia, retorno de artefato e compatibilidade da migração de retenção verificados. |
| FAIL | Primeira repetição da carga cumpriu integridade e taxa de erros. O p95 excedeu as metas de latência com suítes concorrentes no host. |
| PASS | Repetição da carga com 10.007 questões e 100.000 tentativas iniciais. Leituras com p95 de até 299,4 ms, submissão em 378,2 ms, zero erros e 199 tentativas novas sem duplicação. [Resultados](../validation/carga-2026-12-13.json) |
| NOT RUN | Validação de campo e tecnologia assistiva manual completa, infraestrutura e governança do destino e direitos e revisão humana do lote piloto. |

[Comandos, condições e resultados](DECISOES_E_PROGRESSO.md#reavaliação-das-16-áreas-do-p0) · [Acessibilidade](07_UX_ACESSIBILIDADE.md#registro-da-reavaliação-local)

## Evidências externas de conclusão

O mantenedor informou que o projeto está em desenvolvimento e que as evidências externas ainda não existem. Os papéis abaixo indicam quem deve executar ou fornecer cada evidência quando houver um piloto ou ambiente de destino.

| Áreas | Estado | Quem fornece | Ação que fecha a evidência |
|---|---|---|---|
| Catálogo, Editorial, Acervo | NOT RUN | Mantenedor, titulares de direitos e revisor humano independente | Definir recorte e cobertura, vincular autorização, fonte e atribuição a cada item e mídia. Registrar o parecer independente por hash. Executar dry-run e conferir os filtros, mídia e triagem com o lote aprovado. |
| Revisão, caderno e indicadores, Treino | NOT RUN | Responsável pedagógico e participantes autorizados do piloto | Exercitar feedback e reenvio nas redes e dispositivos escolhidos. Avaliar compreensão dos indicadores e retenção tardia em itens inéditos, com denominadores e recorte registrados. |
| Privacidade técnica e governança | NOT RUN | Responsável pelo tratamento designado pelo mantenedor, triagem editorial e avaliador jurídico | Validar inventário, responsável e contato públicos, políticas, retenção, operadores, transferências e avaliação de menores. Revisar denúncias antigas já desvinculadas, registrar a destinação e testar atendimento de pedidos no piloto autorizado. |
| Experiência, acessibilidade e localização | NOT RUN | Avaliador de acessibilidade designado | Percorrer catálogo, entrada, treino, simulado, correção e privacidade com teclado e leitor de tela. Registrar versões, anúncios, foco, erros, contraste, zoom nativo e tempo opcional nas fronteiras do cronômetro. |
| Contas, Segurança, Operação e Desempenho | NOT RUN | Responsável pela infraestrutura com autorização do mantenedor | Disponibilizar destino isolado com HTTPS, proxy, sessão, SMTP, worker e scheduler. Executar MFA, limitação, retirada/cache, alertas, carga, backup e rollback e anexar verificação de RPO/RTO e revogação. |
