# Auditoria visual, de interface e de experiência do Questions

**13/12/2026 · Referência `c48f27d` · Web P0**

As capturas e os achados desta página descrevem a interface de referência. A implementação posterior tem registro próprio. [Registro da implementação](DECISOES_E_PROGRESSO.md#implementação-das-correções-de-ui-e-ux)

O Questions já permite praticar, receber correção por alternativa e voltar ao conteúdo com histórico e revisão espaçada. O problema mais importante está entre essas etapas. Uma escolha de assunto muda de significado depois do login, uma sessão de treino em andamento não tem atalho no percurso normal e, dentro do simulado, o mapa esconde visualmente a diferença entre respondidas e em branco. A primeira intervenção com maior alcance é ligar **escolher um assunto → fazer ou retomar um treino → entender a correção**. [Visão do produto](01_VISAO_E_ESCOPO.md) · [Base pedagógica](02_BASE_PEDAGOGICA.md) · [Backlog P0](14_BACKLOG_EXECUTAVEL.md)

## Entrada, navegação e catálogo

### UX-01 · Alta · A mesma escolha leva a modos diferentes conforme a conta

Em **Começar a estudar → ENEM → Matemática**, o visitante chega à página da atividade, com o total de questões e as opções de montar um simulado ou começar um treino. Com a conta verificada, o mesmo cartão abre direto a configuração de simulado, sem uma ação visível para treinar. Para o visitante, a primeira opção da página leva ao login e a segunda inicia o treino público. A página anterior chama a escolha de assunto de “Escolha o simulado”, mesmo quando o destino permite treinar. O fluxo de entrevista ainda usa outra convenção e inicia o treino direto na escolha do tema.

Usar uma escolha de modo explícita depois do assunto quando houver os dois modos. Dar prioridade a **Praticar com correção imediata** e explicar o requisito de conta junto de **Montar simulado**. Mostrar o assunto e a cobertura antes de pedir configuração. O aceite é o mesmo cartão abrir a mesma atividade para visitante e conta verificada, com o treino acessível nos dois casos e a intenção de simular preservada após o login. [Atividade para visitante](../validation/auditoria-ux/atividade-visitante-390.png) · [Destino para conta verificada](../validation/auditoria-ux/configurar-simulado-390.png) · [Controller](../app/Http/Controllers/Study/StudySelectionController.php)

### UX-02 · Alta · Retomar um treino depende de saber onde a sessão ficou

Comecei um treino, respondi à primeira pergunta e saí pelo botão **Voltar**. A sessão continuava disponível em `/treinos` com **Retomar sessão**, mas a tela de escolha, o cabeçalho e o menu da conta não oferecem esse destino. No login direto, a página inicial da conta mostra nome, e-mail, configurações e dados, sem atalhos de estudo. O menu do perfil concentra seis destinos de estudo junto das opções de conta, enquanto a marca aparece somente na página inicial.

Manter uma navegação estável de estudo e mostrar **Continuar treino** em **Estudar** quando houver sessão retomável. Mostrar **Revisar agora** ali quando houver itens devidos. O aceite é retomar a sessão e sua posição ao sair para outra seção e voltar por um caminho visível, inclusive como visitante. A página de conta pode continuar dedicada a identidade e configurações se o acesso a estudo estiver sempre visível. [Página após login direto](../validation/auditoria-ux/pos-login-390.png) · [Menu de perfil](../validation/auditoria-ux/menu-conta-390.png) · [Sessão retomável](../validation/auditoria-ux/retomar-treino-390.png) · [Cabeçalho](../resources/views/components/layout.blade.php)

### UX-03 · Alta · A página inicial pede uma escolha antes de mostrar o que está disponível

A home tem uma ação principal clara, mas a primeira tela não informa que o treino é gratuito e acessível sem conta. Em seguida, “Concurso X” e “Concurso Y” ocupam o mesmo nível de “ENEM” e “Entrevista”, sem identificar o caráter demonstrativo. A contagem aparece um nível depois. A lista fixa de trilhas dá pouco contexto sobre o acervo publicado de uma instalação real.

Apresentar na entrada o que a pessoa pode fazer de imediato e dar acesso direto ao catálogo. Mostrar tópicos ou trilhas com conteúdo elegível e sua cobertura real. No laboratório, identificar exemplos como fictícios. No produto, evitar rótulos que sugiram um banco oficial sem essa cobertura. O aceite é descobrir o acesso sem conta e pelo menos um caminho de prática já na entrada, inclusive quando o acervo estiver vazio. [Home a 1.440 px](../validation/auditoria-ux/inicio-1440.png) · [Escolha a 390 px](../validation/auditoria-ux/escolha-390.png) · [Definição das trilhas](../app/Study/StudyPaths.php) · [Checklist de cobertura](16_CHECKLIST_DE_LANCAMENTO.md)

### UX-04 · Alta · No celular, os filtros dominam o catálogo e aceitam combinações incompatíveis

No viewport de **320 × 844 CSS px**, a contagem apareceu a 642 px do topo, o primeiro enunciado a 733 px e a primeira ação individual a 919 px. **Filtrar questões** e **Começar treino** usam o mesmo tratamento de botão principal. Os seletores são independentes. Foi possível aplicar Área **Matemática** e Disciplina **Química** e obter um vazio genérico, com **Limpar filtros** como recuperação mais evidente. A busca textual simples descrita no guia de UX também não está disponível na tela.

Trazer contagem e início da lista para perto do título. Em telas estreitas, agrupar filtros em um painel com resumo do que está aplicado. Quando a área muda, recalcular as opções de disciplina e assunto e explicitar o que precisa ser ajustado. Manter filtros e paginação na URL. Consolidar a ação principal conforme o estado da tela e verificar a descoberta da busca simples como parte do catálogo P0. O aceite é conseguir ler e iniciar a primeira questão no viewport de referência com a lista em seu estado inicial, além de corrigir uma combinação sem zerar todos os filtros. [Catálogo a 320 px](../validation/auditoria-ux/catalogo-320.png) · [Combinação sem resultados](../validation/auditoria-ux/catalogo-vazio-390.png) · [Blade do catálogo](../resources/views/catalog/index.blade.php) · [Guia de UX](07_UX_ACESSIBILIDADE.md)

## Treino, simulado e retorno ao conteúdo

### UX-05 · Média · O treino insere uma espera fixa e exige interpretar ações próximas

Ao abrir uma sessão pronta, o navegador oculta a sala e mostra “Iniciando atividade…” com um temporizador de 1,5 s e um botão **Pular**. Na sala, **Não sei** e **Pular questão** têm o mesmo peso visual. O primeiro registra a tentativa e revela a correção, enquanto o segundo avança sem correção. Depois do feedback aparecem uma seta superior para próxima questão e **Continuar** no fim. A correção traz enunciado, escolha, gabarito, raciocínio, análise das alternativas e fonte, mas fonte e análise disputam atenção na mesma coluna de texto secundário.

Abrir direto na primeira questão quando os dados já estiverem prontos. Reservar mensagens de carregamento para esperas reais. Dar contexto curto às ações secundárias e destacar uma única ação de avanço. Na correção, separar visualmente **Por que essa é a resposta** e **Análise das alternativas**, com referência em nível secundário. Colocar a denúncia na correção autorizada para evitar procurar o item no catálogo. O aceite é distinguir as consequências de **Não sei** e **Pular questão** antes do clique e localizar raciocínio e avanço em uma leitura rápida. [Treino](../validation/auditoria-ux/treino-390.png) · [Feedback](../validation/auditoria-ux/feedback-390.png) · [Entrada da atividade](../resources/js/interface.js#L20) · [Ações e feedback](../resources/views/livewire/practice-session.blade.php)

### UX-06 · Alta · O simulado não torna claro o que está salvo nem quais respostas faltam

Selecionei uma resposta e usei a seta **Próxima questão**. O simulado permaneceu na posição atual e mostrou “Salve ou desfaça as alterações antes de mudar de questão”. Recarreguei a página e a seleção local desapareceu. A mesma tela usa **Enviar resposta** para salvar e avançar, como no treino, embora os dois modos tenham comportamentos diferentes. No mapa aberto, a questão 1 respondida e a 3 em branco apresentaram a mesma cor, fundo e borda a 390 e 1.440 px. A distinção estava só no nome acessível. Na correção, o caminho começa na primeira questão e segue por setas, o que torna trabalhosa a busca por um erro específico.

Tornar **Salvar e avançar** explícito e posicionar o estado de salvamento junto da ação. Sinalizar quando a resposta ainda está local e oferecer recuperação clara antes de abandonar o item. Mostrar contagens de respondidas, em branco e marcadas, com legenda e ícones ou texto que também funcionem em escala de cinza. Reutilizar o mapa na correção com os resultados liberados. O aceite é achar uma pendência sem abrir cada item, distinguir estado salvo de seleção local e navegar direto para uma questão errada após finalizar. Preservar a seleção local até a confirmação da ação, o reenvio idempotente e a liberação de respostas pelo servidor. [Mapa do simulado](../validation/auditoria-ux/simulado-mapa-390.png) · [Tela da sala](../resources/views/livewire/exam-room.blade.php) · [Estados no Livewire](../app/Livewire/ExamRoom.php) · [Contrato](13_CONTRATOS_E_ESTADOS.md)

### UX-07 · Alta · O foco volta ao enunciado quando a pessoa pede para finalizar o simulado

Com questões em branco, pressionei **Enter** em **Finalizar simulado**. A confirmação apareceu abaixo, mas o foco voltou ao título da questão. O primeiro **Tab** caiu em uma alternativa, a 390 e a 1.440 px. O botão **Revisar respostas** cancela a confirmação e não abre o mapa, apesar do que o rótulo sugere. Na amostra, o foco funcionou como esperado ao abrir o treino, receber a correção e chegar ao resultado final.

Dar foco ao bloco de confirmação assim que ele aparecer. Ao desistir, abrir e focar o mapa se a ação se chamar **Revisar respostas**. Se a ação só desfizer a confirmação, usar um rótulo compatível e devolver o foco ao botão de origem. O aceite é confirmar ou retornar pelo teclado sem atravessar as alternativas de novo. [Estado de confirmação](../validation/auditoria-ux/simulado-confirmacao-390.png) · [Medição do foco](../validation/auditoria-ux/checagens-chrome.json) · [Critério de ordem de foco da WCAG](https://www.w3.org/WAI/WCAG22/Understanding/focus-order.html)

### UX-08 · Média · Histórico, favoritos, erros e revisões documentam atividade, mas pouco orientam o próximo estudo

Favoritos só oferece remover um item salvo. No caderno de erros, a ação disponível para um erro aberto é **Marcar como resolvida**. Em revisões, as linhas não suspensas usam a mesma frase “Revisar a partir de” para datas passadas e futuras, e o usuário precisa deduzir o total devido a partir da lista ou da presença de um botão. Desempenho preserva o denominador e o aviso de amostra pequena, mas dá peso visual parecido aos indicadores de primeira tentativa e de todas as tentativas.

Dar às listas um caminho claro de volta ao estudo. Incluir ações de prática ou revisão nos itens disponíveis, respeitando a revisão autorizada e evitando antecipar a explicação. Resumir a agenda com itens devidos agora e próximos vencimentos. Manter denominador, período e amostra pequena, com um rótulo curto e uma explicação para a métrica de primeira tentativa. Em listas vazias, oferecer um primeiro passo que gere registros de estudo. [Favoritos](../resources/views/study/bookmarks.blade.php) · [Caderno de erros](../resources/views/study/errors.blade.php) · [Agenda](../resources/views/review/index.blade.php) · [Desempenho](../validation/auditoria-ux/desempenho-390.png)

## Visual e consistência

### UX-09 · Média · A paleta monocromática sustenta a leitura, mas comunica pouca hierarquia

O preto puro, o texto claro e as colunas estreitas funcionam bem na questão. Na entrada de 1.440 × 900 px, o bloco central tem bastante espaço disponível para mostrar conteúdo ou caminhos de estudo. Nas telas internas, ações muito diferentes repetem o mesmo botão branco, a navegação do cabeçalho muda conforme a rota e informações como progresso, resumo, fonte e metadados do item usam tratamentos próximos. A preferência clara e a escura resultaram no mesmo fundo preto, com `color-scheme: dark` fixo, enquanto a especificação prevê respeitar o sistema.

Manter a coluna de leitura estável na sala. Usar uma escala tipográfica que diferencie enunciado, explicação, metadados e títulos de página. Definir superfícies de navegação, leitura e feedback e reservar uma cor de ação para o próximo passo, com texto ou ícone nos estados. Dar suporte aos dois temas com tokens compartilhados de cor, foco e estados. Usar a primeira tela para explicar o acesso sem conta e mostrar entradas reais do acervo, aproveitando a largura disponível. O aceite visual é reconhecer seção, estado e ação principal em escala de cinza, com contraste verificado em ambos os temas. [Tokens atuais](../resources/css/app.css#L3) · [Home](../validation/auditoria-ux/inicio-1440.png) · [Guia visual](07_UX_ACESSIBILIDADE.md) · [Uso de cor na WCAG](https://www.w3.org/WAI/WCAG22/Understanding/use-of-color.html)

### UX-10 · Média · A autoria tem seções claras, mas a tela longa dificulta localizar pendências

O formulário editorial agrupa conteúdo, alternativas e direitos, e recolhe as alternativas extras. A captura inicial, com apenas duas alternativas visíveis, tem **2.309 px** de altura em um viewport de **390 × 844**. O link de imagens aparece no topo e o único botão **Salvar rascunho** no fim. Em um formulário de autoria mais longo, vale tornar o estado de preenchimento e o retorno a cada seção mais fáceis de perceber.

Expor atalhos para as seções e um resumo de validação que leve ao campo. Dar destaque à ação de salvar e às pendências de envio. Agrupar anexos com o contexto relevante e diferenciar atribuição pública de evidência privada no próprio formulário. Validar o percurso com uma questão realista antes de mexer na estrutura editorial. [Formulário completo](../validation/auditoria-ux/editorial-formulario-390.png) · [Blade de autoria](../resources/views/editorial/form.blade.php) · [Contrato de conteúdo](../content/README.md)

## Sequência de implementação proposta

| Ordem | Entrega | Demonstração |
|---|---|---|
| 1 | **Entrada e retomada de treino**, com destino consistente por assunto e acesso visível às sessões em andamento | Como visitante e como estudante, escolher Matemática, começar treino, responder, sair e retomar sem digitar endereço. |
| 2 | **Controles do simulado**, incluindo persistência perceptível, mapa e foco de confirmação | Distinguir respostas salvas, brancos e marcadas em escala de cinza. Finalizar por teclado e abrir direto a correção de um erro. |
| 3 | **Catálogo e correção**, com hierarquia visual compartilhada | Ler e começar a primeira questão no cenário móvel da auditoria, corrigir filtros incompatíveis e localizar rapidamente o raciocínio da resposta. |
| 4 | **Revisão, desempenho, temas e acabamento editorial** | Entender o que revisar agora, interpretar um indicador com amostra pequena, verificar os estados nos dois temas e voltar a um campo com pendência no editor. |

Anexar as regressões ao percurso existente. Para validação qualitativa, observar pessoas que ainda não conhecem o site tentando iniciar e retomar o treino e identificar uma questão em branco. Registrar primeira ação, hesitações, recuperação e compreensão da correção. A ordem acima é um parecer da auditoria sobre o P0. [Testes de navegador](../tests/Browser/study-smoke.mjs) · [Critérios de qualidade](10_TESTES_E_QUALIDADE.md)

## Evidência e limites

| Resultado | Verificação |
|---|---|
| PASS | Suite Playwright 1.58.2 em Chrome 159.0.8154.58 e Firefox do Playwright, ambos a 320 e 1.280 CSS px. Inclui navegação e teclado, treino, foco após feedback e resultado, KaTeX, reenvio após falha de rede simulada, cronômetro, privacidade e exportação. [Saída](../validation/auditoria-ux/percursos.txt) |
| PASS | Inspeção visual e verificações adicionais em 55 estados capturados no Chrome, a 320, 390, 768 e 1.440 CSS px, com seleção de telas e estados por largura. Sem overflow do documento ou erros JS registrados nessa amostra. Axe sem violações reportadas nos filtros abertos, favoritos vazios e formulário editorial novo, além dos estados verificados na suíte. [Medições](../validation/auditoria-ux/checagens-chrome.json) |
| PASS | Aplicação servida a partir de uma cópia de `c48f27d`, com PHP 8.5.13, PostgreSQL 18.6 descartável e 67 questões fictícias via `StudyLaboratorySeeder`. O build Vite em Node 24 Alpine reproduziu byte a byte os cinco arquivos de CSS e JS servidos. |
| FAIL observado | A retomada depende de uma rota sem acesso visível, o mesmo assunto muda de destino por conta, o mapa não distingue visualmente respondida de em branco e a confirmação leva o foco de volta ao enunciado. São cenários que a suíte existente ainda não exige. |
| NOT RUN | Teste com usuários, leitor de tela, zoom nativo de 200% e 400%, toque em dispositivo real, contraste de todos os estados, ciclo editorial completo, telas de recuperação de conta e acervo de piloto. Pest, Pint e PHPStan não foram reexecutados nesta rodada de documentação. |

O reflow foi avaliado pela largura do documento nos cenários da amostra. As verificações automáticas e as inspeções de teclado direcionadas cobrem partes do alvo WCAG 2.2 AA. A avaliação com tecnologia assistiva e o zoom nativo continuam pendentes. [Critério de reflow da WCAG](https://www.w3.org/WAI/WCAG22/Understanding/reflow.html) · [Guia do projeto](07_UX_ACESSIBILIDADE.md)
