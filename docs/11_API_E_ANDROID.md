# 11 — API futura e Android

P2; não implementar app ou API pública completa no M0–M5. Preservar domínio independente, IDs públicos, contratos e timestamps. API REST `/api/v1` com JSON, ISO 8601 UTC, paginação com limites e erros estruturados; OpenAPI 3.1 a consolidar antes da implementação. Web usa sessão/CSRF; Android Sanctum token por dispositivo, expiração configurada, revogação e armazenamento protegido por Android Keystore. Sem senha persistida. Não usar token em URL.

## Endpoints propostos

| Método | Rota | Semântica |
|---|---|---|
| POST | /auth/token | e-mail/senha/device_name → token, expiração, usuário; rate limit |
| DELETE | /auth/token | revoga token atual |
| GET | /me | conta e preferências |
| GET | /subjects | taxonomia |
| GET | /questions | catálogo filtrado, sem resposta |
| POST | /practice/sessions | filtros → sessão e primeiro item |
| POST | /practice/sessions/{id}/items/{item}/answer | opção ou unknown, idempotência → feedback |
| POST | /practice/sessions/{id}/next | avançar/pular explicitamente |
| POST | /exams | filtros/count/duration → snapshot |
| GET | /exams/{id} | estado, itens e seleções, sem gabarito ativo |
| PUT | /exams/{id}/items/{item} | seleção/marked/expected_version → versão |
| POST | /exams/{id}/finalize | resultado idempotente |
| GET | /exams/{id}/result | feedback apenas após fim |
| GET | /reviews | fila vencida |
| GET | /history | tentativas paginadas |
| PUT/DELETE | /bookmarks/{question} | adicionar/remover idempotente |
| POST | /reports | reportar revisão |

Exemplo de projeção antes de responder:
```json
{"item_id":"opaque-id","revision_id":"opaque-revision","stem_md":"Quanto é 2 + 2?","options":[{"id":"a","text_md":"3"},{"id":"b","text_md":"4"}],"server_time":"2026-12-12T12:00:00Z"}
```
IDs acima ilustrativos. `POST .../answer` body `{"option_id":"b","kind":"selected"}` e header `Idempotency-Key: <UUID>`; após autorização retorna attempt_id, outcome, correct_option_id, explanation_md e option_explanations (retirada bloqueia conteúdo). `unknown` exige option_id null. Repetição com mesma chave/payload retorna resultado permitido; chave reutilizada com conteúdo distinto 409. Erros: 401 auth, 403 proibido ou 404 para não revelar recurso, 409 conflito de versão/estado, 422 validação, 429 limites; body `{ "code": "...", "message": "...", "errors": {} }`; sem stack trace. API nunca aceita `is_correct`, score ou timestamps de decisão do cliente.

## Android

Kotlin + Jetpack Compose, Material 3, ViewModel/StateFlow, coroutines, Retrofit/OkHttp ou alternativa compatível, Room para dados locais, WorkManager para sincronização persistente. Versões e minSdk decididos com dados de público e suporte vigentes no início P2. Começar online com autenticação, catálogo, treino, simulado e histórico; testar paridade com web. Offline após contrato de conflitos.

Offline treino: baixar pacote explicitamente autorizado com revisão e gabarito (necessário ao feedback offline), avisar que conteúdo pode estar desatualizado e não equivale a avaliação fechada. Sem gabarito em pacote de simulado online. Simulados com prazo mantêm servidor como autoridade; P2 inicial exige conexão para salvar/finalizar e não promete prazo offline. Fila Room com UUID de operação, revisão pinada, ordenação, retry backoff e erros permanentes visíveis; servidor deduplica. Tentativas append-only; para revisão/estatísticas, ordem de processamento servidor é autoridade no primeiro contrato, reavaliar impactos de atraso em ADR; não sobrescrever tentativas com last-write-wins. Preferências/favoritos podem resolver por versão de servidor; conflitos de seleção de simulado exigem reconsulta. Retirada de item invalida pacote na próxima sync, limpar cache; não prometer revogação instantânea offline. Ao logout limpar token e dados privados locais conforme política. Testar modo avião, encerramento do processo, retry duplicado, logout, atualização de revisão e resposta obsoleta.

## Precisões preservando P2

Os endpoints continuam propostas, não implementação. API reutiliza contratos e códigos de erro de 13. `SaveExamSelection` recebe seleção e marked sob a mesma versão; replay reautoriza conteúdo atual. Autenticação por dispositivo não pode contornar MFA/política de conta; a chave pode ser protegida pelo Keystore, e o token é armazenado com mecanismo apropriado baseado nessa proteção, não presumido como dado arbitrário diretamente guardado no Keystore.

Offline exige autorização de redistribuição do conteúdo/mídia, não somente licença para exibir no site. Retirada só pode limpar cópia na próxima comunicação; conteúdo já baixado não tem revogação garantida. Começar online, definir OpenAPI e sync quando P2 realmente iniciar.
