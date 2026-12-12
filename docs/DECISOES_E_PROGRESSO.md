# Registro vivo de decisões e progresso

## Decisões de partida

| ID | Decisão | Estado |
|---|---|---|
| ADR-001 | Web primeiro; Android Kotlin em segunda etapa | acordado na conversa |
| ADR-002 | TALL (Laravel, Livewire, Alpine, Tailwind) em vez de Vue/TS | acordado na conversa |
| ADR-003 | PostgreSQL, monólito modular, Actions reutilizáveis, API REST futura | proposta técnica da documentação |
| ADR-004 | Laravel 13, PHP 8.5 preferencial novo / 8.4 fallback suportado, Livewire 4; versões finais via resolução de dependências | proposta a verificar no M0 |
| ADR-005 | MVP resposta única, treino visitante, conta para persistência, revisão simples, sem IA runtime | proposta de escopo |
| ADR-006 | Conteúdo original inicial, revisão humana independente, importação draft, licenças separadas | proposta editorial; titular/direitos pendentes |
| ADR-007 | Banco de conteúdo separado no futuro, manter contratos no repo inicial | proposta de simplificação |
| ADR-008 | Simulado autoavaliativo simples, sem penalidade, revisão após fim; agenda [1,3,7,14,30,60] | proposta a validar em piloto |

## Progresso

| Marco | Estado | Evidência |
|---|---|---|
| M0 | Implementado e validado localmente | Q-001 e Q-002, com evidências abaixo |
| M1 | Em andamento | Q-003 validada no laboratório, com Q-004 a seguir |
| M2–M7 | Não iniciado | backlog em 14 |

## Modelo de entrada (preencher pelo Codex)

Data / commit ou estado local:

Marco e requisitos:

Alterações e decisões (contexto, alternativas, consequência):

Comandos e resultados (PASS/FAIL/NOT RUN, evidência):

Riscos e bloqueios:

Próximo passo:


## Propostas técnicas desta revisão (não atribuir aprovação ao mantenedor)

| ID | Decisão | Estado |
|---|---|---|
| ADR-009 | Contrato 1.1; objetivo estável, localizador explícito, truth_value, migração e perfil canônico | proposta v0.2; fixtures/testes auxiliares |
| ADR-010 | Questão estável única por sessão, FK composta e novos UUIDs de opções em revisão nova | proposta v0.2; implementar/testar SQL |
| ADR-011 | Geração pedagógica, geração observada, ações manuais e reconstrução determinística | proposta v0.2; helpers parciais testados; integração pendente |
| ADR-012 | Ordem de locks, hora pós-lock, deadline exclusivo e expiração commitada antes do conflito | proposta v0.2; PostgreSQL concorrente pendente |
| ADR-013 | Storage privado e mídia contextual, reautorização de replay | proposta v0.2; renderer/HTTP pendentes |
| ADR-014 | Treino em lotes pinados, primeira tentativa registrada, save/version explícito | proposta v0.2; UI pendente |
| ADR-015 | Eliminar dados de estudo por padrão no pedido executado; ECA Digital como gate | proposta v0.2; decisões jurídicas/operacionais pendentes |
| ADR-016 | Backlog Q-001–016 e separação laboratório/piloto/beta | proposta v0.2; nenhuma feature da aplicação executada |

## Registro desta revisão

Data: 12/12/2026. Estado local: pacote documental, sem repositório Laravel fornecido. Base: 18 anexos, hashes preservados. Alterações principais em 15. Comandos e resultados auxiliares em validation/RESULTADOS.md; não marcar M0 concluído com base neles.

Próximo passo exato: Codex inspeciona repositório e executa Q-001; se a fundação já existir, demonstra evidência e segue para a primeira fatia incompleta. Responsáveis, licenças, revisor independente e enquadramento de menores continuam pendentes. Sem deploy/commit/push automático.

## Q-001 — Fundação local

