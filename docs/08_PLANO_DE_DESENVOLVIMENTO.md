# 08 — Plano incremental para o Codex

Não estimar prazo sem conhecer ambiente e disponibilidade. Cada marco termina com código executável, testes e registro; evitar branches gigantes. M0–M5 = P0, M6 = P1, M7 = P2. Desenvolvimento e conteúdo podem andar em paralelo, lançamento depende de ambos.

| Marco | Entrega | Requisitos e gate |
|---|---|---|
| M0 — Fundação | verificar repo; Laravel/TALL; PostgreSQL local; autenticação, layout, CI, lint, testes, env de exemplo, guia setup | FR02, NFR05/10; build e login/teste banco funcionam, nenhuma chave real |
| M1 — Catálogo e editorial | migrations, papéis/policies, taxonomia, CRUD de rascunhos, revisão/publicação, schema/importação, exemplos, catálogo e denúncia | FR01/13–17; import dry-run sem writes, aprovação independente, gabarito ausente de catálogo, versionamento e retirada testados |
| M2 — Treino | sessões convidado/conta, seleção Alpine, avaliação Action, feedback, histórico, favoritos e erros | FR03–07; uma mutação por confirmação, replay seguro, testes de vazamento e concorrência, fluxo teclado |
| M3 — Simulados | criação, snapshot, timer, seleção persistente, retomar, finalizar, resultado original/corrigido | FR08–10; sem gabarito em toda sessão ativa; testar prazo, corrida finalização, brancos, anulação |
| M4 — Aprendizagem | fila espaçada, reconciliação, suspender/reativar, indicadores e amostra pequena | FR11–12; relógio controlado, replay sem avançar estágio, métricas com denominador |
| M5 — Beta e lançamento | privacidade, exportação/exclusão, MFA admin, revisão WCAG, carga, backups, deploy documentado, conteúdo piloto | FR18–19 e todos NFR; restauração ensaiada, revisão humana de conteúdo, checks, sem bugs críticos; mantenedor autoriza publicação |
| M6 — Expansão web | contribuição, novos tipos, banco separado quando útil, pesquisa, PWA opcional | FR20–21; ADR e critérios próprios antes de iniciar |
| M7 — Android | API v1, Kotlin/Compose, autenticação, paridade e depois offline | FR22; testes contrato, sincronização idempotente e política de cache |

## M0 detalhado (primeira tarefa)

- Inspecionar repo e ferramentas; registrar versões, restrições e baseline. Se vazio, criar Laravel no diretório sem perder documentação; usar starter oficial compatível Livewire ou implementar auth com componentes oficiais, sem dependência de SPA. Confirmar PHP/extensões e Node; configure PostgreSQL de desenvolvimento e de teste separados. Compose opcional para banco local; nunca exigir Docker se setup nativo funciona.
- Configurar `.env.example`, `.gitignore`, segredo gerado localmente, migrations, factory de usuários, sessões, verificação de e-mail em ambiente local com log/mail catcher. Papéis estudante/autor/revisor/admin (admin atribui; cadastro nunca aceita role). Testar permissões e e-mail. MFA administrativo obrigatório no M5, antes de exposição pública.
- Layout responsivo pt-BR, componentes acessíveis, navegação inicial e página vazia honesta. Setup documentado: composer install, npm ci, configurar env, key:generate, migrate, build, test. Ajustar comandos ao starter real. Nunca executar migrate:fresh em banco não descartável.
- CI: instalar dependências por lockfile, PostgreSQL service isolado, lint, análise estática, testes e build; Playwright a partir de M2. Configurar falha de checks no pipeline; manter baseline sem suprimir novos erros.

## Definição de pronto de cada fatia

- Código e migrations compatíveis; regras de negócio independentes da UI; autorização e validação negativas testadas.
- Testes relevantes executados; status real e comandos anotados, sem inventar sucesso. Lint/build/estática conforme ambiente; falhas bloqueantes resolvidas ou registradas.
- UX carregamento/erro/vazio; teclado e mobile revisados; consultas limitadas, sem N+1 nos fluxos tocados.
- Documentação e ADR atualizadas, requisito associado e próximo passo claro. Nenhuma credencial, dependência sem necessidade, conteúdo sem autorização ou alteração destrutiva.

## Gate de beta público

Todos P0 aprovados; revisar conteúdo piloto e direitos, política de privacidade, contato para retirada, restauração e rollback, segurança de sessão, MFA, teste de carga e acessibilidade manual. Sem cobertura de áreas não validadas. Pendências legais/editoriais não podem ser resolvidas por geração de texto automática. Liberar inicialmente para pequeno piloto voluntário e colher relatos de uso; ajustar sem alterar histórico. Sem deploy automático por agente.

## Execução mais controlada

Usar `14_BACKLOG_EXECUTAVEL.md` para dividir os marcos em fatias. Primeiro Q-001/Q-002; depois conteúdo versionado → catálogo → treino/feedback/histórico. Um incremento precisa atravessar banco, domínio e interface, não gerar dezenas de interfaces/tabelas sem fluxo real.

Se o repositório contém apenas documentação, scaffolding temporário e integração por diff evitam sobrescrita. Comandos de setup devem refletir o starter efetivamente instalado. Nunca inventar lockfile, versão ou resultado de CI.

MFA administrativo precisa estar ativo antes de qualquer administração exposta, mesmo em piloto anterior a M5. Laboratório local usa somente fixtures/dados descartáveis. Pessoas reais exigem controles aplicáveis desde o primeiro teste. Checklist de 16 determina abertura pública; docs prontos não significam aplicação pronta.
