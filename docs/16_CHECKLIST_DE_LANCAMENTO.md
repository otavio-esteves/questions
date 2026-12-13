# 16 — Checklist de lançamento

Reavaliação em 13/12/2026. O checklist registra o laboratório e o que ainda depende de piloto, responsáveis e infraestrutura. O mantenedor confirmou que essas evidências externas ainda não existem. [Auditoria](AUDITORIA_DO_PROJETO.md)

## Laboratório local

- [x] Scaffold, lockfiles e PostgreSQL descartável. CI da revisão em PHP 8.4/8.5 e validação local. [Execução remota](https://github.com/otavio-esteves/questions/actions/runs/49171572328)
- [x] Fixtures explícitas e contas fictícias no banco de teste. [Seeder](../database/seeders/StudyLaboratorySeeder.php)
- [x] Treino, feedback, histórico, ownership e projeções sem solução antecipada demonstrados. [Pest](../tests/Feature/PracticeTest.php) · [Playwright](../tests/Browser/study-smoke.mjs)

## Antes de convidar pessoas reais

- [ ] Finalidade, dados coletados, acesso, responsável e informação ao participante definidos.
- [ ] Direitos do conteúdo/mídia e revisão humana atendidos; permissões necessárias para o piloto.
- [ ] TLS, sessão, autorização, rate limits, e-mail e MFA em qualquer administração exposta.
- [ ] Fluxo de report/contato, eliminação/revogação proporcional ao piloto e acompanhamento de incidentes.
- [ ] Enquadramento de menores avaliado conforme serviço real; convite adulto não é parecer de dispensa.

## Beta público — M0–M5

| Gate | Evidência exigida | Estado |
|---|---|---|
| Todos FR P0 e NFR | matriz 03/10 com testes/checklists, nenhum crítico NOT RUN | PASS PARCIAL LOCAL · NOT RUN lançamento |
| Editorial e acervo | itens resolvidos/revisados por humano independente, direitos e atribuição por item/mídia | PASS técnico local · NOT RUN acervo real |
| Cobertura honesta | recorte/quantidade reais; meta 100 indicativa, sem anunciar banco oficial inexistente | NOT RUN piloto |
| Titularidade/licenças | MIT do código com titular confirmado em [LICENSE](../LICENSE). Autorizações do conteúdo por item e mídia | CÓDIGO CONFIRMADO · ACERVO PENDENTE |
| Governança de dados | responsável/contato, controlador/operadores, bases, retenção, transferências e atendimento | NOT RUN designação e aprovação |
| LGPD/ECA Digital | avaliação competente, controles aplicáveis implementados e testados, políticas coerentes | NOT RUN avaliação competente |
| Segurança | auth/MFA/CSRF/IDOR/XSS, replays, mídia e retirada, cadeia de dependências | PASS local · NOT RUN destino |
| Concorrência | duas conexões PostgreSQL, prazo pós-lock, duplicação, save/finalize, delete/submit | PASS nos cenários automatizados em ambas as versões de PHP. [Execução](https://github.com/otavio-esteves/questions/actions/runs/49171572328) |
| Acessibilidade | teclado/leitor/reflow/contraste/tempo, evidência manual; sem declaração não verificada | PASS nas verificações automáticas · NOT RUN avaliação manual completa |
| Privacidade executável | exportação owner-only, expiração/revogação, eliminação e retomada | PASS local · NOT RUN validação no destino |
| Backup/restore | DB+mídia restaurados, RPO/RTO medidos, eliminações/retiradas reaplicadas | PASS no ensaio local · NOT RUN política e cópia externa |
| Operação | HTTPS, worker/scheduler/e-mail, logs sanitizados, alertas e incidentes | PASS local para HTTPS, worker e comandos agendados · NOT RUN infraestrutura de destino |
| Carga | cenário de 09 medido, hardware/versões e falhas documentados | FAIL com contenda e PASS na repetição local · NOT RUN infraestrutura de destino |
| Deploy/rollback | procedimento executável, migrações seguras, autorização do mantenedor | PASS na leitura com artefato anterior em ambiente isolado · NOT RUN deploy/rollback no destino |

A [auditoria](AUDITORIA_DO_PROJETO.md#evidências-externas-de-conclusão) indica quem fornece as evidências e qual ação conclui cada etapa. A rodada local foi executada pelo agente no repositório e em bancos descartáveis. O mantenedor aprovou 30 dias de retenção para o texto de denúncias após a confirmação de exclusão.

Desenvolvimento solo não autoriza autoaprovação editorial. Sem outro humano revisor, manter laboratório/piloto compatível com os controles e não falsificar independência. Mudança dessa regra exige decisão explícita de produto, riscos e atualização do pacote; o agente não escolhe isso sozinho.

Relatar PASS/FAIL/NOT RUN; exceção não pode violar obrigação aplicável, direitos ou integridade. Se release não foi autorizada, não fazer deploy só porque todos os testes locais passaram.
