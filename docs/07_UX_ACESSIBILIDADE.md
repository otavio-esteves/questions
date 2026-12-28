# 07 — Experiência de uso e acessibilidade

O Questions retoma a abertura centrada do [guia navegável](references/guia-interface.html). A interface usa a tipografia sem serifa do sistema, superfícies neutras nos temas claro e escuro e uma única ação de maior contraste em cada etapa. O acento discreto indica foco e seleção. As áreas de estudo mantêm uma coluna de leitura. O botão Voltar usa um fundo neutro. Na abertura, Fazer login usa a superfície do tema e Criar conta tem preenchimento suave.

## Mapa de telas (rotas web sugeridas)

| Rota | Conteúdo |
|---|---|
| `/` | entrada centrada para começar a estudar, com acesso secundário ao catálogo e à conta |
| `/estudar` e atividades | escolha de assunto, treino e simulado com destinos consistentes, retomada e revisões devidas |
| `/provas` e `/provas/edicao` | famílias de provas e bancos, escolha de dia, idioma ou caderno e acesso aos modos de estudo |
| `/questoes` | busca simples e filtros URL, contagem, paginação, iniciar treino; cards sem gabarito |
| `/treinos` | sessões retomáveis do visitante ou da conta, posição e encerramento |
| `/treino/{session}` | contexto/assunto, questão, alternativas, confirmar, não sei, pular; feedback e próxima |
| `/simulados` | criar por filtros, quantidade e duração opcional; retomar/listar anteriores |
| `/simulados/{session}` | progresso, timer, navegação por item, marcar para conferir, finalizar e consultar a correção após o encerramento |
| `/revisoes` | itens devidos, suspensos, início do lote e motivo da revisão |
| `/historico`, `/favoritos`, `/erros`, `/desempenho` | listagens paginadas e estatísticas com denominador |
| `/conta`, `/privacidade`, `/termos` | sessão, dados e transparência |
| `/admin/...` | filas editoriais, taxonomia, editor preview, revisão, denúncia, log |

## Escolha de provas e questões

Estudar organiza o ENEM por área e por edição. Provas abre o mesmo cartão de atividade por edição. O título identifica a prova e os controles exibem o recorte antes das ações. No ENEM, escolher dia e idioma habilita treino e simulado. A consulta de todas as questões inclui as duas versões de língua estrangeira. Na FGV, o número do caderno tipo 2 aparece junto à referência do tipo 1.

O catálogo pesquisa o texto legível do enunciado, incluindo descrições de imagens e rótulos dos links. O número escolhido permanece ao buscar ou refinar a mesma seleção. A troca de edição, dia, idioma ou caderno reinicia a numeração e a paginação. Ao trocar de edição, Voltar abre o cartão da prova selecionada. A configuração do simulado conserva a quantidade e o tempo escolhidos dentro dos limites disponíveis. O catálogo geral identifica o simulado misto antes do início e na retomada. Sessões de uma questão mostram o número da prova quando disponível.

No caderno tipo 2 da FGV, o treino e o simulado mostram o número da questão naquele caderno e a referência do tipo 1. A correção conserva os dois identificadores. A posição no lote indica o progresso da sessão e pode mudar conforme o filtro.

## Fluxo de treino

```
Assunto > tópico                                Questão 3
[Enunciado legível, fórmulas, figura se houver]
( ) A  Alternativa
( ) B  Alternativa
( ) C  Alternativa
( ) D  Alternativa
( ) Deixar em branco  [ ] Marcar para conferir neste treino
[Enviar resposta]  [Outras ações]
```

Treino e simulado exibem os dois controles logo abaixo das alternativas. No treino, **Deixar em branco** habilita **Avançar sem responder** e registra a questão como pulada. O menu **Outras ações** oferece **Não sei** e **Pular questão**. A marcação acompanha o envio ou o avanço e aparece com uma estrela e o rótulo “Marcada” na correção do treino.

O resultado de um treino concluído mostra acertos sobre o total de itens válidos, incluindo os brancos. Se todos estiverem indisponíveis, a tela mostra **Nota indisponível**. Ao voltar ao endereço de uma sessão encerrada pela pessoa, a tela mostra **Treino encerrado**. O vencimento do prazo mostra **Treino expirado**.

