# 09 — Segurança, privacidade, desempenho e operação

## Ameaças e controles

| Ameaça | Controle mínimo |
|---|---|
| IDOR / elevação de papel | Policies em cada Action/endpoint; escopo do proprietário, inclusive visitante por sessão; nenhuma atribuição de role via cadastro; testes cross-user |
| Gabarito antecipado | DTO allowlist sem is_correct/explanation; não serializar modelos ricos; testar HTML, snapshots e JSON; resultado somente se tentativa ou exame finalizado e autorizado |
| Manipulação de tempo/nota e replay | relógio servidor, validação da revisão/opção, transações, locks, constraints, idempotência, optimistic version em seleção de simulado |
| XSS / conteúdo de autor | CommonMark sem HTML cru, sanitização, KaTeX trust=false; escapar saída, CSP testada com Livewire/Alpine, sem scripts/URLs não confiáveis |
| CSRF e sessão | middleware padrão, cookies HttpOnly/Secure/SameSite apropriados, regeneração no login, logout e revogação; TLS; CORS restrito se API |
| Abuso/enumeração | rate limit por rota e conta/sessão e IP quando adequado, erros de login genéricos, verificação de e-mail; limites de upload/importação/filtros |
| Upload e SSRF | storage privado para todas as mídias no P0, MIME/dimensões/tamanho verificados, nomes gerados; sem download automático de URLs de referência; mídia entregue por rota autorizada, sem URL permanente pública de solução |
| Supply chain | lockfiles, composer audit/npm audit revisados, atualização controlada, segredos fora de Git, menor privilégio no banco e worker |
| Acesso administrativo | MFA antes da produção, roles distintos, log de publicação e retirada, reautenticação para operações sensíveis |

Treino público permite ao visitante responder e receber feedback, portanto não é possível impedir absolutamente coleta de gabaritos por quem resolve muitas questões ou inicia outro treino durante simulado. Simulados são autoavaliação, não prova fiscalizada. Não vender segurança de certificação. Rate limit inicial proposto: login 5/min por chave adequada; submissões 60/min por conta/sessão com burst configurável; denúncias 5/h; ajustar pelo piloto e evitar bloquear redes compartilhadas indiscriminadamente.

## LGPD e governança

Dados mínimos: nome de exibição, e-mail, hash de senha, histórico, preferências e registros de segurança necessários. Não solicitar CPF, telefone, idade exata, localização ou dados sensíveis por padrão. Mapear finalidade, base legal, operador/controlador, retenção e transferências por fluxo antes de produção. Não assumir consentimento como única base. Política deve identificar responsável e contato reais; não inventar identidade jurídica da Foundation. Sem analytics de terceiros padrão, sem publicidade comportamental. Cookies estritamente necessários descritos; opcionais só conforme avaliação de base e controle. Se menores forem público (provável em ensino básico), avaliar melhor interesse, transparência adequada, bases e exigências específicas do art. 14 e orientação ANPD antes de oferecer serviço dirigido a crianças/adolescentes; não lançar coleta dirigida a menores sem esse gate. Um piloto controlado com adultos pode reduzir escopo, mas não substitui avaliação de acesso provável por menores em serviço público; ver gate abaixo.

Exportar dados do próprio usuário em JSON/CSV, link temporário autenticado, job e auditoria. Exclusão requer identidade confirmada, revogar sessões/tokens, excluir/anonimizar registros pessoais e derivados conforme obrigação legal e política; anonimização não é só remover nome; backups expiram, restauração reaplica pedidos pendentes. Separar auditoria legítima de histórico de estudo e minimizar PII. Retenção proposta para validação: sessões convidado 7 dias; logs operacionais 30 dias; auditoria de segurança 90 dias salvo necessidade documentada; backups 30 dias; conta e histórico enquanto ativo até pedido/exclusão conforme política. Revisar proporcionalidade e base legal. Plano de incidentes: conter, preservar evidência mínima, avaliar impacto, corrigir, comunicar responsáveis e ANPD/titulares quando aplicável, cumprir prazos legais vigentes. Não é parecer jurídico.

## Operação

MVP: uma instância web PHP-FPM/Nginx ou serviço equivalente, PostgreSQL separado ou gerenciado conforme orçamento, armazenamento persistente de mídia, HTTPS, worker e scheduler sob supervisão. `APP_DEBUG=false`; credenciais distintas dev/test/prod; health check sem detalhes sensíveis. Migrações compatíveis e backup antes de mudança, build imutável, rollback de app documentado; não assumir que down migration recupera dados. Job expira simulados e limpa sessões, sem duplicar efeito; acesso à sessão também resolve expiração.

