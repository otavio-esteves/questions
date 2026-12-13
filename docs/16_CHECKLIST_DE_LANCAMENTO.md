# 16 — Checklist de lançamento

Status inicial: **todos pendentes para a aplicação**. Testes auxiliares do pacote não marcam esses gates como concluídos. Registrar responsável real, evidência, data e resultado; não inventar pessoas, CNPJ ou aprovação.

## Laboratório local

- [ ] Scaffold/lockfiles/DB descartável, setup e CI básicos funcionando; sem segredo no Git.
- [ ] Fixtures explícitas e accounts de teste; nenhuma publicação real/PII/material protegido.
- [ ] Ciclo treino/feedback/histórico e ownership demonstrados; nenhum dado de solução antecipado.

## Antes de convidar pessoas reais

- [ ] Finalidade, dados coletados, acesso, responsável e informação ao participante definidos.
- [ ] Direitos do conteúdo/mídia e revisão humana atendidos; permissões necessárias para o piloto.
- [ ] TLS, sessão, autorização, rate limits, e-mail e MFA em qualquer administração exposta.
- [ ] Fluxo de report/contato, eliminação/revogação proporcional ao piloto e acompanhamento de incidentes.
- [ ] Enquadramento de menores avaliado conforme serviço real; convite adulto não é parecer de dispensa.

## Beta público — M0–M5

| Gate | Evidência exigida | Estado |
|---|---|---|
| Todos FR P0 e NFR | matriz 03/10 com testes/checklists, nenhum crítico NOT RUN | PENDENTE |
| Editorial e acervo | itens resolvidos/revisados por humano independente, direitos e atribuição por item/mídia | PENDENTE |
| Cobertura honesta | recorte/quantidade reais; meta 100 indicativa, sem anunciar banco oficial inexistente | PENDENTE |
| Titularidade/licenças | MIT do código com titular confirmado em [LICENSE](../LICENSE). Autorizações do conteúdo por item e mídia | CÓDIGO CONFIRMADO · ACERVO PENDENTE |
| Governança de dados | responsável/contato, controlador/operadores, bases, retenção, transferências e atendimento | PENDENTE |
| LGPD/ECA Digital | avaliação competente, controles aplicáveis implementados e testados, políticas coerentes | PENDENTE |
| Segurança | auth/MFA/CSRF/IDOR/XSS, replays, mídia e retirada, cadeia de dependências | PENDENTE |
| Concorrência | duas conexões PostgreSQL, prazo pós-lock, duplicação, save/finalize, delete/submit | PENDENTE |
| Acessibilidade | teclado/leitor/reflow/contraste/tempo, evidência manual; sem declaração não verificada | PENDENTE |
| Privacidade executável | exportação owner-only, expiração/revogação, eliminação e retomada | PENDENTE |
| Backup/restore | DB+mídia restaurados, RPO/RTO medidos, eliminações/retiradas reaplicadas | PENDENTE |
| Operação | HTTPS, worker/scheduler/e-mail, logs sanitizados, alertas e incidentes | PENDENTE |
| Carga | cenário de 09 medido, hardware/versões e falhas documentados | PENDENTE |
| Deploy/rollback | procedimento executável, migrações seguras, autorização do mantenedor | PENDENTE |

Desenvolvimento solo não autoriza autoaprovação editorial. Sem outro humano revisor, manter laboratório/piloto compatível com os controles e não falsificar independência. Mudança dessa regra exige decisão explícita de produto, riscos e atualização do pacote; o agente não escolhe isso sozinho.

Relatar PASS/FAIL/NOT RUN; exceção não pode violar obrigação aplicável, direitos ou integridade. Se release não foi autorizada, não fazer deploy só porque todos os testes locais passaram.
