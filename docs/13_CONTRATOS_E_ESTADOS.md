# 13 — Contratos, estados e regras transacionais

Detalhamento normativo proposto na v0.2. Não é código de aplicação já executado. Integra 02/05/06/09; mudanças exigem ADR e testes relacionados.

## 1. Identidade, tempo e propriedade

Questão = identidade estável. Revisão = conteúdo imutável publicado. Item = participação de uma revisão em uma sessão. Tentativa = resposta final do item. Nenhum identificador é autorização.

A persistência, o exame e a revisão exigem uma conta verificada. Na prévia autorizada, basta uma conta ativa de estudante. O visitante treina com guest_actor autenticado pela sessão do servidor. A prévia autorizada também admite simulados desse visitante. Não há merge automático no login. Toda mutação tem ator/proprietário explícito. Jobs têm identidade de sistema limitada à operação, não bypass genérico.

`submitted_at` é a aceitação de treino/revisão ou materialização no fechamento do exame. `effective_at` é o horário que alimenta aprendizagem: aceitação no treino; fechamento no exame. Autosave guarda `saved_at`, mas não cria tentativa nem evento de revisão. Todos timezone-aware/UTC.

`decision_at` é obtido do relógio confiável **após adquirir os locks de negócio**. No PostgreSQL, usar clock_timestamp() nesse ponto ou abstração equivalente que não reutilize a hora de início da transação; now()/CURRENT_TIMESTAMP não avançam dentro dela [12]. Prazo aceita apenas `decision_at < expires_at`.

Esse instante é o ponto de decisão: se anterior ao prazo, a gravação pode terminar depois; se a requisição começou antes, mas só conseguiu lock depois do prazo, é tardia. Cliente não define horário. Comparar precisão de microssegundos; nunca arredondar antes da decisão.

## 2. Estados editoriais e acesso

| Eixo | Estados / efeito |
|---|---|
| workflow_status (campo status do modelo) | draft → in_review → approved → published; devolução/rejected volta a draft; publicado não volta |
| validity | valid ou annulled; anulação remove elegibilidade/pontuação corrente, não edita texto histórico |
| access | readable ou restricted; restricted impede corpo, solução e mídia em todas as projeções |
| question.visibility | active ou withdrawn; withdrawn restringe todas as revisões daquela questão |
| ponteiro current_revision_id | nova revisão publicada substitui o ponteiro; não anula automaticamente a anterior |

Toda edição de rascunho usa draft_version e invalida aprovação. A publicação valida hash, referências, mídia, taxonomia e exatamente uma alternativa correta. A interface e os comandos revalidam a decisão independente vinculada ao hash fora de `local` e `testing`. A publicação direta nesses ambientes registra o ator responsável. Direitos pendentes continuam bloqueando o catálogo fora da instância local de teste autorizada. A simulação de publicação valida a cadeia de revisões do lote sem persistir seus itens.

Revisão antiga pinada é avaliável se published, valid e readable e questão active; revisão substantiva posterior não corrige nota automaticamente. Se a antiga estava errada/ambígua, a anulação é decisão explícita. Uma revisão anulada pode ser mostrada só no histórico com aviso; retirada restringe conteúdo mesmo ali. Reverter restrição exige nova decisão autorizada/auditada; não apagar eventos de retirada.

`learning_generation` é atribuída pelo servidor: initial=1, editorial conserva, substantive incrementa. Classificação não é delegada ao autor/importador sem revisão. Uma restauração textual cria revisão sequencial nova, não reponta silenciosamente para revisão anterior.

## 3. Estados de estudo

| Modo | Transições | Terminais |
|---|---|---|
| practice/review | active → finalized (lote consumido ou encerrado) / abandoned / expired | sem reabrir; nova sessão para continuar |
| exam | active → finalized (manual) / expired (prazo) | resultado persistido único; sem reabrir ou alterar respostas |
| item de treino/revisão | pending → answered / skipped / unavailable | answered produz uma tentativa; demais não |
| item de exame | pending e seleção mutável enquanto active; finalized/unavailable somente no fechamento | branco é kind/outcome de tentativa final, não erro de treino |

