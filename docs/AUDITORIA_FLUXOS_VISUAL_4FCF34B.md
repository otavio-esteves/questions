# Auditoria dos fluxos e do visual do Questions

**26/12/2026 · Revisão `4fcf34b` · Prévia autorizada e laboratório com conta verificada**

**A interface tem uma aparência sóbria, mas obriga a pessoa a descobrir onde começar, onde continuar e como conferir o que acabou de responder.** O caso mais grave é a retomada. Com um simulado ativo, a tela **Sessões em andamento** informa que não há nenhuma sessão. No catálogo, a escolha entre uma questão e um lote de dez aparece sem indicação antecipada do tamanho do lote.

O contraste entre as duas telas de entrada resume a dificuldade. A abertura apresenta uma ação principal. Ao clicar nela, o visitante recebe uma lista de 15 edições com 30 ações de mesmo nível. O menu **Estudar**, em outra tela, oferece seis objetivos. Para decidir qual usar, a pessoa precisa conhecer a estrutura do site. [Abertura](../resources/views/welcome.blade.php) · [Provas](../resources/views/exam/papers.blade.php) · [Objetivos](../resources/views/study/selection.blade.php)

## Percursos observados

Os toques abaixo começam na abertura da prévia e terminam quando o enunciado aparece. A contagem inclui os links e botões acionados, sem contar rolagem, leitura ou seleção da resposta. Os dois primeiros caminhos levam a um treino de dez itens do mesmo dia e edição.

| Intenção | Caminho observado | Toques |
|---|---|---:|
| Treinar o segundo dia do ENEM 2024 pela lista | Começar a estudar → Praticar na edição → 2º dia → Começar treino | 4 |
| Treinar o mesmo dia por objetivo | Começar a estudar → Estudar → ENEM → ENEM 2024 → Escolher dia e idioma → 2º dia → Começar treino | 7 |
| Praticar uma questão avulsa | Explorar questões → Praticar questão | 2 |
| Iniciar o simulado sugerido do ENEM 2024 | Começar a estudar → Simulado na edição → Iniciar simulado | 3 |

Na última linha, o formulário já vem preenchido com primeiro dia, inglês, 90 questões e 330 minutos. A escolha do idioma, do dia e do cronômetro pode acrescentar interações. A tabela descreve o caminho disponível, sem estimar tempo de uma pessoa real.

## Achados prioritários

### 1. Alta · A retomada do simulado fica escondida atrás da criação de outro

Iniciei um simulado de duas questões, salvei a primeira e cheguei à segunda. No navegador de 320 × 844 px, **Estudar** mostrou os objetivos, **Treinos** informou “Nenhuma sessão em andamento” e **Provas** mostrou as edições. Para retomar, precisei abrir **Simulado** em uma edição e rolar até **Seus simulados**. O link de retomada começou a 1.123 px do topo. Em 390 × 844 px, encontrei o simulado do ENEM abaixo do formulário de Motorista II.

