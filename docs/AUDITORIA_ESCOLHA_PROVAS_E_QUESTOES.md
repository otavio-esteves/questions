# Escolha de provas e questões no Questions

**26/12/2026 · Prévia após a publicação dos cartões e do alinhamento**

O problema central é a perda de contexto entre telas. Uma pessoa escolhe uma área ou uma edição, mas precisa reencontrar essa escolha no catálogo. Ao voltar, pode cair em outro caminho. O caso mais grave é a trilha de CNH que indica indisponibilidade para um tema com 614 questões.

## O que funciona

As quatro famílias de Provas aparecem na primeira tela a 320 px. O cartão de cada família abre suas edições. A configuração de simulado mostra quantidade, duração e opção sem cronômetro. Depois de abrir uma questão avulsa e voltar, o foco retorna ao cartão exato. O retorno à questão 91 do ENEM 2024 funcionou no ensaio. Vale preservar esse comportamento.

## Percursos observados

Contagem de ações desde a abertura, incluindo o clique que abre o primeiro enunciado. Rolagem, leitura e escolha de alternativa ficam fora da contagem. Os percursos de treino abaixo usam o mesmo segundo dia do ENEM 2024.

| Intenção | Caminho | Ações |
|---|---|---:|
| Treinar pela trilha | Começar a estudar → ENEM → ENEM 2024 → Escolher dia e idioma → 2º dia → Treinar 10 questões | 6 |
| Treinar pela lista | Começar a estudar → Provas → ENEM → Ver questões do ENEM 2024 → 2º dia → Treinar 10 questões | 6 |
| Simular o primeiro dia em inglês | Começar a estudar → Provas → ENEM → Simulado do ENEM 2024 → Iniciar simulado | 5 |
| Praticar um item do catálogo geral | Explorar questões → Praticar esta questão | 2 |

Em Estudar, **Escolha o assunto** reúne quatro áreas e cinco anos no mesmo nível. Em Provas, o ano vem antes do modo. Em Questões, o modo aparece antes de se escolher qualquer prova. O usuário precisa conhecer os três caminhos para prever o que cada botão vai abrir.

## Achados e critérios de correção

### 1. Alta · A trilha da CNH esconde 614 questões

Em **Estudar → CNH**, o cartão **Na direção da segurança** diz “Sem questões disponíveis”. O endereço direto informa que o conteúdo está em preparação. Em **Questões → Refinar filtros → Assunto → Na direção da segurança**, o mesmo tema oferece 614 questões. A trilha procura `direcao-segura` e o catálogo usa `na-direcao-da-seguranca`. A contagem e o acesso à atividade dependem da mesma chave.

