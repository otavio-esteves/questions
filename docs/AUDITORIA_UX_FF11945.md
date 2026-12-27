# Auditoria de experiência do Questions

**27/12/2026 · Revisão `ff11945` · Prévia de desenvolvimento e laboratório com conta fictícia**

**Parecer.** A experiência de treino por texto é boa. Escolher uma atividade, responder, consultar o gabarito e retomar a sessão são percursos claros. A interface é consistente e as animações são discretas. O simulado cronometrado com imagens é o ponto de menor qualidade. O relógio desaparece ao rolar, a indicação de alterações pendentes pode sumir e a confirmação de salvamento fica fora da tela. Em conexão lenta, a imagem da primeira questão levou quase seis segundos para carregar.

Minha prioridade seria deixar visíveis o tempo e o estado da resposta durante todo o simulado. Em seguida, reduzir o deslocamento e a transferência de imagens. Os testes mostram como a interface se comporta em tarefas específicas. A compreensão por estudantes iniciantes ainda precisa de observação com pessoas reais.

## O que funciona

| Tarefa observada | Resultado |
|---|---|
| Começar um treino do ENEM 2024 | Seis ações desde a abertura até o enunciado. **Começar a estudar → ENEM → ENEM 2024 → 2º dia → Treinar 10 questões**. O cartão diz quantas questões virão e quando haverá correção. |
| Praticar uma questão avulsa | Duas ações pela abertura e pelo catálogo geral. A busca pelo número 91 do segundo dia levou à questão certa. Ao voltar do resultado, o foco retornou ao cartão 91. |
| Retomar o treino | Em Estudar, o cartão com a edição, o dia e a posição apareceu antes das atividades. Um clique retomou a segunda questão. Em 390 px, o cartão estava na primeira tela. |
| Responder e conferir | A escolha local dispensou requisição. O resultado textual apareceu com **Ver gabarito** e **Próxima questão**. O enunciado ficou recolhido. O foco passou ao resultado e depois à explicação. |
| Finalizar o simulado | O mapa informou uma respondida, duas em branco e uma marcada. A confirmação explicou o efeito dos brancos e ofereceu revisão. O placar e a correção distinguiram a escolha da alternativa correta. |
| Usar a conta | O menu **Meu estudo** deu acesso a histórico, favoritos, erros, revisões, simulados e desempenho. Salvar nos favoritos preservou a explicação aberta. A resolução manual apareceu no caderno de erros. |

As quatro famílias de Provas caberam na primeira tela de 320 × 844 px. Em 390 px, a coluna de leitura ocupou 358 px. Em 1.280 px, ficou em 624 px. Botões, cartões e hierarquia visual mantiveram o padrão nos temas claro e escuro. Os mapas usam texto acessível e símbolos além da cor. [Escolha](../resources/views/study/activity.blade.php) · [Retomada](../resources/views/components/active-sessions.blade.php) · [Mapa](../resources/views/components/exam-map.blade.php)

## Achados por prioridade

### 1. Alta · A pessoa perde de vista o tempo e a confirmação de salvamento

Em um simulado de cinco minutos do ENEM 2024, primeiro dia em inglês, marquei a primeira alternativa e a caixa de conferência. Em 390 × 844 px, o botão **Salvar e avançar** estava visível a 611 px do topo. O relógio estava a −901 px. No Firefox, o mesmo percurso deixou o relógio a −928 px. A questão 91 do segundo dia exigiu rolagem até 1.689 px para chegar à primeira alternativa no treino.

Ao pedir a próxima questão pela seta, recebi o aviso de alterações pendentes junto às setas. **Salvar alterações** manteve a questão atual e levou o foco ao enunciado. A confirmação “Questão 1 salva.” ficou a 1.442 px do topo no Chromium e a 1.693 px no Firefox. Na segunda questão, a mensagem da primeira ainda aparecia perto do botão da segunda.

