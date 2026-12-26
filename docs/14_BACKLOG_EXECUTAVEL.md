# 14 — Backlog executável do P0

Fila proposta, não tarefas já executadas. M0–M5 preservados. Cada fatia deve entregar mudança demonstrável, testes e evidência; não precisa criar antecipadamente tabelas de marcos seguintes. Dependência necessária não significa implementar tudo em uma sessão.

| ID / marco | Fatia | Dependência | Aceite mínimo |
|---|---|---|---|
| Q-001 / M0 | Inspeção e fundação preservadora | nenhuma | status real, scaffold integrado por diff, versões resolvidas/locks, PostgreSQL dev/test isolados, página pt-BR servida e teste DB |
| Q-002 / M0 | Auth, papéis, layout e CI | Q-001 | cadastro/login/logout/reset/verificação, papéis não atribuíveis pelo cliente, CI com lint/estática/test/build; MFA antes de admin exposto |
| Q-003 / M1 | Uma questão versionada de ponta a ponta editorial | Q-002 | taxonomia/objetivo, draft, opções, preview seguro, duas pessoas/atores de teste, aprovação por hash e publicação por Action; constraints |
| Q-004 / M1 | Importação 1.1 e exemplos | Q-003 | dry-run sem escrita, formatos/domínio, lote atômico, hash/no-op/conflito, novos IDs, atores explícitos; portar vetores do pacote |
| Q-005 / M1 | Catálogo, filtros e denúncia | Q-003 | URL/paginação, elegibilidade, resumo sem soluções, fila privada de reports, vazio/erro/teclado |
| Q-006 / M1 | Revisão nova, anulação e retirada | Q-003/Q-005 | histórico imutável, sem repontar, estado/mídia/cache/replay respeitam restrição, auditoria; base para as features seguintes |
| Q-007 / M2 | Treino completo visitante/conta | Q-004/Q-005/Q-006 | lote pinado, seleção local, submit/unknown/pulo, feedback, ownership, TTL, idempotência e teste de browser sem vazamento |
| Q-008 / M2 | Histórico, favoritos e erros | Q-007 | paginação, dados do dono, contagem/resolução, ação manual registrada, conteúdo retirado seguro, UX mobile/teclado |
| Q-009 / M3 | Criar e retomar simulado | Q-007/Q-008 | 1–50 questões no personalizado, até 90 por edição identificada e 112 no INSS 2022, insuficiência, snapshot/ordem, timer opcional, seleção/marked/version e status de save. Na prévia autorizada, limitar o prazo à validade do visitante |
| Q-010 / M3 | Finalizar e expirar sem corrida | Q-009 | fluxo comum manual/job/acesso, branco/invalid, prazo pós-lock, commit antes de conflito, unique result, duas conexões PostgreSQL |
| Q-011 / M3 | Resultado original e corrigido | Q-010/Q-006 | contagens/nota, todos inválidos, revisão histórica, anulação posterior, nenhuma solução no exame ativo |
| Q-012 / M4 | Revisão simple-v1 | Q-008/Q-010 | eventos uma vez, geração observada, estágio/due, antecipação, suspensão/reativação; vetores e duas sessões concorrentes |
| Q-013 / M4 | Reconstrução e métricas | Q-012/Q-011 | anulação/retirada/gerações, decisões manuais, derivados obsoletos, primeira tentativa global antes de período, denominador e assunto histórico |
| Q-014 / M5 | Privacidade executável | Q-008/Q-013 | exportação autenticada/revogada, deletion_pending, limpeza retomável, retenção, restauração reaplica pedidos, responsáveis/políticas reais |
| Q-015 / M5 | Segurança e acessibilidade completas | todas anteriores | MFA administrativo, CSP, rate/cookies, teclado/leitor/reflow, T01–T20, dependências revisadas; sem afirmar conformidade sem auditoria |
| Q-016 / M5 | Operação, carga e release | Q-014/Q-015 | backup/restore medido, workers/scheduler/e-mail, cenário de carga, rollback, gate editorial/jurídico, mantenedor autoriza beta |

## Critério comum de conclusão

Código funcional + domínio/policies/constraints + estados UI + testes relevantes executados + registro de resultados reais. FAIL/NOT RUN essencial mantém fatia parcial. Toda feature tem pelo menos caminho positivo, erro, ausência de acesso e edge case pertinente. Não deixar botões sem efeito nem fake data parecendo acervo real.

## Rastreabilidade

Q-001/002: FR02, NFR05/10. Q-003–006: FR01/13–17, NFR01/02/08. Q-007/008: FR03–07. Q-009–011: FR08–10. Q-012/013: FR11/12. Q-014–016: FR18/19 e todos NFR restantes. Matriz de testes preserva T01–T15 e adiciona T16–T20 em 10.

## Primeiro resultado a demonstrar

Após Q-008: abrir catálogo em ambiente local, iniciar treino, escolher sem requisição, confirmar, entender explicação, avançar e encontrar a tentativa no histórico da conta. Repetir a mesma requisição não duplica dado. Uma conta não lê a outra. Retirar a revisão impede seu corpo/solução de reaparecer.

Isso é a base de uma aplicação decente; dashboard, animações, gráficos e P1 não têm prioridade sobre esse ciclo. Nem Q-008 nem aprovação desta documentação autorizam publicação real.