Backup diário criptografado e acesso restrito, cópia fora do host; banco + mídia + configuração recuperável sem expor segredos. Teste restore em ambiente isolado antes do lançamento e periodicamente; RPO 24h/RTO 4h propostas. Logs estruturados (request ID, rota, duração, erro sanitizado), alertar 5xx, latência, storage, fila, falha de backup. Não registrar senha, token, conteúdo de questão, payload de resposta ou e-mail desnecessário.

## Orçamento de desempenho (hipótese a testar)

Cenário de referência sugerido: 2 vCPU/4 GiB web + banco com recursos anotados, 10 mil itens sintéticos e 100 mil tentativas, 20 usuários simultâneos por 5 min após warm-up. Registrar versões, hardware, dataset, cache frio/quente, p50/p95, erros e consultas. Metas p95 leitura 500 ms, submissão 800 ms (tempo servidor/HTTP no ambiente de referência, sem internet do usuário), erro inesperado <1%, sem perda/duplicação. Não apresentar como benchmark medido. Usar k6 ou equivalente se disponível; revisar N+1, paginação, índices e payloads Livewire. Navegação alvo LCP <=2,5 s, INP <=200 ms, CLS <=0,1 como metas de experiência, medir laboratório e campo separadamente. Limitar histórico e exportações, evitar rerender de toda página, cache somente dados públicos não sensíveis e invalidar ao retirar/publicar. Não adicionar Redis, Elasticsearch ou filas distribuídas até evidência.

## Atualização legal verificada em 12/12/2026

A ANPD informa a vigência da Lei 15.211/2025 (ECA Digital) e orientações relacionadas ao Decreto 12.880/2026 [12]. A avaliação não se limita a um produto declarar que é dirigido a menores: acesso provável também precisa ser examinado. Para um serviço educacional, é um gate real antes do lançamento, não algo resolvido por escrever “18+” nos termos.

Definir com avaliação competente o enquadramento e os controles proporcionais de privacidade por padrão, idade/supervisão e demais deveres aplicáveis. Não presumir que todos os mecanismos são exigidos igualmente nem coletar CPF/documentos/data exata de nascimento preventivamente. A implementação depende dessa decisão, sem parecer jurídico fictício.

## Exportação, eliminação e restauração

JSON é o formato inicial de exportação; se CSV existir, neutralizar fórmulas perigosas sem alterar dados armazenados. Excluir senha/hash, tokens, MFA, dados de terceiros, evidências privadas e corpos retirados. Storage privado, TTL proposto 24h, autenticação e ownership em cada download; URL assinada sozinha não basta.

Ao confirmar eliminação: deletion_pending, revogar sessões/tokens/exportações e bloquear novas mutações; apagar dados pessoais de estudo e derivados em job idempotente com progresso, sem falsa anonimização. Exceção de retenção precisa de finalidade/base documentada. Processo interrompido retoma, não reativa conta.

Registro mínimo de eliminações/retiradas deve sobreviver ao backup restaurado por mecanismo separado e proporcional. Antes de reabrir tráfego após restore, reaplicar eliminações/retiradas, expirar exportações e revogar acessos antigos quando necessário. Backup não pode ressuscitar conta ou conteúdo removido.

## Operação e proteção adicionais

CSP-safe mode compatível com Livewire/Alpine é testado no M0; Report-Only não equivale a bloqueio. Nada de unsafe-eval como solução silenciosa. Revalidar MFA/papel nos updates Livewire e nas Actions, não só no mount. Política de cache nunca contorna autorização, restrição de conteúdo ou propriedade da conta.

Guest tem identidade aleatória no servidor e TTL, não IP como identidade. Jobs são idempotentes, com retry limitado, monitoração e disparo após commit; retirada bloqueia leitura sincronicamente antes de qualquer limpeza assíncrona. Um procedimento de incidente tem responsável real, evidências mínimas e verificação dos prazos vigentes, não promessas genéricas de conformidade.

A orientação oficial adicional consultada é a notícia da ANPD de **28/10/2026**, que explica o guia de fornecedores e a avaliação conjunta dos critérios de acesso provável. Não se afirmou ter analisado integralmente o PDF do guia. A necessidade de avaliação proporcional está registrada em 12/16, sem presumir igual obrigação para um app educacional e uma grande rede social.
