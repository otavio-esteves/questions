# 10 — Estratégia de testes e rastreabilidade

Pest unit/feature, PostgreSQL real para integração, Playwright E2E, Pint, Larastan/PHPStan; axe em navegador complementa inspeção manual, não comprova conformidade. CI usa banco descartável isolado. Fixtures originais, sem dados reais. Relógio congelado para fronteiras de prazo e revisão. Testes concorrentes usam conexões/processos distintos e dados commitados, não transação de teste única.

| Caso | Requisitos | Cenários obrigatórios |
|---|---|---|
| T01 | FR01,14 | filtros combinados, paginação, revisão atual, retirada, rascunho não visível |
| T02 | FR02,NFR01 | cadastro sem role, login/logout/reset/verificação, rate limit, CSRF, usuário A não lê B, visitante não lê outra sessão |
| T03 | FR03–04 | seleção sem rede no browser, confirmação, feedback, desconhecido, pular, opção de outra revisão rejeitada, HTML/snapshot/JSON sem gabarito prévio, timeout e retry mesma chave |
| T04 | FR05–07 | histórico versionado, favoritos idempotentes, erro incrementa, acerto resolve, não altera tentativas; retirada impede conteúdo |
| T05 | FR08–09 | contagem insuficiente, filtros e ordem congelada, marcar/retomar, versão otimista, mudança em duas abas, timer sem requests periódicos, nenhum resultado pré-finalização |
| T06 | FR10,NFR02 | nota com brancos, anulação antes/depois, todos inválidos, finalize duas vezes, save/finalize concorrentes, limite exato do prazo, expiração sem cliente |
| T07 | FR11 | estágio 0, erro reseta, acerto antecipado não promove, devido promove, cap 5, suspensão, versão substantiva, duplicação e concorrência, anulação reconciliada |
| T08 | FR12 | primeira tentativa respondida global vs geral, exclusão anuladas, filtro período, 0 denominador, amostra pequena, brancos e não sei distintos |
| T09 | FR13–14 | transições válidas e inválidas, autor não aprova próprio, licença desconhecida, edição de publicado cria revisão, aprovação invalidada ao editar, publicação concorrente |
| T10 | FR15 | JSON inválido, opções duplicadas/2 corretas, dry-run sem escrita, mesmo hash no-op, conflito sem parcial, sequência de revisão, limite de arquivo |
| T11 | FR16–17 | rate denúncia, acesso fila, HTML/script/JS URL, imagem sem licença/alt, KaTeX inseguro, render de código e fórmulas após morph |
| T12 | FR18,NFR09 | exportação do dono, URL expirada, confirmação de exclusão, remoção de derivados, logs sem segredos, revogar sessão |
| T13 | FR19,NFR04/10 | 320 px, zoom, teclado, foco após correção, contraste, leitor, texto de erro, timer sem dependência de cor, idioma e timezone |
| T14 | NFR03/06/07 | carga descrita em 09, restauração DB+mídia, app funciona sem Redis/IA, consultas sem N+1 |
| T15 | NFR05/11 | build clean, migrations, CI, Actions testáveis sem Livewire, contrato de apresentação não contém respostas |

## Comandos de referência (ajustar ao projeto instalado)

```
composer install
npm ci
# Somente após verificar ambiente e conexão PostgreSQL descartável:
php artisan migrate --env=testing
./vendor/bin/pint --test
./vendor/bin/phpstan analyse
php artisan test
npm run build
npx playwright test
composer audit
npm audit
```

CI deve garantir `.env.testing` e DB_DATABASE exclusivo antes de migrations/testes. Não executar migração destrutiva em produção. Dependências e scripts reais precisam ser configurados em M0. Playwright inicia servidor de teste e semeia apenas fixtures; checar console e requests. Em CI, versionar baseline de análise estática só se legado justificar; nenhum novo erro ignorado. Não exigir percentual de cobertura arbitrário como substituto dos casos; acompanhar cobertura dos fluxos críticos.

