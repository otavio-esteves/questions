# 05 — Modelo de dados e invariantes

Modelo lógico para migrations; IDs internos bigint pela convenção Laravel, IDs públicos UUID opacos únicos e estáveis; conteúdo externo usa UUID. Timestamps PostgreSQL timestamptz em UTC, FKs/indexes explícitos, constraints de unicidade e CHECK quando viáveis. Não confiar em IDs opacos para autorização. JSONB somente para metadados flexíveis, não para relações críticas. P0 sem hard delete de conteúdo publicado ou tentativas, exceto remoção de dados pessoais sob processo de privacidade e obrigações legais.

| Entidade | Campos essenciais / invariantes |
|---|---|
| users | id, email unique normalizado, name, password, email_verified_at, locale, timezone IANA, account_status, learning_sequence; papéis por enum ou tabela; sem nascimento/CPF por padrão |
| subjects | id, parent_id opcional, slug unique por namespace, name, kind area/discipline/topic; impedir ciclos; tópico ligado à disciplina |
| questions | id, public_id UUID unique, current_revision_id nullable, visibility active/withdrawn, learning_generation, content_state_version, created_at; ponteiro só para revisão própria publicada |
| question_revisions | id, question_id, revision_no, type single_choice/true_false, locale, stem_md, explanation_md, objective, difficulty, status draft/in_review/approved/published/rejected, origin, source_metadata JSONB, license_code, rights_evidence, content_hash, author_id, reviewer_id, timestamps, validated_at, validity valid/annulled, access readable/restricted, change_kind, learning_generation, objective_key, draft_version, hash_algorithm; unique(question_id,revision_no); conteúdo publicado imutável |
| revision_subjects | revision_id, subject_id, is_primary; unique par; exatamente um tópico primário ao publicar; índice unique(revision_id) parcial WHERE is_primary; snapshots da cadeia |
| options | id, revision_id, public_id UUID, position, text_md, is_correct, explanation_md; unique(revision_id,position), unique public_id; truth_value nullable; exatamente uma correta e 2–6 opções na publicação; true_false duas com valores lógicos distintos |
| revision_references | id, revision_id, title, url opcional, locator, accessed_on, kind; ao menos uma referência verificável ou derivação autocontida documentada |
| media_assets | id, storage_key, mime, bytes, sha256, alt_text, license_code, rights_evidence; vínculos revision_media; mídia imutável e direito separado |
| revision_events | revision_id, kind approved/published/superseded/annulled/withdrawn etc., actor_id, reason, timestamp; eventos append-only, sem editar texto histórico |
| study_sessions | id, public_id, user_id nullable, guest_actor_id nullable, mode practice/exam/review, status active/finalized/expired/abandoned, filters JSONB, started_at, expires_at, finalized_at; XOR proprietário; exam exige usuário |
| session_items | id, session_id, question_id, revision_id, position, option_order JSONB (IDs validados), selected_option_id nullable, marked, version, state pending/answered/skipped/unavailable/finalized; unique(session_id,position); unique(session_id,question_id); seleção pertence à revisão; enum estado |
| attempts | id, public_id, session_item_id unique, user_id nullable (ou via sessão), question_id, revision_id, option_id nullable, kind selected/unknown/blank, outcome correct/incorrect/blank/invalid, submitted_at, effective_at, learning_generation, request_id; imutável após criar; uma tentativa final por item |
| exam_results | session_id unique, total, correct, incorrect, blank, invalid, finalized_at; snapshot; taxa calculada, null se denominador 0 |
| review_cards | user_id, question_id, revision_id, learning_generation, stage 0–5, due_at, suspended_at nullable, algorithm_version, reconciled_state_version, updated_at; unique(user_id,question_id), index(user_id,due_at) |
| review_events | attempt_id unique, user_id, question_id, sequence por usuário, effective_at, generation, algorithm_version, disposition applied/blank/invalid/stale_generation/suspended; deduplicação do agendamento |
| bookmarks | user_id, question_id, created_at; unique par |
| error_entries | user_id, question_id, learning_generation, last_error_at, error_count, resolved_at; unique par; tentativas fonte auditável |
| reports | id, revision_id, reporter_id nullable, category, description, status, created_at, resolved_by, resolution; limites de tamanho e rate |
| idempotency_keys | owner_key, operation, request_id, payload_hash, resource_id, created_at; unique(owner_key,operation,request_id); replay retorna resultado permitido, conflito de payload = 409/erro equivalente |
| audit_events | actor_id nullable, operation, entity_type/id, reason, metadata mínimo, created_at; sem segredos ou corpo de questão |

