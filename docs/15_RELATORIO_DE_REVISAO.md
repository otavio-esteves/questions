# 15 — Relatório de revisão v0.1 → v0.2

Data: 12/12/2026. Base: 16 Markdown + busca-binaria.json + question.schema.json enviados. Hashes dos 18 originais em validation/ORIGINAIS_SHA256.json. O trabalho é revisão da especificação, não inspeção de código Laravel inexistente no material.

## Diagnóstico

A base já era boa: TALL/PostgreSQL, domínio reutilizável, revisões imutáveis, anti-vazamento, idempotência, teste concorrente e direitos separados estavam escritos. Não havia motivo para trocar a stack ou reconstruir tudo como SPA. As fragilidades principais eram uma ambiguidade real no exemplo e decisões ainda abertas demais para implementação consistente por um agente.

Preservadas organização 01–12, FR01–FR22, NFR01–NFR11, marcos M0–M7 e T01–T15. Alterações novas são explícitas, com ADRs; adicionados T16–T20, contratos 13, backlog 14 e checklist 16. As regras de segurança já existentes foram detalhadas, não apresentadas como invenções desta revisão.

## Achados e correções

| ID | Natureza / prioridade | Base original | Mudança |
|---|---|---|---|
| R01 | Correção conceitual / alta | busca-binaria.json, enunciado/opções | Big-O não distingue exclusivamente a opção logarítmica de limites superiores linear/quadrático. Pedir Θ, explicitar custo de comparação e melhorar prova; nova identidade de exemplo, sem sobrescrever histórico |
| R02 | Integridade / alta | 05: unique(session_id,revision_id) | Unicidade passa a questão estável; FK questão/revisão/opção explícita; versões diferentes não duplicam a mesma questão no lote |
| R03 | Precisão / alta | 02: reset substantivo na próxima elegibilidade | Geração pedagógica, fórmula determinística de reset, geração observada, resultado antigo sem promover novo conteúdo; fila consistente antes do job |
| R04 | Precisão / alta | 05: prazo/locks já exigidos | Ordem global, hora após espera, limite exclusivo, save/finalize/job compartilhando regra; commit da expiração antes de erro retornado |
| R05 | Precisão / alta | 05/09: replay e retirada já protegidos | Projeções por contexto, assets/referências/alt/preload, reautorização de replay e ausência de URL pública permanente de solução |
| R06 | Precisão / alta | 03/05: resolver erros manualmente e reconciliar | Eventos de resolução/suspensão para reconstrução; sem apagar intenção manual ou reiniciar contagem ao acaso |
| R07 | Terminologia / média | 02: “primeira exposição” | “Primeira tentativa respondida registrada”; selecionar no histórico inteiro antes do período, brancos excluídos, assunto histórico |
| R08 | Contrato / média | schema: source.position + role | localizador explícito source.locator, migração com revisão humana; role continua cargo opcional |
| R09 | Contrato / média | 06/schema: validação de domínio já prevista | Contrato 1.1 com objective_key, change_kind, truth_value e datas; format ativo, IDs/taxonomia/duplicadas testados. Schema antigo não era apresentado como suficiente e continua não sendo |
| R10 | Precisão / alta | 06: hash canônico sem perfil completo | Perfil limitado questions-json-v1, tipos/Unicode/escapes/números, parser estrito, vetores PHP/Python; não fingir RFC 8785 geral |
| R11 | Precisão / média | 06: no-op por hash | Registro de importação distingue payload original de draft editado; reimportar não sobrescreve edição local; lote/sequence/conflitos explícitos |
| R12 | Segurança / alta | 09: mídia publicada autorizada | Storage privado com rota por contexto também após publicação; bloqueio de assets retirados em todos usos |
| R13 | UX / média | 07: loading/retry/autosave | Timeout indeterminado preserva intenção, serialização por item, resposta atrasada não reverte seleção nova, conflito visível e confirmação de changes não salvas |
| R14 | Privacidade / alta | 09: LGPD e piloto adulto | Atualização externa: ECA Digital e orientação ANPD de 28/10/2026 sobre acesso provável; piloto adulto não resolve automaticamente enquadramento |
| R15 | Privacidade / alta | 09: excluir/anonimizar, restore | P0 elimina dados de estudo em vez de presumir anonimização; deletion_pending, download owner-only, revogação e registro separado para reaplicar eliminações |
| R16 | Manutenção / média | 04: PHP 8.4 baseline | Manter como fallback suportado; preferência 8.5 para projeto novo, condicionada a Composer real. Não exigir major mais novo nem migração de aplicação inexistente |
| R17 | Execução / alta | prompt: M1–M5 se houver capacidade | Fila de 16 fatias com critérios; primeira entrega local em M2; não incentivar mudança monolítica nem nova rodada de planejamento |
| R18 | Operação / média | 10: npm audit --omit=dev | Incluir cadeia de build/dev na triagem; guard explícito de banco e separação de teste auxiliar/teste de aplicação |
| R19 | Referência / baixa | 02 “Dunlosky et al.” vs 12 autor único | Alinhar atribuição ao artigo de autor único efetivamente listado, sem trocar referência implicitamente |
| R20 | Organização / média | docs na raiz dos anexos | Pacote entregue na estrutura referenciada: root + docs/ + content/ + tooling/ + validation/; manifest/diff rastreiam alterações |

## O que foi verificado de fato

Schema original e exemplo puderam ser lidos integralmente. A passagem estrutural do exemplo não garantia a qualidade da pergunta; a ambiguidade matemática foi detectada pela revisão. Novo contrato tem três schemas, dois exemplos de item e lote, taxonomia mínima, fixtures negativas e vetores de hash.

Foram executados verificadores auxiliares de contrato e regras puras; resumo, ambiente e comandos reais em validation/RESULTADOS.md. Essa suíte não testa a aplicação Laravel nem substitui PostgreSQL concorrente, autenticação, renderer seguro ou navegador. O PHP auxiliar só compara hash após parsing validado, não é importador seguro.

Referências técnicas/jurídicas adicionais estão em 12, com datas e limites de consulta. Não houve nova revisão sistemática de literatura, auditoria jurídica ou validação experimental do algoritmo simple-v1.

## Decisões que continuam abertas

Repositório real/ambiente e resolução de dependências; titular do software/conteúdo; revisor humano independente; responsável pelo tratamento de dados e políticas; enquadramento e controles aplicáveis a menores; direitos por item/mídia; benchmark, restore, auditoria de acessibilidade e teste com usuários. O Codex pode preparar mecanismos, não inventar as respostas humanas.

## Orientação de implementação

Conservar TALL. Entregar primeiro um ciclo pequeno e confiável: conteúdo → catálogo → treino → explicação → histórico. Em seguida simulados, revisão/métricas e fechamento operacional. Não cortar gates de segurança/direitos para antecipar release, nem tornar o projeto solo pesado com microsserviços, SPA e abstrações sem uso.

Esta documentação reduz ambiguidades, mas não garante por si só software correto. A evidência decisiva será o incremento executado e seus testes.