## Checklist manual de release

- Navegador Chromium e Firefox; Safari/WebKit se disponível, telefone real quando possível; teclado e leitor de tela.
- Verificar request count e payload na aba Network; procurar gabarito nos dados de sessão, não apenas DOM visível.
- Teste real de restore, HTTPS, e-mail, MFA, worker, scheduler, retirada e cache, exportação/eliminação.
- Registrar resultado PASS/FAIL/NOT RUN, commit, ambiente, evidência e correção. Qualquer não executado em requisito crítico bloqueia release até verificação ou decisão explícita de risco do mantenedor sem comprometer segurança/legalidade.

## Casos adicionais v0.2

| Caso | Requisitos | Aceite |
|---|---|---|
| T16 | FR04/14/17 | Retirada entre submit e replay; autorização de mídia de feedback; cache/alt/filename/referência não vazam solução |
| T17 | FR09/10,NFR02 | Hora consultada após espera por lock; save no prazo exato; expiração commitada antes do retorno de conflito; ordem de locks publish/finalize/delete/reconcile |
| T18 | FR07/11/12 | Tentativa de geração antiga não promove atual; ações manuais preservadas na reconstrução; primeira tentativa escolhida antes do filtro temporal |
| T19 | FR15 | Chaves JSON duplicadas, formatos ativos, floats/expoentes recusados no perfil, canonicalização PHP/Python, conflito após edição local, UUID novo por revisão |
| T20 | FR18,NFR06 | Eliminação interrompida e retomada, nenhuma gravação após deletion_pending, exportação owner-only/revogada, restore reaplica eliminação/retirada |

Testes de não vazamento usam sentinelas exclusivas em explicação/gabarito; o texto da opção correta naturalmente aparece antes de responder e não é por si vazamento. Inspecionar HTML, snapshot decodificado, JSON, preload, rotas de mídia e logs. Invocar métodos Livewire diretamente mesmo que não haja botão correspondente.

Concorrência exige conexões/processos independentes, dados commitados e barreiras, não só sleeps nem uma transação única de teste. No PostgreSQL, now()/CURRENT_TIMESTAMP é fixo na transação; validar deadline após espera com relógio atual [12]. Vetores puros não provam isso.

Guard de banco verifica APP_ENV=testing, host/credenciais/DB exclusivos antes de migration/testes; nome do banco sozinho não garante isolamento. Auditar também dependências de build/dev relevantes; não usar --omit=dev como verificação de toda cadeia.

`tooling/` contém validação auxiliar executada desta especificação. Não testa Laravel, Livewire, SQL, UI, direitos ou compatibilidade Composer. Portar vetores e executar T01–T20 na aplicação; resultados reais em validation/RESULTADOS.md.

## Rastreabilidade da reavaliação do P0

O estado abaixo se refere aos cenários exercitados no laboratório. A coluna de complemento indica a parte ainda sem evidência suficiente para lançar.

