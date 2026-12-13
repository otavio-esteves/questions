# 07 — Experiência de uso e acessibilidade

Identidade proposta: tipografia legível, visual editorial limpo, claro/escuro respeitando sistema, contraste suficiente, azul ou neutro como cor de ação (paleta final não decidida). Sem feed infinito, mascotes obrigatórios, anúncios, confete recorrente ou pop-ups de cadastro. Conteúdo é protagonista.

## Mapa de telas (rotas web sugeridas)

| Rota | Conteúdo |
|---|---|
| `/` | propósito, CTA praticar sem conta, assuntos disponíveis, limites de cobertura |
| `/questoes` | busca simples e filtros URL, contagem, paginação, iniciar treino; cards sem gabarito |
| `/treino/{session}` | contexto/assunto, questão, alternativas, confirmar, não sei, pular; feedback e próxima |
| `/simulados` | criar por filtros, quantidade e duração opcional; retomar/listar anteriores |
| `/simulados/{session}` | progresso, timer, navegação por item, marcar para revisar, finalizar |
| `/simulados/{session}/resultado` | nota, contagens, navegação e explicações após fim |
| `/revisoes` | itens devidos, suspensos, início do lote e motivo da revisão |
| `/historico`, `/favoritos`, `/erros`, `/desempenho` | listagens paginadas e estatísticas com denominador |
| `/conta`, `/privacidade`, `/termos` | sessão, dados e transparência |
| `/admin/...` | filas editoriais, taxonomia, editor preview, revisão, denúncia, log |

## Fluxo de treino

```
Assunto > tópico                                Questão 3
[Enunciado legível, fórmulas, figura se houver]
( ) A  Alternativa
( ) B  Alternativa
( ) C  Alternativa
( ) D  Alternativa
[Confirmar resposta]  [Não sei]  [Pular]
```

Selecionar não dispara requisição. Confirmar desabilita enquanto pendente, preserva seleção se falha. Após confirmação: mensagem textual “Correta” / “Incorreta” / “Não sei”, identificar escolha e correta, explicação geral e cada opção, fonte/versão, favoritar/reportar, próxima questão. Feedback não depende de cor e não desaparece automaticamente. Foco direcionado ao título do feedback; anunciar status via live region sem duplicar leitura. Após próxima, foco ao título da questão. Não mostrar “tentar novamente” como se fosse primeira tentativa; nova sessão mantém histórico separado.

## Simulado

Timer visual calcula `expires_at - estimatedServerNow`, ressincroniza ao retornar à aba, sem request por segundo; servidor decide. Alterações salvas com status “salvando/salvo/falhou”; não navegar silenciosamente com erro, permitir retry. Navegação por número com estado textual/aria (respondida, em branco, marcada), não por cor. Finalizar pede confirmação se brancos; expiração mostra resultado ou erro recuperável. Sem feedback, gabarito ou dica antes de finalização. Duração opcional e opção sem tempo por padrão. Nenhuma pontuação perdida por simples falha de rede sem mensagem; prazo real continua valendo.

## Acessibilidade e responsividade

Alvo WCAG 2.2 AA; não declarar conformidade antes de auditoria. HTML semântico, `fieldset/legend`, rádios nativos, label clicável, landmarks, skip link, foco visível e não coberto; navegação inteira via teclado. Atalhos opcionais sem conflitar com inputs/leitores. Contraste 4,5:1 texto normal, 3:1 texto grande/componentes relevantes; alvo mínimo 24x24 CSS px com exceções da norma, preferir 44x44. Reflow 320 CSS px, zoom, fontes escaláveis, evitar truncamento de alternativas, rolagem horizontal localizada em fórmulas/código. Respeitar reduced motion. KaTeX com MathML, imagens alt, gráficos acompanhados de tabela. Formulários com erro associado a campo, autenticação compatível com gerenciadores de senhas. Mensagens de erro e loading acessíveis.

