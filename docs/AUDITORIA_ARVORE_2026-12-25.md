# Auditoria do Questions em 25/12/2026

**Parecer.** Manter o P0 em validação antes de ampliar o piloto. A suíte regular passou nas duas versões de PHP. A auditoria reproduziu cinco problemas, dois de prioridade alta. A primeira correção indicada é revalidar a autorização da prévia ao retomar uma sessão. O segundo problema pode interromper um simulado antes do tempo anunciado.

**Escopo.** Árvore local de `main` sobre `f7e892350b97f3e7d327715af1319ae5f96bb1d9`, com 50 arquivos modificados e oito novos antes deste relatório. Incluí as quatro migrations novas e as alterações nos fluxos de estudo, nas regras editoriais e na privacidade. Testei uma cópia com PostgreSQL descartável, credenciais de laboratório, questões fictícias e chaves geradas para a execução. As sondagens ficaram na cópia temporária. [Auditoria da revisão anterior](AUDITORIA_F7E8923.md) · [Backlog](14_BACKLOG_EXECUTAVEL.md)

| Prioridade | Achado reproduzido | Fatias |
|---|---|---|
| Alta | A correção de uma sessão anterior continua acessível após a troca da autorização da prévia | Q-006, Q-007, Q-011 |
| Alta | A sessão de visitante pode desaparecer antes do fim do simulado | Q-009, Q-010, Q-014 |
| Média | A denúncia de questões nas posições 100 a 112 do INSS retorna HTTP 404 | Q-005, Q-011 |
| Média | A troca de dia do ENEM conserva filtros incompatíveis e esvazia a seleção | Q-005, Q-009 |
| Baixa | Aplicar filtros no catálogo descarta o tipo do caderno | Q-005 |

## 1. A autorização da prévia só é conferida na seleção inicial

**Reprodução.** Iniciei duas instâncias de laboratório com `APP_ENV=preview`, a mesma base e a mesma chave de sessão. A primeira usou a autorização fictícia A. A segunda usou B. Publiquei pelo console uma questão oficial fictícia com licença `permission-specific` e evidência A. No Chromium, iniciei um simulado como visitante em A, confirmei a ausência do marcador de explicação antes do fechamento e finalizei em branco. Em B, o catálogo omitiu a questão. O endereço da correção da mesma sessão em B respondeu HTTP 200 e exibiu a explicação de A. O Pest também reproduziu o comportamento no treino concluído e na projeção do simulado.

**Impacto.** A troca da referência de autorização restringe novas seleções. Até o fim da sessão original, o visitante pode continuar consultando conteúdo do lote anterior. O ensaio usou o próprio visitante e uma revisão ainda publicada, válida e legível. A retirada editorial explícita é uma operação distinta, coberta pelos testes de ciclo de vida.

