# 04 — Arquitetura e decisões técnicas

## Stack

Laravel 13 (PHP 8.3–8.6 conforme documentação oficial consultada; preferência PHP 8.5 atualizado para instalação nova; PHP 8.4 suportado como fallback registrado), Livewire 4, Blade, Alpine integrado ao Livewire, Tailwind CSS, Vite, PostgreSQL 17 como baseline conservador (ou versão suportada compatível registrada), Node LTS compatível com Vite, Composer 2. Pest, Pint, Larastan/PHPStan, Playwright. KaTeX e Shiki (preferir destaque no build/importação ou cache, sem exigir processo Node em cada requisição); Chart.js apenas se gráficos agregarem valor. Fixar versões resolvidas e lockfiles. Verificar compatibilidade real no M0, não presumir que toda dependência suporta Laravel 13.

## Topologia

```mermaid
flowchart TD
  B[Blade + Alpine] --> L[Livewire / controllers web]
  K[Android futuro] -.-> A[REST v1 / Sanctum]
  L --> D[Actions e Policies]
  A --> D
  D --> E[Eloquent / PostgreSQL]
  D --> Q[Jobs / storage]
  Q --> E
```

Monólito modular, uma aplicação Laravel, um banco. Sessão e cache inicialmente em banco; fila database com worker quando necessária (exportação, importação grande, e-mail). Redis somente após medida. Vite compila assets; não carregar Alpine duas vezes. Não adicionar SPA ou microsserviço para atender API futura. Livewire chama Actions diretamente, sem HTTP interno.

## Organização inicial (adaptar convenções reais do starter)

```
app/
  Actions/{Catalog,Practice,Exam,Review,Editorial,Account}/
  Models/
  Enums/
  Data/                 # DTOs/projeções explícitas quando úteis
  Policies/
  Livewire/             # apresentação; componentes pequenos
  Http/Controllers/     # web e Api/V1 futuro
  Jobs/
  Console/Commands/
resources/views/{components,livewire,pages}/
resources/js/           # Alpine, integração KaTeX e gráficos
routes/web.php
database/{migrations,factories,seeders}/
tests/{Unit,Feature,Browser}/
content/{schema,examples}/
docs/
```

Use Eloquent e queries explícitas; não introduzir repository pattern genérico, event sourcing, CQRS ou abstrações DDD pesadas. Injetar relógio para regras temporais; enum para estados. Módulos: Identity, Catalog/Taxonomy, Editorial, Practice, Exam, Review, Reporting. Dependências: Practice/Exam usam Catalog e Evaluation; Review recebe resultado finalizado, nunca o contrário. Reporting lê tentativas; não muda nota.

## Actions e contratos internos

- `ListEligibleQuestions(filters, actor)` → página de summaries sem resposta.
- `StartPractice(actor, filters, count=10)` / `NextPracticeQuestion` → item atual e identificador de sessão; pin de revisão, seleção distinta quando disponível.
- `SubmitAnswer(actor, sessionId, itemId, optionId|null, kind, requestId)` → resultado autorizado; kind=selected|unknown. `SkipPracticeItem` separado. Retorno contém somente conteúdo permitido.
- `StartExam(actor, filters, count, duration)` → sessão com itens/ordem congelados.
- `SaveExamSelection(actor, sessionId, itemId, optionId|null, marked, expectedVersion, requestId)` → versão atualizada, sem resultado.
- `FinalizeExam(actor, sessionId, requestId)` → resultado persistido; mesmo caminho para expiração via serviço interno autorizado; job e acesso à sessão podem finalizá-la.
- `ApplyReviewResult(attempt)` → idempotente, mesmo contexto transacional ou job com deduplicação e consistência explícita (P0 síncrono).
- `PublishQuestionRevision(actor, revisionId)` / `WithdrawQuestion` / `AnnulRevision` → autorização, licença, lock, auditoria.
- `ImportQuestionBatch(actor, path, dryRun)` → relatório estruturado; comando CLI usa identidade administrativa explícita.

## Fronteira cliente/servidor

Alpine guarda opção ainda não enviada, cronômetro visual, aba/menu, toggle de marcação visual antes de persistência. Livewire só envia mudanças persistentes, filtros com debounce/submit, próxima questão. Proteger estado sensível: IDs bloqueados quando úteis, mas `#[Locked]` não substitui policy; nunca colocar model com gabarito ou explicação em propriedades públicas; consultar e projetar no servidor. Não confiar em `wire:loading` para exclusão mútua. Após salvar, emitir resultado e atualizar foco; tratar timeout com retry mesmo ID. Reprocessar KaTeX/destaque após morph sem duplicar listeners (teste em navegação).

## Repositórios

Questions = web, domínio e API futura. Questions-Database = futuro repositório de conteúdo redistribuível; começar com contratos e exemplos no mesmo repo, extrair quando fluxo editorial estabilizar. Questions-Android = futuro app Kotlin. Não criar repositórios vazios agora. O software usa a licença MIT. Conteúdo e mídia têm licença própria por item. [Licença do código](../LICENSE)

## Decisões de implementação v0.2

A preferência PHP 8.5 é nova proposta, não mudança obrigatória de aplicação existente. PHP 8.4 permanece com segurança até 31/12/2028; suporte ativo termina em 31/12/2026 [12]. Resolver pacotes antes de fixar baseline. Node LTS suportado compatível com Vite; patches atualizados, lockfiles reais. Não criar composer.lock manualmente.

Preferir starter oficial Livewire com autenticação local/Fortify compatível; usar recursos gratuitos. Sem serviço externo pago obrigatório, sem autenticação/TOTP próprios. Configurar CSP-safe mode do Livewire/Alpine e testá-lo com assets de produção; Report-Only não equivale a proteção aplicada. Não incluir unsafe-eval silenciosamente para corrigir conflito.

Treino usa lotes pinados (padrão 10, máximo 50), com uma questão estável por sessão e ordem editorial das opções. “Próxima” avança na mesma sessão somente após resposta/pulo; lote novo cria sessão nova. Quantidade menor que a solicitada no treino exige confirmação informada; simulado rejeita insuficiência sem repetir itens.

Storage é privado no P0. Mídia é entregue por rota autorizada com contexto de item/campo; soluções não recebem URL pública permanente. Cache de renderização por revisão+versão do renderizador nunca ignora validade/acesso atual. Respostas pessoais e exportações: private, no-store.

Amostragem inicial só carrega IDs elegíveis, com estratégia medida no dataset de 09. Não transformar amostragem truncada em promessa de sorteio uniforme. Monólito modular e Actions bastam; eventos de aprendizagem são registros para reconstruir derivados específicos, não adoção de event sourcing do produto inteiro.

## Limites de apresentação e persistência verificados

O adaptador HTTP resolve a identidade da sessão web. Para um visitante novo, a identidade e o treino são gravados juntos e o token fica associado à sessão HTTP quando a gravação confirma. Actions de estudo recebem `StudyActor`, inclusive quando são chamadas em testes e pelo scheduler. O cálculo de `simple-v1` recebe datas, estágio e resultado, sem precisar de Livewire, de requisição HTTP ou de uma conexão PostgreSQL. A Action de agenda conserva persistência, reconstrução e transações. [Identidade de estudo](../app/Http/StudyActorFromRequest.php) · [Regra de agenda](../app/Study/ReviewSchedule.php) · [Teste unitário](../tests/Unit/ReviewScheduleTest.php)