Selecionar não dispara requisição. Confirmar desabilita enquanto pendente e preserva a seleção se houver falha. Após confirmar, o foco vai para o título com o resultado textual. **Ver explicação** abre a correção da questão respondida, com a escolha, a alternativa correta, a explicação e a fonte. **Ocultar explicação** devolve o foco ao controle. O resultado do treino agrega as explicações das questões respondidas e puladas e devolve o foco ao número selecionado quando a pessoa volta da leitura. As setas circulares permitem voltar a itens já visitados com rótulos acessíveis, e o foco acompanha o título da questão. Uma nova sessão mantém o histórico da tentativa anterior.

## Simulado

O mapa do simulado e os mapas de correção usam quadrados iguais em colunas alinhadas. O número fica acima dos símbolos de estado e da estrela. O rótulo acessível de cada botão informa a questão e a marcação.

Timer visual calcula `expires_at - estimatedServerNow`, ressincroniza ao retornar à aba, sem request por segundo; servidor decide. Alterações salvas com status “salvando/salvo/falhou”; não navegar silenciosamente com erro, permitir retry. Navegação por número com estado textual/aria (respondida, em branco, marcada), não por cor. Finalizar pede confirmação se brancos; expiração mostra resultado ou erro recuperável. Sem feedback, gabarito ou dica antes de finalização. Duração opcional e opção sem tempo por padrão. Nenhuma pontuação perdida por simples falha de rede sem mensagem; prazo real continua valendo.

## Acessibilidade e responsividade

Alvo WCAG 2.2 AA; não declarar conformidade antes de auditoria. HTML semântico, `fieldset/legend`, rádios nativos, label clicável, landmarks, skip link, foco visível e não coberto; navegação inteira via teclado. Atalhos opcionais sem conflitar com inputs/leitores. Contraste 4,5:1 texto normal, 3:1 texto grande/componentes relevantes; alvo mínimo 24x24 CSS px com exceções da norma, preferir 44x44. Reflow 320 CSS px, zoom, fontes escaláveis, evitar truncamento de alternativas, rolagem horizontal localizada em fórmulas/código. Respeitar reduced motion. KaTeX com MathML, imagens alt, gráficos acompanhados de tabela. Formulários com erro associado a campo, autenticação compatível com gerenciadores de senhas. Mensagens de erro e loading acessíveis.

Testar desktop, Android navegador, 320/390/768/1440 px; teclado e leitor (NVDA ou VoiceOver/TalkBack conforme disponibilidade). Não bloquear copiar texto, zoom ou botão voltar. Incluir estado vazio, indisponibilidade, timeout, 403/404/429, sessão expirada e conteúdo retirado. Não revelar detalhes internos em erros.

## Estados que faltavam detalhar

Treino com timeout indeterminado mantém seleção, payload e request_id. Mensagem: “Não foi possível confirmar o recebimento. Tente reenviar.” Reenviar reutiliza a mesma operação; antes de trocar resposta pendente, consultar o estado. Não tratar falha de rede como erro pedagógico.

No simulado, seleção e marcação ficam locais até **Salvar e avançar** ou **Salvar resposta**. As duas mudanças compartilham a versão esperada do item e seguem na mesma requisição. Sair com alterações locais pode acionar a confirmação nativa do navegador. Navegação e finalização pedem que a pessoa salve ou descarte alterações pendentes. Um conflito mostra a versão salva e permite reaplicar a escolha. A tela de confirmação recebe foco e **Revisar respostas** abre o mapa.

Timer usa estimativa de server_time + relógio monotônico, ressincronizada ao retornar à aba. Sem polling por segundo e sem anúncios a cada segundo para leitor de tela. Zero visual não é confirmação de finalização; consultar servidor, manter erro recuperável. Tempo desligável antes do início permanece padrão.

Conteúdo retirado mostra marcador genérico e mantém navegação. Nenhuma explicação escondida em accordion, tooltip, alt, nome de arquivo ou preload antes de autorização. Sessão expirada (419), conflito (409), limitação (429), offline e recurso indisponível têm estados próprios.

## Componentes e consistência visual

Criar somente componentes com uso real: layouts público/conta/admin, filtros, questão, opções, feedback, progresso, mapa do simulado, status de salvamento, empty state, erro de formulário, confirmação e paginação. Tokens centrais de tipografia/espaço/cor/foco, leitura confortável e uma ação principal por estado. Claro/escuro exige contraste nos dois; não declarar conformidade por usar um componente pronto.