**Mudança recomendada.** Mostrar os estudos ativos antes dos objetivos em Estudar e reunir treinos, revisões e simulados em uma lista de continuidade. Exibir edição ou assunto, posição, quantidade, prazo quando houver e a ação **Continuar**. Reservar **Novo simulado** para o formulário. **Aceite** em um toque a partir de Estudar, com o mesmo item e a seleção salva. [Lista atual](../app/Actions/Practice/PracticeItem.php#L31) · [Tela de sessões](../resources/views/practice/index.blade.php) · [Simulados](../resources/views/exam/index.blade.php#L71)

### 2. Alta · A seta do simulado parece falhar

Escolhi uma alternativa na primeira questão de inglês do ENEM 2024. Ao tocar na seta seguinte, a posição permaneceu em 1 de 2. Em 390 × 844 px, o foco ficou na seta, a rolagem ficou em zero e a mensagem de salvamento começou a 1.488 px do topo, **644 px abaixo da área visível**. O mesmo problema ocorreu em 320 px, com o aviso a 1.364 px. No treino, a seta seguinte já aparece desabilitada antes de responder.

**Mudança recomendada.** Ao tentar avançar com uma edição local, apresentar o aviso e as ações de salvar ou desfazer junto da navegação. Manter o rascunho e a confirmação explícita. **Aceite** com o aviso visível e anunciado junto ao controle acionado, incluindo teclado e enunciados com figuras. [Regra de navegação](../app/Livewire/ExamRoom.php#L85) · [Posição atual do aviso](../resources/views/livewire/exam-room.blade.php#L48)

### 3. Alta · A primeira escolha conduz a uma lista longa e muda o significado de Voltar

Em 390 × 844 px, a primeira tela de **Provas** mostra quatro edições da OAB. A ação de prática da CNH começa a 1.020 px e a do ENEM 2024 a 1.847 px do topo. A lista inteira tem 2.365 px. Depois de entrar por **Começar a estudar**, o botão **Voltar** levou a Estudar. Ao sair de um treino iniciado no catálogo filtrado, **Voltar** também levou a Estudar e a seleção do dia deixou de estar à vista.

**Mudança recomendada.** Dar à abertura e ao menu Estudar o mesmo destino, com retomada e escolha de objetivo. Deixar Provas como acesso direto às edições. Na lista, agrupar por família de prova e mostrar as edições recentes primeiro. Recuperar filtros e posição da lista ao voltar, com destino explícito quando a pessoa abriu um link direto. **Aceite** com ENEM, OAB, CNH e concursos visíveis na primeira tela e retorno à seleção de origem. [Entrada](../resources/views/welcome.blade.php) · [Retorno de Provas](../resources/views/exam/papers.blade.php#L1) · [Retorno do treino](../resources/views/practice/show.blade.php)

### 4. Alta · Praticar pode significar explorar, responder uma questão ou iniciar dez

O botão **Praticar** de uma edição abre o catálogo com banca, prova e ano já selecionados. O usuário reencontra **Começar treino**, **Montar simulado** e **Praticar questão**. No ENEM 2024, o estado inicial tem 184 itens e duas versões da questão 1. Antes de escolher dia e idioma, a ação de lote fica ausente, mas já existem ações individuais. Ao escolher o segundo dia, aparecem 89 itens. O treino começa com dez e, no ensaio, abriu na questão 117, enquanto o catálogo começava na 91.

**Mudança recomendada.** Usar **Ver questões** para abrir uma lista, **Treinar 10 questões** para o lote e **Praticar esta questão** para o item. Na edição, apresentar o dia, o idioma e a quantidade antes de iniciar. Explicar que a seleção do treino prioriza questões ainda não vistas. **Aceite** com a quantidade e o tipo de correção conhecidos antes do clique. [Catálogo](../resources/views/catalog/index.blade.php#L135) · [Seletor do ENEM](../resources/views/components/enem-days.blade.php) · [Seleção do treino](../app/Actions/Practice/StartStudySession.php#L72)

### 5. Alta · A correção perde espaço para a repetição do enunciado

Depois de responder “Não sei” no treino do ENEM, a interface repetiu o enunciado inteiro e destacou **Próxima questão**. Para conferir a resposta, precisei escolher **Ver gabarito**. Em uma questão avulsa de texto longo, a tela de 320 px mostrou “Resposta incorreta” e o texto repetido, sem ação de correção à vista. Em 768 × 900 px, após carregar a imagem do primeiro dia, o botão **Ver gabarito** ficou a 1.459 px do topo. Na conta, ao salvar nos favoritos a partir da explicação aberta, a página voltou ao estado com **Ver explicação**.

**Mudança recomendada.** Colocar resultado, **Ver gabarito** ou **Ver explicação** e avanço imediatamente após o título. Deixar o enunciado recolhível no feedback e preservar a leitura ao favoritar. Manter a liberação sob demanda e a correção de simulado somente após encerramento. **Aceite** com a ação de correção visível ao confirmar, sem rolar por todo o texto pela segunda vez. [Feedback do treino](../resources/views/livewire/practice-session.blade.php#L64) · [Contrato de liberação](13_CONTRATOS_E_ESTADOS.md#L55)

### 6. Média · Os treinos perdem identidade ao sair da sala

Deixei um treino de Motorista II na questão 1 e outro do ENEM na questão 2. A lista mostrou “Treino · Questão 1 de 10” e “Treino · Questão 2 de 10”, com data e hora. O cartão de retomada em Estudar indicou apenas a posição. **Encerrar sessão** de um treino em andamento aplicou a ação imediatamente e retirou o item da lista. Em uma questão avulsa, o botão **Ver resultado** levou a uma tela com a nota de um único item e a opção **Escolher outra atividade**, sem retorno à busca.

**Mudança recomendada.** Manter o nome da atividade e a origem ao retomar. Descrever a consequência de encerrar antes da confirmação. Oferecer **Voltar aos resultados da busca** ao finalizar uma questão avulsa. [Treinos](../resources/views/practice/index.blade.php) · [Resultado](../resources/views/livewire/practice-session.blade.php#L129)

### 7. Média · A configuração do simulado e a área pessoal competem pela atenção

O formulário do ENEM repete a quantidade na disponibilidade, na sugestão e no campo. A duração também aparece na sugestão, no campo e na instrução. Em 390 × 844 px, **Iniciar simulado** começou em 840 px e terminou em 884 px. Para desligar o cronômetro, foi necessário apagar o valor. Com conta verificada, **Simulados** destaca Provas na navegação superior e Simulados na área pessoal. Em Histórico, os três campos de filtro e o botão escuro precedem a primeira tentativa. O primeiro registro só começa depois de 600 px.

**Mudança recomendada.** Manter uma linha de contexto, os dois controles e uma escolha explícita de tempo. Reservar a ênfase visual para iniciar ou retomar. Em Meu estudo, priorizar registros e recolher filtros. Na área pessoal, manter a indicação de seção coerente com o caminho de entrada. [Configuração](../resources/views/exam/index.blade.php) · [Histórico](../resources/views/study/history.blade.php) · [Navegação](../resources/views/components/layout.blade.php#L21)

### 8. Média · Algumas trilhas terminam em uma página sem atividade

O cartão **Resolução de problemas** tem seta e aparência de ação. Ao abri-lo, encontrei só a mensagem de preparação e **Voltar**. Em entrevistas, a trilha de Algoritmos trouxe uma fonte externa. O objetivo inicial comunica “Perguntas e preparação por profissão”, enquanto a indicação de fontes aparece depois. O estado “Sem questões disponíveis” já tem um tratamento distinto em Análise de dados.

**Mudança recomendada.** Aplicar o tratamento de indisponibilidade aos temas sem ação e identificar as trilhas de leitura antes de entrar. Manter o acesso às fontes com rótulo explícito. [Escolhas](../app/Http/Controllers/Study/StudySelectionController.php#L185) · [Atividade](../resources/views/study/activity.blade.php#L48)

## Direção visual

Preservar a tipografia, o contraste neutro, a coluna de leitura e os dois temas. A tela de atividade do ENEM é uma boa referência para as escolhas de modo. Ela mostra o conteúdo disponível, explica quando ocorre a correção e dá destaque a uma ação. A sala de Motorista II também funcionou bem no celular, com as alternativas alinhadas e o envio visível na primeira tela.

O problema de hierarquia aparece quando as mesmas decisões voltam em telas consecutivas. A primeira intervenção deve reunir a retomada e a escolha de objetivo em Estudar. A segunda deve aproximar os avisos e a correção dos controles que os acionam. A terceira deve simplificar a seleção de prova e a configuração do simulado. [Guia visual](07_UX_ACESSIBILIDADE.md) · [Referência navegável](references/guia-interface.html)

## Evidência e limites

Usei Playwright 1.58.2 em uma cópia isolada da prévia com 3.078 questões e em um laboratório com 67 itens fictícios e conta de teste. A cópia do catálogo excluiu as sessões e tentativas existentes. Registrei **148 estados**, incluindo repetições em larguras diferentes. Conferi os percursos em Chromium a 320 × 844, 390 × 844 e 768 × 900 px e em Firefox a 1.440 × 900 px no tema escuro. As medições verticais usam CSS px desde o topo do documento.

**PASS** na verificação de largura do documento nos 148 estados e nas regras selecionadas do Axe em 26 estados. **FAIL** nos critérios de descoberta, retorno, clareza das ações e visibilidade dos avisos descritos acima. **NOT RUN** para avaliação com participantes, dispositivos físicos, leitor de tela, zoom nativo e revisão manual completa de acessibilidade. A galeria local `storage/app/private/auditoria-ux-4fcf34b/index.html` reúne 29 capturas comentadas. O subdiretório `shots` conserva os registros completos. A auditoria foi observacional e não alterou a aplicação.