## Relações e integridade

- `question.current_revision_id` pode ficar nulo até publicação; FK composta ou validação transacional reforçada para impedir referência cruzada. Publicação trava questão e revisão, valida opções, referências, taxonomia, direitos e aprovação; só então atualiza ponteiro. Revisão anterior continua consultável em histórico autorizado.
- Opções pertencem à revisão, tentativas ao item; FK composta quando viável (revision_id, option_id); conferir também question_id. Enforce enum, não negativos e XOR proprietário. Validar contagem de corretas no publish dentro da transação com lock, não apenas no formulário. Alterações de rascunho invalidam aprovação anterior. Autor não pode aprovar o próprio item em produção; admin pode acumular papéis, mas precisa de outro revisor humano. Fixtures de teste podem simular atores distintos.
- Histórico preserva ordem das opções e conteúdo pinado. Se revisão anulada, flag/evento não altera a tentativa original; relatório recalcula resultados corrigidos e exclui de métricas. Para revisão retirada por direitos/privacidade, bloquear renderização de conteúdo mesmo no histórico; exibir metadados mínimos e motivo público genérico. Não usar cache que contorne a retirada.
- Simulado: lock da sessão, verificar owner e prazo, salvar com controle de versão otimista por item. Finalização cria uma tentativa por item inclusive brancos; em uma transação gera resultado e revisão/caderno de erros; blank não alimenta filas. Se expirar, finalizar com últimas seleções aceitas antes do prazo. Se revisão anulada/retirada antes de finalizar, outcome invalid e sem nota. Corrida save/finalize serializada por lock; nunca aceitar mutação no prazo ou após ele. Exibir horário servidor; cliente não determina expiração.
- Treino: uma tentativa por item, pular atualiza estado sem tentativa; se for responder novamente, criar novo item em nova sessão (P0 sem repetir a mesma questão estável na sessão). `unknown` = option null e incorrect. Processar erro e revisão uma única vez por tentativa. Caderno: erro incrementa e limpa resolved_at; acerto posterior resolve; ação manual preserva contagem. Anulação posterior exclui da visão de erros/revisão quando não houver outro erro válido e reconcilia derivados via job idempotente com auditoria.
- Idempotência: key gerada por cliente para mutação, hash canônico dos parâmetros, escopo por proprietário/operação, check e gravação atômicos. Manter chaves durante vida da sessão/tentativa, expurgar com dados associados. Não armazenar gabarito em cache de replay; reavaliar acesso antes de projetar resposta.

## Consultas e índices iniciais

FKs de junção; `(question_id,revision_no)`; catálogo por published/visibility e índices de assunto, banca/ano se volume justificar (campos gerados ou normalizados); `(user_id,submitted_at,id)` em attempts; `(user_id,question_id,submitted_at)`; `(user_id,status,started_at)` sessions; `(status,created_at)` reports; `(status,expires_at)` sessions. Paginar 20–50, selecionar campos necessários; usar EXPLAIN ANALYZE em dataset sintético antes de índices extras. Evitar ORDER BY random() em acervos grandes: P0 sorteio limitado de IDs elegíveis, medir e substituir quando necessário, sem promessa de uniformidade estatística.

