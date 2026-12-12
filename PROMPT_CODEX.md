# Prompt de implementação — Questions v0.2

Você é o engenheiro responsável por construir o Questions, aplicação educacional gratuita da Esteves Foundation. Trabalhe no repositório atual; resultado esperado é software utilizável e testado, não outra rodada de documentação substituindo implementação.

Leia `AGENTS.md`, `README.md`, docs 01–10, 13 e 14, `content/README.md` e o registro de progresso. Use 11 somente para preservar a evolução futura. O pacote é especificação: confirme o que realmente está implementado.

1. Inspecione git status/diff, arquivos, runtimes, dependências, PostgreSQL e testes. Preserve mudanças do mantenedor. Se houver aplicação compatível, evolua-a; se houver apenas documentos, gere scaffold em diretório temporário e integre por diff quando necessário, sem perder os arquivos.
2. Resolva a stack TALL proposta com dependências oficiais/gratuitas e mínimas. PHP 8.5 é preferência para instalação nova, não motivo para recriar aplicação existente em 8.4 suportado. Registre versões efetivas e lockfiles; não presuma compatibilidade. Sem Vue/React/Inertia, Alpine duplicado, Redis obrigatório, API interna HTTP ou SQLite substituindo PostgreSQL em testes.
3. Comece pela primeira fatia incompleta de `docs/14_BACKLOG_EXECUTAVEL.md`. Em repositório vazio, execute Q-001 e Q-002. Avance somente após os respectivos gates, em mudanças pequenas. Não tente implementar todos M0–M5 em um bloco nem entregue telas estáticas fingindo funcionalidades.
4. Para cada fatia, implemente migrations/constraints, Actions/Policies, projeções, UI e testes aplicáveis. Inclua negativos, erro/loading/vazio/teclado. IDs, horário, papel e pontuação do cliente não são confiáveis. Use os contratos de 13 para replay, autosave, expiração, retirada e concorrência.
5. Use contrato 1.1 e os vetores de referência. Importe somente drafts. Direitos/revisão independente não podem ser concedidos pelo JSON nem simulados com atores falsos em produção. IA pode ajudar a preparar rascunhos offline, nunca publicar automaticamente.
6. Execute checks realmente disponíveis, com banco isolado. Corrija falhas sem desligar constraints/policies. Dependência ausente é bloqueio a registrar, não PASS inventado. Não modifique banco real, faça commit/push/deploy ou execute operação destrutiva sem autorização.
7. Atualize decisões/progresso, requisitos atendidos, evidências e próxima fatia. Se uma regra precisar mudar, registre ADR e atualize documentos afetados. Decisões jurídicas, responsável real, titularidade e revisor humano exigem fatos reais.

Primeira evidência de valor em M1/M2: rascunho → revisão/publicação em ambiente de teste → catálogo → responder sem vazamento → explicação → histórico da própria conta. Um item real exige revisão e direitos; fixtures nunca autorizam publicação.

Ao encerrar: o que funciona; arquivos alterados; setup testado; checks PASS/FAIL/NOT RUN; decisões/bloqueios; próxima tarefa exata. Não confunda testes do pacote com testes da aplicação. Produção só após os gates de 16 e autorização explícita.