Treino/revisão têm TTL operacional de 24h; expiração não cria respostas ausentes nem modifica tentativas existentes. O visitante tem retenção máxima de 7 dias. O treino termina até o vencimento do visitante. Na prévia, o prazo de um simulado cronometrado deve terminar estritamente antes desse vencimento. A criação verifica a validade sob bloqueio após consultar o relógio do PostgreSQL. Exame sem tempo tem expires_at=null e pode ser retomado enquanto o visitante estiver válido. O limite de sessões ativas controla o acúmulo. Encerrar exame é finalizar, não “abandonar sem nota”.

A leitura de um treino ou revisão ativo após o prazo grava `expired` e `finalized_at` na mesma transação da consulta. A decisão usa o relógio do PostgreSQL após os bloqueios. Leituras posteriores devolvem o estado terminal e preservam o horário gravado.

Itens, revisões e ordem são congelados na criação de um lote/exame. Não repetir questão estável, mesmo com revisões diferentes. Revisão do card atual não altera o item já pinado. Treino/revisão mostram quantidade disponível/confirmada; simulado exige exatamente a quantidade pedida ou retorna insuficiência. Opções mantêm ordem editorial.

O cursor de retomada do simulado ativo registra a questão visitada pelo mapa ou pelas setas e a posição atingida depois de salvar uma resposta. A navegação valida a posição sob o bloqueio do proprietário. Ela só grava o cursor. A navegação na correção mantém o cursor da sessão encerrada.

## 4. Projeções e autorização de conteúdo

| Projeção | Permitido | Proibido |
|---|---|---|
| CatalogSummary | IDs, resumo de enunciado, taxonomia, tipo/dificuldade editorial e origem pública | correção, explicações, evidência privada, mídia/URL de solução |
| QuestionPrompt | item/revisão, enunciado, opções id/texto, recursos de prompt autorizados, tempo e estado | is_correct, correct_option_id, explicações, referências reveladoras, solução em alt/data/snapshot |
| ExamState | prompts autorizados, seleções/marked/version e estado | qualquer feedback durante active |
| Feedback | sessão própria da conta ou do visitante, resultado, solução/referências/atribuição autorizadas | conteúdo restricted, evidência de direitos, PII de revisores/terceiros |
| History/ExamResult | original, corrigido com as_of, versão respondida, feedback permitido | corpo/mídia retirada, estado privado de outros usuários |

Exame ativo não libera feedback nem por endpoint/método diferente. Media route valida owner/contexto e o papel prompt/feedback a cada acesso. Asset retirado bloqueia todos os vínculos. URLs de solução não são públicas permanentes; cache/CDN não pula autorização. Restrição é verificada na projeção, não só na importação.

Uma revisão que exige uma imagem do enunciado ou de uma alternativa fica indisponível quando a autorização atual exclui essa imagem. A regra vale para catálogo, seleção, retomada e cálculo corrigido. A indisponibilidade conserva a tentativa e o resultado original. A projeção de busca `revision_prompts` deriva o texto legível do enunciado na publicação, na mesma transação. A migração preenche a projeção de revisões publicadas sem editar conteúdo histórico.

No treino, a resposta libera o resultado textual. A solução fica disponível mediante solicitação para o item respondido. Para um item pulado, a solução fica disponível na revisão de um treino concluído. A mídia da explicação no treino requer URL assinada e a mesma autorização do item.

Retirada impede novas respostas/projeções após sua decisão; não é possível apagar informação já entregue ou garantir cancelamento de toda resposta anteriormente autorizada em trânsito. Replay consulta estado atual, não devolve um JSON antigo armazenado com gabarito.

Retirar uma imagem usada no enunciado ou em uma alternativa anula as revisões publicadas dependentes. Tentativas e resultados originais ficam preservados, e o cálculo corrigido considera a anulação. Imagem usada somente em explicação deixa de ser exibida e preserva a validade da questão. A restauração executa a mesma regra.

## 5. Idempotência

Chave `(owner_key,operation,request_id)`; request_id UUID criado uma vez por intenção. Hash dos parâmetros semânticos canônicos (inclui item/seleção/kind/marked/expected_version conforme comando; não inclui hora do cliente). Retentativa de timeout conserva payload e chave.

Mesmo escopo/chave/hash retorna referência ao resultado aceito, após reautorizar, sem refazer efeitos. Mesmo escopo/chave e hash diferente → idempotency_conflict. A verificação de replay precede o teste de expected_version; caso contrário retry de um save aceito falharia pela versão que ele próprio incrementou.

