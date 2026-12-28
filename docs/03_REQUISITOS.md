# 03 — Requisitos e critérios de aceitação

P0 obrigatório antes do MVP público. P1/P2 não devem atrasar P0. Todos os requisitos P0 devem ter teste automatizado ou checklist manual rastreável.

| ID | P | Requisito | Aceite observável |
|---|---|---|---|
| FR01 | P0 | Catálogo público paginado | somente revisões publicadas e elegíveis; filtros combináveis por área, disciplina, assunto, tipo, dificuldade, banca, ano, cargo (metadados opcionais); URL preserva filtros |
| FR02 | P0 | Conta e sessão | cadastro, login, logout, reset e verificação de e-mail; usuário só acessa seus dados; visitante treina sem conta |
| FR03 | P0 | Treino | selecionar/trocar opção localmente; confirmar uma vez; não sei e pular distintos; erro de rede permite repetir sem duplicar |
| FR04 | P0 | Correção | servidor valida opção e revisão; após confirmar, exibe resultado, análise de todas opções, fonte e versão; antes, nenhuma projeção contém gabarito |
| FR05 | P0 | Histórico | lista paginada com filtro e datas, item/revisão original e resultado; correções posteriores sinalizadas |
| FR06 | P0 | Favoritos | adicionar/remover sem duplicar; apenas dono; retirados identificados sem conteúdo proibido |
| FR07 | P0 | Caderno de erros | entradas por questão com último erro, contagem e estado; marcar resolvido manualmente ou após acerto posterior; preservar tentativas |
| FR08 | P0 | Simulado personalizado | criar de 1 a 50 questões estáveis distintas elegíveis; informar quantidade insuficiente e permitir ajuste; snapshot de revisões/ordem, sem duplicação |
| FR09 | P0 | Simulado em andamento | salvar seleção, navegar e sinalizar itens, retomar; horário servidor; sem feedback pré-finalização; timer opcional (5–180 min) |
| FR10 | P0 | Finalização | confirmar se houver brancos, computar acertos/erros/brancos; finalização e expiração idempotentes; bloqueio após prazo; mostrar explicações autorizadas |
| FR11 | P0 | Revisão | fila vencida, suspensão/reativação, agenda segundo 02; não processar a mesma tentativa duas vezes |
| FR12 | P0 | Desempenho | primeiras tentativas respondidas registradas e geral separados, por disciplina/período, denominador explícito, vazio informativo, exclusão de anuladas e amostra pequena |
| FR13 | P0 | Administração editorial | autor cria rascunho; revisor aprova; admin publica somente aprovado/licenciado; papéis autorizados no servidor; log de transições |
| FR14 | P0 | Versionamento | alteração de publicado cria nova revisão; histórico fixo; nova sessão recebe atual; retirada/anulação conforme 05 |
| FR15 | P0 | Importação | comando dry-run valida esquema, referências, duplicatas e permissões; erro explícito sem escrita parcial; repetição idempotente; somente rascunho |
| FR16 | P0 | Denúncia | usuário ou visitante com rate limit reporta erro/direitos/ambiguidade; fila de triagem, resolução e log, sem publicar denúncia |
| FR17 | P0 | Conteúdo rico | Markdown restrito, código, fórmulas KaTeX, imagens com alt; sem HTML arbitrário ou JS ativo |
| FR18 | P0 | Privacidade | política, exportação dos dados pessoais, solicitação de exclusão, sessão revogável; confirmar identidade e registrar execução |
| FR19 | P0 | Acessibilidade | fluxo de treino/simulado com teclado, leitor de tela, foco, texto de erro, contraste e reflow conforme 07 |
| FR20 | P1 | Contribuição aberta | submissão moderada, autoria/licença, atribuição, histórico de revisão |
| FR21 | P1 | Tipos adicionais | múltipla escolha com múltiplas corretas, discursiva, itens com texto-base; especificar rubricas antes |
| FR22 | P2 | Android/API | contratos versionados, autenticação por dispositivo, paridade de regras e sync conforme 11 |

## Requisitos não funcionais