Testar desktop, Android navegador, 320/390/768/1440 px; teclado e leitor (NVDA ou VoiceOver/TalkBack conforme disponibilidade). Não bloquear copiar texto, zoom ou botão voltar. Incluir estado vazio, indisponibilidade, timeout, 403/404/429, sessão expirada e conteúdo retirado. Não revelar detalhes internos em erros.

## Estados que faltavam detalhar

Treino com timeout indeterminado mantém seleção, payload e request_id. Mensagem: “Não foi possível confirmar o recebimento. Tente reenviar.” Reenviar reutiliza a mesma operação; antes de trocar resposta pendente, consultar o estado. Não tratar falha de rede como erro pedagógico.

Autosave de simulado serializa requests por item; seleção e marcação compartilham expected_version. Não aplicar resposta antiga sobre escolha local mais nova. Conflito mostra versão atual e permite reaplicar explicitamente a escolha; sem last-write-wins. Ao finalizar, esperar saves ou avisar quais mudanças não chegaram; fechar o navegador/crash não garante persistência.

Timer usa estimativa de server_time + relógio monotônico, ressincronizada ao retornar à aba. Sem polling por segundo e sem anúncios a cada segundo para leitor de tela. Zero visual não é confirmação de finalização; consultar servidor, manter erro recuperável. Tempo desligável antes do início permanece padrão.

Conteúdo retirado mostra marcador genérico e mantém navegação. Nenhuma explicação escondida em accordion, tooltip, alt, nome de arquivo ou preload antes de autorização. Sessão expirada (419), conflito (409), limitação (429), offline e recurso indisponível têm estados próprios.

## Componentes e consistência visual

Criar somente componentes com uso real: layouts público/conta/admin, filtros, questão, opções, feedback, progresso, mapa do simulado, status de salvamento, empty state, erro de formulário, confirmação e paginação. Tokens centrais de tipografia/espaço/cor/foco, leitura confortável e uma ação principal por estado. Claro/escuro exige contraste nos dois; não declarar conformidade por usar um componente pronto.

## Registro da reavaliação local

A inspeção das cores CSS mediu contraste de 16,60:1 para texto em área elevada, 7,01:1 para texto secundário sobre o fundo de hover, 9,40:1 para erro e 11,16:1 para acerto sobre a área elevada. O contorno de foco sobre o fundo de hover mede 12,46:1. A borda interativa anterior media 2,92:1 sobre esse fundo. A cor de borda passou a `#707070`, com 3,29:1 na mesma combinação. [Tokens e estados](../resources/css/app.css)

O percurso automatizado cobre foco do menu, escolha de alternativa por teclado, foco no título após feedback e finalização, erros de rede recuperáveis e reflow em 320 e 1.280 CSS px. O cronômetro tem rótulo, valor textual e opção sem duração na criação. O teste observa o tempo mudar sem mutação de rede. Axe verifica os estados definidos na suíte. [Playwright](../tests/Browser/study-smoke.mjs)

| Verificação manual de lançamento | Evidência |
|---|---|
| Teclado e foco | NOT RUN no conjunto manual. Percorrer com Tab, Shift+Tab, Enter, Espaço e Escape. Registrar ordem, visibilidade do foco, retorno após diálogos, erros e correção. |
| Leitor de tela | NOT RUN. Registrar navegador, leitor, sistema e anúncios de campo, erros, MathML, feedback, navegação do simulado e expiração. |
| Zoom nativo e dispositivos | NOT RUN. Repetir a 200% e 400% no navegador e em um dispositivo real. Conferir menus, texto, imagens, formulários e rolagem de fórmulas. |
| Contraste e tempo | Inspeção de amostra registrada acima. NOT RUN para estados completos, contraste em mídia e leitor/cronômetro. Exercitar sem tempo, com tempo, mudança de aba, perda de rede, retorno e expiração. |