Persistir referência a recurso/resultado da decisão, não corpo de feedback. Manter chaves durante a vida da sessão/tentativa; expurgar com os dados associados. Conflito de versão/validação sem mutação não consome chave; o cliente, ao formular nova intenção, usa nova chave. Uma expiração commitada pelo comando pode registrar sua decisão idempotente mesmo retornando session_expired.

Duas chaves distintas no mesmo item não criam duas tentativas: unique(session_item_id) e estado terminal garantem isso. Nova chave não autoriza trocar a resposta final. Finalize repetido com chave diferente retorna o resultado existente para o proprietário, sem efeitos adicionais.

## 6. Ordem de locks e isolamento

Baseline READ COMMITTED com locks explícitos e constraints; testar com PostgreSQL real. Regra global para operações que tocam esses recursos:

1. Mutex do proprietário: row do user ou guest_actor, FOR UPDATE. Revalidar account_status. Em edição administrativa, usar o ator quando necessário; nenhuma Action bloqueia vários usuários. Jobs de estudo usam o dono da sessão.
2. Chave idempotente/reserva na mesma transação, quando aplicável. Unicidade é a garantia; usar inserção segura a conflito, não captura ingênua de unique violation deixando transação abortada.
3. Questions por ID crescente, depois revisions por ID crescente; avaliação usa locks compatíveis de leitura (FOR SHARE), alteração editorial FOR UPDATE. Todos os editores seguem questão→revisão.
4. Assets relevantes por ID crescente, se a operação depende de sua disponibilidade; leitura compartilhada versus retirada exclusiva. Não adquirir questões depois de bloquear um asset. Retirada de asset pode alterar seu estado diretamente e disparar reconciliação após commit, sem locks invertidos nos consumidores.
5. Sessões por ID crescente, itens por ID crescente, depois fichas/erros por question_id crescente, com locks de escrita necessários.

Publicação e retirada de mídia usam um lock consultivo transacional comum após o mutex do ator e antes dos locks de questão. Assim a lista de revisões dependentes permanece estável até a retirada. A validação de direitos bloqueia as imagens relevantes em ordem crescente com `FOR SHARE`.

A fila de um usuário fica serializada no P0; medir contenção antes de otimizar. Sessão/item tem owner imutável e itens pinados; depois do mutex de owner, descobrir IDs necessários, bloquear, reler estado e revalidar. Não confiar em lista de IDs fornecida pelo cliente.

Publicação/retirada não atualiza fichas de todos usuários dentro do lock de questão: marca estado, registra evento e agenda reconciliações after-commit. Jobs por usuário seguem a mesma ordem. Importação bloqueia questões em ordem; revisão nova inexistente é protegida pelo lock da questão + unique. Criação da primeira identidade precisa tratar conflito unique com retry transacional completo.

StartPractice/StartExam selecionam candidatos, bloqueiam/revalidam elegibilidade e congelam a seleção. Mudança concorrente de candidatos não é resolvida adquirindo locks fora de ordem: abortar/repetir a seleção de forma limitada; se necessário retornar conflito/insuficiência, sem criar sessão parcial.

Deadlock/serialization retry é limitado (proposta: até 3 tentativas com jitter), reutiliza intenção/idempotência e reexecuta transação completa. Nada de e-mail/arquivo/job externo irreversível antes do commit. Testes devem provar ordem e integridade; o protocolo escrito não é prova de ausência de deadlock.

## 7. Fluxos de comandos

### SubmitAnswer

Validar tipo e intenção; autenticar/autorizar proprietário. Na transação: owner/idem/questão/revisão/mídia/sessão/item, conforme ordem; revalidar elegibilidade, estado e TTL; selected exige opção da revisão, unknown exige null. Se item finalizado, não criar tentativa adicional. Registrar tentativa, sequence, review_event e caderno/agenda do usuário autorizado exatamente uma vez. Guest recebe feedback sem dados persistentes de conta. Criar projeção autorizada e referência idempotente; commit.

Questão anulada/restrita fica unavailable; treino não registra erro por isso. Avançar/skipping é Action separada com expected item/session version; somente pending pode virar skipped. Avançar não altera resposta nem reinicia o mesmo item.

### SaveExamSelection

Comando: actor, session_id, item_id, selected_option_id|null, marked, expected_version, request_id. Remover seleção com null é permitido; não equivale a unknown. Retorno: item_id, selection, marked, version, saved_at, server_time, session_status; **nenhum resultado de avaliação**.