**Aceite** — manter tempo, posição e estado da resposta visíveis durante a leitura, sem cobrir controles. Após salvar, confirmar junto à ação ou no cabeçalho. Indicar quando o salvamento mantém a posição e quando avança. Conferir o percurso com teclado, texto longo, imagens e telas de 320 e 390 px. [Sala](../resources/views/livewire/exam-room.blade.php#L19) · [Salvamento](../app/Livewire/ExamRoom.php#L72)

### 2. Alta · O aviso de rascunho desaparece antes do salvamento

Em Chromium e Firefox, selecionei uma alternativa e marquei a questão. O aviso **Alterações ainda não salvas** apareceu. Disparei o evento de visibilidade com a página visível para exercitar a mesma atualização do cronômetro usada no retorno à aba. Houve uma requisição de atualização. A escolha e a marcação continuaram visíveis, mas o aviso desapareceu. A tentativa de navegar pelo mapa ainda pediu confirmação. O teste de troca de aba no navegador sem interface gráfica manteve a página visível, por isso a reprodução usa o evento simulado.

O aviso e **Desfazer alterações** dependem de `wire:dirty`. A navegação e a proteção ao sair comparam os valores locais com os salvos. Uma atualização do componente pode sincronizar o estado do Livewire sem gravar a resposta no banco.

**Aceite** — usar a mesma comparação com a última seleção e a última marcação efetivamente salvas para a mensagem, o botão de desfazer e as proteções de saída. Testar atualização do relógio, reconexão, mapa, descarte, conflito entre abas e reabertura da sessão. [Relógio](../resources/js/exam-timer.js#L48) · [Indicador](../resources/views/livewire/exam-room.blade.php#L59) · [Comparação](../app/Livewire/ExamRoom.php#L173)

### 3. Alta · Imagens deslocam o conteúdo e podem ser transferidas de novo

Na questão 1 do primeiro dia do ENEM 2024 em inglês, a figura ficou com 358 × 636 px no Chromium a 390 px. O elemento chegou sem largura e altura declaradas. A soma dos deslocamentos de layout sem entrada recente foi 0,395 nessa abertura e 0,230 em 1.280 px. A página da questão 91 ficou em 0,040 no ensaio de 390 px. O efeito varia conforme a posição e a velocidade de carregamento da figura.

Em uma execução do Chromium, a mesma imagem de 718.363 bytes foi recebida três vezes com HTTP 200, na abertura, no aviso ao tentar avançar e ao salvar sem trocar de questão. Foram 2.155.089 bytes de imagem. O Firefox manteve uma transferência durante esses passos. O Chromium também manteve uma transferência na execução com rede simulada. A repetição depende do navegador e do momento da atualização.

O acervo versionado tem 247 questões atuais com imagens. No exemplo de inglês, a fonte e parte do enunciado estavam no recorte e também no texto da página. A duplicação aumenta a distância até as escolhas. A correção de uma questão com imagem também carrega o enunciado recolhido.

**Aceite** — reservar espaço usando as dimensões já registradas, evitar recriar imagens idênticas durante a atualização e medir os bytes por interação. Testar miniaturas legíveis com ampliação e recortes que preservem o conteúdo necessário. Conferir a autorização vigente a cada entrega, inclusive após retirada. [Renderização](../app/Editorial/EditorialMarkdown.php#L34) · [Mídia](../app/Http/Controllers/Study/StudyMediaController.php#L16) · [Dimensões](../app/Actions/Editorial/StoreEditorialMedia.php#L74)

### 4. Média · Os filtros exigem muita rolagem e os cartões perdem contexto

No catálogo geral a 390 px, o seletor de prova começava a 314 px do topo e **Aplicar filtros** a 1.051 px. A página tinha 5.934 px de altura antes de abrir o painel. Os 20 cartões da primeira página tinham texto cortado em quatro linhas e 20 botões com o mesmo nome, **Praticar esta questão**. O texto visível ajuda a explorar, mas é difícil antecipar qual item abrir a partir de uma lista de botões.

A seleção de ENEM 2024 pelo filtro colocou o foco no dia e no idioma, com o seletor à vista. Na consulta por número 1 sem escolher o idioma, apareceram corretamente dois cartões identificados por língua. Ao trocar de dia, a numeração anterior foi limpa. Esses comportamentos devem ser preservados.

**Aceite** — aproximar a aplicação dos filtros da escolha de prova, manter o refinamento avançado disponível e testar uma forma de ler o resumo completo. Incluir edição e número, ou outro identificador legível, no nome ou na descrição acessível da ação individual. [Filtros](../resources/views/catalog/index.blade.php#L25) · [Cartões](../resources/views/catalog/index.blade.php#L207) · [Corte visual](../resources/css/app.css#L566)

### 5. Média · O treino pede uma resposta sem orientar a escolha

Na questão 91, acionei **Enviar resposta** sem marcar uma alternativa. Nos dois navegadores houve uma requisição e a mensagem “Preencha o campo selection.” O foco terminou no corpo da página. A pessoa precisa interpretar um termo interno em inglês e reencontrar as alternativas.

**Aceite** — mostrar uma mensagem em português junto às alternativas, levar o foco ao grupo ou à primeira opção e permitir selecionar, deixar em branco ou usar **Não sei**. Tratar a falta de seleção localmente e preservar a validação no servidor. [Formulário](../resources/views/livewire/practice-session.blade.php#L37) · [Validação](../app/Actions/Practice/PracticeItem.php#L117)

### 6. Média · O menu de outras ações tem dois alertas de acessibilidade

No laboratório, abri **Outras ações** com Enter. O Axe apontou `label-content-name-mismatch` em **Não sei** e **Pular questão** nos dois navegadores. Os nomes acessíveis vêm dos títulos, enquanto os botões exibem também a descrição das consequências. A distinção entre os dois modos é útil e está bem explicada visualmente.

**Aceite** — conservar títulos curtos e descrições associadas, conferir o nome anunciado e o acionamento por voz, teclado e leitor de tela. Incluir o menu aberto no teste automatizado. [Botões](../resources/views/livewire/practice-session.blade.php#L53)

### 7. Baixa · A correção repete a resposta e a navegação pessoal pode orientar melhor

Quando a resposta está certa, a correção exibe o mesmo texto em **Sua resposta** e **Alternativa correta**. Uma confirmação única permitiria destacar a explicação ou o comentário. Entre as 3.078 questões atuais da cópia versionada, 1.592 usam somente gabarito oficial e 1.486 incluem comentário oficial. A diferença de profundidade é importante na escolha do estudo.

Na conta, a navegação pessoal usa duas linhas de três links. No histórico, o primeiro cartão começou a 355 px. Em Desempenho, o primeiro indicador começou a 646 px, após o período. Em Revisões, “Nenhuma revisão disponível agora” aparece acima de cartões com **Praticar esta questão**. A ação é válida para prática antecipada, mas exige que a pessoa entenda a diferença entre praticar e revisar no prazo.

**Aceite** — mostrar uma confirmação única para respostas corretas, indicar o tipo de correção antes de iniciar e esclarecer a prática antecipada. Dar destaque ao próximo estudo disponível e ao resumo do período selecionado. [Correção](../resources/views/components/question-feedback.blade.php#L11) · [Revisões](../resources/views/review/index.blade.php#L10) · [Desempenho](../resources/views/study/performance.blade.php#L6)

## Velocidade e animação

Medi oito navegações por endereço no Chromium a 390 × 844 px, com o mesmo contexto e cache de recursos reutilizado. Os tempos partem do início da navegação. O máximo é o maior valor observado, em milissegundos. A prévia foi acessada por HTTPS a partir da máquina do laboratório.

| Tela | Primeiro byte, mediana | Evento de carga, mediana | Maior carga |
|---|---:|---:|---:|
| Abertura | 42 | 52 | 101 |
| Estudar | 448 | 483 | 609 |
| Provas | 383 | 415 | 603 |
| Questões | 427 | 507 | 711 |
| ENEM 2024, segundo dia | 475 | 531 | 578 |
| Busca por “matemática” | 368 | 409 | 641 |

Nos três percursos, medi o intervalo entre clicar e encontrar o controle de destino. As nove interações Livewire por percurso tiveram medianas de 235 ms no Chromium a 390 px, 223 ms a 1.280 px e 280 ms no Firefox a 320 px. As 13 navegações por percurso tiveram medianas de 401, 411 e 491 ms, respectivamente. Os cinco passos cronometrados até o primeiro treino do ENEM totalizaram cerca de dois segundos no Chromium a 390 px, sem leitura ou rolagem.

Em uma execução com 1 Mbit/s e 100 ms de latência simulada, a abertura carregou em 606 ms, Estudar em 3.099 ms, o catálogo em 936 ms e a primeira questão ilustrada do simulado em 6.228 ms. O primeiro acesso a Estudar baixou 304.587 bytes de JavaScript do Livewire. O script foi reutilizado no catálogo. A figura do simulado levou 5.880 ms. Os maiores ganhos potenciais estão no carregamento da primeira página interna e na mídia. A consulta de Estudar calcula quatro grupos de contagens. Medir o tempo de cada consulta antes de alterar a estratégia. [Layout](../resources/views/components/layout.blade.php) · [Contagens](../app/Http/Controllers/Study/StudySelectionController.php#L135)

As transições de 120 ms e as entradas de 180 ms dão resposta visual breve. Ao abrir o grupo ENEM, o Chromium passou por 12 alturas em cerca de 320 ms, com intervalo máximo de 17 ms entre quadros observados. O Firefox abriu a altura completa e animou a opacidade, com intervalo máximo de 18 ms. Com movimento reduzido, os dois abriram sem transição. A expansão e o retorno do foco funcionam bem. A maior quebra de continuidade veio da rolagem e da chegada das imagens. [Movimento](../resources/css/app.css#L419)

## Cobertura e limites

- PASS em 84 estados de três percursos de visitante, sem transbordamento horizontal, em Chromium a 390 e 1.280 px e Firefox a 320 px. PASS nas regras selecionadas do Axe em 54 desses estados. Em Provas, a navegação manteve uma linha nas dez larguras entre 320 e 1.440 px testadas em ambos os navegadores.
- PASS em `npm run test:browser` com Chromium a 320 e 1.280 px em PostgreSQL descartável. No percurso adicional de conta a 390 px, 11 dos 12 estados por navegador passaram nas regras selecionadas do Axe. FAIL no menu **Outras ações**. As sondagens temporárias usaram Playwright 1.58.2. [Roteiro de regressão](../tests/Browser/study-smoke.mjs)
- O primeiro roteiro de medição procurou a seção diretamente dentro de `main` e falhou na sala de estudo. Ajustei a seleção para alcançar o componente Livewire. Corrigi também o seletor de filtros e repeti o ensaio após uma mudança de rede do Docker. O build do laboratório incluiu uma classe adicional do roteiro temporário. As medições de desempenho vieram da prévia publicada.
- NOT RUN para pessoas usuárias, leitor de tela, controle por voz, dispositivos físicos, zoom nativo, carga simultânea e medições de campo. Os tempos são amostras de laboratório. A auditoria atualizou a documentação e consultou a prévia sem publicar alterações na aplicação.