Em 12/12/2026, `main` foi inicializado na raiz, sem commits e sem remoto. O diretório continha apenas a especificação. Os hashes distribuídos foram conferidos antes de incorporar o pacote à raiz. Os arquivos usados na fundação vieram do starter oficial, baixado em diretório temporário na revisão `64b7a012eead6794aff91acdb94beeff3b75322e`. [Starter oficial do Laravel com Livewire](https://github.com/laravel/livewire-starter-kit/tree/64b7a012eead6794aff91acdb94beeff3b75322e).

- NFR05/10 cobertos pela fundação. PostgreSQL 18.6 roda em serviços distintos para desenvolvimento e testes, com credenciais próprias. Desenvolvimento usa volume persistente, e testes usam armazenamento temporário. O bootstrap de testes recusa conexões fora dos endpoints de teste documentados. PHP 8.5.13 e Composer 2.11.1 em contêiner, porque não estavam instalados no host. Node 24.21.0 e npm 11.19.0. Os lockfiles foram gerados pelo Composer e pelo npm.
- PASS em `composer install` pelo lockfile, geração das chaves locais, `php artisan migrate` no banco de desenvolvimento, `php artisan test` no PostgreSQL de teste (2 testes, 6 asserções), `npm run build` e `curl http://localhost:18080/` (200, `lang="pt-BR"`, CSS compilado e cabeçalho CSP).
- O primeiro bootstrap falhou por faltar o registro padrão do handler de exceções. A integração passou após restaurar `withExceptions()`. A primeira rodada de Pint também apontou o estilo do comparador PHP auxiliar da especificação. A configuração do lint da aplicação passou a excluir `tooling/`, preservando a cópia distribuída.
- Após o aceite de Q-001, o trabalho seguiu para Q-002.

## Q-002 — Contas, papéis, layout e CI

Em 12/12/2026, laboratório local, com cobertura de FR02 para contas, NFR05 e NFR10.

- Fortify atende cadastro, login, logout, confirmação do e-mail e redefinição da senha. A conta verificada tem uma página própria com preferência de fuso IANA, padrão `America/Sao_Paulo`. A aplicação e o PostgreSQL armazenam datas em UTC. O Livewire revalida a identidade na atualização do fuso.
- O PostgreSQL restringe os quatro papéis e define `student` no cadastro. Atribuição administrativa e MFA pertencem à abertura do fluxo editorial. A superfície atual é pública ou da própria conta. Recuperação de senha dá a mesma resposta para endereços cadastrados e desconhecidos. Senhas usam o hash Argon2id do Laravel.
- Laravel 13.46.0, Fortify 1.45.0, Livewire 4.4.12, Tailwind 4.3.5, Vite 8.4.2 e plugin Laravel para Vite 3.2.1. Pest 4.7.8, Pint 1.32.3, Larastan 3.16.0 e PHPStan 2.4.0 no desenvolvimento. Versões completas em `composer.lock` e `package-lock.json`. O Livewire usa seu modo compatível com CSP e fornece o Alpine. [CSP do Livewire 4](https://livewire.laravel.com/docs/4.x/csp).
- PASS em `php artisan migrate` no banco de desenvolvimento, `php artisan test` com PHP 8.5.13 e com PHP 8.4.28 no PostgreSQL isolado (20 testes, 105 asserções em cada versão), `composer lint`, `composer types`, `composer check-platform-reqs`, `composer audit`, `npm ci`, `npm audit`, `npm run build` e `actionlint`. A execução em PHP 8.4 usou o endpoint de loopback do PostgreSQL de teste, também adotado pelo CI. O banco de desenvolvimento permaneceu sem contas de teste. O bootstrap rejeitou a configuração de desenvolvimento para `--env=testing`.
- PASS em smoke no Chromium via Playwright 1.58.2, com assets compilados e dados fictícios no PostgreSQL de teste. Foram exercitados reflow a 320 px em tema escuro, teclado e atalho para o conteúdo, mensagem de erro do formulário, cadastro, link de confirmação, salvamento Livewire sob CSP, logout, e-mail local de redefinição, login com a nova senha e rejeição de formulário sem CSRF.
- FAIL corrigidos na implementação local. O lint da aplicação preserva o comparador entregue no pacote. A análise estática precisou de 512 MiB. Os testes detectaram a ausência do fuso padrão em modelos recém-criados e a necessidade de normalizar a chave do rate limit independentemente da ordem dos middlewares. O primeiro servidor do smoke perdeu os overrides de sessão ao executar `artisan serve`. A reprodução passou com `--no-reload`.
- NOT RUN no GitHub Actions, pois este repositório local está sem remoto. O workflow está configurado com PHP 8.4/8.5 e serviço PostgreSQL exclusivo. SMTP externo, MFA administrativo e auditoria completa de acessibilidade estão pendentes. `composer validate` passou com aviso de licença pendente. A modalidade estrita retorna falha por esse aviso enquanto a titularidade não for confirmada.
- Próxima tarefa exata, Q-003. Implementar taxonomia e objetivo, rascunho com opções, preview seguro, revisão por hash e publicação por Action com atores separados na suíte de teste.

## Q-003 — Primeira revisão editorial e tema escuro

Laboratório local em 12/12/2026. FR13 e a base de FR14/FR17, com NFR01/02/08.

- Tema escuro por padrão em Blade e Tailwind, com paleta neutra, tipografia sem serifa, botões monocromáticos e foco visível. Os mesmos estilos de formulário e navegação atendem início, contas e editorial.
- O editor permite selecionar um objetivo da taxonomia, escrever uma questão original de resposta única e salvar de duas a seis alternativas com uma correta. A primeira revisão fixa um snapshot da taxonomia e preserva a identidade das opções ao editar o rascunho. O CommonMark da prévia aceita Markdown básico e links HTTPS, remove HTML cru e omite imagens. Matemática, mídia autorizada e os demais formatos do contrato 1.1 ficam para os próximos incrementos.
- Autoria, revisão e publicação têm políticas distintas. O laboratório compara identificadores atribuídos a pessoas para impedir que contas da mesma identidade aprovem o próprio trabalho. Os atores fictícios só são gerados no ambiente de teste. A aprovação humana registra checklist, direitos, identidade e hash. A edição volta ao rascunho e exige outra aprovação. O perfil interno `questions-editorial-v1` cobre o snapshot, as alternativas e a evidência de direitos. A canonicalização de intercâmbio `questions-json-v1` será tratada em Q-004.
- A publicação revalida o parecer com locks no ator, na questão e na revisão, registra o evento e atualiza o ponteiro na mesma transação. O PostgreSQL impede alternativas corretas duplicadas, taxonomia incoerente, ponteiro para outra questão ou rascunho e alteração de conteúdo publicado. Nesta fatia, só a revisão inicial pode ser publicada. A superfície editorial fica restrita ao laboratório e o acervo de desenvolvimento segue vazio.
- PASS em `php artisan migrate` no PostgreSQL 18.6, `composer lint`, `composer types`, `php artisan test` (26 testes e 173 asserções em cada versão, PHP 8.4.28 e 8.5.13) e `npm run build`. PASS em Chromium via Playwright 1.58.2 com três sessões fictícias separadas, do formulário à publicação. O smoke verificou modo escuro com a preferência do sistema em claro, reflow a 320 px e foco do atalho de teclado. A prévia privada de Markdown e as transições negativas têm cobertura na suíte Pest.
- NOT RUN na CI remota e em auditoria de acessibilidade com leitor de tela. Atribuição de papéis a pessoas reais e MFA administrativo seguem como condições antes de expor o editorial. A operação atual é de laboratório.
- Próxima tarefa exata, Q-004. Implementar importação 1.1 em rascunho com dry-run, lote atômico, hashes e vetores do pacote.

## Guia de interface e validação

Em 12/12/2026, foi criado [`docs/references/guia-interface.html`](references/guia-interface.html), uma referência autônoma em HTML, CSS e JavaScript. O guia reúne a paleta atual, exemplos de componentes, roteiros para a aplicação e o laboratório, protótipos de catálogo, treino e simulado com dados fictícios e um checklist com exportação em Markdown. As avaliações ficam no navegador que as registrou.

- PASS em Chromium com Playwright 1.58.2 para navegação por teclado, formulário, filtros e estado vazio, reenvio de treino, finalização de simulado com questões em branco, persistência do checklist, exportação, abertura como arquivo offline e reflow a 320 px.
- PASS em Firefox para reflow a 320 px e alternância dos protótipos por teclado. A cópia local responde em `http://localhost:18082/guia-interface.html` com a pasta de referências montada em modo somente leitura.
- A auditoria com leitor de tela segue pendente. A próxima fatia da aplicação continua sendo Q-004.

### Percurso de entrada e escolha de estudo

O guia ganhou uma tela inicial com criar conta, fazer login e uso offline. As três entradas convergem para o seletor de objetivo. ENEM e os concursos de exemplo levam a seus simulados. Entrevistas levam à escolha de profissão e depois de tema. As escolhas abrem atividades fictícias correspondentes nos protótipos do próprio HTML.

- O cenário offline demonstra o acervo salvo, opções indisponíveis e o estado vazio sem conteúdo local. As contas, a confirmação de e-mail e o acervo são simulados no guia. Persistência e distribuição de conteúdo offline na aplicação seguem pendentes de implementação.
- PASS em Chromium para os três percursos, destinos por prova, profissões e temas, retorno às etapas, cenário offline com e sem acervo, execução do arquivo sem rede e reflow a 320 px. PASS em Firefox para navegação por teclado, foco entre etapas e reflow. Os testes originais do guia também passaram em ambos.

### Protótipo em formato de aplicação

O mesmo HTML passou a abrir direto na tela inicial do Questions e mantém a navegação por forma de acesso, objetivo e atividade. Treino e simulado apresentam uma questão por tela, com um botão de formulário **Enviar resposta** abaixo das alternativas. O treino mostra a explicação após o envio. No simulado, o envio guarda a resposta e avança, e a correção fica disponível após a finalização, também uma questão por vez.

- A ação **Validação** fica no rodapé. Ela conserva os registros anteriores do navegador e permite exportar o checklist e simular acervo vazio ou falha de envio.
- PASS em Chromium com Playwright 1.58.2 para cadastro, login, envio por formulário, navegação por questão, revisão dos brancos, correção após finalizar, reenvio no treino, preservação do checklist e execução do HTML offline a 320 px. PASS em Firefox para navegação por teclado, foco, reflow e envio a 320 px. A aplicação Laravel segue o backlog registrado acima.

### Contagem regressiva e foco na questão

A última escolha de simulado ou tema inicia a contagem circular de 3 a 1, com a opção **Pular**. A questão abre automaticamente. No modo de resposta, ficam visíveis o tema, a posição, a barra de progresso, o enunciado, os cartões individuais de alternativa, o envio e as duas setas circulares no topo.

As setas preservam a escolha em rascunho sem enviar. **Enviar resposta** aceita a questão em branco. Uma alternativa pode ser desmarcada ativando-a de novo com clique ou Espaço. O simulado libera a correção depois de finalizar.

- PASS em Chromium com Playwright 1.58.2 para a sequência 3–2–1, início automático, pular e voltar, setas, rascunhos, desmarcação, envio em branco, reenvio e correção. PASS em Chromium no arquivo offline e em Firefox para reflow a 320 px e envio em branco por teclado.