Depois dos locks, obter decision_at. Se active e antes do prazo, comparar versão, validar opção, atualizar seleção/marked e incrementar versão mesmo para gravação aceita sem mudança de valor; replay não incrementa. Duas abas com a mesma versão não podem sobrescrever uma à outra. Versão conflitante devolve estado atual sem gabarito.

Se prazo venceu, chamar FinalizeExam no mesmo contexto transacional, com as últimas seleções já aceitas. Commitar expiração e só então retornar session_expired ao save tardio. **Não lançar exceção dentro de transaction() que desfaça a expiração.** O resultado de domínio deve transportar a decisão para o adaptador após commit.

### FinalizeExam

Manual, scheduler e leitura de sessão vencida usam a mesma regra. Bloquear conforme ordem; se terminal, retornar resultado existente. Se decision_at>=expires_at, status expired; senão manual finalized. Criar uma tentativa por item: selected→correct/incorrect; null→blank; revisão impedida→invalid (preservar kind/seleção quando existia). Uma revisão anterior só substituída, mas válida, continua avaliável.

Persistir snapshot original e contagens; aplicar eventos elegíveis em ordem determinística de itens, com sequência do usuário. `blank` e invalid não alimentam revisão/erros. Alteração após criação do snapshot não reescreve original: resultado corrigido reclassifica como invalid os itens hoje impedidos e informa as_of. Nenhuma divisão por zero.

## 8. Reconstrução de derivados

Cada review_event/tentativa registra geração da revisão e **current_generation_at_accept**, além de sequence, effective_at e algorithm_version. Ações manuais também registram geração observada; suspensão é intenção da questão, resolução de erro pertence à geração. Eventos de publicação guardam geração e published_at.

Reconstruir por usuário/questão: percorrer eventos por sequence; antes de cada evento, normalizar a ficha através das gerações observadas com os published_at originais e a fórmula de 02. Aplicar apenas tentativas hoje válidas, não brancas, e cuja geração correspondia à geração corrente observada. Reaplicar suspensão/reativação e resolução manual na ordem; nunca usar “agora” do job para reagendar. Ao final, normalizar até a geração atual mesmo que nenhum evento novo exista.

Isso evita promover conteúdo novo por uma resposta de revisão antiga e preserva decisões manuais após anulação. Se todo estudo elegível desaparece, não há ficha ativa/caderno corrente; conservar intenção de suspensão em review_actions e consultá-la antes de recriar uma ficha. Não inventar evento pedagógico para criar histórico que não existiu.

Reconciled_state_version identifica cache derivado obsoleto. Leitura nunca serve conteúdo restrito enquanto job está atrasado. Para agenda/métrica que depende de reconstrução, recalcular a unidade pequena sob lock ou mostrar “recalculando”, sem exibir uma precisão falsa. Alteração do algoritmo exige versão/ADR e migração/testes; não recalcular passado com regra nova silenciosamente.

## 9. Códigos de erro e adaptadores

| Código | Semântica | HTTP futuro / UI |
|---|---|---|
| unauthenticated | sessão/conta não autenticada | 401 / autenticar sem perder intenção possível |
| forbidden / not_found | sem acesso; não enumerar recurso | 403 ou 404 |
| validation_failed | formato/domínio inválido | 422 / erro associado ao campo |
| idempotency_conflict | mesma chave, intenção diferente | 409 / consultar estado e criar nova intenção |
| version_conflict | seleção/edição concorrente | 409 / oferecer reconsulta/reaplicação explícita |
| already_answered / session_closed | tentativa terminal/sessão encerrada | 409 ou retorno de resultado já autorizado, sem nova tentativa |
| session_expired | prazo encerrado e fechamento commitado | 409 / navegar para estado final autorizado |
| content_unavailable | anulado/restrito para essa operação | 410 ou 404 / marcador e navegação segura |
| insufficient_questions | filtros não têm quantidade exigida | 422 / informar disponível, sem relaxar filtro |
| rate_limited | limite operacional | 429 / retry orientado, sem loop agressivo |
| temporary_failure | erro transitório conhecido/timeout | manter intenção, não inventar resultado |

Livewire adapta resultados para mensagens/estado acessível; não precisa reproduzir cegamente todos status HTTP de API futura. Sem stack trace, dados de outro usuário ou evidência privada. Testes T03–T10 e T16–T20 cobrem os pontos; tooling/ não substitui integração.