| Caso | Cobertura executável | Complemento para o aceite |
|---|---|---|
| T01 | [Catálogo](../tests/Feature/CatalogTest.php) · [Ciclo de revisão](../tests/Feature/RevisionLifecycleTest.php) | Reproduzir combinações de filtros com metadados do acervo aprovado. |
| T02 | [Contas](../tests/Feature/AuthenticationTest.php) · [Reset](../tests/Feature/PasswordResetTest.php) · [Verificação](../tests/Feature/EmailVerificationTest.php) · [Limites e ownership](../tests/Feature/PracticeTest.php) · [CSRF no navegador](../tests/Browser/study-smoke.mjs) | HTTPS, cookies, entrega de e-mail e proxy de destino. |
| T03 | [Treino e projeção](../tests/Feature/PracticeTest.php) · [Perda de retorno e reenvio](../tests/Browser/study-smoke.mjs) | Dispositivos e redes do piloto. |
| T04 | [Histórico, favoritos e erros](../tests/Feature/PersonalStudyRecordsTest.php) | Fazer o fluxo com o acervo aprovado e retirar um item no destino autorizado. |
| T05 | [Simulado](../tests/Feature/ExamTest.php) · [Cronômetro e retomada em navegador](../tests/Browser/study-smoke.mjs) | Apoio por leitor de tela e validação manual do cronômetro. |
| T06 | [Simulado, avanço de lote e recuperação](../tests/Feature/ExamTest.php) · [Corridas reais](../tests/Feature/PostgresConcurrencyTest.php) | Scheduler supervisionado no destino. |
| T07 | [Intervalos](../tests/Unit/ReviewScheduleTest.php) · [Agenda](../tests/Feature/ReviewAgendaTest.php) · [Duas sessões](../tests/Feature/PostgresConcurrencyTest.php) | Medir retenção do piloto com itens distintos. |
| T08 | [Indicadores](../tests/Feature/ReviewAgendaTest.php) · [Registros pessoais](../tests/Feature/PersonalStudyRecordsTest.php) | Coletar evidência de interpretação e utilidade no piloto. |
| T09 | [Editorial](../tests/Feature/EditorialTest.php) · [Ciclo de revisão](../tests/Feature/RevisionLifecycleTest.php) · [Corrida com retirada de mídia](../tests/Feature/PostgresConcurrencyTest.php) | Parecer humano por hash e titularidade por item. |
| T10 | [Importação](../tests/Feature/QuestionImportTest.php) | Rodar dry-run do lote piloto com evidências reais, em ambiente autorizado. |
| T11 | [Denúncia](../tests/Feature/CatalogTest.php) · [Upload e mídia](../tests/Feature/EditorialMediaTest.php) · [KaTeX após atualização](../tests/Browser/study-smoke.mjs) | Validar descrições alternativas, fórmulas e texto dos itens reais. |
| T12 | [Exportação, MFA, revogação e retenção](../tests/Feature/AccountPrivacyTest.php) · [Corridas](../tests/Feature/PostgresConcurrencyTest.php) | Aprovar o inventário, revisar dados legados e conferir logs, alertas e revogação no destino. |
| T13 | [Axe, reflow e foco](../tests/Browser/study-smoke.mjs) · [Fuso](../tests/Feature/AccountTimezoneTest.php) | Leitor de tela manual, zoom nativo, contraste e cronômetro nos estados críticos. |
| T14 | [Cenário, tempos e integridade](DECISOES_E_PROGRESSO.md#ensaios-de-carga-e-recuperação-da-reavaliação) | Carga, web vitals de campo, cópias externas e recuperação no destino. |
| T15 | [Workflow](../.github/workflows/ci.yml) · [Projeções e domínio por Action](../tests/Feature/PracticeTest.php) | PASS na matriz remota da revisão. [GitHub Actions](https://github.com/otavio-esteves/questions/actions/runs/49171572328) |
| T16 | [Mídia contextual](../tests/Feature/EditorialMediaTest.php) · [Replays no ciclo de revisão](../tests/Feature/RevisionLifecycleTest.php) | Confirmar no proxy/CDN do destino que o cache não reutiliza respostas privadas. |
| T17 | [Pós-lock, save/finalize, exclusão e retirada](../tests/Feature/PostgresConcurrencyTest.php) | Manter execução com PostgreSQL real na matriz de CI. |
| T18 | [Reconstrução e primeira tentativa](../tests/Feature/ReviewAgendaTest.php) | Confirmar a leitura pedagógica com os critérios do piloto. |
| T19 | [JSON canônico](../tests/Unit/CanonicalQuestionJsonTest.php) · [Contrato e reimportação](../tests/Feature/QuestionImportTest.php) | Conferir o manifesto do acervo real. |
| T20 | [Interrupção, retomada e restauração](../tests/Feature/AccountPrivacyTest.php) · [Corrida exclusão/escrita](../tests/Feature/PostgresConcurrencyTest.php) | Executar o ensaio com a política e a infraestrutura aprovadas do destino. |