Os cartões de Estudar, Provas, Questões e Sessões usam o mesmo fundo, borda, raio e espaçamento. O título identifica a atividade e o texto secundário mostra o contexto. Os botões de consulta e prática individual usam fundo branco no tema claro e a superfície do cartão no escuro. A ação principal de cada etapa recebe o maior contraste. [Estilos compartilhados](../resources/css/app.css)

Os botões e os campos de uma mesma linha compartilham a altura mínima de 44 px. Nos formulários de conta, a altura mínima é de 48 px. Os controles lado a lado alinham as duas bordas mesmo quando um rótulo ocupa duas linhas. A opção Sem cronômetro ocupa uma linha própria acima dos campos de quantidade e tempo.

A navegação principal dá acesso a Estudar, Provas, Questões, Sessões e, para a conta com acesso ao estudo pessoal, Meu estudo. Na prévia autorizada, esse menu aparece assim que o estudante entra na conta. Na prévia de demonstração sem provas autorizadas, a navegação omite Provas. O tema segue a preferência do sistema. A correção separa o raciocínio da análise das alternativas, e a denúncia usa a revisão autorizada para a sessão. No catálogo, a busca textual considera o enunciado publicado, e cada filtro aplicado pode ser retirado individualmente. O formulário editorial reúne os erros de validação em links para campos e seções. [Auditoria de referência](AUDITORIA_VISUAL_UI_UX.md)

As páginas de estudo, catálogo e editorial usam a coluna de leitura de até 39 rem. Login e configurações usam 26 rem. O botão Voltar acompanha a borda da coluna. A página de atividade alinha os botões de treino e simulado na mesma altura quando há espaço para os dois cartões. Em telas estreitas, as opções ficam empilhadas. A navegação de Meu estudo organiza os seis destinos em duas linhas de três. A abertura e os resultados conservam a composição centralizada.

As opções de questão e de conta abrem junto ao controle de origem. Escape fecha o menu e devolve o foco ao controle. Busca, filtros e paginação do catálogo devolvem o foco à região de resultados ou à escolha de dia e idioma. No simulado, desfazer um rascunho devolve o foco à alternativa salva ou à primeira alternativa disponível. As transições de 120 a 180 ms realçam as mudanças locais, com pequenos deslocamentos e desaceleração. Filtros, mapas e famílias de provas usam a expansão nativa, com animação de altura onde há suporte. Em outros navegadores, a lista de provas aparece gradualmente ao abrir. Com movimento reduzido, a mudança é imediata.

## Registro da reavaliação local

A inspeção anterior mediu contraste de 16,60:1 para texto em área elevada, 7,01:1 para texto secundário sobre o fundo de hover, 9,40:1 para erro e 11,16:1 para acerto sobre a área elevada. O contorno de foco sobre o fundo de hover media 12,46:1. A borda interativa passou de 2,92:1 para 3,29:1 naquele par de cores. [Tokens e estados atuais](../resources/css/app.css)

O percurso automatizado cobre foco do menu, escolha de alternativa por teclado, foco no título após feedback e finalização, erros de rede recuperáveis e reflow em 320 e 1.280 CSS px. O cronômetro tem rótulo, valor textual e opção sem duração na criação. O teste observa o tempo mudar sem mutação de rede. Axe verifica os estados definidos na suíte. [Playwright](../tests/Browser/study-smoke.mjs)

| Verificação manual de lançamento | Evidência |
|---|---|
| Teclado e foco | NOT RUN no conjunto manual. Percorrer com Tab, Shift+Tab, Enter, Espaço e Escape. Registrar ordem, visibilidade do foco, retorno após diálogos, erros e correção. |
| Leitor de tela | NOT RUN. Registrar navegador, leitor, sistema e anúncios de campo, erros, MathML, feedback, navegação do simulado e expiração. |
| Zoom nativo e dispositivos | NOT RUN. Repetir a 200% e 400% no navegador e em um dispositivo real. Conferir menus, texto, imagens, formulários e rolagem de fórmulas. |
| Contraste e tempo | Inspeção de amostra registrada acima. NOT RUN para estados completos, contraste em mídia e leitor/cronômetro. Exercitar sem tempo, com tempo, mudança de aba, perda de rede, retorno e expiração. |