Na implementação, o PostgreSQL deriva `attempts.user_id` do item e da sessão. O proprietário da sessão e a sessão do item são imutáveis. A migração preenche tentativas existentes, preserva `NULL` para visitantes e indexa `(user_id, effective_at DESC, id DESC)` para histórico e desempenho. A disciplina legada é lida de uma coluna gerada a partir do snapshot original da revisão, com índice parcial para conteúdo válido e legível. A remoção da conta continua eliminando as tentativas pelas relações da sessão.

## Complementos normativos v0.2

| Entidade/ajuste | Invariante |
|---|---|
| learning_objectives | key único, topic_id e label; objective_key identifica o objetivo entre itens; não inferir equivalência por texto livre |
| revision_subjects | cadeia primária área→disciplina→tópico coerente; snapshot de chaves/rótulos histórico; objetivo pertence ao tópico; evitar mover hierarquia usada silenciosamente |
| revision_reviews | revision_id, reviewer_id, reviewed_hash, verdict, checklist e horário; edição invalida; pessoa distinta do autor |
| guest_actors | UUID, secret_hash de token aleatório em sessão servidor, expires_at; não identificar visitante por IP ou UUID público sozinho |
| review_actions / error_actions | user/question, sequence, effective_at, suspend/reactivate/resolve; append-only para reconstrução determinística |
| import_records | identidade/revisão, imported_hash e hash corrente esperado; reimportar após edição local acusa conflito, não sobrescreve |
| privacy_requests / data_exports | proprietário, status, execução idempotente, expiração/storage privado, auditoria mínima |
| revision_media | papel prompt/feedback, campo/posição e alt por uso; asset compartilhado retirado bloqueia todos os usos |

**Integridade relacional:** item referencia questão/revisão por FK composta; opção selecionada/tentativa referencia `(revision_id, option_id)` com unique correspondente. Uma tentativa deve corresponder à questão/revisão do item e ao proprietário da sessão; não aceitar user_id livre. Ponteiro current_revision_id referencia revisão da própria questão. Schema de importação não substitui constraints.

Revisões publicadas, opções e relações semânticas são imutáveis; alteração cria revisão com novos UUIDs de opções. Estado operacional validity/access pode mudar via evento auditado, sem editar o conteúdo canônico. `superseded` não é anulação: sessões antigas podem avaliar revisão válida/acessível. Não repontar para versão antiga; restauração cria nova revisão sequencial.

Finalização cria tentativas de itens selecionados/brancos, inclusive outcome invalid quando impedidos. Treino pular/indisponível não cria tentativa. `selected` exige opção da revisão; unknown exige null e incorrect; blank é exclusivo de exame, com null. Exame não tem botão unknown em P0. Uma seleção nunca vira correta no cliente.

Aprovação usa hash do conteúdo atual, não somente status. Toda edição de draft bloqueia primeiro a revisão e incrementa draft_version; publish bloqueia questão/revisão e revalida direitos, opções, relações e aprovação. Ordem global em 13.

**Exclusão de conta:** imutabilidade cede ao processo de eliminação legítimo. P0 apaga dados de estudo/derivados/favoritos/exportações/idempotência, não mantém tentativas supostamente anônimas por padrão. Auditoria necessária e identidade editorial seguem política própria. Não usar ON DELETE SET NULL para proprietário de estudo: violaria XOR ou deixaria dados órfãos. deletion_pending bloqueia novas gravações; limpar dependentes em lotes idempotentes. Guest expirado também é expurgado.

Mantêm-se as regras de anulação/retirada anteriores, detalhadas em 13: anulado pode ser mostrado no histórico com aviso; retirado/restricted não renderiza corpo, solução, referência privada ou mídia. Replay e cache reautorizam.

**Campos adicionais para replay fiel (13):** review_events guardam `current_generation_at_accept` além da geração da tentativa; review_actions/error_actions registram a geração observada no instante da ação. Review_actions preservam intenção de suspensão mesmo se anulação remover todos os eventos pedagógicos. Publicações guardam geração/published_at. Idempotency_keys inclui `result_kind` da decisão, inclusive expiração commitada, sem corpo sensível.