**Aceite** — A trilha mostra o total do catálogo e abre o mesmo conjunto, inclusive quando o total mudar. Manter o endereço de atividade atual. [Trilhas](../app/Study/StudyPaths.php#L58) · [Contagem](../app/Http/Controllers/Study/StudySelectionController.php#L131)

### 2. Alta · O simulado geral parece pertencer à edição do item atual

Em **Questões → Montar simulado**, a tela ofereceu 3.078 questões, lote de dez e tempo desativado. O ensaio produziu dez itens de cinco anos do ENEM. O primeiro era de 2024 e o segundo de 2023. Ao voltar a Estudar, a sessão apareceu como **ENEM 2023**. O título usa a origem do item atual quando falta uma edição nos filtros. O lote geral usa a ordem de identificação das revisões. A composição observada é uma amostra, sem garantia de distribuição entre provas.

**Aceite** — Exibir o escopo antes de iniciar e manter um título estável na retomada. Usar **Simulado misto** para o catálogo geral e o recorte escolhido nos demais casos. Identificar a prova de cada item na sala. [Seleção](../app/Actions/Practice/StartStudySession.php#L118) · [Título](../app/Models/StudySession.php#L29) · [Item atual](../app/Study/StudyActor.php#L40)

### 3. Alta · O ENEM pede uma escolha fora da tela

Em **Questões → Refinar filtros → Prova ou banco → ENEM 2024 → Aplicar filtros**, a página abriu com 184 itens e dois cartões de questão 1, um por idioma. Os botões de treino e simulado desapareceram. A orientação e as opções de dia ficaram acima da janela. Em 390 × 844 px, o seletor começou a −149 px e terminou na borda superior. A âncora de resultados leva a pessoa para depois da decisão necessária.

Em **Provas → ENEM → Ver questões**, os filtros de banca, edição e ano ocupam espaço antes do seletor. O total de 184 inclui as duas versões das cinco questões de língua estrangeira. Para um idioma, há 90 itens no primeiro dia e 89 no segundo. Por esse motivo, o total do banco e a soma dos dias de uma escolha diferem.

**Aceite** — Ao selecionar uma edição, mostrar o nome, o dia, o idioma e a quantidade da seleção junto às ações. Manter **Todos os itens** como opção de consulta. Em 320 e 390 px, o foco deve chegar ao seletor quando faltar uma decisão. [Catálogo](../resources/views/catalog/index.blade.php#L132) · [Seletor](../resources/views/components/enem-days.blade.php#L11)

### 4. Alta · Escolher um idioma amplia o recorte sem confirmação

Em **Estudar → ENEM → Linguagens → Ver questões**, selecionei ENEM 2024. O catálogo mostrou 50 itens. Ao escolher **1º dia · Inglês**, o filtro de área sumiu e a seleção passou a 90 questões, incluindo Ciências humanas. A regra de troca remove área, disciplina, assunto e cargo também na primeira escolha. A mensagem sobre essa remoção fica acima dos resultados quando o catálogo chega por filtros.

**Aceite** — Preservar os filtros compatíveis. Ao mudar para um dia incompatível, indicar o que vai sair e oferecer a escolha de ampliar o recorte. Conferir a seleção tanto na lista quanto no treino e no simulado. [Troca de dia](../resources/views/components/enem-days.blade.php#L7) · [Recorte por dia](../app/Actions/Catalog/ListEligibleQuestions.php#L246)

### 5. Alta · O retorno perde a origem e o formulário perde escolhas

Após iniciar o treino pela trilha do ENEM 2024, **Voltar** recuperou os 89 itens do segundo dia. A escolha de dia ficou fora da janela. O segundo **Voltar** abriu Provas, embora o caminho tivesse começado em Estudar. O formulário de início envia os filtros e a página, mas omite o contexto da trilha. O retorno à questão avulsa funciona melhor porque usa a âncora do cartão.

O simulado também perdeu opções ao trocar de idioma. Configurei cinco questões e marquei **Sem cronômetro** em espanhol. Em inglês, a quantidade voltou a 90 e o relógio a 330 minutos. Ao trocar de dia na configuração e voltar ao catálogo, a página 5 do dia anterior foi reaplicada ao novo dia.

**Aceite** — Preservar origem, filtros, página e posição para a mesma seleção. Quando mudar a seleção, começar pela página 1. Manter quantidade e tempo escolhidos se forem válidos para o novo recorte. Explicar os ajustes obrigatórios. [Formulários](../resources/views/catalog/index.blade.php#L140) · [Origem da sessão](../app/Actions/Practice/StartStudySession.php#L164) · [Retorno do simulado](../app/Http/Controllers/Exam/ExamController.php#L54)

### 6. Média · A escolha de provas depende de filtros redundantes

Após abrir o ENEM 2024 por Provas, a lista **Prova ou banco** tinha apenas **Todas** e **ENEM 2024**. Para chegar a 2025, precisei limpar o ano, aplicar, reabrir filtros e selecionar a edição. Ao remover só a prova, a banca e o ano continuaram restringindo o catálogo. O filtro de prova fica depois de Área, Disciplina, Assunto, Tipo e Dificuldade.

**Aceite** — Permitir trocar de edição diretamente. Identificar banca e ano como dados da edição quando vierem da escolha de prova. Manter filtros independentes aplicados pela pessoa. Separar a escolha de prova da busca por assunto. [Lista de opções](../app/Http/Controllers/Catalog/CatalogController.php#L29) · [Filtros](../resources/views/catalog/index.blade.php#L77)

### 7. Média · A lista não oferece acesso por número nem seleção de caderno

No segundo dia do ENEM 2024, **117** encontrou a questão 176 e **Questão 117** devolveu zero. Uma frase do enunciado encontrou a questão 117. A busca textual cumpre o rótulo **Buscar no enunciado**. Quem já tem o número precisa percorrer páginas ou conhecer o texto.

Em **Motorista II → Ver questões**, a lista começou pela questão 1. Para ver o caderno tipo 2, precisei entrar em **Montar simulado**, trocar o caderno e voltar. A lista passou a começar pelos itens 15, 4 e 2 do tipo 1. A indicação do caderno ficou acima da âncora. A ordem do treino é outra, pois prioriza itens ainda não vistos.

**Aceite** — Oferecer **Ir à questão** nas edições numeradas, com identificação de dia, idioma e caderno quando necessário. Exibir o seletor de caderno na lista da FGV e distinguir a posição no caderno da referência usada na correção. [Busca](../app/Actions/Catalog/ListEligibleQuestions.php#L221) · [Ordenação](../app/Actions/Catalog/ListEligibleQuestions.php#L80) · [Caderno](../resources/views/exam/index.blade.php#L18)

### 8. Média · Alguns cartões prometem uma ação diferente do destino

**Simulado de prova teórica**, em CNH, abre uma tela cujo botão principal é **Treinar 10 questões**. O simulado de 30 questões e 60 minutos aparece como segunda opção. Os concursos de Motorista II e Agente de Fiscalização de Trânsito aparecem em CNH dentro de Estudar e em Concursos dentro de Provas. Os cartões de áreas, edições e bancos têm o mesmo tratamento.

**Aceite** — Nomear o banco da CNH como **Prova teórica da CNH** quando houver escolha de modo. Reservar **Simulado** para o acesso direto à configuração. Separar **Por área** e **Por edição** no ENEM e usar a mesma classificação de concursos nos dois caminhos. [Objetivos](../app/Study/StudyPaths.php#L29) · [Atividade](../resources/views/study/activity.blade.php#L12)

## Revisão visual

**PASS** para largura do documento, altura dos controles medidos, alinhamento de pares nas mesmas linhas e ausência de sobreposição nos 140 estados. A busca, os botões das edições, o seletor de idioma e os campos de quantidade e tempo ficaram alinhados. A opção sem cronômetro desativou e reativou o campo de tempo. O Axe retornou zero violações nas regras selecionadas em 40 estados.

**Pendente** — O campo de prova recorta nomes longos. A 390 px, o título do CPNU termina em “Ciência, dados e”. No catálogo geral, a primeira ação de prática terminou a 661 px do topo. Em Motorista II, terminou a 858 px e, no ENEM 2024 sem dia selecionado, a 912 px. A janela tinha 844 px. Na lista filtrada do segundo dia, o botão voltou a ficar visível a 500 px. Reduzir a repetição de edição, banca e ano e dar espaço ao nome completo da prova. [Estilos](../resources/css/app.css#L373)

## Fluxo proposto

Usar uma única tela por edição, acessível de Estudar e Provas. Nela, a pessoa escolhe o recorte e vê **Treinar 10 questões**, **Montar simulado** e **Ver questões** com a quantidade e o tipo de correção. A lista serve para localizar itens específicos. O catálogo geral informa o escopo antes de qualquer início. A correção da chave da CNH pode ser entregue isoladamente.

## Evidência e limites

Usei Playwright 1.58.2 na prévia por HTTPS para a inspeção visual e uma cópia isolada do acervo com 3.078 questões elegíveis para iniciar sessões. A cópia começou sem tentativas ou sessões. Os 140 estados correspondem a 20 telas em sete combinações de navegador e largura. Chromium em 320, 360, 390, 461 e 768 px. Firefox em 320 e 1.440 px, com tema escuro na última largura. A altura foi de 844 px até 461 px e de 900 px nas demais. As medidas usam pixels CSS.

O roteiro de troca de edição encontrou apenas a opção corrente e foi repetido após limpar o ano. A galeria privada `storage/app/private/auditoria-escolha-20261226/index.html` contém 21 capturas comentadas. **NOT RUN** para avaliação com participantes, aparelhos físicos, leitor de tela, zoom nativo e revisão completa das telas de conta e editorial. Esta etapa foi de auditoria.