**Causa.** A consulta de elegibilidade compara a evidência com a autorização da prévia. A leitura da revisão fixada testa a licença pendente e o estado editorial, sem comparar a referência do lote. A mídia de estudo usa a projeção da sessão para decidir quais ativos pode entregar. O ensaio de troca de lote usou texto. [Elegibilidade e leitura](../app/Models/QuestionRevision.php#L31) · [Treino](../app/Actions/Practice/PracticeItem.php#L249) · [Simulado](../app/Actions/Exam/ExamSession.php#L321) · [Mídia](../app/Http/Controllers/Study/StudyMediaController.php#L17)

**Aceite.** Aplicar a autorização vigente da prévia às revisões fixadas, inclusive em leitura, correção, replay e mídia. Testar a troca e a remoção da autorização em sessões ativas e concluídas. Conservar a nota original e o histórico. Preservar a leitura da revisão legítima que foi apenas substituída. [Regras editoriais](06_PADRAO_DE_CONTEUDO.md#workflow) · [Projeções e replays](13_CONTRATOS_E_ESTADOS.md#L55)

## 2. O prazo do simulado pode ultrapassar a validade do visitante

**Reprodução.** Criei um visitante com dois minutos de validade restantes. A Action aceitou um simulado de cinco minutos. Avancei o relógio da aplicação em três minutos. A leitura do dono retornou 404. Executei `questions:resume-privacy` e confirmei no PostgreSQL a remoção da sessão e a ausência de resultado. A simulação representa o fim dos sete dias de validade, com o navegador ainda usando a mesma sessão.

**Causa.** O visitante recebe sete dias ao ser criado. A aplicação reutiliza essa identidade para novos estudos. O prazo do simulado parte da hora de início, sem comparar o tempo restante do visitante. O expurgo remove o visitante e a relação em cascata remove suas sessões. O agendador de simulados considera apenas visitantes ainda válidos. [Identidade](../app/Http/StudyActorFromRequest.php#L23) · [Prazo](../app/Actions/Practice/StartStudySession.php#L137) · [Expurgo](../app/Console/Commands/ResumePrivacyRequests.php#L67) · [Cascata](../database/migrations/2026_12_13_000400_create_study_sessions.php#L22) · [Agendador](../app/Console/Commands/ExpireExams.php#L25)

**Aceite.** Conferir o prazo disponível antes de iniciar, sob o bloqueio do visitante. Se o tempo pedido exceder a validade, explicar o limite e oferecer uma opção compatível. Informar também a validade da retomada sem cronômetro. Cobrir o instante exato do vencimento e preservar o limite de retenção de sete dias. [Contrato de sessões](13_CONTRATOS_E_ESTADOS.md#L42)

## 3. O link de denúncia falha a partir da posição 100

**Reprodução.** Importei 112 itens fictícios com a identificação do INSS 2022, iniciei o simulado com conta verificada e finalizei em branco. O resultado registrou 112 itens e 112 brancos. As correções das posições 99, 100 e 112 exibiram **Denunciar questão**. O GET da posição 99 respondeu 200. GET e POST nas posições 100 e 112 responderam 404, sem registrar denúncia.

**Causa e aceite.** A tela usa a posição na sessão. As duas rotas aceitam apenas um ou dois algarismos. Ajustar ambas para as posições suportadas e manter a checagem de titularidade, correção liberada e item existente. Testar 99, 100, 112 e 113, inclusive com outro titular. A prévia de visitante oculta o menu de denúncia. [Limite do INSS](../app/Actions/Practice/StartStudySession.php#L27) · [Link](../resources/views/livewire/exam-room.blade.php#L123) · [Rotas](../routes/web.php#L33) · [Validação](../app/Http/Controllers/Catalog/QuestionReportController.php#L67)

## 4. O seletor de dia do ENEM mantém a área do dia anterior

**Reprodução.** Com uma questão fictícia de Matemática e outra de Linguagens na mesma edição, abri a configuração do simulado com `exam=ENEM 2024` e `area=matematica`. A tela ofereceu um item do segundo dia. O link **1º dia · Inglês** manteve `area=matematica` e a tela passou a indicar zero disponíveis. A mesma seleção de dia e idioma sem a área retornou um item.

**Causa e aceite.** A consulta intersecta a área escolhida com as áreas do dia. O link muda o dia e preserva a área. Indicar o conflito e permitir remover os filtros incompatíveis antes da troca. Testar os dois sentidos, incluindo disciplina e assunto, preservando a edição. [Links](../resources/views/exam/index.blade.php#L23) · [Consulta](../app/Actions/Catalog/ListEligibleQuestions.php#L234)

## 5. A busca do catálogo perde o tipo do caderno

**Reprodução.** Com os itens fictícios 1 e 15 de Motorista II, o catálogo com `paper_type=2` apresentou 15 antes de 1. O formulário GET de filtros omitiu `paper_type`. A consulta equivalente sem o parâmetro apresentou 1 antes de 15. O formulário separado de início de treino conservou o parâmetro.

**Aceite.** Preservar o tipo na busca da mesma edição e indicar a seleção. Limpar o tipo ao trocar para uma prova incompatível. Conferir a ordem após busca, paginação e início do simulado. [Formulário](../resources/views/catalog/index.blade.php#L20) · [Ordem](../app/Actions/Catalog/ListEligibleQuestions.php#L70)

## Pontos de decisão do P0

- **ENEM.** A sexta sondagem confirmou que o treino por edição sem dia escolhido pode incluir as duas versões da questão 1, inglês e espanhol. O catálogo oferece **Todos os itens** e o simulado escolhe um idioma. Definir se o treino por edição deve reproduzir a composição do caderno ou explorar o banco inteiro. [Acervo](ACERVO_PROVAS_COMPLETAS.md#enem) · [Seleção](../app/Actions/Practice/StartStudySession.php#L39)
- **Documentação.** Os requisitos e o backlog ainda indicam 90 itens por edição e conta verificada para simulados. A aplicação admite 112 itens para o INSS e visitantes na prévia autorizada. Registrar as exceções em 03, 13 e 14 e alinhar o README à configuração atual. [Requisitos](03_REQUISITOS.md#L48) · [Contrato](13_CONTRATOS_E_ESTADOS.md#L9) · [Registro da decisão](DECISOES_E_PROGRESSO.md#L679)

## Revalidação da auditoria anterior

| Caso | Evidência local |
|---|---|
| Sincronização de recuperação | PASS no avanço após cem falhas individuais, com e sem `--drain`. [Pest](../tests/Feature/AccountPrivacyTest.php#L32) |
| Atribuição | PASS nos fluxos de estudo e correção com créditos fictícios e na restrição da mídia de feedback. [Mídia](../tests/Feature/EditorialMediaTest.php#L35) · [Simulado](../tests/Feature/ExamTest.php#L62) |
| Edições homônimas e paginação | PASS para anos e bancas distintos, bloqueio da seleção ambígua e acesso à 251ª edição. [Pest](../tests/Feature/QuestionImportTest.php#L324) |
| Reconstrução da agenda | PASS ao alternar o acervo local, inclusive preservação da suspensão. [Pest](../tests/Feature/QuestionImportTest.php#L245) |
| Limites personalizados | PASS na rejeição de 51 itens e 181 minutos. O simulado do INSS com 112 itens também foi concluído na sondagem. [Pest](../tests/Feature/ExamTest.php#L80) |

## Execução

| Verificação | Resultado |
|---|---|
| `git diff --check`, `composer validate --strict`, `composer check-platform-reqs --lock` | PASS. Dependências instaladas copiadas para o laboratório. |
| `composer lint`, `composer types` | PASS em PHP 8.5.14. Pint 1.32.3 em 177 arquivos e PHPStan 2.4.0 com Larastan 3.16.0 em 147 arquivos. |
| `php artisan test --compact` | PASS em PHP 8.5.14 e 8.4.29, em sequência, com PostgreSQL 18.7, Laravel 13.46.0, Livewire 4.4.12 e Pest 4.7.8. Cada rodada teve 134 testes e 1.794 asserções. |
| `composer audit --locked`, `npm audit` | PASS, zero avisos retornados pelas consultas. |
| `npm run build` | PASS em Node 24.24.0 e Vite 8.4.2. |
| `python3 -m unittest discover -s tooling/tests` | PASS em 126 verificações auxiliares. A primeira rodada pulou cinco por falta de PHP. A repetição com PHP 8.5.14 incluiu os cinco testes de paridade. |
| `vendor/bin/pest --filter=AuditProbeTest` | PASS em seis sondagens temporárias e 50 asserções. As asserções confirmaram os comportamentos observados. Os cinco critérios de correção acima ficam em FAIL. |
| `npm run test:browser` e `QUESTIONS_BROWSER=firefox npm run test:browser` | PASS com Playwright 1.58.2 e Axe no Chromium 145 e Firefox 146 a 320 e 1.280 CSS px. O roteiro cobriu navegação, treino, simulado, conta e acessibilidade automatizada. |
| Sondagem da prévia em Chromium | PASS na confirmação da reprodução do achado 1 com duas instâncias locais. FAIL na restrição da correção ao lote autorizado. |

**Interferências corrigidas.** A primeira rodada das sondagens teve três falhas de preparação. O teste mudou a configuração da prévia depois do registro das rotas, assumiu uma ordem diferente para os parâmetros e procurou o campo do caderno em todos os formulários. Ajustei a comparação dos links, isolei o formulário de busca e usei a Action para o simulado na sondagem Pest. A confirmação em navegador usou a prévia configurada antes da inicialização. A primeira imagem de navegador carecia de bibliotecas do Firefox. Usei a imagem oficial do Playwright 1.58.2. Corrigi também o comando de inicialização das duas instâncias, que especificava duas redes incompatíveis.

**NOT RUN.** Instalação limpa por lockfile, CI remoto, acervo real, validação dos direitos e pareceres, leitor de tela, dispositivo físico, carga, restauração completa, e-mail externo e infraestrutura de destino. A auditoria é local e os testes de acessibilidade automatizados cobrem os percursos exercitados. [Critérios de lançamento](16_CHECKLIST_DE_LANCAMENTO.md)