| ID | P | Critério |
|---|---|---|
| NFR01 | P0 | OWASP básico, CSRF, XSS, IDOR, rate limits, autorização/validação por operação e testes negativos |
| NFR02 | P0 | PostgreSQL com constraints e transações; tentativa/finalização/importação idempotentes; testes concorrentes |
| NFR03 | P0 | Tempo de resposta: metas provisórias de p95 <= 500 ms leitura e <= 800 ms submissão no cenário definido em 09; medir antes de afirmar |
| NFR04 | P0 | Layout de 320 CSS px a desktop sem scroll horizontal exceto conteúdo intrínseco (código/tabela); WCAG 2.2 AA como alvo |
| NFR05 | P0 | Build e testes reproduzíveis; lockfiles, migrations, documentação de execução, CI PostgreSQL |
| NFR06 | P0 | Backup diário e restauração ensaiada; RPO 24h e RTO 4h como metas iniciais |
| NFR07 | P0 | Sem dependência de IA em runtime, publicidade ou paywall educacional; dependências mínimas |
| NFR08 | P0 | Conteúdo publicado com licença comprovada, referência e revisão; conteúdo contestado pode ser retirado |
| NFR09 | P0 | Logs estruturados sem credenciais, gabaritos ou dados pessoais desnecessários; alertas operacionais |
| NFR10 | P0 | Interface pt-BR, datas/horários localizados por fuso IANA e armazenamento UTC, strings traduzíveis |
| NFR11 | P0 | Camada de domínio reutilizável por Livewire e API futura; testes independentes da UI |

## Regras transversais

Visitante usa sessão do servidor com TTL e limites; não há migração automática de histórico de convidado para conta no P0. Treino público não é avaliação certificada. O histórico, os favoritos, os simulados e a revisão exigem uma conta verificada. Na prévia de desenvolvimento autorizada, estudantes com conta ativa têm acesso imediato a esses recursos e visitantes podem fazer simulados temporários. Administração exige autorização e MFA antes de produção. Estados vazios, falhas, carregamento, expiração e repetição devem ser explícitos em todos os fluxos.

## Precisões de aceite v0.2

FR03/FR09: timeout mantém payload e request_id; retry não pode mudar opção silenciosamente. Autosave e marcação compartilham versão do item; duas abas não usam last-write-wins. Simulado ativo não libera feedback nem por chamada direta a métodos Livewire.

FR01/FR08/FR09. A edição oficial combina nome, ano e banca. Se os filtros identificarem mais de uma edição com o mesmo nome, a pessoa escolhe a edição antes de iniciar. O simulado de uma edição admite até 90 itens e 330 minutos. O INSS 2022 admite 112 itens. O personalizado mantém 50 itens e 180 minutos. O tempo continua opcional. No ENEM, a seleção por edição usa um dia e, no primeiro dia, um idioma. O catálogo também permite consultar todos os itens.

FR07/FR11: ações manuais são registradas para reconstrução; geração pedagógica evita que resultado antigo promova conteúdo novo. FR10: invalidados são classe própria e nota nula quando todos inválidos; deadline é exclusivo, decidido após obter locks; expiração deve ser commitada mesmo quando o save tardio retorna conflito.

FR13/FR15: aprovação pertence ao hash, edição invalida; contrato 1.1 usa objetivo estável, localizador explícito e semântica true/false. Validar format, duplicidade de chaves JSON e IDs, taxonomia e sequência; dry-run não escreve no banco. Sem autoaprovação administrativa.

FR17: autorizar também referências/mídia de feedback, preview, cache e replay; evidência privada de direitos nunca é devolvida no feedback. FR18: exportação privada/autenticada, eliminação de derivados e restauração que reaplica eliminações; excluir conta bloqueia novas gravações.

Limites configuráveis propostos: paginação padrão 20/máximo 50; treino/revisão lote padrão 10/máximo 50; 5 simulados ativos por conta, 3 sessões temporárias ativas por visitante somando treinos e simulados; busca até 200 caracteres; denúncia até 2.000. Sem truncamento/relaxamento silencioso de filtros.
