# Auditoria do Questions em 26/12/2026

**Revisão** `767195c224ac2571cd3506cb9fdbb3b2dfe39d97`, branch `main`, árvore limpa no início. **Parecer** manter o P0 em validação. A suíte automatizada passou nas duas versões de PHP e a importação preservou todas as revisões. A questão 91 do ENEM 2024 demonstra uma barreira de acesso ao enunciado. Filtros e links de retorno podem levar a outra questão ou edição. O checklist de lançamento continua aberto. [Critérios](16_CHECKLIST_DE_LANCAMENTO.md)

## Achados

### 1. Alta · O texto alternativo termina antes da pergunta

**FAIL em FR19 e no critério de equivalência de conteúdo de FR17.** Em Questões, selecione ENEM 2024, 2º dia, número 91 e abra a prática individual. A imagem de 745 × 1.206 px contém texto, uma figura e a pergunta sobre a colisão. O navegador recebeu um atributo `alt` de 450 caracteres que termina em “pass”, no meio de uma palavra. A descrição omite a figura e a pergunta. A inspeção do PNG e do DOM confirmou a diferença. O Axe passou nesse estado. [Imagem](../content/acervo/media/ca76115a-a3d4-50b5-a63d-e7bf30729603.png) · [Lote](../content/acervo/enem2024.json) · [Critério editorial](06_PADRAO_DE_CONTEUDO.md#qualidade)

Das 3.078 revisões atuais, 424 contêm imagens no enunciado, com 423 arquivos distintos. Em 309 dos 424 casos, o texto entre `![` e `](asset:` tem exatamente 450 caracteres. Essa concentração orienta a triagem. A comparação visual completa foi feita para a questão 91. O editor verifica presença e limite de 500 caracteres. [Validação](../app/Editorial/EditorialMedia.php#L35)

**Aceite** fornecer em nova revisão o texto integral da pergunta e uma descrição da figura que permita resolvê-la. Conferir também as alternativas e as imagens compartilhadas. Testar leitura por teclado e leitor de tela. Manter as tentativas vinculadas à revisão original.

### 2. Média · A busca e os filtros removem a questão selecionada

**FAIL em FR01.** Em ENEM 2024, 2º dia, use **Ir à questão** com 117. A lista mostra um item. Em **Refinar filtros**, selecione **Resposta única** e aplique. O número desaparece da URL e a lista passa a 89 itens. Repetir a seleção e buscar uma palavra do próprio enunciado também remove o número. O formulário de busca transmite os parâmetros de dia, língua, caderno e identidade da edição quando presentes. O campo de número pertence a outro formulário. O servidor aceita a combinação dos filtros. [Formulários](../resources/views/catalog/index.blade.php#L25) · [Consulta](../app/Actions/Catalog/ListEligibleQuestions.php#L308)

**Aceite** preservar `number` na busca e nos filtros compatíveis. Conferir a remoção explícita em **Ver todas as questões da seleção**, a troca de edição, dia, idioma e caderno, e a seleção enviada ao treino e ao simulado.

### 3. Média · A busca lê a marcação da imagem como texto do enunciado

**FAIL na busca por conteúdo.** Na questão 91 do ENEM 2024, consultando o mesmo recorte com `number=91`, o termo `crumple` retornou zero itens. A palavra aparece no enunciado visual. A busca por `asset` retornou um item por causa do identificador Markdown. A consulta usa `stem_md` integral e o resumo substitui a marcação pelo texto alternativo depois da consulta. [Busca](../app/Actions/Catalog/ListEligibleQuestions.php#L284) · [Resumo](../app/Actions/Catalog/ListEligibleQuestions.php#L339)

**Aceite** pesquisar o texto legível do enunciado, incluindo a transcrição revisada da imagem, e excluir IDs e destinos de links. Confirmar que a pergunta aparece para o primeiro termo e que a marcação sozinha não gera resultado. Vincular a correção à revisão de conteúdo do achado 1.

### 4. Média · Voltar abre a edição anterior após mudar de prova

**FAIL no retorno ao recorte ativo.** Entre por **Estudar → ENEM → ENEM 2024 → 2º dia → Ver questões**. Em **Refinar filtros**, selecione ENEM 2023, aplique e selecione o segundo dia. O cabeçalho exibe ENEM 2023. A URL ainda contém `atividade=enem-2024`. **Voltar** abre o cartão do ENEM 2024. O controlador prioriza a atividade de origem e a atividade fixa a edição. [Catálogo](../app/Http/Controllers/Catalog/CatalogController.php#L40) · [Atividade](../app/Http/Controllers/Study/StudySelectionController.php#L87)

**Aceite** definir o destino de retorno ao mudar a edição. Se o destino for a prova selecionada, abrir 2023 com o dia escolhido. Se for a origem, identificar o destino no link. Testar também a volta após prática individual e simulado.

### 5. Média · Sessões de questões diferentes têm o mesmo título

**FAIL na identificação para retomada.** Abra treinos individuais das questões 91 e 117 do segundo dia do ENEM 2024. Em Estudar, ambos exibem “ENEM 2024 · Inep · 2º dia” e “Questão 1 de 1”. A base preserva `filters.number` nos dois casos. A descrição omite esse campo. Um simulado de uma questão também omite o número da prova. [Descrição](../app/Models/StudySession.php#L45) · [Lista](../resources/views/components/active-sessions.blade.php#L17)

**Aceite** distinguir as sessões pelo número da prova, com a numeração do caderno selecionado quando aplicável. Para sessões antigas sem esse filtro, usar o localizador autorizado da revisão fixada ou um identificador seguro de sessão. Conferir o nome acessível do link de retomada.

### 6. Média · A restauração do acervo exige preparação externa

**FAIL na reprodução por um clone com apenas o laboratório editorial.** Em um PostgreSQL novo com migrations e `EditorialLaboratorySeeder`, a validação de `cnh1.json` retornou `objetivo_inexistente`. O importador exige objetivos e imagens previamente cadastrados. O upload editorial gera um UUID novo. A restauração documentada usa um script privado. O pacote público contém a taxonomia e os arquivos necessários para preparar o banco. [Importação](../app/Actions/Editorial/ImportQuestionBatch.php#L150) · [Objetivo](../app/Actions/Editorial/ImportQuestionBatch.php#L242) · [Upload](../app/Actions/Editorial/StoreEditorialMedia.php#L53) · [Restauração](ACERVO_PROVAS_COMPLETAS.md#acesso-e-restauração)

**Aceite** documentar ou automatizar a preparação em ambiente descartável, com validação da hierarquia, UUID, hash, dimensões, atribuição e autorização de cada imagem. A execução deve alcançar 3.078 questões e 3.305 revisões, com segunda passagem idempotente. Preservar o isolamento entre os hashes da cópia pública, do acervo local e da prévia.

### 7. Média · A autorização da imagem pode deixar a questão elegível sem a figura

**FAIL na disponibilidade do enunciado em cenário controlado.** Na cópia de teste, associei às mídias uma evidência fictícia diferente do texto de direitos dos lotes. Com os filtros de prévia configurados para a evidência das revisões, o catálogo manteve 3.078 itens. A questão 91 abriu em estado pendente com zero imagens autorizadas. Ao trocar a autorização da revisão, o catálogo passou a zero itens e a sessão indicou indisponibilidade. Na configuração normal de testes, a mesma imagem foi entregue com `private, no-store` e outro navegador recebeu 404. A divergência foi induzida no laboratório. [Elegibilidade](../app/Models/QuestionRevision.php#L64) · [Mídia](../app/Editorial/EditorialMedia.php#L86) · [Projeção](../app/Actions/Practice/PracticeQuestionView.php#L13)

**Aceite** excluir da seleção ou sinalizar como indisponível a revisão cujo enunciado depende de imagem sem autorização vigente. Cobrir catálogo, início, retomada e fechamento com a mesma política. Preservar a restrição de acesso à imagem e o resultado histórico.

## Decisões pendentes

- **Limite de visitante.** A proposta de 03 prevê três sessões temporárias. Com a prévia simulada, um visitante abriu três treinos e cinco simulados em paralelo. O quarto treino e o sexto simulado foram recusados. Definir se o limite é global ou por modalidade e alinhar o requisito, as mensagens e os testes. [Requisito](03_REQUISITOS.md#regras-transversais) · [Implementação](../app/Actions/Practice/StartStudySession.php#L83)
- **Escopo do acervo.** A cópia pública registra a instrução do mantenedor para o GitHub. A prévia tem autorização própria. A publicação em produção exige revisão humana independente por hash. A conferência dos arquivos verificou estrutura e integridade. A verificação independente de direitos, gabaritos e pareceres permanece pendente. [Acervo](../content/acervo/README.md#escopo-da-publicação) · [Workflow](06_PADRAO_DE_CONTEUDO.md#workflow)

## Evidências e limites

Usei cópias de `git archive HEAD`, dois bancos PostgreSQL 18 descartáveis, contas fictícias e chaves geradas para o ensaio. Os testes foram executados com as dependências já disponíveis. Uma terceira cópia recebeu instalação limpa pelos lockfiles. Os roteiros adicionais ficaram nas cópias temporárias. Para os ensaios de visitante, configurei apenas as opções de prévia na cópia de teste, mantendo `APP_ENV=testing` e a proteção de conexão do laboratório.

| Verificação | Resultado |
|---|---|
| `composer validate --strict`, `composer check-platform-reqs --lock`, instalação limpa com `composer install` e `npm ci` | PASS em PHP 8.5.14 e Node 24. Laravel 13.46.0, Livewire 4.4.12 e Pest 4.7.8 |
| `composer lint`, `composer types`, `php artisan view:cache`, `npm run build` | PASS. Pint em 177 arquivos, PHPStan em 147, Vite 8.4.2. Build repetido após instalação limpa |
| `composer audit --locked` e `npm audit` | PASS. Nenhum aviso retornado pelos registros consultados |
| `php artisan test --compact --no-ansi` | PASS em PHP 8.5.14 e 8.4.29 com PostgreSQL 18. 145 testes e 2.025 asserções por versão |
| `npm run test:browser` e `QUESTIONS_BROWSER=firefox npm run test:browser` | PASS em Playwright 1.58.2, Chromium e Firefox a 320 e 1.280 px com `StudyLaboratorySeeder` |
| Percursos adicionais com o acervo | PASS em 390 px nos dois navegadores para retomada, isolamento entre navegadores, mudança de dia e idioma, preservação de quantidade e duração, reflow e regras selecionadas do Axe em catálogo, treino, simulado e resultado. FAIL nos critérios dos achados 2 a 5. O achado 1 foi verificado em Chromium, com as mídias autorizadas na configuração normal de testes |
| `sha256sum -c --quiet SHA256SUMS` em `content/acervo` | PASS nos 684 arquivos. 650 PNGs decodificados. 14.384 UUIDs distintos de alternativas nas 3.305 revisões |
| Importação e repetição | PASS após preparação por roteiro temporário. Cadastrei a taxonomia e as 650 mídias no PostgreSQL com os UUIDs do pacote e evidências fictícias. Executei `ImportQuestionBatch::handle` com publicação direta no ambiente de teste nos 11 lotes iniciais e nos três de revisão. A validação repetida em dry-run retornou 3.305 registros `sem_mudanca`. O catálogo teve 3.078 itens em 15 entradas. `order.json` coincide com a constante da aplicação |
| Simulados com o acervo | PASS nos 15 recortes de dia e idioma do ENEM. INSS com 112 itens, CNH com 30 em quatro grupos de sete ou oito e Agente de Fiscalização de Trânsito com 48 na ordem do tipo 2. Confirmação de brancos, ausência de correção antes do fechamento e correção após finalizar |

**NOT RUN** para CI remoto, infraestrutura de destino, carga, recuperação completa, e-mail externo, dispositivos físicos, zoom nativo, leitor de tela e revisão humana integral do acervo. A documentação de lançamento continua exigindo evidência operacional, editorial e de governança. [Matriz](10_TESTES_E_QUALIDADE.md) · [Checklist](16_CHECKLIST_DE_LANCAMENTO.md)
