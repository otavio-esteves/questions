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
| M1 | Implementado no laboratório | Catálogo, importação, revisão, publicação, denúncia, mídia privada e retirada |
| M2 | Implementado no laboratório | Treino visitante e conta, histórico, favoritos e caderno de erros |
| M3 | Implementado no laboratório | Simulado com prazo opcional, retomada, fechamento e notas original e corrigida |
| M4 | Implementado no laboratório | Agenda simple-v1, reconstrução e indicadores |
| M5 | Desenvolvimento local e ensaio operacional | Exportação, exclusão, MFA, restauração e carga. Abertura do beta condicionada ao checklist 16 |
| M6–M7 | Não iniciado | Backlog em 14 |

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

## Q-004 — Importação 1.1

Em 13/12/2026, o comando `questions:import` passou a exigir ator administrativo verificado. Ele valida o JSON local e seu perfil canônico, checa schema, formatos, alternativas e taxonomia e planeja o lote antes de gravar. O registro de importação guarda hash e versão esperada do rascunho. Um reenvio idêntico preserva as linhas, e uma edição local ou um UUID em conflito impede a gravação do lote. As questões criadas ficam em rascunho com o parecer independente obrigatório.

- Opis JSON Schema 2.6.3 valida o Draft 2020-12 com os três schemas locais, sem resolver referências pela rede. Versões resolvidas no Composer. [Documentação do Opis](https://opis.io/json-schema/2.x/)
- PASS em `php artisan test --filter='CanonicalQuestionJsonTest|QuestionImportTest'` no PostgreSQL de teste (14 testes, 104 asserções), migração e dry-run do lote de exemplos, `composer audit` e análise estática da fatia. Foram exercitados os vetores de contrato e canonicalização, formatos, rollback e conflito após edição.
- Na primeira entrega, a importação recusava mídia. O complemento FR17 abaixo passou a aceitar imagens registradas pelo ator da importação. Acessos externos a referências, licença e validade pedagógica continuam sob revisão editorial.

## Q-005 — Catálogo e denúncias

Em 13/12/2026, a entrada aprovada passou a levar ao catálogo Laravel com filtros na URL e paginação de 20 itens. A consulta devolve apenas revisões correntes publicadas, válidas e legíveis. As denúncias registram a revisão exibida, aplicam limite de cinco por hora e têm fila privada com resolução. Foi criado um seeder de 60 questões fictícias, exclusivo do PostgreSQL de teste, com aprovação simulada pelos atores do laboratório.

- PASS em `php artisan test --filter='CatalogTest|CanonicalQuestionJsonTest|QuestionImportTest|EditorialTest|FoundationTest'` (25 testes, 218 asserções) e `npm run build`. Os testes conferem filtros combinados, paginação, ausência de explicações e evidência privada, restrição de conteúdo, limite e autorização da fila.
- Próxima fatia, Q-006, nova revisão, anulação, retirada e auditoria.

## Q-006 a Q-008 — Revisões e estudo

Em 13/12/2026, o editorial ganhou cópia de revisão publicada com UUIDs novos de opções, substituição progressiva do ponteiro e eventos imutáveis. A classificação editorial conserva a geração pedagógica quando a avaliação se mantém. A anulação marca a revisão e a retirada bloqueia o conteúdo de toda a questão. A aprovação continua vinculada ao hash.

O treino fixa questões e revisões, separa visitante e conta verificada, valida cada submissão sob locks e guarda a intenção idempotente. A seleção usa o comportamento adiado de `wire:model`, e a projeção de feedback só é criada depois da resposta. O histórico e os favoritos mantêm somente o marcador genérico ao retirar conteúdo. O caderno deriva erros da geração corrente, conserva a resolução manual e reabre a situação se houver novo erro. [Binding no Livewire](https://livewire.laravel.com/docs/4.x/wire-model)

- PASS em `php artisan test --filter='RevisionLifecycleTest|CatalogTest|QuestionImportTest'` (12 testes, 157 asserções) e `php artisan test --filter='PersonalStudyRecordsTest|PracticeTest'` (7 testes, 83 asserções). PASS em Chromium com Playwright a 320 e 1280 px para catálogo, paginação, denúncia, seleção local, uma chamada Livewire ao confirmar e liberação de feedback. PASS em `composer types` e `npm run build`.
- A mídia contextual foi implementada no complemento FR17 abaixo. A revisão com leitor de tela segue pendente. As publicações no laboratório usam conteúdo sintético.

## Q-009 a Q-011 — Simulados

O simulado fixa de 1 a 50 revisões distintas, aceita tempo opcional e retoma a seleção e a marcação. O salvamento compara a versão do item e conserva a chave nos reenvios. Fechamento manual, expiração pelo servidor e acesso à sessão usam o mesmo cálculo. A nota original fica persistida, e o resultado corrigido reavalia a validade atual dos itens.

- PASS em `php artisan test --filter=ExamTest` (4 testes, 47 asserções), análise estática e build. Foram exercitados acesso do dono, estado sem gabarito, conflito de versão, expiração com retorno após commit, fechamento repetido e resultado corrigido.
- PASS com duas conexões reais. O PostgreSQL registrou o bloqueio da resposta antes do prazo. Depois de soltar o lock, o servidor gravou uma tentativa em branco e um único resultado e respondeu que o prazo havia expirado.

## Q-012 e Q-013 — Revisões e indicadores

A agenda usa a sequência `simple-v1` de 1, 3, 7, 14, 30 e 60 dias, com geração pedagógica fixa para cada tentativa. Ela grava eventos em ordem de aceitação do servidor e reconstrói os cartões quando a validade ou disponibilidade muda. A suspensão e a reativação ficam registradas. O painel usa a disciplina histórica e escolhe a primeira tentativa global antes de aplicar o filtro de período. A agenda avisa se ainda há cartões para recalcular.

- PASS em PostgreSQL para avanço, erro, acerto antecipado, suspensão, reconstrução e denominadores. No ensaio com três conexões, duas submissões aguardaram o lock do dono. Foram gravados dois eventos em ordem e um cartão no estágio zero, com o reenvio preservando o resultado.

## Complemento FR17 — Markdown, fórmulas e imagens

O CommonMark trata HTML como conteúdo restrito e resolve referências `asset:UUID` locais. KaTeX 0.19.1 gera MathML, com limites de expansão e tamanho e sem permissões para carregar recursos. Imagens PNG, JPEG e WebP passam pelo GD e são regravadas como PNG, até 5 MiB e 8 milhões de pixels. Os bytes ficam no PostgreSQL privado para acompanhar o conteúdo no backup. A importação exige autorização do ator para cada UUID. O hash cobre os vínculos e os bytes cadastrados são imutáveis. A prévia exibe o direito de cada imagem. O servidor reautoriza o dono, o item e a fase em cada resposta de mídia. [Opções do KaTeX](https://katex.org/docs/options.html) · [GD no PHP](https://www.php.net/manual/en/book.image.php)

- PASS em `EditorialMediaTest` para presença de alt, rejeição de SVG e licença pendente, autorização de prompt e feedback, isolamento por dono, retirada global de imagem e retirada da questão.

## Q-014 a Q-016 — Privacidade, MFA e operação

Exportações JSON exigem senha recente e acesso do dono e expiram após 24 horas. O pedido de exclusão revoga sessões e exportações, bloqueia novas operações e dispara a eliminação idempotente. Registros mínimos de eliminações e retiradas ficam no disco privado separado do dump. O scheduler expira simulados, retoma exclusões e limpa visitantes e exportações expirados. A restauração permite reaplicar registros e revogar acessos antigos. O Fortify fornece autenticação em duas etapas e códigos de recuperação. O editorial fora do laboratório exige habilitação e a confirmação do segundo fator na sessão atual. [Fortify do Laravel](https://laravel.com/php/docs/13.x/fortify)

- PASS em `AccountPrivacyTest` e `TwoFactorSecurityTest`, além dos ensaios de rotina. PASS na fila database, no scheduler, no envio de verificação ao mailer de log e no restore de PostgreSQL com hash SHA-256 do PNG conferido. Dump de 136.384 bytes em 2,69 s e restore em 2,35 s no banco descartável. Após o restore foram reaplicadas uma exclusão, a retirada de uma questão e a retirada de uma imagem. As sessões e exportações antigas foram revogadas. [Procedimento de operação](09_SEGURANCA_PRIVACIDADE_OPERACAO.md#procedimento-de-operação-e-restauração)
- O fluxo Laravel ganhou os botões de área, ação para praticar qualquer questão do catálogo, menu de perfil com Escape, abertura de 1,5 s com Pular e setas circulares no treino e no simulado. O resultado de treino usa uma linha com contagens.
- PASS em Playwright 1.58.2, Chromium e Firefox, a 320 e 1280 px com o Laravel. O percurso verifica menu por teclado, movimento reduzido, rascunho preservado nas setas, envio adiado, feedback com MathML, cronômetro visual, resultado e correção do simulado, histórico, revisões, indicadores e exportação. O workflow passa a executar o percurso nos dois navegadores com a fixture. A execução no GitHub Actions segue pendente.
- PASS em `composer test` no PHP 8.5.13 (66 testes, 608 asserções), `composer types`, `composer lint`, `composer check-platform-reqs` e `npm run build`. No PHP 8.4.28, PASS na suíte antes do ajuste de MFA (66 testes, 604 asserções) e no novo percurso de MFA depois do ajuste (2 testes, 26 asserções). PASS na validação YAML do workflow. As auditorias Composer e npm retornaram zero avisos.
- Ensaio de carga com PostgreSQL 18.6 no mesmo host Intel i7-4510U, quatro CPUs lógicas e 15,5 GiB de RAM, compartilhado com o Docker de desenvolvimento. Foram usados 10 mil itens e uma base inicial de 100.001 tentativas. Dois ensaios de 300 s com 20 usuários e apenas 250 ms de pausa por percurso inteiro excederam os orçamentos de tempo. A primeira execução teve 400 submissões, p95 de 4,31 s no catálogo e 3,97 s na submissão, com um HTTP 500 durante um rebuild dos assets. O segundo usou OPcache e assets estáveis durante a janela, teve 350 submissões e zero erros, com p95 de 5,17 s no catálogo e 4,09 s na submissão. O plano do catálogo foi revisado depois da segunda rodada, usando a FK do ponteiro atual e índices parciais nos filtros. A contagem analisada trocou cerca de 32.900 páginas em cache por cerca de 21.000 páginas e passou a usar os dois índices previstos.
- A terceira execução manteve 20 usuários por 300 s, com pausas de 3,4 a 5,6 s entre ações, PHP 8.5.13, OPcache e os novos índices. Foram aceitas 180 submissões, com 180 tentativas persistidas e zero erros HTTP. O p50/p95 foi de 187 ms/1.243 ms no catálogo, 136 ms/392 ms ao abrir a questão, 199 ms/639 ms ao enviar resposta, 347 ms/1.657 ms no histórico e 418 ms/2.946 ms nos indicadores. A meta local de submissão foi atingida nesse ritmo. A meta geral de leitura segue pendente no cenário de referência da especificação.
- O histórico passou a contar as tentativas antes das junções de apresentação. O ranking e os denominadores do painel passaram a usar a mesma consulta, preservando a primeira tentativa global. Em uma nova amostra de 60 s com 20 usuários, foram aceitas 40 submissões e houve zero erros HTTP. O p95 ficou em 1,04 s no catálogo, 0,99 s no envio, 0,99 s no histórico e 1,52 s nos indicadores. PASS nas regressões do histórico e da revisão e na suíte completa após os ajustes. A aprovação de desempenho continua condicionada ao cenário de referência.
- Continuam pendentes os controles de infraestrutura do ambiente final, a auditoria manual com leitor de tela, os responsáveis e termos de privacidade, os direitos e a revisão do acervo de piloto e a autorização de abertura. [Checklist de abertura](16_CHECKLIST_DE_LANCAMENTO.md)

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

### Revisão visual antes da implementação

Em 13/12/2026, o guia ganhou uma entrada centralizada com acesso de visitante, paleta quase monocromática, listas separadas por linhas e um placar aberto para treino e simulado. Enunciado e correção compartilham a posição de contexto e progresso. A confirmação de finalização abre junto à ação e devolve o foco ao cancelar. As transições duram de 120 a 180 ms e respeitam a preferência por movimento reduzido.

- PASS no Chromium via Playwright a 320 e 1280 px para treino, resultado, simulado com brancos, navegação por teclado, foco e movimento reduzido. Também passaram o reenvio com a seleção preservada e a abertura do arquivo com rede bloqueada, cadastro e login simulados e contagem automática. PASS em `git diff --check`.
- NOT RUN para esta revisão no Firefox e com leitor de tela. A aprovação visual está pendente antes da implementação em Laravel. Q-004 continua sendo a primeira fatia pendente.

A abertura mostra o título “Estude no seu ritmo.”, o texto “Pratique as questões, entenda as respostas. Crie conhecimento.” e os controles de acesso, com a marca Questions no cabeçalho. O rodapé foi removido. O checklist continua disponível pelo endereço do guia com `#validacao`. PASS no Chromium via Playwright a 320 e 1280 px para a entrada, abertura do checklist pelo endereço e início de estudo.

Os botões **Fazer login** e **Criar conta** passaram para o cabeçalho com o mesmo estilo de **Começar a estudar**, que segue no centro. PASS no Chromium via Playwright a 320 e 1280 px para posição, estilo e foco ao retornar dos formulários.

A revisão seguinte reduziu o tamanho visual dos botões de conta e preservou 44 px de altura clicável. A abertura ganhou título mais contido, subtítulo com quebra equilibrada e mais distinção entre o início de estudo e o acesso offline. PASS no Chromium via Playwright a 320 × 568, 390 × 844 e 1280 × 800 para layout e navegação pelas quatro ações.

O fundo da abertura passou para preto sólido. PASS no Chromium via Playwright para a cor de fundo e a ausência de degradê.

A abertura passou a oferecer **Começar a estudar** como única ação no centro. O cenário offline fica disponível no painel de validação. PASS no Chromium via Playwright a 320 e 1280 px para o início como visitante e a abertura do cenário offline pelo painel.

O refinamento final da abertura aproximou o cabeçalho do eixo da página, reduziu a escala do título no desktop e agrupou o subtítulo por frases. O botão principal ganhou um alvo de 46 px e a seta responde ao ponteiro e ao foco por teclado, respeitando movimento reduzido. PASS no Chromium via Playwright a 320 × 568, 390 × 844 e 1280 × 800 para leitura, reflow, início de estudo e retorno de foco.

### Escolha do que estudar

A tela de objetivos passou a compartilhar a posição do cabeçalho e o fundo preto da abertura. **Voltar** foi para o cabeçalho, e as quatro opções aparecem em uma lista com descrições curtas e divisórias finas. A orientação de disponibilidade fica no cenário offline. O foco volta à opção anterior quando a pessoa retorna de uma prova ou profissão.

- PASS no Chromium via Playwright a 320 × 568, 390 × 844 e 1280 × 800 para as quatro opções visíveis na primeira tela, navegação por teclado, retorno de foco e movimento reduzido. PASS também no cenário de conta de teste e no estado vazio offline.

A marca **Questions** passou a aparecer somente no cabeçalho da abertura. Os cabeçalhos internos mostram a inicial em um círculo e o nome ao lado. O acesso sem conta usa **Visitante**. O cadastro simulado usa o nome informado após a confirmação, e o login simulado usa **Estudante**. PASS no Chromium via Playwright a 320 e 1280 px para visitante, cadastro com nome acentuado e comprido, login, cenário offline e retorno à abertura.

### Consistência visual do protótipo

O fundo preto e o cabeçalho compartilhado passaram a atender cadastro, login, confirmação, seleção, contagem regressiva, treino, simulado e validação. As telas internas apresentam o perfil e concentram a navegação de retorno no cabeçalho. Seletores e revisão do simulado usam a mesma lista com divisórias. Formulários e resultados têm ações principais centralizadas. O treino de uma única questão omite as setas de navegação.

- PASS no Chromium via Playwright em 320 × 568 e 1280 × 800, com 27 verificações de telas e estados em cada tamanho. Foram verificados cadastro e login simulados, as escolhas de estudo, rascunho ao retornar, falha de envio simulada e reenvio, revisão e finalização do simulado, foco e movimento reduzido. PASS no arquivo local em 390 × 844 com a rede HTTP bloqueada. PASS em `git diff --check`.
- NOT RUN no Firefox e com leitor de tela para esta rodada. A mudança foi no protótipo. A primeira fatia da aplicação segue sendo Q-004.

### Seleção em botões e transição de início

As provas, profissões, temas e atividades passaram a usar botões de largura inteira com borda fina e espaço entre opções. A seleção fica em uma coluna. A abertura da atividade usa um anel contínuo de 1.500 ms, com o botão **Pular** visível desde o primeiro instante. A preferência por movimento reduzido deixa o indicador estático.

- PASS no Chromium via Playwright em 320 × 568, 390 × 844 e 1280 × 800. A abertura automática ocorreu entre 1,51 e 1,53 s nas medições, incluindo renderização. Foram conferidos o movimento intermediário do anel, a leitura das quatro opções na abertura da seleção, o botão **Pular** pelo teclado, o cancelamento ao voltar e a preferência por movimento reduzido. PASS nas 27 verificações do percurso em 320 e 1280 px e em `git diff --check`.

### Menu do perfil e navegação entre questões

O avatar abre um menu junto ao cabeçalho. Visitantes encontram **Fazer login** e **Criar conta**. A conta simulada oferece **Minha conta**, **Configurações** e **Sair da conta**. A preferência de fuso é mantida durante a sessão do protótipo. O acesso à conta pelo avatar retoma a tela e o rascunho da questão. As setas ‹ e › passaram a usar botões circulares brancos de 44 px, com estado desabilitado nas extremidades.

- PASS no Chromium via Playwright em 320 × 568, 390 × 844 e 1280 × 800. A suíte verificou abertura do menu pelo avatar e pelo teclado, fechamento por Escape e clique fora, retorno de foco, cadastro e login simulados, configurações, saída da conta, rascunho preservado e navegação entre questões.

### Aplicação Laravel alinhada ao guia

Em 13/12/2026, a entrada passou a abrir as quatro trilhas do HTML em /estudar. Entrevista abre profissão e tema. ENEM e os concursos abrem a escolha do simulado. O catálogo completo continua acessível pela escolha de objetivo. As opções usam contagens de revisões elegíveis e as áreas sem acervo indicam que estão em preparação. O seeder descartável passou de 60 para 67 questões fictícias para exercitar todos os caminhos.

O treino e o simulado adotam o tema e a posição acima da barra, o enunciado como título, alternativas em uma coluna e a ação principal no centro. O simulado salva e avança em uma operação, com a posição persistida. Correção e resultado usam a composição do guia, incluindo o placar aberto. A transição de 1,5 s mantém o cabeçalho e o botão Pular. O retorno pela navegação da trilha devolve o foco à opção anterior. O simulado exige conta verificada.

- PASS em PostgreSQL com 66 testes e 610 asserções, Pint, Larastan, build do Vite e `git diff --check`.
- PASS em Playwright com Chromium e Firefox a 320 e 1280 px para escolha de objetivo, profissão e tema, menu de perfil, retorno de foco, treino, simulado, retomada após recarregar, correção e configurações. PASS no treino de questão única a 390 px para o início direto pelo tema, foco ao pular e resultado.
- Na comparação lado a lado em Chromium a 320 × 568, 390 × 844 e 1280 × 800, o título da abertura e o primeiro cartão da escolha coincidiram em posição, tamanho e tipografia. O atalho para o catálogo aparece abaixo das quatro opções.

## Auditoria do estado local de 13/12/2026

A auditoria cobriu o código local sobre `a8d3e6a`, incluindo 45 arquivos modificados e 87 ainda fora do controle de versão. A execução usou uma cópia dos arquivos do projeto, instalações pelos lockfiles e duas instâncias isoladas de PostgreSQL 18.6 com dados fictícios. O laboratório existente foi preservado. As verificações locais sustentam o uso em laboratório. A abertura do beta permanece bloqueada pelos achados de prioridade alta e pelas evidências pendentes no checklist de lançamento.

### Resultados executados

| Estado | Verificação |
|---|---|
| PASS | `composer install`, `npm ci` e `npm run build` em cópia limpa. Node 24.21.0, Laravel 13.46.0, Fortify 1.45.0, Livewire 4.4.12 e Vite 8.4.2. |
| PASS | `composer test` com PostgreSQL real em PHP 8.5.13 e 8.4.28. Em cada versão, 66 testes e 610 asserções. `composer check-platform-reqs` passou nas duas versões. |
| PASS | `composer lint`, `composer types`, `git diff --check` e `actionlint .github/workflows/ci.yml`. |
| PASS | Playwright 1.58.2 com Chromium e Firefox a 320 e 1.280 CSS px. O percurso cobriu navegação por teclado, treino, simulado, KaTeX, conta e exportação. |
| PASS | Um ensaio adicional com duas conexões verificou que o PostgreSQL registrou uma seleção bloqueada antes do prazo. Ao liberar o lock após o vencimento, houve um único resultado em branco, expiração confirmada no banco e a mesma decisão no reenvio. |
| PASS | `composer audit --locked` e `npm audit` retornaram zero avisos conhecidos. A suíte auxiliar do contrato executou 126 testes, incluindo paridade PHP/Python. |
| FAIL | Dois cenários adicionais reproduziram o reenvio indisponível após perda de resposta e a abertura de outro treino ao pedir a quarta questão. `composer validate --strict --no-check-publish` apontou a ausência do campo de licença. |
| NOT RUN | GitHub Actions, teste com leitor de tela, carga repetida no cenário completo de referência, restauração completa nesta auditoria e verificação da infraestrutura de destino. Os ensaios anteriores de carga e restauração estão registrados acima. |

### Achados de prioridade alta

1. **O reenvio de treino trava quando o retorno se perde após a gravação.** No Chromium, o servidor retornou HTTP 200, mas a perda simulada do retorno manteve o botão **Enviar resposta** desativado por pelo menos cinco segundos. Recarregar recuperou a correção já gravada. A proteção contra duplicatas no servidor passou nos testes. Falta ao cliente liberar o estado de espera e oferecer reenvio com a intenção e a escolha originais, conforme FR03 e o cenário T03. O simulado compartilha o padrão de carregamento, mas esse cenário adicional foi executado no treino. [Tela de treino](../resources/views/livewire/practice-session.blade.php#L30) · [Ação de treino](../app/Actions/Practice/PracticeItem.php#L176) · [Contrato transacional](13_CONTRATOS_E_ESTADOS.md#5-idempotência)
2. **O registro de recuperação pode sobreviver a uma operação que o PostgreSQL desfez.** A exclusão de conta e as duas formas de retirada gravam o registro privado antes do commit. A restauração aplica o registro em disco como decisão válida. Uma falha ou interrupção entre a gravação e o commit pode fazer a recuperação reaplicar uma exclusão ou retirada que a aplicação nunca confirmou. Achado por inspeção. A recuperação precisa distinguir eventos confirmados de pendentes e de operações revertidas. [Exclusão](../app/Actions/Privacy/AccountPrivacy.php#L37) · [Retirada de questão](../app/Actions/Editorial/RestrictQuestionRevision.php#L41) · [Retirada de mídia](../app/Actions/Editorial/RestrictEditorialMedia.php#L26) · [Restauração](../app/Console/Commands/ReapplyPrivacyErasures.php#L24)
3. **Uma questão pode continuar sendo avaliada depois de perder uma imagem do enunciado.** A retirada do arquivo não muda a elegibilidade da revisão, e treino e simulado continuam avaliando a questão enquanto o renderizador substitui a figura por um aviso. Se a figura é necessária, a questão fica incompleta e ainda afeta a nota. A publicação também consulta a disponibilidade sem compartilhar o lock da retirada, contrariando a ordem do documento 13. Achado por inspeção. É preciso serializar essas decisões e definir o efeito de cada retirada nas revisões dependentes, considerando o papel da mídia no enunciado ou na explicação. [Retirada](../app/Actions/Editorial/RestrictEditorialMedia.php#L23) · [Publicação](../app/Editorial/EditorialRevision.php#L97) · [Elegibilidade de treino](../app/Actions/Practice/PracticeItem.php#L231) · [Avaliação do simulado](../app/Actions/Exam/ExamSession.php#L211)

### Achados de prioridade média

4. **O limite de treinos redireciona para uma questão diferente da escolhida.** Reproduzido no Chromium ao abrir três questões distintas pelo catálogo e pedir uma quarta. O limite retorna a sessão mais recente mesmo que seu conteúdo não corresponda à escolha, com aviso só depois do redirecionamento. O limite deve permitir uma decisão explícita de retomar ou abrir espaço antes de trocar a atividade. [Limite de sessões](../app/Actions/Practice/StartStudySession.php#L41) · [Redirecionamento](../app/Http/Controllers/Practice/PracticeController.php#L14)
5. **O painel agrupa “Não sei” com erros e omite brancos.** A consulta restringe os resultados a `correct` e `incorrect` e ignora o tipo de tentativa na projeção. A tela do histórico também só apresenta o resultado e anota toda anulação como posterior à resposta, embora um item possa já estar anulado quando o simulado é finalizado. No treino, a escolha explícita de “Não sei” cai no título genérico da correção. Achados por inspeção de FR05, FR12 e T08. O denominador da taxa deve ser preservado ao exibir as classes separadamente. [Consulta do painel](../app/Actions/Study/StudyPerformance.php#L25) · [Histórico](../resources/views/study/history.blade.php#L19) · [Correção do treino](../resources/views/livewire/practice-session.blade.php#L53)
6. **Uma exportação que falha nas três tentativas pode ficar pendente até expirar.** Uma nova solicitação reutiliza o pedido `pending`, e a rotina periódica retoma exclusões e limpa exportações expiradas sem recuperar as pendentes. O arquivo também não identifica a questão ou a revisão vinculada à tentativa e não inclui as denúncias feitas pela conta. Achado por inspeção. Definir recuperação e status de falha e conferir os campos do JSON contra o inventário de dados do produto. [Solicitação](../app/Actions/Privacy/AccountPrivacy.php#L17) · [Job e projeção](../app/Jobs/ExportStudyData.php#L17) · [Rotina periódica](../app/Console/Commands/ResumePrivacyRequests.php#L20)
7. **A correção do simulado omite fonte e versão.** A projeção pós-fechamento tem enunciado, explicações e alternativas, mas não inclui a referência nem o número da revisão disponíveis no treino. A nota corrigida também não informa a data de referência exigida pelo documento 13. Achado por inspeção. [Projeção do simulado](../app/Actions/Exam/ExamSession.php#L53) · [Tela de resultado](../resources/views/livewire/exam-room.blade.php#L76) · [Contrato de projeções](13_CONTRATOS_E_ESTADOS.md#4-projeções-e-autorização-de-conteúdo)

### Evidência de lançamento e próximo passo

- **Desempenho.** Os números já registrados superam a meta de leitura. No ensaio local de 300 s com o ritmo mais próximo do cenário proposto, o p95 foi de 1.243 ms no catálogo, 1.657 ms no histórico e 2.946 ms nos indicadores, frente à meta de 500 ms. A submissão ficou em 639 ms nessa rodada e 990 ms na amostra posterior de 60 s, frente à meta de 800 ms. Os resultados ainda precisam de confirmação no cenário e na infraestrutura de referência. [Orçamento de desempenho](09_SEGURANCA_PRIVACIDADE_OPERACAO.md#orçamento-de-desempenho-hipótese-a-testar)
- **CI e licença.** O workflow local passou no `actionlint`. O GitHub ainda não executou esse estado do projeto. A titularidade e a licença de código seguem pendentes e a checagem estrita do Composer sinalizou a falta de licença. O inventário de arquivos rastreados não tinha `.env` ou `.env.testing`. A revisão de dependências cobriu os avisos conhecidos pelos dois gerenciadores. [Workflow](../.github/workflows/ci.yml#L46) · [Checklist](16_CHECKLIST_DE_LANCAMENTO.md)
- **Acessibilidade e governança.** Os percursos em navegador são evidência parcial. O checklist ainda pede leitor de tela, verificação do destino, condições para o piloto e conteúdo autorizado com revisão humana independente. [Reflow da WCAG 2.2](https://www.w3.org/WAI/WCAG22/Understanding/reflow.html) · [Checklist](16_CHECKLIST_DE_LANCAMENTO.md)
- **Próxima fatia.** Corrigir o reenvio de treino e cobrir em Playwright a perda de retorno antes e depois do commit. Em seguida, fechar a consistência entre commit e restauração e as regras editoriais de retirada de mídia. A auditoria acrescentou este registro ao projeto.

## Correções após a auditoria de 13/12/2026

- Treino e simulado mantêm escolha, marcação e intenção enquanto o retorno estiver incerto. A interface oferece reenvio após falha e leitura do estado em conflitos. Ao atingir o limite, a pessoa escolhe retomar ou encerrar uma sessão. Encerrar preserva as tentativas já aceitas.
- Exclusão e retirada gravam a decisão e o registro de recuperação na mesma transação. O arquivo privado versão 2 é espelhado após o commit com retomada pelo scheduler. A migração inclui eventos antigos verificáveis no banco. Arquivos legados restantes exigem conferência antes da reaplicação. A retirada de imagem do enunciado anula revisões dependentes. A retirada de mídia usada só em explicação preserva a nota e bloqueia o arquivo.
- O histórico aceita filtro de data e distingue alternativa incorreta de “Não sei”, preservando o filtro anterior de todos os erros. Indicadores exibem brancos e respostas “Não sei” sem mudar o denominador. A correção do simulado mostra referência e revisão e data o resultado corrigido.
- Exportações definitivas com falha podem ser solicitadas novamente. A rotina periódica recupera pedidos pendentes, e o JSON inclui identificadores de questão e revisão e as denúncias próprias. O workflow inclui os avisos de dependências. O guia de importação usa um argumento copiável no shell.
- O PostgreSQL deriva e indexa o dono da tentativa. O índice atende histórico e desempenho, incluindo tentativas preexistentes. A disciplina lida nos indicadores vem da revisão histórica. As dependências de persistência seguem em Actions e modelos conforme a arquitetura Laravel documentada. A portabilidade do domínio para fora do framework é parcial. [Decisão de arquitetura](04_ARQUITETURA.md)
- A licença MIT do código foi autorizada com titular Otávio Esteves de Barros e ano 2026. O Composer registra `MIT`, e a introdução do README identifica o projeto sem atribuí-lo a uma organização. Os direitos do acervo continuam no checklist. [Licença do código](../LICENSE) · [Modelo MIT da OSI](https://opensource.org/license/mit)

| Estado | Validação das correções |
|---|---|
| PASS | `composer test` em PHP 8.4.28 e 8.5.13 com PostgreSQL 18.6. Em cada versão, 70 testes e 686 asserções. |
| PASS | `npm run build`, Playwright 1.58.2 em Chromium e Firefox a 320 e 1.280 CSS px e reenvio com o mesmo payload quando a resposta se perde antes ou depois da gravação. |
| PASS | Axe 4.11.1 no login, catálogo, enunciado e correção do treino a 320 e 1.280 CSS px, sem violações automáticas nos critérios selecionados. |
| PASS | `pg_dump` e `pg_restore --exit-on-error` em instâncias separadas. A recuperação reaplicou uma exclusão, uma retirada de questão e uma retirada de imagem com anulação dependente. A segunda reaplicação preservou o resultado, e o hash SHA-256 da imagem conferiu. |
| PASS | O teste de rollback verificou que a retirada revertida não criou arquivo de restauração. A migração de propriedade preencheu as 100 mil tentativas preexistentes do ensaio de carga. |
| PASS | A falha simulada do armazenamento preservou o pedido confirmado e a entrada pendente. `questions:sync-recovery-ledger` recriou o arquivo versão 2 após a recuperação do volume. |
| PASS | Duas conexões PostgreSQL confirmaram as duas ordens de publicação e retirada. Quando a retirada completou primeiro, a publicação foi recusada. Quando a publicação completou primeiro, a retirada anulou a revisão dependente. |
| PASS | Validação estrita do Composer, Pint, Larastan, `composer audit --locked`, `npm audit`, `actionlint` e `git diff --check`. |
| NOT RUN | GitHub Actions, uso manual de leitor de tela e infraestrutura de destino. A autorização e revisão do acervo seguem dependências humanas para o piloto. |

### Ensaio de desempenho após as correções

O cenário local usou 10.007 questões sintéticas, cerca de 100 mil tentativas, 20 usuários simultâneos por 300 s após aquecimento, pausas de 3,4 a 5,6 s entre ações, PostgreSQL 18.6 e PHP 8.5.13. O contêiner web ficou limitado a 2 vCPU e 4 GiB. O banco rodou no mesmo host local Intel i7-4510U, com quatro CPUs lógicas e 15,5 GiB de RAM. O filtro do catálogo correspondeu a 9.941 questões. A primeira execução teve 185 submissões, p95 de 649 ms no catálogo e 772 ms no envio. A inspeção confirmou que os parâmetros de OPcache fornecidos ao Artisan ficaram no processo pai.

Na repetição, todos os processos HTTP carregaram o OPcache e os caches do `php artisan optimize`. Houve 200 submissões, 200 novas tentativas persistidas e zero erros HTTP. As quatro leituras medidas ficaram abaixo de 500 ms no p95 e a submissão ficou abaixo de 800 ms. Este ensaio é evidência do cenário local. O ambiente de destino precisa da própria validação.

| Operação | p50 | p95 |
|---|---:|---:|
| Catálogo | 100,3 ms | 204,5 ms |
| Abrir questão | 93,6 ms | 212,1 ms |
| Enviar resposta | 140,3 ms | 252,0 ms |
| Histórico | 78,8 ms | 159,6 ms |
| Desempenho | 101,2 ms | 190,7 ms |

O próximo gate é validar a configuração do ambiente de destino, incluindo leitura assistiva manual, recuperação operacional, revisão humana, direitos do acervo e governança. [Checklist de lançamento](16_CHECKLIST_DE_LANCAMENTO.md)

## Publicação da implementação e auditoria por área

Separados o commit de implementação e o de documentação. A instalação por lockfiles, a suíte do PostgreSQL e os percursos nos dois navegadores foram repetidos em cópia isolada. A varredura da árvore a publicar e do histórico anterior teve quatro alertas em cada execução, classificados como checksums ou prosa documental. A auditoria por área registra as lacunas de proteção da criação de sessões, estado de conta em exclusão e avanço dos lotes de expiração. Essas correções e as evidências de lançamento ficam como próximos itens do P0. [Auditoria por área](AUDITORIA_DO_PROJETO.md)

A primeira execução remota passou na matriz de PHP 8.4 e falhou na instalação de navegadores na matriz de PHP 8.5. O rótulo `ubuntu-latest` resolveu para Ubuntu 26.04, plataforma incompatível com o Playwright 1.58.2. O workflow passou a usar explicitamente Ubuntu 24.04, que a versão travada do Playwright suporta. [Primeira execução remota](https://github.com/otavio-esteves/questions/actions/runs/49162543295) · [Plataformas do Playwright 1.58.2](https://github.com/microsoft/playwright/blob/v1.58.2/packages/playwright-core/src/server/utils/hostPlatform.ts)

Com Ubuntu 24.04, a suíte remota chegou ao navegador e detectou uma página mais larga que o viewport na correção do simulado a 320 CSS px. As colunas do estudo e da correção agora podem encolher, e fórmulas largas têm rolagem no próprio elemento. A verificação do documento mantém o limite original e mede após as fontes e o layout estarem prontos. O teste também informa as larguras e os elementos fora do viewport em caso de falha. [Segunda execução remota](https://github.com/otavio-esteves/questions/actions/runs/49162771456)

O diagnóstico remoto registrou 348 CSS px em um viewport de 320 CSS px, com cabeçalho e conteúdo fora da janela. A coluna principal passou a usar uma faixa com mínimo zero para que o tamanho mínimo do conteúdo não determine a largura da página. [Execução com diagnóstico de largura](https://github.com/otavio-esteves/questions/actions/runs/49163326502)

## Reavaliação das 16 áreas do P0

A rodada começou em `main` limpa, SHA `44e76595bcd83f1ef7c030580fb54281675edc41`. `git ls-remote origin refs/heads/main` confirmou o mesmo SHA e a matriz do CI estava aprovada para essa referência. O PostgreSQL da rodada foi criado em rede Docker isolada com volume temporário. O laboratório preexistente seguiu separado. [CI da referência](https://github.com/otavio-esteves/questions/actions/runs/49163681019)

### Limite de início de treino · Q-007 e Q-015

- FR02, FR03 e NFR01, T02/T03. O POST de início usa o limitador nomeado do Laravel antes do controller. A conta verificada tem 12 pedidos por minuto. Para visitante e conta ainda sem verificação, valem 6 por minuto por sessão HTTP e 30 por minuto e 120 por hora por IP. Resposta 429 com `Retry-After`. O limite de sessões em andamento continua sendo verificado sob lock.
- PASS em PHP 8.5.13 e PostgreSQL descartável para requisições válidas, recusa por sessão, recusa por IP alternando sessões, isolamento por conta e retomada após a janela. O teste verifica que a requisição limitada não persiste visitante nem treino. O limitador considera tentativas de POST. Os limites iniciais foram escolhidos nesta rodada e precisam de observação em redes compartilhadas.
- NOT RUN para os cabeçalhos do proxy e a pressão em rajadas no ambiente de destino. [Rota](../routes/web.php) · [Política de limites](../app/Providers/AppServiceProvider.php) · [Testes](../tests/Feature/PracticeTest.php)

### Escritas de conta, retomada e privacidade de denúncias · Q-014

- FR18, NFR01/NFR06, T12/T20. A confirmação revoga sessões, tokens de redefinição, acesso lembrado, MFA e exportações. O fuso usa Action própria com lock. Fortify serializa emissão e consumo do token, verificação e mudanças de MFA com exclusão. A gravação tardia da sessão de banco revalida o titular antes de persistir. O handler continua usando a tabela e o formato de sessão Laravel.
- Regra confirmada pelo mantenedor nesta rodada. O texto da denúncia fica disponível à triagem autorizada por até 30 dias a partir da confirmação, já desvinculado do autor da denúncia. A triagem pode apagar o texto antecipadamente por presença de dados pessoais ou fim da necessidade. A tela oculta o texto quando o prazo vence. A manutenção horária elimina o texto em lotes de até 500 denúncias expiradas por execução. Preservam-se categoria, vínculo com a questão, estado e decisão editorial. A exportação privada anterior à confirmação inclui as denúncias próprias. A restauração reaplica a confirmação e as remoções antecipadas usando o registro privado de recuperação.
- PASS em `php artisan test --compact --filter='AccountPrivacy|ExamTest'` (12 testes, 146 asserções) e `--filter='PostgresConcurrencyTest|ReviewScheduleTest'` (8 testes, 46 asserções) em PHP 8.5.13 com PostgreSQL 18.6 isolado. As corridas esperam locks reais detectados por `pg_blocking_pids`. Cobrem exclusão contra fuso, redefinição, sessão HTTP tardia e submissão, além de escrita já aceita antes da exclusão. O ensaio também reintroduz texto removido e verifica que a reaplicação o elimina.
- Registros antigos já desvinculados não identificam se a origem era visitante ou exclusão anterior. A triagem autorizada precisa examiná-los antes do beta. Política pública, base legal, prazos de backups e o responsável pela eliminação permanecem pendentes. [Exclusão](../app/Actions/Privacy/AccountPrivacy.php) · [Retenção](../app/Actions/Privacy/ReportPrivacy.php) · [Regressões](../tests/Feature/AccountPrivacyTest.php)

### Lotes de expiração e agenda · Q-010, Q-012 e Q-016

- FR10/FR11, NFR02, T06/T07/T17. A consulta seleciona até cem simulados de contas elegíveis, em ordem de prazo e ID. O fechamento confirma o titular após o lock e usa o fluxo transacional compartilhado com a leitura e a finalização manual. Uma falha reverte aquele simulado, deixa os demais seguirem e torna a execução malsucedida com log sanitizado. O lote seguinte pode concluir o item após a recuperação.
- PASS nos testes dos dois lotes, com 101 simulados inelegíveis seguidos de 101 elegíveis, e na falha PostgreSQL induzida antes de gravar o resultado. A suíte confirma que não ficam tentativas parciais e que a nova execução cria exatamente um resultado por simulado. PASS no scheduler concorrente com exclusão, no save tardio após espera e nas duas ordens de save/finalize.
- A regra `simple-v1` saiu do acesso ao banco e ficou em uma classe usada pela projeção imediata e pela reconstrução. PASS nos limites de vencimento, teto, reset, mudança de geração e diferença de fuso durante a mudança de hora. [Comando](../app/Console/Commands/ExpireExams.php) · [Testes de expiração](../tests/Feature/ExamTest.php) · [Regra](../app/Study/ReviewSchedule.php)

### Separação de camadas e controles observáveis · Q-007, Q-012 e Q-015

- NFR05/NFR11, T03/T07/T15. O adaptador HTTP resolve cookies e usuário; as Actions recebem identidade de estudo. A identidade de visitante novo e seu primeiro treino agora confirmam juntos. Entrada inválida e falta de questão revertem a criação do visitante. A regra de intervalo permaneceu a mesma com testes de unidade independentes do banco.
- FR19, NFR01/NFR04, T02/T13/T16. Playwright passa a testar CSRF contra o servidor HTTP real, seleção via tecla Espaço, foco após a correção e resultado, rótulo e estado do cronômetro e Axe nos pontos críticos. A avaliação humana e o destino seguem gates separados. [Percurso](../tests/Browser/study-smoke.mjs) · [WCAG 2.2 sobre reflow](https://www.w3.org/WAI/WCAG22/Understanding/reflow.html) · [Ajuste de tempo](https://www.w3.org/WAI/WCAG22/Understanding/timing-adjustable.html)

### Ensaios de carga e recuperação da reavaliação

- PASS no ensaio de backup em PostgreSQL 18.6, com instâncias de origem e recuperação isoladas. O arquivo de banco e mídia teve 148.994 bytes, gravados em 501 ms. A restauração do dump durou 773 ms. A janela entre o início do backup e o incidente simulado foi 8,526 s. Do incidente até a reaplicação, as verificações e a resposta HTTP de saúde e catálogo, o RTO foi 17,151 s. O canário posterior ao backup ficou fora do dump. A janela observada não substitui a cadência do backup diário nem o RPO contratual do destino.
- PASS na conferência SHA-256 da mídia, job de exportação, expiração agendada via comando, exclusão e duas retiradas após restauração, nova reaplicação, revogação de sessões e exportações. A entrega de e-mail foi demonstrada pelo mailer `log`. O artefato anterior `44e7659` iniciou sobre o banco recuperado em 2,676 s e respondeu à saúde e ao catálogo sem o item retirado. O teste de retorno executou sem tráfego real, sem reverter migrations e sem liberar administração antiga.
- NOT RUN para retenção externa do backup, rotação de chave, alertas, SMTP de destino e retorno em infraestrutura real. [Procedimento e condições](09_SEGURANCA_PRIVACIDADE_OPERACAO.md#procedimento-de-operação-e-restauração)

### Validação automatizada da reavaliação

- PASS na rodada anterior à validação do proxy e da autoria retida, com 92 testes e 1.147 asserções tanto em PHP 8.4.28 como em 8.5.13 com PostgreSQL 18.6 descartável, incluindo as corridas em processos independentes, interrupção e retomada da eliminação, limites por hora e confirmação de treino menor.
- PASS em instalação limpa por `composer install` e `npm ci`, Pint, Larastan, `composer validate --strict`, `composer check-platform-reqs`, build Vite, `composer audit --locked`, `npm audit`, `actionlint` e `git diff --check`. Composer e npm devolveram zero avisos conhecidos. Gitleaks apontou quatro correspondências já existentes. A triagem identificou dois checksums e o mesmo trecho de prosa na documentação e em um diff histórico.
- PASS no Playwright 1.58.2 com Chromium e Firefox a 320 e 1.280 CSS px. O Axe 4.14.1 não apontou violações nos critérios selecionados nos estados visitados. A inspeção de CSS identificou a borda interativa com 2,92:1 no hover. O ajuste para 3,29:1 e os limites da inspeção estão no registro de acessibilidade. [Registro de acessibilidade](07_UX_ACESSIBILIDADE.md#registro-da-reavaliação-local)
- PASS em Nginx local com certificado de teste, sessão `Secure`, `HttpOnly`, `SameSite=Lax`, CSP aplicada, resposta privada `no-store` e recusa 419 de POST sem token CSRF. O TLS validado foi o do laboratório. A entrega de e-mail neste ensaio usou `log`.
- NOT RUN na rodada local para avaliação manual completa com tecnologias assistivas, e-mail e alertas do destino e aprovação de acervo. [Checklist](16_CHECKLIST_DE_LANCAMENTO.md)

### Primeira repetição da carga de referência

20 usuários por 300 s após aquecimento, 10.007 questões e 100.197 tentativas no início, incluindo 197 de rodadas preparatórias. Web PHP 8.5.13 com 2 vCPU/4 GiB, cinco processos HTTP, OPcache CLI e caches Laravel ativos. Banco PostgreSQL 18.6 com 2 vCPU/2 GiB, ambos no host Intel i7-4510U de quatro CPUs lógicas e cerca de 15,5 GiB de RAM. Suítes automatizadas dividiram o host durante parte da janela.

| Operação | p50 (ms) | p95 (ms) |
|---|---:|---:|
| Catálogo | 333,0 | 1.569,4 |
| Início do treino | 274,1 | 885,2 |
| Enunciado | 303,7 | 1.462,4 |
| Submissão | 337,1 | 1.954,5 |
| Próxima questão ou encerramento | 260,8 | 1.440,7 |
| Desempenho | 234,7 | 988,1 |
| Histórico | 161,4 | 535,4 |

FAIL para o orçamento de latência. PASS em integridade e falhas HTTP, com 180 submissões aceitas, aumento de 100.197 para 100.377 tentativas, todas com itens únicos, e zero erros. A repetição em base recém-semeada usa a [fixture e o percurso versionados](09_SEGURANCA_PRIVACIDADE_OPERACAO.md#reproduzir-a-carga-local).

As versões resolvidas incluem Laravel 13.46.0, Fortify 1.45.0, Livewire 4.4.12, Pest 4.7.8, Pint 1.32.3, Larastan 3.16.0, PHPStan 2.4.0, Vite 8.4.2, Tailwind 4.3.5, Playwright 1.58.2, Axe 4.14.1 e KaTeX 0.19.1. A alteração de dependências adiciona Axe somente ao conjunto de testes. [Composer](../composer.lock) · [npm](../package-lock.json)

### URLs HTTPS atrás de proxy e compatibilidade da retenção

A inspeção da resposta inicial do Nginx mostrou um formulário de login gerado com esquema HTTP atrás do terminador TLS. Os proxies podem agora ser configurados explicitamente por IP/CIDR. Somente esquema e IP encaminhados por origens configuradas são aceitos. O host vem da requisição validada pelo proxy. O caso de regressão compara origens confiáveis e diretas, e o ensaio local submete o formulário por HTTPS. [Configuração](../config/trustedproxy.php) · [Teste de autenticação](../tests/Feature/AuthenticationTest.php)

A migração de retenção conserva registros existentes e recusa descartar prazos ou o registro de remoções numa reversão de schema. A exclusão de uma conta com autoria editorial preserva os vínculos da autoria e elimina estudo e fuso escolhido. [Migração](../database/migrations/2026_12_13_001800_expire_report_descriptions_after_erasure.php) · [Regressão de eliminação](../tests/Feature/AccountPrivacyTest.php)

### Repetição com a base de referência nova

PASS em carga HTTP local na base recém-semeada, com a mesma configuração de recursos, sem as suítes concorrentes no host. A execução com `tooling/benchmark/study.cjs 20 300` começou com 10.007 questões e 100.000 tentativas. Houve 199 submissões aceitas, zero erros e 100.199 tentativas ao final, cada uma com item de sessão distinto. As leituras ficaram abaixo de 500 ms no p95 e a submissão abaixo de 800 ms. [Saída dos dois ensaios](../validation/carga-2026-12-13.json)

| Operação | p50 (ms) | p95 (ms) |
|---|---:|---:|
| Catálogo | 119,8 | 299,4 |
| Início do treino | 99,0 | 184,4 |
| Enunciado | 104,5 | 176,6 |
| Submissão | 160,5 | 378,2 |
| Próxima questão ou encerramento | 117,6 | 263,6 |
| Desempenho | 119,1 | 251,9 |
| Histórico | 90,6 | 176,9 |

A conclusão local vale para este cenário. A primeira execução demonstra a sensibilidade a contenda de recursos. A avaliação no destino permanece NOT RUN.

PASS no login HTTPS completo em Nginx local com o proxy identificado pelo IP. O formulário e o redirecionamento usaram HTTPS, o cookie ficou seguro e a página autenticada abriu. `php artisan schedule:run` executou expiração e sincronização do registro de recuperação no laboratório. O teste HTTP do Pest também compara o esquema recebido de uma origem confiável e de uma origem direta.

A amostra de navegador no catálogo local usou Chromium 145.0.7632.6, três carregamentos em 320 e três em 1.280 CSS px, com abertura dos filtros e edição por teclado. LCP entre 284 e 696 ms, soma das mudanças de layout sem entrada recente igual a zero e 18 interações medidas. A maior duração observada de evento foi 176 ms. Esta amostra de Event Timing registra os eventos observados no laboratório. INP de campo segue NOT RUN.

PASS no ensaio de upgrade a partir do schema de `44e7659` com denúncia anterior. O texto foi preservado, e o UUID repetiu após retorno e reaplicação da migração no banco descartável. Com um prazo de retenção ativo, a reversão falhou conforme projetado e o prazo permaneceu no banco.

PASS em PHP 8.4.28 nos 12 testes focados da versão final, com 68 asserções. Incluem a validação do esquema encaminhado, a exclusão da conta com vínculo editorial, o bloqueio da reconciliação durante a exclusão e o fechamento de tentativa pinada durante publicação de nova geração. A rodada intermediária registrou um FAIL na asserção de esquema encaminhado e 93 casos aprovados por versão. O teste corrigido passou ao usar a URL absoluta como entrada do cliente de teste, que cria a requisição a partir do URI. O percurso TLS real com Nginx usou a configuração de proxy por IP. [Teste de proxy](../tests/Feature/AuthenticationTest.php) · [Corridas PostgreSQL](../tests/Feature/PostgresConcurrencyTest.php)

PASS na suíte completa final em PHP 8.5.13 com PostgreSQL 18.6. Foram 95 testes e 1.170 asserções, incluindo os casos de proxy, autoria editorial com eliminação, exclusão contra reconciliação e publicação contra finalização.

### Publicação da reavaliação

O mantenedor autorizou os commits e o push. O commit de código e testes `5910982` foi publicado em `main`. PASS no GitHub Actions em PHP 8.4 e 8.5, com PostgreSQL descartável e execução em Chromium e Firefox no job de PHP 8.5. A documentação registra essa execução. As condições externas do piloto e do destino seguem no checklist. [CI do código publicado](https://github.com/otavio-esteves/questions/actions/runs/49171572328) · [Checklist](16_CHECKLIST_DE_LANCAMENTO.md)

## Auditoria visual, de interface e de experiência

- Referência `c48f27d`. Auditoria documentada com capturas e reprodução dos percursos do visitante e do estudante. Foram exercitados também a entrada de autoria e estados de catálogo e da área de estudo. [Relatório e prioridades](AUDITORIA_VISUAL_UI_UX.md)
- PASS em `php artisan migrate --force` e `php artisan db:seed --class=StudyLaboratorySeeder` em PostgreSQL 18.6 isolado. PASS na suíte `node tests/Browser/study-smoke.mjs` com Chrome e Firefox a 320 e 1.280 CSS px e na sondagem adicional de 55 estados em 320, 390, 768 e 1.440 CSS px no Chrome. PASS no build Vite em Node 24 Alpine, com os arquivos de CSS/JS conferidos byte a byte. A primeira tentativa de build no host falhou por dependência nativa de Rolldown instalada para Alpine. [Saída dos navegadores](../validation/auditoria-ux/percursos.txt) · [Medições](../validation/auditoria-ux/checagens-chrome.json)
- FAIL nos cenários adicionais de orientação e retomada do treino, diferenciação visual de itens respondidos e em branco e foco na confirmação do simulado. NOT RUN para leitor de tela, zoom nativo, dispositivo físico, usuários do piloto, contraste completo e suíte PHP nesta rodada. A auditoria propõe começar pelas rotas de entrada e retomada, seguidas pelos controles do simulado. [Reproduções e critérios de aceite](AUDITORIA_VISUAL_UI_UX.md)

## Implementação das correções de UI e UX

| Fatia da auditoria | Entrega |
|---|---|
| UX-01 a UX-03 · Entrada e retomada | A mesma atividade oferece treino e simulado de forma consistente. O login preserva o simulado escolhido. A navegação dá acesso às sessões em andamento e a tela Estudar oferece continuar e revisar. A entrada mostra treino gratuito sem conta, disciplinas com cobertura publicada e a identificação do acervo fictício no laboratório. |
| UX-04 · Catálogo | Busca textual simples pelo enunciado, filtros em painel recolhível, dependência de área/disciplinas/assuntos quando a seleção muda e remoção individual de filtros. Contagem junto ao título e primeira ação individual dentro da tela de 320 × 740 CSS px testada. Busca e filtros seguem na URL e acompanham a criação da sessão. |
| UX-05 · Treino e feedback | A primeira questão abre sem espera fixa. Não sei e Pular explicam suas consequências. A correção separa raciocínio, alternativas e referência. A denúncia fica na correção e reautoriza a sessão e a revisão, inclusive quando a revisão respondida foi substituída e permanece elegível. |
| UX-06 e UX-07 · Simulado | O rascunho fica local até Salvar e avançar ou Salvar resposta. A interface informa o estado junto da ação e pede confirmação nativa de saída quando aplicável. O mapa mostra estados e contagens com símbolos, e a correção permite escolher diretamente uma questão. A confirmação recebe foco e Revisar respostas abre e foca o mapa. |
| UX-08 · Área de estudo | Histórico, favoritos e caderno trazem ação para praticar versões atuais elegíveis. A agenda distingue itens disponíveis, futuros e suspensos. Desempenho dá hierarquia à primeira resposta por questão e explica o período e o denominador. |
| UX-09 e UX-10 · Visual e editorial | Tokens claros e escuros seguem a preferência do sistema, com novos tratamentos para navegação, leitura, ação e feedback. A autoria tem atalhos de seção, resumo navegável de pendências, salvamento acessível no início e no fim, e acesso a imagens sem sair do formulário. |

[Home clara](../validation/auditoria-ux/implementacao/home-390.png) · [Home escura](../validation/auditoria-ux/implementacao/home-1440.png) · [Catálogo a 320 px](../validation/auditoria-ux/implementacao/catalogo-320.png) · [Mapa a 390 px](../validation/auditoria-ux/implementacao/simulado-390.png)

A busca usa comparação textual literal sem distinção entre maiúsculas e minúsculas. O salvamento explícito preserva uma requisição para confirmar a seleção e a marcação do item. A denúncia contextual recebe o número da revisão de uma projeção autorizada no servidor. O banco e os lockfiles mantêm os contratos existentes.

- PASS em `php artisan test --compact` com PHP 8.5.13 e PostgreSQL 18.6. Foram 97 testes e 1.191 asserções. PASS em 27 testes focados e 614 asserções em PHP 8.4.28 nos fluxos de catálogo, treino, simulado, revisões e registros pessoais.
- PASS em `composer lint`, `composer types`, build Vite em Node 24 Alpine e `git diff --check`. O laboratório local serviu os arquivos recompilados. Na cópia isolada, uma primeira execução do Pest registrou avisos de arquivo de ambiente ausente e cache do runner montado para leitura. A repetição usou um arquivo de ambiente local e um cache descartável gravável e passou sem avisos.
- PASS em Playwright 1.58.2 no Chrome e no Firefox a 320 e 1.280 CSS px, com Axe nos cenários selecionados e os temas claro e escuro. Inclui retomada, busca, filtros dependentes, retorno do login ao simulado, aviso de rascunho, confirmação por teclado, reenvio e mapa da correção. O percurso a 320 px também navega do resumo de erros editorial ao campo. PASS na sondagem de agenda com itens devidos e futuros e no atalho de revisão. [Saída](../validation/auditoria-ux/implementacao/percursos.txt)
- PASS na inspeção de reflow de entrada, catálogo e atividade a 320, 390, 768 e 1.440 CSS px. Nos tokens amostrados do tema claro e escuro respectivamente, os menores contrastes medidos foram 5,79:1 e 6,46:1 para texto, 8,09:1 e 10,94:1 para botão primário, e 4,07:1 e 4,10:1 para foco ou borda interativa.
- NOT RUN para leitor de tela, zoom nativo, toque em dispositivo físico, teste com estudantes e carga do novo catálogo no cenário de referência. Esses casos continuam pendentes no P0. [Checklist de lançamento](16_CHECKLIST_DE_LANCAMENTO.md)

## Auditoria técnica de 14/12/2026

- Escopo P0 sobre `c48f27d` e alterações locais de interface e estudo, em cópia e bancos descartáveis. Seis achados confirmados foram registrados com evidência, impacto e aceite. Prioridades altas para limpeza de privacidade, completude da exportação e seleção variada no treino. [Relatório](AUDITORIA_TECNICA_2026-12-14.md#achados-confirmados)
- PASS na suíte completa em PHP 8.4.28 e 8.5.13 com PostgreSQL 18.6, com 97 testes e 1.191 asserções em cada versão. PASS em Pint, Larastan, validação de plataforma e workflow, build Vite, auditorias Composer/npm, verificadores auxiliares do contrato e Playwright em Chrome e Firefox. Os cinco cenários adicionais de Pest e a sondagem de navegador confirmaram comportamentos que falham no aceite. [Verificações](AUDITORIA_TECNICA_2026-12-14.md#verificações)
- A contagem de busca em PostgreSQL com 10.007 questões usou varredura sequencial. NOT RUN para carga HTTP de referência nesta árvore, recuperação integral, destino e avaliação manual de acessibilidade. A primeira correção indicada é isolar uma falha de armazenamento no expurgo e permitir o avanço dos demais registros. [Cobertura](AUDITORIA_TECNICA_2026-12-14.md#cobertura-da-revisão)

## Correções dos achados da auditoria técnica

- O laboratório da versão inicial foi aberto em `http://localhost:18081` com 67 questões fictícias e banco separado da validação. PASS nos endpoints de saúde e catálogo.
- FR18. A manutenção registra falha parcial de uma exportação, conserva o registro para nova tentativa e continua com as demais exportações e os visitantes vencidos. O JSON versão 2 acrescenta sessões, itens com as seleções persistidas e resultados originais dos simulados, ligados pelos identificadores públicos. O titular pode pedir o formato atual mesmo com um arquivo antigo válido. PASS em `php artisan test --compact --filter=AccountPrivacyTest` no PostgreSQL 18.6 com PHP 8.5.13, 10 testes e 140 asserções.
- FR03. O treino por filtros prioriza questões que ainda não foram alcançadas em sessões de treino ou revisão da mesma conta ou visitante. Entre as demais, prioriza as associadas há mais tempo a essas sessões. A tela avisa sobre a repetição quando as inéditas não completam o lote. A seleção explícita continua abrindo a questão escolhida.
- FR09/FR10. Mapa e confirmação distinguem brancos válidos de questões indisponíveis. A decisão da finalização consulta o estado sob os locks do exame. As contagens e a nota histórica continuam sob a regra de correção original.
- FR01/FR16/FR19. O catálogo ajusta páginas fora do intervalo para a última página válida e mantém os filtros. A denúncia volta à posição anterior, inclusive após enviar. Treino e simulado validam a posição no servidor, e o navegador restaura o foco no conteúdo da questão.
- PASS na atualização da prévia em `http://localhost:18081`. As duas migrations aditivas rodaram sobre o banco existente e o servidor voltou com as 67 questões, o mesmo banco e a mesma configuração de sessão. Uma URL fora do intervalo retornou 302 para a página válida.
- PASS em `php artisan test --compact` com PHP 8.4.28 e 8.5.13 em bancos PostgreSQL 18.6 descartáveis, com 104 testes e 1.316 asserções em cada versão. A primeira rodada focada registrou um FAIL por comparar a ordem dos parâmetros da URL, apesar de o conjunto de filtros ser o mesmo. O teste corrigido cobre a URL canônica, a retirada da última página e a preservação dos filtros.
- PASS em `npm run test:browser` com Playwright 1.58.2 no Chrome e Firefox a 320 e 1.280 CSS px. O percurso a 320 px confirma a volta ao item denunciado e o foco no título, ao cancelar e ao enviar a denúncia. PASS em Pint, Larastan, build Vite, `git diff --check`, `composer audit --locked` e `npm audit`. Os gerenciadores retornaram zero avisos conhecidos.
- NOT RUN para carga HTTP de referência, restauração integral com cópia externa, avaliação manual de acessibilidade e validação na infraestrutura de destino. A prévia local segue aberta para navegação com dados fictícios. [Checklist](16_CHECKLIST_DE_LANCAMENTO.md)

## Retomada da direção de interface

- A abertura volta à composição centrada do [guia navegável](references/guia-interface.html), com tipografia sem serifa, uma ação principal e acesso ao catálogo em segundo plano. Disciplinas ficam no catálogo, junto aos filtros onde podem ser combinadas. Em estudo e demais áreas, os temas seguem o sistema, a navegação mantém a área atual reconhecível e listas com divisórias substituem os cartões que repetiam o mesmo contorno.
- Os menus de conta e de questão usam a abertura nativa junto ao controle. A camada Alpine devolve o foco com Escape e fecha ao sair pelo teclado. Busca, filtros e paginação devolvem o foco ao resultado do catálogo. Desfazer a seleção no simulado devolve o foco às alternativas. As mudanças locais usam transições de 120 a 180 ms e deixam de se mover com a preferência por movimento reduzido.
- PASS em `php artisan test --compact` com PHP 8.5.13 e PostgreSQL 18.6 descartável, 104 testes e 1.316 asserções. PASS em Pint, Larastan, build Vite e `git diff --check`. O roteiro adicional no Chrome conferiu reflow a 320, 390, 768 e 1.440 CSS px nas telas de entrada, seleção e catálogo, além de Escape, foco, movimento reduzido e a ação Pular questão.
- Na amostra de contraste, texto secundário sobre fundo de hover mediu 5,52:1 no tema claro e 6,39:1 no escuro. Texto do botão principal mediu 16,10:1 e 16,16:1. A borda do campo frente ao fundo mediu 3,67:1 e 4,34:1. O contorno de foco sobre o fundo com acento mediu 6,04:1 e 7,99:1. [Tokens](../resources/css/app.css)
- PASS no percurso Playwright em Chrome e Firefox, a 320 e 1.280 CSS px, incluindo Axe nos estados selecionados, foco nos resultados e menus, cancelamento do rascunho do simulado e retorno da denúncia. Uma primeira execução usou um seletor de botão para o `summary` nativo e a contagem da submissão incluía o pedido separado de desfazer. A repetição com os testes corrigidos passou. PASS adicional no Chrome na expansão dos filtros com 180 ms e na abertura imediata com movimento reduzido.
- PASS na troca da prévia em `http://localhost:18081`. A saúde HTTP, a nova abertura e o catálogo com as 67 questões foram conferidos. A troca usou o mesmo banco, as mesmas sessões e os mesmos arquivos privados do laboratório.
- NOT RUN nesta etapa para PHP 8.4, leitor de tela e dispositivo físico. As verificações manuais e de lançamento seguem no [checklist](16_CHECKLIST_DE_LANCAMENTO.md).

### Ajuste dos controles e da seleção de temas

- O botão Voltar ganhou preenchimento neutro e discreto. Fazer login usa contorno, e Criar conta usa preenchimento suave. Os três controles têm área de interação de 44 CSS px. Temas e modalidades de estudo voltaram a usar cartões com bordas delicadas e espaço entre eles.
- PASS em `npm run build` e `git diff --check`. A rodada focada no Chrome e Firefox a 320, 390 e 1.440 CSS px conferiu os temas claro e escuro, contraste dos controles, Axe na seleção, reflow, destinos de autenticação e retorno de foco pelo teclado. A suíte PHP completa não foi repetida nesta etapa de apresentação.
- PASS na atualização da prévia em `http://localhost:18081`. A nova folha de estilos e as 67 questões foram verificadas com o banco de laboratório existente.

### Alinhamento, explicações sob demanda e fontes reais

- Retirei a frase sobre gratuidade da abertura e corrigi o eixo das duas chamadas. Centralizei os grupos de ações principais da seleção, atividade, catálogo, treino, simulado e revisão. Os controles que atuam sobre uma questão ou um registro continuam próximos ao conteúdo correspondente.
- Treino e simulado compartilham setas brancas com área de 44 CSS px, rótulos por direção e estados indisponíveis. A seta seguinte do treino passa a avançar quando o item atual já recebeu uma resposta. O enunciado e as ações mantêm a posição quando a explicação é aberta. O resultado oferece as explicações das questões respondidas e das puladas, e a volta à lista restaura o foco no número selecionado.
- A explicação e a projeção do gabarito são montadas após a solicitação autorizada, e a mídia de explicação do treino depende de URL assinada e da autorização da sessão. Revisões retiradas deixam de exibir a correção e suas mídias. O simulado mantém a liberação de correção após encerramento.
- Os dez temas passam a apontar a fontes públicas. O catálogo público e as novas sessões usam apenas revisões publicadas com origem de prova oficial. A prévia principal usa um banco novo sem fixtures em `http://127.0.0.1:18081`. O banco da prévia anterior foi preservado. O laboratório de UI e testes ficou em `http://127.0.0.1:18082`, em outro banco, com conteúdo fictício. [Fontes e localizadores](12_REFERENCIAS.md#fontes-públicas-para-o-catálogo-por-tema)
- PASS em `php artisan test --compact` com PHP 8.5.13 e PostgreSQL 18, com 105 testes e 1.352 asserções. PASS em Larastan e build Vite. PASS na sondagem Playwright do catálogo de fontes a 320, 768 e 1.280 CSS px, com centralização da abertura, links do ENEM, fontes de entrevista, reflow e Axe. Na primeira rodada de navegador, o CSP do Alpine rejeitou uma expressão de foco na explicação. A correção usa o foco direto e um método da camada Alpine para a volta ao resultado.
- O percurso externo ainda interrompe a sessão de estudo para abrir o caderno oficial. A liberação do primeiro conjunto interno depende de confirmação dos direitos de reprodução por item e revisão independente. As fontes públicas de entrevista sustentam o recorte de perguntas e temas documentados. A frequência entre empresas permanece indeterminada.
- PASS na rodada final focada de catálogo, treino, mídia editorial e simulado no PostgreSQL, com 28 testes e 688 asserções. PASS em Pint, Larastan e `git diff --check`. Foram verificadas as 10 páginas de tema na prévia principal. A verificação focada no Chrome e Firefox confirmou que uma questão pulada aparece na revisão final e que o foco volta ao mesmo número.
- NOT RUN para leitor de tela manual, dispositivo físico e carga HTTP de referência nesta etapa.
- PASS no percurso Playwright final em Chrome e Firefox a 320 e 1.280 CSS px, com Axe nos estados selecionados. O teste confirma que a seta seguinte avança depois de responder e que a seleção local continua marcada ao voltar a uma questão em andamento.

### Questões oficiais para responder dentro da prévia

- A atividade pública deixou de apresentar o PDF como ação de treino. Questões aprovadas continuam no treino normal. Sem acervo publicado, o tema informa que o treino está em preparação. As referências de entrevista continuam nos guias de preparação.
- O editorial agora oferece **Testar no treino** para a revisão autorizada. A prévia usa enunciado, opções e feedback no próprio aplicativo. O servidor valida a alternativa e a versão da questão. A solução só entra na página quando a pessoa solicita depois de responder. A tentativa de teste não registra estudo, parecer ou publicação.
- O banco da prévia local recebeu quatro rascunhos com gabarito conferido na banca. ENEM 2024, caderno 7 azul, questões 93, 137 e 139. CPNU 2025, bloco 3, tipo 1, questão 69. O lote privado ficou fora do Git. A validação em modo de simulação e a importação retornaram quatro itens, todos em rascunho e com direitos pendentes. A conta local usada para testar tem acesso de autoria e verificação em duas etapas. A publicação exige verificação dos direitos de reprodução e parecer humano independente vinculados a cada revisão.
- PASS em `php artisan test --compact --filter="EditorialTest|CatalogTest|PracticeTest"` no PostgreSQL 18 com PHP 8.5.13, com 25 testes e 626 asserções. PASS em Pint, Larastan, build Vite e `git diff --check`. Em Chrome a 320 CSS px e Firefox a 1.280 CSS px, os quatro itens foram respondidos dentro do aplicativo com MFA ativo. Foram conferidos bloqueio para visitantes, ausência da explicação antes da solicitação, retorno de foco e Axe na amostra. NOT RUN para suíte PHP integral, avaliação manual com leitor de tela, dispositivo físico e carga HTTP nesta etapa.

### Lote oficial no fluxo de treino da prévia local

- As quatro questões oficiais em preparação agora podem ser iniciadas pelo catálogo e pelos temas correspondentes na prévia local. O botão normal **Começar treino** leva a `/treino/{sessão}` com o mesmo fluxo de alternativas, setas, correção sob demanda e revisão final.
- A configuração `QUESTIONS_LOCAL_PRACTICE` vale somente em ambiente local ou de teste e é desativada por padrão. O acesso exige conta editorial proprietária das revisões e a prova de MFA do editorial. A pesquisa pública e o simulado continuam usando o acervo publicado. O acesso é reavaliado durante o treino e toda revisão acessada precisa manter o hash selecionado.
- A prática do lote em preparação usa estado temporário protegido no servidor e expira em duas horas. Suas respostas não entram no histórico, na agenda ou nas métricas. Sem alterar inscrições, revisão editorial e publicação, a prévia permite testar a experiência que as questões terão no catálogo de estudantes após a liberação editorial.
- PASS em 36 testes focados de catálogo, treino, simulado, editorial e mídia no PostgreSQL, com 810 asserções. PASS em Pint, Larastan e `git diff --check`. O percurso no endereço principal passou em Chrome a 320 CSS px e Firefox a 1.280 CSS px. Os dois navegadores responderam aos quatro itens pela seleção de temas e pelo catálogo e verificaram setas, resultado, foco e proteção para visitantes.
- Confirmado no banco principal da prévia que os quatro itens seguem em rascunho e que o ensaio não produziu tentativas, sessões persistidas ou pareceres. NOT RUN para suíte PHP integral, leitor de tela manual e dispositivo físico nesta etapa.
- PASS adicional em `TwoFactorSecurityTest`, com 2 testes e 26 asserções. A prévia principal com o recurso ativado respondeu HTTP 200 em `http://127.0.0.1:18081/estudar`.

### Quatro questões no treino comum, com inclusão direta

- Conforme a nova instrução do mantenedor, a avaliação do lote ocorre durante o uso do produto. Removi os caminhos temporários de teste editorial e o treino paralelo em cache. As quatro questões oficiais foram colocadas no acervo da aplicação em execução por `questions:publish 1 2 3 4 --actor=1 --local`. A operação revalidou o hash de cada item, fixou a versão corrente e registrou o responsável e o motivo. Foram gravados quatro estados `published`, sem pareceres.
- As questões estão disponíveis em **Estudar** e **Questões** a visitantes da instância em `127.0.0.1:18081`. As respostas agora usam as sessões e tentativas normais da aplicação. Chrome a 320 CSS px e Firefox a 1.280 CSS px responderam aos quatro itens, com setas, resultado e explicação sob demanda. O banco local mostrou oito tentativas das duas rodadas.
- Na instância local com `QUESTIONS_LOCAL_CONTENT=true`, novos lotes entram diretamente no treino pelo importador e a tela editorial oferece **Adicionar ao treino** sem a fila de parecer. O lote atual segue com direitos pendentes, armazenado fora do Git. Fora desse ambiente, o catálogo e as projeções de estudo exigem direitos verificados para essas questões.
- PASS na suíte completa com PHP 8.5 e PostgreSQL, 107 testes e 1.398 asserções. PASS em Pint, Larastan e `git diff --check`. A instância local respondeu HTTP 200 no catálogo após a troca. NOT RUN para avaliação manual com leitor de tela e dispositivo físico.

### Ampliação do acervo local para 52 questões

- Entraram direto no treino 48 itens oficiais adicionais. O lote inclui 24 questões do ENEM 2024, caderno 7 azul, e 24 do CPNU 2025, dos blocos 3 e 9, tipo 1. O acervo local agora tem 17 questões de Matemática, 10 de Ciências da Natureza, 9 de Informática, 6 de Língua Portuguesa, 6 de Raciocínio Lógico e 4 de Resolução de Problemas.
- Cada item tem origem, caderno, página, enunciado, cinco opções e explicações. Comparei a alternativa marcada com o gabarito definitivo da banca e excluí itens anulados. Figuras necessárias para a resolução foram descritas em texto, e fórmulas foram transcritas para a representação matemática usada pelo treinamento. O lote de conteúdo oficial fica fora do Git e disponível na instância local.
- Corrigi o localizador do item 137 do ENEM para a página 16 por uma nova versão editorial. A versão anterior e seus vínculos históricos foram preservados. A alteração de página não acrescenta questão ao catálogo nem muda a geração pedagógica.
- PASS no validador de simulação e na inclusão transacional em PostgreSQL. Foram processadas 49 revisões, sem duplicatas, compostas pelas 48 questões novas e pela correção do localizador. A nova simulação retornou 49 registros sem mudança. A consulta ao banco confirmou a distribuição do catálogo e zero pareceres criados. Cálculos independentes conferiram amostras de probabilidade, contagem e geometria.
- PASS no catálogo e na seleção dos seis temas. Chrome a 320 CSS px respondeu uma questão de cada tema. Firefox a 1.280 CSS px respondeu uma amostra de cada um dos três cadernos de origem. Os percursos verificaram alternativas, fórmulas matemáticas, explicação sob demanda, foco e resultado. PASS em `git diff --check`. NOT RUN para suíte PHP integral nesta ampliação de dados, leitor de tela manual e avaliação em dispositivo físico.

### Banco local com 500 questões oficiais

- Foram incluídas 448 questões no fluxo comum. O acervo total reúne 198 questões de quatro edições do ENEM (2020, 50; 2022, 63; 2023, 58; 2024, 27), as 160 questões das provas objetivas tipo 1 da OAB 44 e 45, 117 do Banco Nacional de Questões da CNH v1.0 e as 25 do CPNU 2025. O banco de CNH reúne 30 questões de sinalização e circulação e 29 de cada um dos outros três módulos.
- As seleções do ENEM usam os cadernos azuis, com gabaritos do Inep e exclusão de questões anuladas ou dependentes de imagens. Os dois cadernos brancos da OAB usam os gabaritos definitivos da FGV. Questões e comentários da CNH vêm da cópia pública do banco da Senatran identificada pela biblioteca do Detran-RS. Nas questões recentes do ENEM e da OAB que têm somente gabarito oficial, o treino mostra esse gabarito sob demanda ou na correção ao final.
- O catálogo aceita filtros por prova ou banco. Cada trilha leva ao treino, à lista completa de questões e ao simulado. A prova da OAB inicia com 80 questões na ordem do caderno e 300 minutos. O simulado de CNH seleciona 30 questões com distribuição entre os módulos e 60 minutos. A migração mantém os limites do treino e permite até 90 itens em simulados.
- PASS na migração PostgreSQL, na validação da importação, na inclusão de 448 revisões sem duplicatas e na revalidação idempotente dos 448 registros. Os PDFs ficam fora da aplicação e o lote de importação fica em `storage/app/private/acervo-local/ampliacao-500`, ignorado pelo Git. O SHA-256 de `batch.json` é `ec884b2e1ec6a4cbaaf3006a5181bf5660466b05b70d7fd8c4e0f3f21f589aa0`.
- O endereço local da aplicação é `http://127.0.0.1:18081`. O lote permanece com direitos pendentes para redistribuição. A seleção de CNH identifica a versão 1.0 e o ENEM é um recorte temático de cada edição.
- PASS na suíte integral anterior à verificação do limite de resultados (107 testes, 1.398 asserções), na rodada focada em importação, catálogo, treino e simulado (37 testes, 780 asserções) e nos dois cenários finais de regressão (24 asserções). A primeira execução de um caderno completo encontrou o limite de 50 em `exam_results`. A migração de correção permite gravar o resultado das 80 questões e preserva a consistência da pontuação com o total. PASS em Pint, Larastan e `git diff --check`.
- PASS no roteiro Playwright com o acervo real, em Chrome a 320 CSS px e Firefox a 1.280 CSS px. O roteiro verificou edição no catálogo, envio da resposta, liberação sob demanda, retomada de foco e correção ao final. Os simulados chegaram à questão 80 da OAB, gravaram a pontuação e abriram a correção. A amostra de CNH distribuiu as 30 questões entre os quatro módulos. PASS no Axe da correção e na suíte de navegador do laboratório em Chromium a 320 e 1.280 CSS px. NOT RUN para leitor de tela manual e dispositivo físico.

### Espaço para a primeira ação do catálogo em telas estreitas

- O CI identificou que o botão da primeira questão podia ficar abaixo da dobra com as fontes do runner. Em telas de até 460 CSS px, o catálogo diminui o espaço entre seções e limita a prévia do enunciado a quatro linhas. O enunciado completo continua no treino.
- Com a versão do Chromium usada no CI, a borda inferior do botão saiu de 737 para 655 CSS px no laboratório a 320 × 740 CSS px. O build Vite e `git diff --check` passaram.

## Auditoria de `29db879` · 14/12/2026

- Auditei o P0 em cópias da árvore versionada com PostgreSQL 18.6 descartável e contas fictícias. Registrei quatro achados reproduzidos, seus impactos e critérios de correção. Os resultados e comandos estão no [relatório da auditoria](AUDITORIA_29DB879.md#evidências-e-limites).
- A suíte regular passou em PHP 8.5.13 e 8.4.28 com 109 testes e 1.422 asserções por versão. Passaram Pint, Larastan, build e Playwright com Axe em Chromium e Firefox a 320 e 1.280 CSS px. Quatro sondagens temporárias reproduziram os defeitos com 24 asserções. O trabalho desta rodada foi documental.
- A próxima fatia proposta é garantir progresso no expurgo de exportações expiradas quando arquivos antigos falham repetidamente. O beta segue condicionado à evidência do acervo e à validação manual e operacional descrita no [checklist](16_CHECKLIST_DE_LANCAMENTO.md).

## Correções da auditoria de `29db879` e ambiente Docker

- O expurgo agenda uma nova tentativa para cada arquivo cuja limpeza falha. A fila do PostgreSQL prioriza as datas em que cada item ficou disponível para limpeza. A sondagem com 101 exportações passou a limpar o arquivo saudável enquanto as 100 falhas aguardavam a nova tentativa.
- A revisão usa a elegibilidade do catálogo para exibição, contagem e seleção. A seleção e a nova conferência das fichas ocorrem com o proprietário bloqueado. ENEM por área aplica o recorte oficial da série na contagem, no catálogo, no treino e no simulado.
- A importação planeja e valida a publicação do lote inteiro antes de gravar. A simulação e a execução identificam o item e o campo que impede a publicação. Fora de `local` e `testing`, os dois comandos de publicação revalidam o parecer independente vinculado ao hash. O modo local autorizado usa inclusão direta. Revisões antigas publicadas diretamente precisam de evidência editorial para entrar no piloto.
- `sh docker/setup.sh` prepara um clone limpo com Docker Compose, gera chaves vazias, instala pelos lockfiles, executa migrations, compila os assets e espera a aplicação responder. Os serviços têm ambientes e bancos separados. Worker e scheduler podem ser iniciados pelo Compose. O CI do GitHub ganhou uma verificação de inicialização Docker.
- PASS em `php artisan test --compact` nos contêineres PHP 8.5.13 e 8.4.28, com PostgreSQL 18.6 e 114 testes e 1.477 asserções por versão. O recorte focado passou com 7 testes e 83 asserções. PASS em Pint, Larastan, Actionlint, `docker compose config`, build Vite e Playwright com Axe em Chromium e Firefox a 320 e 1.280 CSS px. `composer audit --locked` e `npm audit` retornaram zero avisos conhecidos.
- PASS no setup final em cópia limpa e na repetição com ambas as chaves preservadas. O catálogo respondeu em HTTP, o banco descartável aplicou todas as migrations e o ShellCheck passou. A imagem Docker final com PCNTL passou nas cinco regressões novas, com 53 asserções. O worker processou uma exportação fictícia e o scheduler executou a expiração de simulados e a sincronização do registro de recuperação.
- Permanecem pendentes a avaliação do acervo real e a validação manual e operacional de lançamento. [Checklist](16_CHECKLIST_DE_LANCAMENTO.md)

## Auditoria do P0 · 20/12/2026

- Auditei a árvore de trabalho sobre `29db879`, incluindo as correções locais e o setup Docker, em cópias descartáveis com PostgreSQL 18.6 e dados fictícios. Registrei cinco achados, os critérios de correção e as verificações no [relatório](AUDITORIA_2026-12-20.md).
- FAIL em `composer audit --locked`, com 33 avisos em oito dependências de runtime. Uma resolução direcionada alterou nove versões em uma cópia do lockfile e fez a consulta voltar a zero avisos. A primeira correção é aplicar a atualização ao projeto e validar a matriz de CI antes de retomar os defeitos operacionais. [Dependências](AUDITORIA_2026-12-20.md#1-alta--avisos-de-segurança-em-oito-dependências-de-runtime)
- Quatro sondagens de integração com 23 asserções confirmaram que falhas persistentes podem bloquear a retomada de exclusões e o fechamento de simulados, que o catálogo do ENEM oferece uma combinação de filtros sem resultados e que a navegação pelo mapa pode perder a posição de retomada. [Achados](AUDITORIA_2026-12-20.md#achados)
- PASS na suíte PostgreSQL em PHP 8.5.13 e 8.4.28, com 114 testes e 1.477 asserções por versão, e no Playwright com Axe em Chromium e Firefox a 320 e 1.280 CSS px. Também passaram o setup Docker, Pint, Larastan, Actionlint, build Vite, `npm audit` e 126 verificações auxiliares. O Pest em PHP 8.4 apresentou um aviso ao gravar o cache de resultados em `vendor/`, montado somente para leitura. [Evidências](AUDITORIA_2026-12-20.md#evidências)
- A preparação do beta segue condicionada aos direitos e pareceres do acervo e à validação manual e operacional no destino. [Checklist](16_CHECKLIST_DE_LANCAMENTO.md)

## Correções e reauditoria · 20/12/2026

- Regerei o lockfile com uma atualização direcionada a Guzzle e aos componentes Symfony. A resolução alterou 22 pacotes, eliminou o Symfony 8.0 e manteve Laravel, Fortify e Livewire nas versões instaladas. `composer install` aplicou a resolução na cópia de validação e na árvore de trabalho. `composer audit --locked` e `npm audit` retornaram zero avisos. [Reauditoria](AUDITORIA_POS_CORRECOES_2026-12-20.md)
- A retomada de exclusões e a expiração de simulados reservam registros em transações curtas e retomam itens pendentes após uma hora e cinco minutos, respectivamente. A consulta do seletor de provas respeita a série do catálogo. Mapa e setas gravam o cursor do simulado ativo na mesma operação que carrega a questão.
- PASS nas cinco regressões selecionadas, com 57 asserções. PASS no ensaio com fila `database`, que encaminhou os 101 pedidos de exclusão em lotes de 100 e 1 e concluiu todos com um worker real. A última migração foi revertida e reaplicada em banco descartável.
- A primeira suíte em PHP 8.4 identificou arredondamento nos horários de nova tentativa. A migração final preserva microssegundos e a regressão verifica a precisão no PostgreSQL. PASS na repetição integral em PHP 8.4.28 e 8.5.13, com 117 testes e 1.513 asserções por versão. PASS no setup Docker, Pint, Larastan, Actionlint, build Vite, Playwright com Axe em Chromium e Firefox a 320 e 1.280 CSS px e nas 126 verificações auxiliares. [Evidências](AUDITORIA_POS_CORRECOES_2026-12-20.md#evidências)
- Para avançar ao piloto, seguem pendentes o inventário de direitos e pareceres do acervo e as validações manuais e operacionais no destino. [Checklist](16_CHECKLIST_DE_LANCAMENTO.md)

## Cadernos integrais e cartão-resposta · 20/12/2026

- A seção **Provas completas**, em `/provas`, abre os PDFs integrais em outra aba e oferece cartão-resposta para 568 questões objetivas em nove cadernos. A seleção inclui os dois dias do ENEM 2025, o 47º Exame de Ordem e edições do CPNU, dos Correios, do Banco do Brasil e da CAIXA. A OAB e o CPNU 2025 também têm acesso às etapas escritas. A seleção dos concursos usa os totais de inscrição publicados pelos organizadores. [Análise e fontes](ACERVO_PROVAS_COMPLETAS.md)
- A conta verificada permite enviar o cartão. A correção valida a numeração, as alternativas e a versão do caderno e libera o gabarito após o envio. Mostra acertos entre as questões válidas. Os PDFs permanecem nas fontes externas, a correção serve para autoavaliação na hora da entrega e as respostas discursivas são feitas fora do cartão.
- A comparação numérica encontrou 35 divergências, comuns às duas versões de idioma, na transcrição inicial do primeiro dia do ENEM. Corrigi as duas sequências e acrescentei uma questão afetada à regressão. PASS na conferência das 658 posições dos dez cartões com os gabaritos de referência, contando as duas escolhas de idioma. Usei espelhos do ENEM após falha de conexão com o host de downloads do Inep. O edital dos Correios confirmou o gabarito publicado inicialmente.
- PASS nos três testes finais da fatia com PHP 8.5 e PostgreSQL, 85 asserções, e em Pint nos cinco arquivos PHP da mudança, Larastan, build Vite e `git diff --check`. A primeira rodada integral passou 119 testes e falhou em uma asserção que ainda esperava a URL de gabarito anterior do ENEM. O teste foi atualizado para verificar a referência da edição antes e depois do envio e passou na repetição focada.
- PASS no Playwright com Axe em Chromium e Firefox a 320 e 1.280 CSS px. Os percursos abriram o catálogo, verificaram o redirecionamento de autenticação, enviaram respostas e refizeram o cartão. A instância local respondeu em `/estudar` e `/provas` na porta 18080. Todos os links diretos dos cadernos e gabaritos retornaram HTTP 200. NOT RUN para suíte integral após o ajuste da asserção, PHP 8.4, leitor de tela manual e dispositivo físico nesta etapa.

## Provas e entrevistas respondidas no Questions · 20/12/2026

- A pedido do mantenedor, substituí o cartão que dependia de PDF por um catálogo de edições com enunciados no aplicativo. A página `/provas` consulta apenas as questões elegíveis no banco e abre o treino ou o simulado existente. O simulado mantém a ordem original quando a edição informa o número da questão e libera o resultado ao finalizar. Endereços dos cartões anteriores redirecionam para a seção nova.
- Foram restauradas 448 questões que ainda existiam no arquivo de ampliação anterior. Incluí 159 questões da OAB 46/47, 109 do INSS 2022 e 56 originais comentadas para entrevistas. As 772 questões incluem 716 oficiais. A OAB tem todos os itens válidos das primeiras fases do 44º ao 47º exame. INSS básicos exclui os itens 41–43, que dependem de figuras, e o item 49, que foi anulado. O ENEM tem seleções de três edições. [Distribuição e fontes](ACERVO_PROVAS_COMPLETAS.md)
- Os lotes ficaram fora do Git. A importação usou a ativação direta autorizada na instância local, sem criar pareceres. As simulações de importação não sinalizaram duplicatas exatas. O banco local e o banco isolado da prévia têm a mesma distribuição. O Quick Tunnel usa acesso restrito às contas de demonstração verificadas, preservando o fluxo de entrada e as regras de acesso ao gabarito. Solicitações anônimas para `/provas`, `/questoes` e a trilha de entrevista foram redirecionadas ao login.
- PASS em 32 testes e 422 asserções com PHP 8.5 e PostgreSQL, cobrindo catálogo, simulado e importação. PASS em Pint nos arquivos PHP alterados, Larastan, build no Node do Compose e `git diff --check`. O build nativo inicial falhou por falta do binário GNU do Rolldown no `node_modules` preparado para Alpine. A execução no ambiente do Compose compilou pelos lockfiles sem alterar dependências. NOT RUN para a suíte integral, PHP 8.4, leitor de tela manual e dispositivo físico nesta etapa.
- PASS em Chromium a 320 CSS px e Firefox a 1.280 CSS px no túnel. Em cada percurso, entrei na conta, abri a OAB 46 com 80 questões disponíveis, iniciei uma amostra de duas questões, respondi e vi o resultado. Também respondi uma questão da trilha de análise de dados e abri a explicação no Questions. O Axe passou no resultado do simulado.

## Auditoria do P0 · 25/12/2026

- Auditei `633fcc4` com dados fictícios em dois bancos PostgreSQL 18.6 descartáveis. Registrei sete achados, as condições de reprodução e os critérios de correção. A alteração desta rodada é documental. [Relatório](AUDITORIA_2026-12-25.md)
- FAIL em `composer audit --locked` por dois avisos de severidade média. A atualização direcionada de CommonMark e PKI em uma cópia dos manifestos resolveu os avisos. A próxima etapa é validar a instalação dessa resolução com a matriz do CI.
- Sete sondagens temporárias com 70 asserções confirmaram a repetição dos mesmos 100 pedidos de exportação, 654 consultas no fechamento de um simulado de 80 itens em branco, diferenças entre os acessos por edição e trilha, a inclusão de itens originais em provas e a divergência de contagem no desempenho. A inspeção da fila encontrou o mesmo prazo de 90 segundos para timeout e nova tentativa.
- PASS em `php artisan test --compact` com PHP 8.4.28 e 8.5.13, 119 testes e 1.541 asserções por versão. PASS em Pint, Larastan, Actionlint, build Vite, `npm audit` e 126 verificações auxiliares. Playwright com Axe passou em Chromium e Firefox a 320 e 1.280 CSS px. A verificação adicional de `/provas` passou no Chromium nas duas larguras.
- NOT RUN para revisão do acervo real, leitor de tela, dispositivo físico, carga, restauração, infraestrutura de destino e CI remoto. As condições de lançamento permanecem pendentes. [Checklist](16_CHECKLIST_DE_LANCAMENTO.md)

## Correções da auditoria de 25/12/2026

### Dependências e fila de privacidade

- Apliquei a resolução do Composer com CommonMark 2.11.5 e PKI Framework 1.7.0. PASS em `composer install` e `composer audit --locked`, com zero avisos. A fila PostgreSQL usa 120 segundos para nova entrega e o worker mantém timeout de 90 segundos.
- A retomada de exportações reserva lotes de até 100 pedidos por uma hora, com `FOR UPDATE SKIP LOCKED` e despacho após a transação. O comando registra falhas individuais e continua o lote. A migração acrescenta `dispatch_retry_at` com microssegundos e índice para pendências.
- PASS em três testes de privacidade com 24 asserções, incluindo o 101º pedido, a falha de despacho e a revogação. O primeiro teste de falha usou Mockery indisponível e foi ajustado para o callback da fila de teste. A primeira migração simultânea à preparação do Pest encontrou a tabela de migrations ausente. PASS na execução sequencial de `migrate`, `migrate:rollback --step=1` e `migrate` no banco descartável. PASS em Larastan.
- Próximo passo desta rodada é verificar o fechamento em lote dos simulados e a recuperação de um job interrompido com dois workers.

### Simulados, catálogo e indicadores

- O fechamento reserva uma sequência de eventos por lote e grava as fichas em conjunto. Brancos e inválidos permanecem no resultado e no registro de eventos, sem criar fichas. A reconstrução em lote preserva a ordem, as gerações e a suspensão por questão. Com 80 brancos, o log de `ExamSession::finalize` registrou 17 consultas e zero fichas. Com 40 respostas e 40 brancos, registrou 21 consultas e 40 fichas. A primeira execução focada omitiu arquivos com helpers do Pest. A repetição com `--filter` carregou os helpers e permitiu medir os dois cenários. Os limites da regressão são 18 e 22 consultas, respectivamente.
- As trilhas e o catálogo consultam os mesmos padrões por edição. A OAB 46 e 47 entram na seleção por objetivo. A edição 47 sugere 79 itens e 300 minutos. A CNH sugere 30 itens e 60 minutos. As sugestões podem ser ajustadas. Conferi os nomes e totais nos metadados dos lotes locais da OAB e da CNH. A listagem e o filtro por edição exigem origem oficial. O desempenho exclui revisões de licença pendente ao desativar o acervo local, antes de calcular a primeira resposta.
- PASS em 11 verificações focadas com 199 asserções em PHP 8.5.13 e PostgreSQL 18.6. PASS no ensaio com dois workers e uma exportação fictícia em PHP 8.4.29. Interrompi o primeiro processo enquanto esperava pelo bloqueio do titular. Com a idade da reserva simulada em 90 segundos, o segundo manteve a exportação pendente. Aos 121 segundos, produziu o arquivo e encerrou o job.
- PASS em `composer validate --strict`, `composer audit --locked`, `npm audit`, `composer lint`, `composer types`, `npm ci` e `npm run build`. PASS nas 126 verificações auxiliares com PHP em um único contêiner. A primeira execução excedeu o timeout de dez segundos em três vetores ao iniciar um contêiner por chamada.

### Validação da correção

- PASS em `php artisan test --compact` com 123 testes e 1.645 asserções por versão, em PHP 8.5.13 e 8.4.29 com PostgreSQL 18.6. Em uma cópia descartável, três verificações adicionais com 33 asserções confirmaram os padrões da OAB 46 e 47 e da CNH nas duas entradas, com lotes fictícios de 80, 79 e 117 questões.
- Apliquei a única migração pendente em `questions_dev`, `2026_12_25_000100_schedule_export_dispatch_retries`. A contagem de revisões publicadas foi 772 antes e depois. O banco voltou ao estado desligado. PASS no build local por `docker compose run --rm --no-deps node npm run build`.
- PASS em `npm run test:browser` e `QUESTIONS_BROWSER=firefox npm run test:browser`, com Axe em 320 e 1.280 CSS px. PASS em `git diff --check`.
- A rodada encerra as sete correções da auditoria. A verificação de consultas mede o laboratório, com carga de destino, leitor de tela, dispositivo físico, revisão do acervo, restauração e CI remoto em NOT RUN. A próxima etapa do P0 é reunir as evidências de lançamento do [checklist](16_CHECKLIST_DE_LANCAMENTO.md).

## Auditoria da revisão f7e8923 em 25/12/2026

- Revisei o P0 após as correções em uma cópia de `git archive HEAD` com PostgreSQL 18.7 descartável. Registrei cinco achados reproduzidos e uma divergência de requisitos. A cópia dos registros de recuperação pode parar no primeiro erro e a atribuição pública ficou ausente do catálogo e da correção. [Relatório e reproduções](AUDITORIA_F7E8923.md)
- PASS em `composer install`, `composer validate --strict`, `composer audit --locked`, `composer lint`, `composer types`, `npm ci`, `npm audit` e `npm run build`. As duas auditorias de dependências retornaram zero avisos.
- FAIL na primeira rodada por sobreposição das migrations das duas versões de PHP. Interrompi a execução em 8.4 e repeti em sequência. PASS em `php artisan test --compact` com 123 testes e 1.645 asserções em PHP 8.5.14. Em PHP 8.4.29, PASS com 128 testes e 1.695 asserções, incluindo cinco sondagens temporárias. PASS em `php artisan test --filter=AuditProbeTest` com sete cenários e 88 asserções em PHP 8.5.14.
- PASS nas 126 verificações de `python3 -m unittest discover -s tooling/tests` e no roteiro `node tests/Browser/study-smoke.mjs` com Playwright e Axe, Chromium e Firefox a 320 e 1.280 CSS px. NOT RUN para carga, recuperação integral, dois workers, leitor de tela, dispositivo físico, acervo real, CI remoto e infraestrutura de destino.
- A primeira correção sugerida para o P0 é isolar falhas na sincronização e verificar o avanço dos demais registros. O uso continua em laboratório, com as condições do [checklist](16_CHECKLIST_DE_LANCAMENTO.md) pendentes.

## Correções da auditoria f7e8923 e prévia de visitante

- A sincronização isola falhas por registro, agenda nova tentativa após cinco minutos e retorna erro se o processamento integral terminar com pendências. O ensaio cobriu 101 falhas persistentes, uma cópia saudável e a retomada completa. A migração `2026_12_25_000200_retry_recovery_records_individually` acrescenta o horário e o índice.
- Catálogo, treino e simulado exibem a atribuição pública. Os créditos de mídia acompanham o contexto autorizado e desaparecem após a retirada. Os testes conferem a ausência de evidência privada e de créditos de solução antes da liberação.
- A agenda considera a licença da revisão respondida e conserva a suspensão ao alternar o acervo local. A migração `2026_12_25_000300_track_review_card_content_scope` marca o contexto de cálculo. Fichas antigas entram na reconstrução sob demanda. Tentativas históricas permanecem disponíveis conforme a política de acesso.
- A prova é identificada por nome, ano e banca. O servidor exige escolha quando o nome for ambíguo e fixa a edição ao criar a sessão. A lista de provas usa 20 entradas por página e o seletor do catálogo usa 50. O ensaio alcançou a 251ª edição. O personalizado usa até 50 itens e 180 minutos. O simulado por edição admite 90 itens e 330 minutos. [Requisitos](03_REQUISITOS.md)
- PASS em `php artisan test --compact` com 129 testes e 1.726 asserções por versão, PHP 8.5.14 e 8.4.29 com PostgreSQL 18.7. PASS em `composer lint`, `composer types`, `composer audit --locked`, `npm audit`, `npm run build` e `git diff --check`. A primeira rodada focada faltou ao build de assets. A seguinte encontrou erro de agrupamento SQL na seleção e a análise estática apontou a tipagem do paginador. Repeti depois do build e das correções. A restrição da prévia passou a ocorrer antes do redirecionamento de autenticação.
- A prévia usa `APP_ENV=preview` com PHP-FPM, Nginx, scheduler e PostgreSQL em rede Docker própria. Apliquei as duas migrations no laboratório e na prévia. O banco da prévia recebeu 67 questões fictícias do seeder de teste e teve as quatro contas desativadas antes de servir HTTP. O catálogo tem zero questões com licença pendente. O acesso é de visitante. A aplicação bloqueia cadastro, login, editorial, denúncias e rotas de conta nesse ambiente.
- PASS em Chromium com Axe no percurso de visitante por HTTPS local simulado, em 320 e 1.280 CSS px. A primeira simulação perdeu a sessão ao trocar a origem e o Nginx devolveu 404 para o caminho sem barra final. O teste com proxy TLS local e a correção do caminho confirmaram o catálogo, o envio e a explicação. A prévia escuta em `127.0.0.1:8127`. A publicação do caminho `/questions` pelo Tailscale Funnel exige autorização administrativa no host. O comando sem elevação retornou acesso negado e `sudo -n` exigiu autenticação. A verificação externa depende dessa autorização.
- PASS no roteiro completo `node tests/Browser/study-smoke.mjs` com Playwright e Axe em Chromium e Firefox a 320 e 1.280 CSS px no laboratório. NOT RUN para carga, restauração integral, leitor de tela, dispositivo físico, acervo real, CI remoto e acesso externo. A próxima etapa é validar o percurso de visitante pelo Funnel após a autorização do host.

### Publicação da prévia pelo Tailscale Funnel

- Com autorização administrativa, ativei `tailscale funnel --bg --https=443 --set-path=/questions 8127`. O `tailscale funnel status` confirmou a nova rota e as rotas anteriores. A [prévia pública](https://debian.tail2cf92e.ts.net/questions) serve o treino de visitante com 67 questões fictícias.
- PASS em HTTPS pela URL pública, com HTTP 200 na abertura, no catálogo e no CSS. Um contêiner sem cliente Tailscale e com DNS público também recebeu 200 na abertura e no catálogo. Cadastro e editorial retornaram 404.
- PASS em Chromium com Playwright e Axe pela URL pública, a 320 e 1.280 CSS px. O percurso abriu o catálogo, respondeu a uma questão e exibiu a explicação com a atribuição. O teste usou a conexão HTTPS normal do navegador. A ferramenta de consulta web externa não conseguiu abrir a URL. NOT RUN em dispositivo físico e rede externa independente.

## 25/12/2026 — Acervo de provas para avaliação local

- A máquina tinha uma prévia com 67 itens fictícios. O volume de desenvolvimento e os lotes privados descritos no registro anterior estavam ausentes. Recriei o banco local `questions_dev` com PostgreSQL 18, PHP 8.5.14, Composer 2.11.4, Laravel 13.46 e Node 24.24. Usei os lockfiles existentes e a imagem PHP já disponível. Ativei `QUESTIONS_LOCAL_CONTENT=true` apenas na instância de desenvolvimento. O acesso fica em [localhost:18080/provas](http://localhost:18080/provas).
- A importação direta por `ImportQuestionBatch` registrou 3.078 questões oficiais e 650 imagens, com direitos pendentes. As cinco edições do ENEM somam 917 questões objetivas, com as duas opções de língua estrangeira. A OAB 44 a 47 tem 319 questões de primeira fase. A CNH tem 1.486 itens com comentários oficiais. Os blocos 3 e 9 do CPNU somam 156, o INSS tem 112 e os dois concursos de trânsito de Caraguatatuba somam 88. A distribuição e as fontes estão no [inventário](ACERVO_PROVAS_COMPLETAS.md).
- A escolha de dia e idioma do ENEM usa os mesmos filtros no catálogo e na criação da sessão. Os dois cadernos de cada concurso de trânsito usam uma única identidade por questão e uma ordem própria de aplicação. O simulado do INSS admite os 112 itens válidos. A migration `2026_12_25_000400_allow_full_inss_exam` ajusta os limites de sessão e resultado. A reversão exige verificar a existência de resultados ou sessões acima de 90 itens. O limite geral continua em 90 para edições e 50 para simulados personalizados.
- A interface identifica o número oficial, mostra a alternativa por letra, permite ampliar os recortes e libera o link do gabarito somente na correção. As imagens com direitos pendentes exigem a configuração local e o contexto autorizado da sessão. O fluxo de publicação com licença verificada bloqueia imagens pendentes.
- PASS em `composer install`, `php artisan migrate`, `npm run build`, `composer lint`, `composer types` e `git diff --check`. O PHPStan apontou um acesso potencialmente inválido ao mapa de idiomas na primeira rodada. Corrigi e repeti a análise. Os lotes passaram pelos modos `check`, `apply` e `check` do importador privado. A última verificação reconheceu as 3.078 revisões existentes. O PostgreSQL registrou 3.078 impressões digitais distintas e zero pareceres.
- PASS em `fontes/verify.py`, com conferência da alternativa correta do PostgreSQL contra os gabaritos e comentários das fontes. Conferi os hashes dos 650 PNGs e a existência das mídias vinculadas. O PDF do gabarito do 47º exame gerou aviso de leitura do Poppler. A tabela do tipo 1 continha os 80 registros, inclusive a anulação da questão 47. O manifesto privado registra 826 arquivos, SHA-256 `eb04cbc101d72b143694574ca028cd01a0126ea890d546c88131894241bebfe5`.
- PASS em `check.php` na cópia isolada do acervo, com criação, ordem, seleção, finalização e correção de 26 combinações de caderno, dia e idioma e dois simulados de CNH. A primeira tentativa de usar o banco de cópia com `APP_ENV=testing` foi bloqueada pela proteção de banco de teste. A verificação usou uma instância local separada no PostgreSQL temporário do laboratório.
- PASS em `browser.mjs` com Chrome e Firefox, Playwright e Axe a 320 e 1.280 CSS px. O roteiro percorreu treino de visitante, imagens, correção, seleção de idioma, simulados de ENEM, INSS e trânsito e abertura do gabarito. PASS no roteiro `tests/Browser/study-smoke.mjs` em Chromium no laboratório fictício.
- Pendências do P0 incluem revisão humana das transcrições e das descrições de imagens, direitos de redistribuição, leitor de tela, dispositivos físicos e validação de lançamento. A próxima etapa é conferir os recortes visuais e os textos alternativos no acervo local. A prévia continua isolada.
- PASS na rodada final de `php artisan test --compact` com 131 testes e 1.757 asserções em PHP 8.5.14. As rotas locais de estudo, catálogo e provas responderam HTTP 200. NOT RUN nesta rodada para PHP 8.4, CI remoto, restauração completa, carga e avaliação manual de acessibilidade.

## 25/12/2026 — Cadernos oficiais na prévia pública

- O mantenedor autorizou a atualização do endereço público. O banco local tem 3.078 revisões com licença pendente, 650 mídias pendentes e zero pareceres vinculados aos hashes. A publicação dos itens no treino exige verificação documentada e revisão humana independente. A prévia pública passou a oferecer acesso direto aos cadernos das bancas e cartões de respostas para conferência manual. [Fluxo editorial](06_PADRAO_DE_CONTEUDO.md)
- O índice de [provas oficiais](https://debian.tail2cf92e.ts.net/questions/provas) reúne 22 cadernos. São dez do ENEM, quatro da OAB, dois do CPNU, dois do INSS e quatro de concursos de trânsito. A CNH tem acesso pela biblioteca do Detran-RS. Os 67 itens fictícios continuam disponíveis na demonstração identificada. A prévia mantém o acesso de visitante.
- O formulário do cartão usa Alpine para contar as respostas e um POST com CSRF e validação da prova, numeração, opções e idioma. A conferência apresenta as respostas marcadas e o link do gabarito oficial. O cartão funciona sem gravação de tentativas ou cálculo de nota. Os links são definidos em `config/official_papers.php`. Os enunciados e imagens permanecem nos documentos de origem.
- PASS em `composer lint`, `composer types`, `npm run build` e `git diff --check`. A primeira execução do PHPStan apontou a tipagem de uma coleção. A primeira instância de teste usou a porta externa do banco e devolveu HTTP 500. Corrigi a tipagem, usei a porta interna 5432 e ajustei o roteiro do Axe para criar um contexto de navegador.
- PASS na verificação dos 42 endereços distintos das fontes e nos percursos Playwright com Axe em 320 e 1.280 CSS px. O roteiro conferiu seleção de idioma, navegação, respostas em branco, gabarito sob demanda e comparação nos cartões do ENEM, INSS e Motorista II. Repeti no endereço HTTPS público com Chrome e Firefox. A rota de login devolveu HTTP 404 conforme a restrição de visitante.
- A implantação substituiu somente os arquivos necessários à prévia e preservou uma cópia privada dos arquivos anteriores. A consulta ao PostgreSQL da prévia mostrou 67 revisões CC0 e nenhuma com licença pendente. NOT RUN para leitor de tela, dispositivo físico e revisão humana das transcrições. A próxima etapa para incorporar as questões ao treino público é vincular as evidências de direitos e os pareceres humanos a cada revisão.
- PASS em `php artisan test --compact` com 132 testes e 1.781 asserções. Verifiquei os 22 cartões pelo endereço público, com HTTP 200, intervalos corretos, links dos cadernos e ausência de link do gabarito antes do envio.

## 25/12/2026 — Correção do treino na prévia pública

- O cartão de respostas exigia consultar o caderno e conferir o resultado manualmente. Removi esse fluxo do projeto e da prévia pública. O botão **Começar a estudar** abre o [catálogo](https://debian.tail2cf92e.ts.net/questions/questoes#catalog-results). **Praticar questão** abre o enunciado e as alternativas. **Enviar resposta** mostra o resultado e a correção detalhada fica disponível na própria sessão.
- A prévia usa o banco separado com 67 questões fictícias. A página de provas usa as edições do catálogo. PASS em `php artisan route:list --path=provas` e nas verificações HTTP do catálogo e da antiga rota do cartão, com 200 e 404, respectivamente. A atualização preservou uma cópia privada dos arquivos alterados.
- PASS em `npm run build`, `composer lint`, `composer types` e `git diff --check`. O primeiro teste de visitante via `Livewire::test` falhou por ausência da sessão HTTP. O teste de regressão em `CatalogTest.php` passou pelo middleware real, enviou a resposta com o snapshot da página e verificou a correção após o envio.
- A consulta ao PostgreSQL confirmou 3.078 revisões e 650 imagens com licença pendente no acervo local e zero aprovações vinculadas aos hashes. A próxima etapa da publicação é documentar os direitos de cada lote e obter a revisão humana independente das versões finais. [Critérios editoriais](06_PADRAO_DE_CONTEUDO.md)
- PASS em `php artisan test --compact` com 132 testes e 1.780 asserções. PASS em `native-check.mjs` com Playwright e Axe em Chrome e Firefox, em 320 e 1.280 CSS px. O roteiro cobriu a prévia HTTPS e os treinos locais de ENEM, OAB, CNH, Motorista II e INSS. A primeira execução exigia texto no enunciado. Corrigi o roteiro para verificar o carregamento da imagem nas questões visuais. NOT RUN para leitor de tela, dispositivos físicos e revisão humana do acervo.

## 25/12/2026 — Autorização do mantenedor para publicar o acervo

- Registrei a autorização de distribuição no inventário privado `storage/app/private/edicao-publica/inventario.json`. A autorização cobre as 15 entradas do acervo. O inventário contém as fontes, os localizadores, as atribuições, as revisões e os vínculos com as imagens. O arquivo fica fora do Git e do diretório público.
- PASS na leitura consistente do PostgreSQL local via `docker compose exec -T php php` com `EditorialRevision::assertReviewable` e recálculo de `EditorialRevision::hash` para as 3.078 revisões. Conferi o SHA-256 das 650 imagens contra o conteúdo armazenado. PASS na validação dos identificadores, hashes distintos e vínculos do JSON. SHA-256 do inventário `3b4589d200198ff1aae32ad91833c9f70ef53c8418835c549171bd645792b15a`.
- A consulta de elegibilidade retornou zero itens com licença verificada e parecer independente. O catálogo público respondeu HTTP 200 com o banco de 67 itens fictícios. A publicação do acervo real depende de evidências dos direitos dos itens e das imagens e da revisão humana independente dos hashes finais. Uma alteração dos direitos muda o hash editorial. [Regras do acervo](06_PADRAO_DE_CONTEUDO.md)
- NOT RUN para publicação, Pest, Pint, PHPStan e Playwright nesta etapa de inventário. A operação de leitura preservou os bancos e as revisões existentes.

## 25/12/2026 — Publicação direta na prévia de desenvolvimento

- O mantenedor autorizou expressamente a distribuição das provas completas e a inclusão direta sem parecer prévio no ambiente de desenvolvimento. Registrei a declaração no arquivo privado `release-20261225/content/authorization.json` da prévia, junto ao inventário de 15 entradas. A referência em `QUESTIONS_PREVIEW_AUTHORIZATION` identifica a autorização. A licença `permission-specific` representa a declaração do mantenedor para esta prévia. A verificação independente de direitos e a revisão humana das transcrições continuam pendentes.
- A publicação direta no console da prévia exige operador autorizado, origem oficial, licença específica, evidência correspondente e validação de conteúdo e mídia. A prévia seleciona o acervo autorizado e mantém as 67 questões fictícias no banco para preservar as sessões anteriores. A inclusão direta registrou eventos de publicação e zero pareceres para o acervo. A instância local conserva as versões originais. Produção mantém o fluxo com parecer.
- A prévia permite simulados completos de visitante com sessão própria, limite de cinco simultâneos, prazo opcional, resultado e correção. O agendador também finaliza os simulados de visitantes com prazo vencido. As migrations `2026_12_25_000400_allow_full_inss_exam` e `2026_12_25_000500_allow_preview_guest_exams` foram aplicadas na prévia. A reversão exige verificar a existência de simulados de visitante e de sessões ou resultados acima de 90 itens.
- PASS em `php artisan migrate --force`, `npm run build`, `composer lint`, `composer types`, `git diff --check` e `php artisan test --compact` com 134 testes e 1.794 asserções. Ajustei o teste de visitante para usar o acervo autorizado e exercitar a autorização de outro visitante diretamente na Action. Corrigi a importação de classe apontada pelo Pint.
- PASS em `pg_dump` e `pg_restore` para a cópia isolada e em `release.php check`, `apply` e `verify` nos 11 lotes. Ajustei o cache de serviços da cópia para o conjunto de dependências da prévia e usei a identidade do operador da importação local. A segunda importação reconheceu os itens existentes. O banco público recebeu os 11 lotes em uma transação. O PostgreSQL confirmou 3.078 questões, 13.249 alternativas, uma correta por item e 650 mídias com hash conferido. O conjunto de hashes editoriais da cópia e da prévia coincidiu.
- PASS em `guest-check.php` na cópia isolada para 26 combinações de caderno, dia e idioma e dois simulados da CNH. PASS em `catalog.py` por HTTPS nas 15 entradas e 27 configurações de simulado. PASS em `check.mjs` com Playwright e Axe em Chrome e Firefox, em 320 e 1.280 CSS px, na cópia e na prévia pública. Ajustei o roteiro da cópia para manter os redirecionamentos no ambiente isolado e corrigi o seletor das alternativas. A verificação pública usou o endereço HTTPS diretamente. A rota de login respondeu 404.
- NOT RUN para dispositivos físicos, leitor de tela e revisão humana independente. Próxima etapa editorial, se solicitada, é revisar os itens e as descrições das imagens por versão. [Acervo público](https://debian.tail2cf92e.ts.net/questions/provas)

## 25/12/2026 — Auditoria da árvore local sobre f7e8923

- Auditei a árvore com as alterações locais em uma cópia isolada, com PostgreSQL 18.7 e dados fictícios. Registrei cinco problemas reproduzidos, os critérios de correção e as decisões pendentes. A intervenção no repositório foi documental. [Relatório da auditoria](AUDITORIA_ARVORE_2026-12-25.md)
- PASS em `composer validate --strict`, `composer check-platform-reqs --lock`, `composer lint`, `composer types`, `composer audit --locked`, `npm audit`, `npm run build` e `git diff --check`. PASS em `php artisan test --compact` com 134 testes e 1.794 asserções em cada versão, PHP 8.5.14 e 8.4.29. PASS em 126 verificações auxiliares após incluir o PHP na execução de `python3 -m unittest discover -s tooling/tests`.
- PASS em `npm run test:browser` e `QUESTIONS_BROWSER=firefox npm run test:browser`, com Axe a 320 e 1.280 CSS px. A primeira rodada de sondagens teve três falhas de preparação. Após ajustar a configuração e as asserções, `vendor/bin/pest --filter=AuditProbeTest` confirmou os seis cenários com 50 asserções. Repeti a troca de autorização em Chromium com duas instâncias locais.
- FAIL nos critérios de autorização da correção após troca de lote, validade do visitante durante o simulado, denúncia nas posições 100 a 112, troca de dia do ENEM com área incompatível e preservação do tipo do caderno na busca. A primeira correção indicada é revalidar a autorização da prévia em sessões fixadas, incluindo mídia e replays. Em seguida, alinhar o prazo do simulado à validade do visitante.
- NOT RUN para instalação limpa, CI remoto, acervo real, direitos e pareceres, leitor de tela, dispositivos físicos, carga, restauração completa, e-mail externo e ambiente de destino. O P0 permanece em validação.

## 25/12/2026 — Correções da auditoria e revisão da interface

- A autorização do lote da prévia agora acompanha as revisões fixadas, as correções, o resultado do treino e a mídia. A troca da autorização preserva o resultado original do simulado e marca as questões fora do lote como indisponíveis. A remoção da autorização exclui as permissões específicas da prévia. O enunciado usa o localizador do caderno. A referência explicativa aparece na correção. [Regras editoriais](06_PADRAO_DE_CONTEUDO.md) · [Auditoria](AUDITORIA_ARVORE_2026-12-25.md)
- O prazo do visitante é consultado sob bloqueio. Um simulado cronometrado precisa terminar antes do vencimento do visitante. A tela informa a validade da retomada e oferece a opção sem cronômetro. O treino usa o menor prazo entre 24 horas e a validade do visitante. As duas rotas de denúncia aceitam a posição 112 e conferem a sessão, a questão e o titular. [Contrato](13_CONTRATOS_E_ESTADOS.md)
- O catálogo mantém o caderno ao buscar ou paginar e limpa a seleção ao trocar de prova. A troca de dia ou idioma do ENEM avisa sobre a redefinição dos filtros de assunto e cargo. Escolhi exigir a seleção do dia para o treino em lote pela interface e usar o primeiro dia com inglês como padrão na Action quando a edição chega sem dia ou área. A prática avulsa continua disponível por questão. [Requisitos](03_REQUISITOS.md)
- Comparei 69 combinações de tela e largura no Chromium antes da revisão. Em 1.440 px, o botão Voltar do login começava em 344 px e o formulário em 528 px. Agora ambos começam em 512 px. Estudo, catálogo, simulados e editorial usam a coluna de 624 px da sala de questões. A navegação principal mantém uma linha de links a 320 px. Os cartões de atividade alinham os botões no desktop e empilham as ações no celular. Login, conta, filtros e listas têm ações alinhadas à coluna. A entrada e os resultados continuam centralizados. As transições respeitam a preferência de movimento reduzido. [Interface](07_UX_ACESSIBILIDADE.md)
- O ensaio de troca de lote em duas instâncias locais da prévia passou no Chromium a 320 e 1.440 px. O navegador confirmou que a correção anterior ficou indisponível. O ensaio do caderno detectou que o formulário enviava o parâmetro antigo após trocar de edição. Corrigi o evento de mudança e repeti a busca e a troca com sucesso. O Axe identificou alternativas somente com fórmulas sem rótulo reconhecido. Acrescentei a letra da alternativa para leitores de tela. O ensaio usou apenas questões fictícias.
- PASS em `php artisan test --compact --no-ansi` com 137 testes e 1.873 asserções em cada versão, PHP 8.5.14 e 8.4.29, com bancos PostgreSQL 18.7 isolados. A primeira rodada completa falhou nas duas versões porque a revisão visual tinha retirado a orientação sobre ajustar os valores sugeridos. Recuperei a frase e repeti a suíte. PASS em `composer types` e `composer lint`. A primeira análise apontou uma chamada nullsafe redundante. O Pint apontou imports e espaçamento e, em uma rodada posterior, o script temporário de preparação da prévia. Corrigi o código e executei a verificação na cópia sem o script.
- PASS em `npm run build` e `npm run build -- --emptyOutDir=false`. O servidor local respondeu HTTP 200 em `/up` e serviu as referências aos novos assets em `/estudar`. PASS em `npm run test:browser` e `QUESTIONS_BROWSER=firefox npm run test:browser` com Playwright e Axe a 320 e 1.280 px. A verificação adicional no Chromium cobriu 26 telas e estados em 320, 390, 768 e 1.440 px. Nas 104 combinações finais, o Axe retornou zero violações nas regras selecionadas, sem transbordamento horizontal ou quebra da navegação principal. A primeira tentativa de inspeção editorial exigiu criar um contexto explícito do navegador. Corrigi o roteiro e repeti. PASS em `git diff --check`.
- NOT RUN para leitor de tela, zoom nativo, dispositivos físicos, CI remoto e ambiente público. A validação de interface usou o laboratório, com temas claro e escuro e movimento reduzido a 320 px. A próxima etapa do P0 é percorrer os fluxos com leitor de tela e zoom nativo, inclusive fórmulas, cronômetro e retorno de foco. [Checklist](16_CHECKLIST_DE_LANCAMENTO.md)

## 25/12/2026 — Questões em texto e revisão das telas com o acervo local

- O extrator original do ENEM partia do recorte da página no segundo dia e usava termos como “gráfico”, “letra” e “poema” para sinalizar conteúdo visual. O extrator de trânsito também usava recortes ao detectar sublinhados. A questão 10 de Motorista II tinha as cinco frases dentro do PNG e só as letras nos controles. Conferi a camada de texto dos PDFs locais, a posição dos blocos, os marcadores de alternativas e os destaques. A primeira extração de blocos fragmentados misturou duas colunas em alguns itens. Delimitei cada coluna e conferi novamente antes da importação.
- PASS em `questions:import` com operador autorizado, primeiro com `--dry-run`, depois com publicação local e nova simulação com resultado `sem_mudanca`. Os três lotes privados somam 227 revisões substantivas, 215 do ENEM e 12 de trânsito. A consulta em PostgreSQL ao banco `questions_dev` confirmou 3.078 questões atuais, 424 enunciados com imagem e 1.135 alternativas novas com identificadores distintos e a mesma posição correta das versões anteriores. Treze questões passaram de rótulos genéricos a alternativas em texto. A inclusão direta local mantém as revisões históricas e os direitos pendentes. [Lotes e restauração](ACERVO_PROVAS_COMPLETAS.md)
- A tela de treino e a de simulado agora agrupam banca, edição e localizador no cabeçalho. A prática avulsa dispensa a barra de progresso. As alternativas alinham letra e texto em colunas. O enunciado mantém a tipografia de leitura na correção. O destaque da FGV recebe sublinhado quando o crédito começa por “FGV · ”. O catálogo encurta o texto dos recortes, a lista de provas alinha as ações e a navegação elimina atalhos duplicados. A ampliação de imagens continua disponível.
- PASS em `composer lint`, `composer types`, `npm run build -- --emptyOutDir=false` e `php artisan test --compact --no-ansi` no PHP 8.5.14 com PostgreSQL isolado, 137 testes e 1.873 asserções. PASS em `npm run test:browser` e `QUESTIONS_BROWSER=firefox npm run test:browser` a 320 e 1.280 px, antes do ajuste final de sublinhado.
- O roteiro adicional com Playwright e Axe percorreu estudo, provas, catálogo, atividade, enunciados e correções de ENEM, Motorista II, OAB e CNH. A primeira rodada atingiu o limite de sessões abertas. O roteiro passou a encerrar as próprias sessões. A verificação de sete transcrições em sequência atingiu o limite por minuto. Repeti a última em nova sessão. A inspeção final cobriu a apresentação de versos, fórmulas simples e destaques da FGV.
- PASS na verificação final das 15 telas e estados com o acervo local em Chromium a 320 px e Firefox a 1.280 px. O Axe retornou zero violações nas regras selecionadas e a largura do conteúdo permaneceu dentro da janela. PASS em `git diff --check`.
- Pendências do P0 incluem distinguir as figuras dos trechos de texto nos 424 recortes restantes, conferir as 127 questões que ainda usam rótulos genéricos e revisar as descrições para leitores de tela. NOT RUN para restauração integral, leitor de tela, dispositivos físicos, PHP 8.4 nesta rodada e ambiente público. A prévia usa outro banco.

## 25/12/2026 — Atualização da prévia pública de desenvolvimento

- A pedido do mantenedor, atualizei a [prévia pública](https://debian.tail2cf92e.ts.net/questions) com a interface revisada e as 227 revisões em texto. Mantive o vínculo com a autorização de distribuição da prévia para as mesmas 15 entradas. Os lotes de licença específica e o complemento ao inventário ficam no diretório privado `release-text-20261225/content`. As versões anteriores continuam disponíveis para as sessões vinculadas. [Acervo e procedimento de recuperação](ACERVO_PROVAS_COMPLETAS.md)
- PASS em `pg_dump -Fc`, `pg_restore --exit-on-error` no PostgreSQL isolado e `php artisan migrate:status`. O backup prévio e a cópia dos arquivos atualizados ficaram em `release-text-20261225`. Apliquei os 33 arquivos após conferir os hashes da cópia, da origem e do destino. O PHP-FPM recebeu `USR2` para recarregar a aplicação. A verificação HTTPS comparou o conteúdo de todos os assets do manifesto e confirmou HTTP 200 em abertura, provas e catálogo e HTTP 404 em login e editorial.
- PASS em `php /release/update.php check`, `apply` e `verify` na cópia e na prévia. A transação validou os 1.135 pares de alternativas, 650 mídias e 3.078 revisões atuais. O hash agregado do acervo coincidiu nos dois bancos. A segunda verificação reconheceu 227 itens sem mudança. A consulta encontrou 171 itens de sessões vinculados a versões anteriores das questões atualizadas, com acesso preservado.
- PASS em `php /release/guest-check.php` na cópia para 26 cadernos e dois simulados da CNH. PASS em `catalog.py` na cópia e por HTTPS para 15 entradas e 27 configurações de simulado. O primeiro teste HTTP no host falhou porque a rede isolada não expôs a porta local. Executei o roteiro na própria rede da cópia.
- PASS em `check.mjs` com Playwright e Axe no Chromium e Firefox, em 320 e 1.280 px, na cópia e na prévia pública. O percurso incluiu simulado de 90 itens do ENEM, treino com imagem, correção, CNH, OAB, Motorista II com sublinhados e ENEM em texto. A primeira execução pública no Chromium excedeu 19 segundos na navegação para Provas. Repeti com limite de 30 segundos e verificação do carregamento do DOM. PASS em `git diff --check`.
- NOT RUN para dispositivos físicos, leitor de tela e restauração integral do serviço. A próxima etapa continua sendo a conferência dos 424 recortes e das 127 questões com rótulos genéricos.

## 25/12/2026 — Verificação para publicação no Git

- PASS em `composer lint`, `composer types` e `php artisan test --compact --no-ansi` em cópia isolada com PHP 8.5.14 e PostgreSQL 18. A suíte passou com 137 testes e 1.873 asserções. PASS em `git diff --check origin/main`. Conferi os 72 arquivos da atualização e a exclusão dos lotes de questões, das imagens e dos inventários privados pelo Git.
- NOT RUN nesta rodada para PHP 8.4, navegador e CI remoto. A próxima etapa é acompanhar o CI e retomar a conferência dos recortes pendentes.

## 26/12/2026 — Auditoria da revisão 9fe4cd8

- Auditei o código em cópias isoladas com PostgreSQL 18.7 e dados fictícios. Registrei quatro achados, exemplos de reprodução e critérios de correção. As mudanças no repositório foram documentais. [Relatório](AUDITORIA_9FE4CD8.md)
- PASS em `composer install`, `composer validate --strict`, `composer check-platform-reqs --lock`, `composer lint`, `composer types`, `npm ci`, `npm run build` e `npm audit`. PASS em `php artisan test --compact --no-ansi` com 137 testes e 1.873 asserções em cada versão, PHP 8.4.29 e 8.5.14. PASS em `npm run test:browser` e `QUESTIONS_BROWSER=firefox npm run test:browser` com Axe a 320 e 1.280 px. Os 121 testes auxiliares Python executados passaram. Conferi separadamente os cinco vetores de paridade com PHP.
- FAIL em `composer audit --locked` pelos dois avisos do Carbon 3.15.2. A simulação de atualização isolada resolveu 3.17.0. As sondagens adicionais confirmaram a perda de retomada após 121 minutos de inatividade na prévia local padrão, a contagem por dia incorreta em duas transições de horário de verão e três botões de treino que levam a uma recusa do servidor.
- PASS em `pg_dump -Fc`, `pg_restore --exit-on-error` e reaplicação das decisões de exclusão, retirada e remoção de texto no laboratório. PASS em `node tooling/benchmark/study.cjs 20 300` após corrigir o diretório do servidor e a posição do manifesto. O banco confirmou 199 novas tentativas distintas, zero erros e p95 de 147,9 ms no catálogo e 140,6 ms na submissão.
- NOT RUN para CI remoto, infraestrutura de destino, prévia pública, acervo real, direitos, pareceres, governança, leitor de tela, zoom nativo, dispositivos físicos e e-mail externo. O P0 segue em validação. O próximo passo é conferir a duração HTTP efetiva da prévia e alinhar a retomada do visitante ao prazo anunciado.

## 26/12/2026 — Correções dos quatro achados da auditoria

- A prévia autorizada usa o prazo de sete dias do visitante para a inatividade da sessão HTTP e o cookie persistente. O middleware configura a sessão antes da leitura pelo Laravel, inclusive quando o ambiente define 120 minutos ou encerramento ao fechar o navegador. A identidade continua vencendo sete dias após a criação. A sessão das contas e a prévia sem autorização usam a configuração normal. [Prévia](../app/Http/Middleware/RestrictPublicPreview.php) · [Identidade](../app/Http/StudyActorFromRequest.php)
- Histórico e desempenho usam a meia-noite do dia seguinte no fuso da conta e convertem o limite exclusivo para UTC. Histórico, favoritos e caderno de erros consultam a elegibilidade da revisão atual em uma subconsulta por página. A leitura histórica autorizada e a remoção de favoritos continuam disponíveis. [Limite do período](../app/Models/User.php) · [Registros](../app/Actions/Study/PersonalStudyRecords.php)
- PASS em `composer update nesbot/carbon` na cópia isolada e `composer install` no ambiente local. O lockfile passou de Carbon 3.15.2 para 3.17.0. PASS em `composer audit --locked` e `npm audit`, ambos com zero avisos. PASS em `composer validate --strict`, `composer check-platform-reqs --lock`, `composer lint`, `composer types`, `npm ci`, `npm run build` e `git diff --check`.
- PASS nos sete testes focados com 93 asserções. PASS em `php artisan test --compact --no-ansi` com 143 testes e 1.951 asserções em cada versão, PHP 8.4.29 e 8.5.14, com PostgreSQL 18.7 isolado. A primeira execução por arquivos omitiu as funções de apoio de catálogo e treino. Repeti por filtro na suíte completa e recarreguei a revisão publicada antes de testar sua anulação.
- PASS em `npm run test:browser` e `QUESTIONS_BROWSER=firefox npm run test:browser` com Axe em 320 e 1.280 px. Na prévia de laboratório com `php artisan optimize`, Chromium e Firefox confirmaram o cookie de 10.080 minutos, a retomada na posição 2 após 121 minutos de inatividade simulada, o isolamento entre visitantes e o bloqueio no vencimento. Testei um simulado de 330 minutos e outro sem cronômetro. Ajustei o roteiro para sincronizar a simulação com o navegador e truncar o horário de vencimento ao segundo antes da gravação.
- NOT RUN para CI remoto, prévia pública, acervo real, carga e restauração nesta rodada. O P0 segue em validação. A próxima verificação é conferir o prazo efetivo na prévia pública quando houver autorização para atualizar o ambiente. [Auditoria](AUDITORIA_9FE4CD8.md)

## 26/12/2026 — Preparação da atualização da prévia

- A execução remota da revisão `9fe4cd8` passou no Docker e no PHP 8.4. O Chromium em PHP 8.5 registrou duas linhas na navegação de Configurações a 320 px. Ampliei a largura útil da navegação em 16 px e ajustei o espaçamento dos links até 360 px. PASS em `npm run build`, `npm run test:browser` e `QUESTIONS_BROWSER=firefox npm run test:browser` a 320 e 1.280 px. [Execução anterior](https://github.com/otavio-esteves/questions/actions/runs/51883162281)
- PASS em `composer install --no-dev --optimize-autoloader`, `composer check-platform-reqs --no-dev --lock` e `composer audit --locked --no-dev` na cópia de distribuição. O Carbon foi a única dependência alterada. O backup anterior à atualização foi restaurado em PostgreSQL isolado. A cópia da prévia reconheceu as 3.078 questões autorizadas. Próximo passo desta etapa é conferir o CI e a retomada pela URL pública.

## 26/12/2026 — Publicação da revisão b971822 na prévia de desenvolvimento

- O primeiro push até `e0b918f` repetiu a falha de navegação em Configurações no CI. Reproduzi o problema com DejaVu Sans em Chromium e Firefox. Com 304 px disponíveis, os cinco links ocupavam até 311 px. Ajustei o peso dos links inativos para 500 até 360 px. Com a seleção de Meu estudo, os links passaram a ocupar 283 px. [Primeira execução](https://github.com/otavio-esteves/questions/actions/runs/52021499846)
- PASS em `npm run build` e nos testes de navegador com DejaVu Sans a 320 e 1.280 px. Enviei `b971822` a `origin/main`. O CI passou no Docker e em PHP 8.4 e 8.5, com 143 testes e 1.951 asserções por versão. A etapa de PHP 8.5 também passou nas verificações de dependências e nos percursos com Axe, Chromium e Firefox. [CI da revisão publicada](https://github.com/otavio-esteves/questions/actions/runs/52022064930)
- Guardei o `pg_dump -Fc` e os arquivos anteriores em `release-20261226-VTGeNfRg/before` no diretório privado da prévia. PASS em `pg_restore --exit-on-error` na cópia isolada. Após simular 121 minutos de inatividade, retomei o simulado de 330 minutos na posição 2 e concluí a prova. Outro navegador recebeu 404.
- A prévia usava 60 minutos de sessão HTTP. Conferi os arquivos de origem, destino e backup antes da troca. Apliquei nove arquivos do projeto, o manifesto de produção, o CSS atualizado e as dependências resolvidas com Carbon 3.17.0. Recarreguei o PHP-FPM com `USR2` e reiniciei o scheduler. PASS em `php artisan migrate:status`. A consulta de elegibilidade retornou 3.078 questões.
- PASS na comparação dos hashes dos cinco arquivos do manifesto servidos por HTTPS. Em Chromium e Firefox, confirmei as 15 entradas, o cookie seguro de 10.080 minutos, a retomada e a finalização de um simulado de dois itens por navegador. Outro navegador recebeu 404. Login e editorial responderam 404. A simulação de inatividade foi feita na cópia. [Prévia pública](https://debian.tail2cf92e.ts.net/questions)
- NOT RUN para avaliação manual com leitor de tela, dispositivos físicos e conferência humana do acervo nesta publicação. O próximo passo editorial é revisar os recortes e as descrições das imagens. [Acervo](ACERVO_PROVAS_COMPLETAS.md)

## 26/12/2026 — Auditoria de fluxos e visual da revisão 4fcf34b

- Percorri o catálogo da prévia autorizada em uma cópia isolada, com `pg_dump` e `pg_restore` sem dados de estudo dos visitantes. Usei `StudyLaboratorySeeder` em outro PostgreSQL para os caminhos de conta. Registrei oito achados e uma galeria privada com 29 capturas comentadas. [Auditoria](AUDITORIA_FLUXOS_VISUAL_4FCF34B.md)
- PASS na inspeção de largura de 148 estados em Chromium a 320, 390 e 768 px e Firefox a 1.440 px. O Axe retornou zero violações nas regras selecionadas em 26 estados. A galeria abriu em 390 e 1.440 px com as 29 imagens. A primeira execução do roteiro adicional apontou à porta incorreta e foi repetida na cópia da prévia.
- FAIL na descoberta do simulado ativo, visibilidade do aviso de resposta pendente, retorno à origem e clareza das opções de treino. A primeira intervenção indicada é reunir a retomada de treinos e simulados em Estudar. A etapa alterou a documentação e guardou evidências privadas.
- NOT RUN para avaliação com participantes, leitor de tela, zoom nativo, aparelhos físicos e revisão manual completa de acessibilidade. Os testes de código, CI e deploy ficaram fora desta etapa de inspeção.

## 26/12/2026 — Ajustes de navegação e leitura após a auditoria

- Estudar e Sessões agora reúnem treinos, revisões e simulados ativos da mesma pessoa, com identificação, posição e prazo. A abertura da prévia autorizada leva a Estudar. Encerrar um treino pede confirmação. A navegação do simulado leva o foco ao aviso de edição pendente e oferece salvar ou descartar.
- Provas agrupa as edições por família e ordena as mais recentes primeiro. O catálogo informa a quantidade do treino e a prioridade de questões inéditas. O retorno usa filtros validados e a página de origem. Para a prática individual, a âncora identifica a questão. As sessões antigas usam o destino padrão quando o contexto de origem está ausente.
- O feedback apresenta a ação de correção antes do enunciado recolhível. Favoritar mantém a explicação aberta. A configuração de simulado oferece a opção Sem cronômetro. Histórico recolhe os filtros e a navegação pessoal destaca Meu estudo. Temas sem atividade ficam indisponíveis e as trilhas de entrevista identificam as fontes públicas.
- FAIL inicial em sintaxe de Blade, ordenação das edições homônimas e posição do primeiro botão de prática em 320 px. Corrigi os blocos Blade, preservei a ordem alfabética no mesmo ano para concursos e reduzi o cabeçalho do catálogo. Ajustei as esperas do roteiro de navegador para consultar a posição após a atualização do Livewire.
- PASS em `php artisan test --compact --no-ansi` com 143 testes e 1.979 asserções no PostgreSQL 18 e PHP 8.5. PASS em `composer lint`, `composer types`, `npm run build`, `php artisan view:cache --env=testing` e `git diff --check`. Recompilei os assets locais com `npm run build -- --emptyOutDir=false`.
- PASS em `npm run test:browser` com Chromium e Firefox a 320 e 1.280 px no laboratório. Na cópia isolada do catálogo, Playwright e Axe passaram em seis estados por largura, com Chromium a 320, 390 e 768 px e Firefox a 1.440 px. Conferi a retomada com alternativa salva, o aviso junto às setas, o descarte, a confirmação de encerramento e o retorno à questão. A cópia usou apenas tabelas de conteúdo e dois autores fictícios.
- NOT RUN para participantes, leitor de tela, aparelhos físicos, zoom nativo, CI e deploy. Próximo passo de validação com participantes nos percursos de escolha e retomada.

## 26/12/2026 — Publicação dos ajustes de fluxo na prévia

- Publiquei as alterações locais sobre a revisão `4fcf34b` na [prévia de desenvolvimento](https://debian.tail2cf92e.ts.net/questions). A cópia privada `release-ux-20261226-7DHZIKIx/before` guarda os arquivos anteriores e o `pg_dump -Fc`. PASS em `pg_restore --exit-on-error` em PostgreSQL isolado.
- O Vite precisou escrever um arquivo temporário em `node_modules`. A montagem somente leitura falhou e a primeira cópia encontrou um diretório vazio sem permissão de escrita. Removi esse diretório temporário e repeti a compilação com a cópia local das dependências. PASS em `npm run build`, `php -l` nos 12 arquivos PHP e `php artisan view:cache` na cópia de preparação.
- Conferi os hashes da origem, do destino e do backup. Apliquei 29 arquivos PHP e Blade, dois assets e o manifesto. Recarreguei o PHP-FPM com `USR2` e reiniciei o scheduler. PASS em `php artisan migrate:status`, na contagem de 3.078 questões elegíveis e na comparação por HTTPS dos cinco assets do manifesto.
- PASS em Chromium a 390 px para a retomada de um simulado iniciado antes da atualização. O visitante voltou à questão 2 com a alternativa marcada, finalizou e consultou a correção. Outro navegador recebeu 404. PASS em Chromium a 320 px e Firefox a 1.440 px para famílias de provas, catálogo, cronômetro opcional, foco no aviso, descarte, retomada e resultado. Os três simulados de teste foram concluídos.
- NOT RUN para CI remoto, leitores de tela e dispositivos físicos nesta publicação. A revisão dos percursos com participantes segue pendente.

## 26/12/2026 — Cartões, botões e alinhamento dos formulários

- Adotei o cartão de Estudar como referência para as famílias de provas, edições, questões e listas de registros. O CSS compartilha a superfície, o raio, a borda e o espaçamento. Os botões secundários usam fundo branco no tema claro e a superfície do tema escuro. Praticar esta questão e Ver questões têm uma seta indicativa quando há espaço. [Guia visual](07_UX_ACESSIBILIDADE.md#componentes-e-consistência-visual)
- FAIL inicial nas medições em 320 e 520 px para as alturas dos seletores de idioma. Em 461, 768 e 1.280 px os campos de tempo e quantidade ficaram separados em altura por 23 px. Em 768 px o perfil invadiu a navegação. Corrigi a grade com duas colunas e linhas compartilhadas para os rótulos, coloquei a opção de cronômetro em linha própria e organizei a navegação abaixo do perfil até 900 px. A busca e os controles de conta usam alturas mínimas comuns.
- PASS nas medições de alinhamento e largura em Estudar, Provas, Questões, Simulados e Histórico em 320, 360, 390, 460, 461, 520, 768, 900, 901, 1.024 e 1.280 px. Usei Chromium e Firefox com casos nos temas claro e escuro. Incluí verificações permanentes de geometria no roteiro Playwright. PASS em `npm run test:browser` e `QUESTIONS_BROWSER=firefox npm run test:browser` em 320 e 1.280 px, com inspeção adicional em 768 px.
- PASS em `php artisan test --compact --no-ansi` com 143 testes e 1.979 asserções em PostgreSQL 18, `composer lint`, `composer types`, `npm run build`, `npm run build -- --emptyOutDir=false` e `git diff --check`. NOT RUN para dispositivos físicos, leitor de tela, CI remoto e deploy. Próxima verificação prevista na prévia após publicação autorizada.

## 26/12/2026 — Publicação dos cartões e ajustes de alinhamento

- Publiquei quatro templates Blade, dois assets e o manifesto na [prévia de desenvolvimento](https://debian.tail2cf92e.ts.net/questions). Guardei a versão anterior em `release-cards-20261226-J7dUs9fy/before` no diretório privado da prévia. PASS em `npm run build`, `php artisan view:cache` e na comparação dos hashes da cópia, da origem e do destino. Recarreguei o PHP-FPM com `USR2`. Os cinco assets do manifesto servidos por HTTPS conferem com a compilação.
- O primeiro roteiro de validação selecionou os botões das quatro famílias, incluindo as recolhidas. Limitei a medição à família expandida. PASS em Chromium a 320, 390 e 768 px e Firefox a 1.280 px. Conferi o fundo dos botões, os cartões, o alinhamento da busca e dos controles de prova, a quantidade e a duração e a opção Sem cronômetro.
- NOT RUN para CI remoto, dispositivos físicos e leitor de tela nesta publicação. Próximo passo previsto é a revisão visual com participantes.

## 26/12/2026 — Auditoria da escolha de provas e questões

- Auditei a prévia publicada por HTTPS e reproduzi os fluxos com sessões novas em PostgreSQL isolado, usando `pg_dump` das tabelas de conteúdo e dois autores fictícios. A consulta de elegibilidade encontrou 3.078 questões. Registrei oito achados, os percursos e os critérios de aceite. [Relatório](AUDITORIA_ESCOLHA_PROVAS_E_QUESTOES.md)
- PASS em Playwright para largura, alinhamento e altura dos controles inspecionados em 140 estados. PASS nas regras selecionadas do Axe em 40 estados. A galeria privada com 21 capturas abriu em 320 e 1.440 px. O primeiro teste de troca de edição encontrou apenas o ano corrente. Repeti após remover o ano.
- FAIL no acesso ao tema de segurança da CNH, na identificação do simulado misto, na preservação de filtros, nas escolhas ao trocar idioma e na visibilidade dos controles de dia após a busca. O nome de provas longas fica cortado no seletor. O próximo passo é corrigir a chave da trilha da CNH e validar o conjunto acessível pelo catálogo.
- NOT RUN para avaliação com participantes, aparelhos físicos, leitor de tela, zoom nativo e revisão integral das telas de conta e editorial. A auditoria atualizou a documentação e as evidências privadas.

## 26/12/2026 — Correções da escolha de provas e questões

- Corrigi a chave de Na direção da segurança para `na-direcao-da-seguranca`, mantendo o endereço da atividade. A trilha e o catálogo mostram 614 questões na cópia do acervo. Renomeei a prova teórica da CNH e movi as duas provas de Caraguatatuba para Concursos públicos. Os endereços antigos continuam acessíveis.
- Estudar separa as áreas das edições do ENEM. Provas abre um cartão por edição com o mesmo seletor usado em Estudar. Dia e idioma, ou tipo de caderno, determinam a quantidade e os modos disponíveis. A consulta de todos os itens continua acessível. A configuração e a retomada identificam o simulado misto pelo escopo da sessão.
- A seleção de dia preserva os assuntos compatíveis e identifica a opção que remove filtros incompatíveis. A troca de idioma ou caderno mantém os valores escolhidos para tempo e quantidade dentro dos limites do novo recorte. O retorno guarda o contexto validado da trilha e a página. A mudança de recorte reinicia a paginação. A lista oferece busca por número e identifica a posição no tipo 2 da FGV e o número original.
- O catálogo distingue banca e ano da edição dos filtros independentes. O seletor mostra o nome completo abaixo do campo e a escolha de ENEM sem dia leva o foco aos controles. A primeira passagem encontrou erros de sintaxe em dois templates Blade, um acesso de índice apontado pelo PHPStan e diferenças de estilo. Corrigi os casos e repeti as verificações.
- PASS em `php artisan test --compact --no-ansi` com 145 testes e 2.025 asserções em PostgreSQL 18 e PHP 8.5, `composer lint`, `composer types`, `npm run build`, `npm run build -- --emptyOutDir=false` e `git diff --check`. PASS em `npm run test:browser` e `QUESTIONS_BROWSER=firefox npm run test:browser` em 320 e 1.280 px, com inspeção adicional em 768 px.
- PASS nos percursos com a cópia isolada de 3.078 questões. Chromium e Firefox confirmaram a questão 117, o retorno à edição, o recorte de 45 questões de Linguagens em inglês, a preservação de cinco questões sem cronômetro e a relação entre a posição 1 do caderno tipo 2 e a questão 15 do tipo 1. PASS em 154 estados nas medições de largura e alinhamento e em 40 estados com as regras selecionadas do Axe.
- NOT RUN para CI remoto, deploy, participantes, leitores de tela e aparelhos físicos. Próximo passo previsto é validar a navegação pela prévia após autorização de publicação. [Auditoria de origem](AUDITORIA_ESCOLHA_PROVAS_E_QUESTOES.md)

## 26/12/2026 — Publicação da escolha de provas e questões

- Publiquei as correções locais na [prévia de desenvolvimento](https://debian.tail2cf92e.ts.net/questions). Guardei os arquivos anteriores em `release-choice-20261226-jB99zF5F/before` no diretório privado da prévia. Conferi origem, destino e cópia. Apliquei 17 arquivos PHP e Blade, dois assets e o manifesto. Recarreguei o PHP-FPM com `USR2` e reiniciei o scheduler.
- PASS em `npm run build`, `php artisan view:cache`, `php -l` nos dez arquivos PHP, `php artisan route:list --name=paper.edition`, `php artisan migrate:status` e conferência por HTTPS dos cinco assets do manifesto. A consulta de elegibilidade retornou 3.078 questões.
- O primeiro ensaio antes da publicação tentou apagar o tempo e não abriu a sala. Repeti usando Sem cronômetro e salvei duas respostas. PASS na retomada após a troca, com a segunda questão e a alternativa marcada. Concluí a prova, abri a correção e confirmei o isolamento entre navegadores.
- PASS em Chromium a 320 px e Firefox a 1.280 px para a trilha com 614 questões da CNH, o segundo dia do ENEM 2024, o acesso à questão 117, os filtros de Linguagens e o caderno tipo 2. Em Chromium a 390 px, confirmei a volta da prática avulsa à edição e a identificação do simulado misto na retomada. Finalizei os dois simulados de teste.
- NOT RUN para CI remoto, leitores de tela e aparelhos físicos nesta publicação. A próxima avaliação prevista envolve participantes nos percursos de escolha.

## 26/12/2026 — Movimento das famílias de provas e preparação do push

- As famílias de Provas usam a transição de altura e opacidade de 180 ms nos navegadores com suporte. A abertura usa uma animação breve de opacidade e deslocamento nos demais. Com movimento reduzido, a expansão é imediata. O primeiro build apontou uma expressão inválida em `@supports`. Corrigi a condição e repeti a compilação.
- PASS em `npm run build`, `npm run build -- --emptyOutDir=false`, `composer lint`, `composer types`, `git diff --check` e `php artisan test --compact --no-ansi` com 145 testes e 2.025 asserções em PostgreSQL 18 e PHP 8.5. PASS em `npm run test:browser` e `QUESTIONS_BROWSER=firefox npm run test:browser` em 320 e 1.280 px. Em 390 px, confirmei com teclado o foco, a abertura e o fechamento em ambos os navegadores, com e sem redução de movimento.
- O commit `ba6582a` reúne os ajustes de fluxo e `7b83cce` acrescenta a animação e sua verificação no Playwright. O repositório remoto é público. A autorização registrada identifica a prévia de desenvolvimento. Os lotes oficiais, imagens e evidências permanecem no armazenamento privado. O push inclui o código, testes e documentação.
- NOT RUN para dispositivos físicos, leitor de tela e deploy da animação. A próxima verificação é acompanhar o CI do push.

## 26/12/2026 — Conferência do acervo para o GitHub

- PASS na leitura dos 11 lotes originais e dos três lotes de revisão com `QuestionBatch::read` em `docker compose exec -T php php`. São 3.078 identidades e 3.305 revisões únicas, cada uma com uma alternativa correta. A conferência em Python confirmou os 826 hashes do manifesto, os três hashes das revisões em texto e a correspondência das 650 imagens com as referências dos lotes.
- O mantenedor solicitou a publicação integral no GitHub público e assumiu a responsabilidade pelas autorizações. A [cópia pública](../content/acervo/README.md) registra essa decisão com `permission-specific` e mantém a atribuição de cada item. Os lotes locais conservam o estado `pending` e a prévia tem autorização própria. O pacote inclui os gabaritos, as taxonomias, a ordem dos cadernos e as 650 imagens vinculadas. Os PDFs de origem e os registros privados ficaram no armazenamento local.
- PASS em `sha256sum --check --quiet SHA256SUMS` para os 684 arquivos de dados. A leitura dos 14 lotes públicos com `QuestionBatch::read` e a comparação dos hashes canônicos com `import_records` no PostgreSQL confirmaram as 3.305 revisões. A única diferença nos documentos é o registro de direitos da cópia pública. NOT RUN para nova importação, revisão humana dos itens, verificação independente dos direitos e deploy. O próximo passo é conferir a árvore publicada no GitHub.

## 26/12/2026 — Auditoria do projeto na revisão 767195c

- Registrei sete achados e duas decisões pendentes na [auditoria](AUDITORIA_767195C.md). Usei cópias do commit, dois bancos PostgreSQL 18 descartáveis e contas fictícias. O escopo desta etapa foi diagnóstico e documentação.
- PASS em `composer validate --strict`, `composer check-platform-reqs --lock`, `composer install`, `npm ci`, `composer lint`, `composer types`, `php artisan view:cache`, `npm run build`, `composer audit --locked` e `npm audit`. PASS em `php artisan test --compact --no-ansi` com 145 testes e 2.025 asserções em cada versão, PHP 8.4.29 e 8.5.14. PASS em `npm run test:browser` e `QUESTIONS_BROWSER=firefox npm run test:browser` a 320 e 1.280 px.
- PASS em `sha256sum -c --quiet SHA256SUMS` nos 684 arquivos do acervo. A primeira validação do lote CNH falhou com `objetivo_inexistente`. Após preparar taxonomia e mídia por roteiro temporário, a Action de importação carregou as 3.305 revisões e a repetição em dry-run retornou `sem_mudanca` em todas. Conferi 3.078 questões elegíveis e 15 entradas.
- FAIL na equivalência do texto alternativo da questão 91 do ENEM 2024, na busca por conteúdo e na preservação do número da questão. A troca de edição pode levar de volta ao cartão anterior. Sessões individuais podem receber o mesmo título. O teste com autorizações distintas para questão e mídia manteve a questão elegível sem a figura. A prévia simulada permitiu oito sessões ativas por visitante.
- NOT RUN para CI remoto, carga, recuperação completa, infraestrutura de destino, leitor de tela, zoom nativo, dispositivos físicos, revisão humana integral e verificação independente dos direitos. O próximo passo é revisar o enunciado e a descrição da questão 91 e conferir as 309 descrições de 450 caracteres antes de criar novas revisões.

## 26/12/2026 — Correções da auditoria 767195c

- A busca usa o texto extraído pelo parser Markdown. A migração `2026_12_26_000100_index_readable_prompts` preenche a projeção `revision_prompts` e a publicação grava a projeção na mesma transação. Histórico, favoritos, erros e agenda usam o texto legível. A elegibilidade e a leitura de itens fixados verificam a autorização da mídia do enunciado. O simulado consulta as mídias em lote e conserva a pontuação original.
- O catálogo conserva o número ao buscar e refinar a mesma seleção. A troca de edição atualiza o destino de Voltar. A retomada distingue itens individuais pelo número da prova ou pelo identificador da sessão. O limite de visitante passou a três sessões ativas no total. As contas mantêm os limites por modalidade.
- O comando `questions:restore-archive` valida o manifesto, a ordem dos cadernos, a taxonomia e as mídias. A primeira simulação falhou na leitura das chaves acentuadas de `order.json`. O processamento em ordem alfabética também tentou aplicar a revisão antes do lote inicial. Corrigi a leitura e defini a sequência dos lotes. Interrompi uma simulação lenta no banco descartável e removi os savepoints por questão na publicação em lote.
- PASS em `questions:restore-archive --actor=182` no PostgreSQL 18 isolado, com zero questões e zero mídias após a simulação. PASS com `--apply` em 3.329 revisões e 650 mídias. A segunda aplicação retornou 3.329 registros `sem_mudanca`. A execução no ambiente local foi recusada. PASS em `sha256sum -c --quiet SHA256SUMS` para 685 arquivos.
- Apliquei `php artisan migrate --path=database/migrations/2026_12_26_000100_index_readable_prompts.php` em `questions_dev`. A importação local de `acessibilidade-v2.json` com `--actor=3` passou em dry-run, aplicação e repetição. São 24 novas revisões do ENEM com novos UUIDs das opções, direitos locais pendentes e gabaritos preservados. A cópia pública mantém a declaração de direitos do repositório. O acervo local tem 3.078 questões elegíveis e 3.329 projeções. A questão 91 do ENEM 2024 aparece na busca por “crumple” e fica fora da busca por “asset”.
- FAIL inicial no teste de mídia por ausência do seeder editorial. Após corrigir a preparação, PASS em `php artisan test --compact --no-ansi` com 149 testes e 2.073 asserções no PHP 8.5.14. PASS em `composer lint`, `composer types`, `npm run build`, `npm run test:browser` e `QUESTIONS_BROWSER=firefox npm run test:browser` a 320 e 1.280 px. Nos dois navegadores, a 390 px, conferi a questão 91, o texto alternativo, a seleção por número, a troca de edição, as sessões e o limite de visitante em cópia com as opções de prévia.
- A comparação com os PDFs locais permitiu recuperar 23 enunciados textuais e descrever a figura da questão 91. Das 309 descrições de 450 caracteres, 19 foram corrigidas. As 290 restantes exigem conferência do conteúdo visual. Preparei `storage/app/private/acervo-local/revisao-acessibilidade.html` com as 401 questões atuais que têm imagens, incluindo o texto extraído para conferência. PASS na abertura da página e do primeiro recorte a 390 e 1.280 px. Próximo passo editorial é conferir os gráficos, as fórmulas e as alternativas dentro de imagens antes de publicar novas revisões.
- PASS também no PHP 8.4.29 com 149 testes e 2.073 asserções em PostgreSQL 18. PASS em `git diff --check`. NOT RUN para leitor de tela, aparelhos físicos, revisão humana integral, carga, CI remoto e deploy. [Acervo](ACERVO_PROVAS_COMPLETAS.md) · [Auditoria](AUDITORIA_767195C.md)

## 26/12/2026 — Publicação da revisão 3bd1c1b e do acervo atualizado

- A pedido do mantenedor, enviei a `origin/main` o código e os testes em `2625dc1`, as 24 revisões e o manifesto em `46baeaf` e a documentação em `3bd1c1b`. PASS na comparação dos hashes Git dos 687 arquivos de `content/acervo` com a árvore pública, incluindo 650 PNGs e 685 arquivos de dados. PASS no CI com Docker, PHP 8.4 e 8.5 e navegadores. [Acervo no GitHub](https://github.com/otavio-esteves/questions/tree/3bd1c1b/content/acervo) · [CI](https://github.com/otavio-esteves/questions/actions/runs/52051023305)
- Na [prévia pública](https://debian.tail2cf92e.ts.net/questions), guardei os arquivos anteriores e o `pg_dump -Fc` em `release-access-20261226-p7hxlnHQ/before` no diretório privado. PASS em `pg_restore --exit-on-error` com PostgreSQL isolado. A primeira conferência da cópia incluiu 43 itens de sessões do laboratório anterior. Ajustei a consulta para comparar os itens vinculados ao acervo autorizado e confirmei a preservação das sessões. PASS em `npm ci`, `npm run build`, `php artisan view:cache` e na conferência por HTTPS dos cinco assets do manifesto.
- A primeira tentativa de migrar a prévia falhou porque a versão anterior do parser ainda estava em uso. O PostgreSQL reverteu a transação. Instalei o parser e repeti `php artisan migrate --force --path=database/migrations/2026_12_26_000100_index_readable_prompts.php` com sucesso. Apliquei os arquivos da aplicação, recarreguei o PHP-FPM com `USR2` e reiniciei o scheduler. PASS em `php artisan migrate:status`.
- Conferi as 24 identidades, alternativas, gabaritos, fontes e atribuições com o inventário autorizado. A cópia da prévia usa a referência de autorização desse ambiente. PASS em `questions:import` com `--publish` e `--dry-run` na cópia restaurada e no destino. A repetição retornou 24 registros `sem_mudanca`. Os hashes editoriais das 3.078 questões elegíveis coincidiram com a cópia restaurada. São 15 entradas, 3.329 revisões importadas e 650 mídias verificadas.
- PASS em Chromium a 390 px e Firefox a 1.280 px por HTTPS. Conferi catálogo, busca da questão 91, descrição da figura, prática, correção, retorno à edição, retomada na segunda questão do simulado e finalização. Outro navegador recebeu 404 para sessão e mídia. Login, conta e editorial responderam 404 na prévia de visitantes. PASS no Axe nos quatro estados inspecionados.
- NOT RUN para leitor de tela, dispositivos físicos, carga e revisão humana integral. A próxima etapa editorial é conferir as 290 descrições de 450 caracteres restantes.

## 27/12/2026 — Migração local e acessibilidade do acervo

- Apliquei `php artisan migrate --path=database/migrations/2026_12_25_000500_allow_preview_guest_exams.php` em `questions_dev`. PASS em `php artisan migrate:status`, com a migração registrada no lote 4 e todas as migrations aplicadas. O banco tinha 74 sessões antes e depois da atualização.
- Conferi os 401 enunciados com imagens de 26/12. A questão 91 do ENEM 2024 já tinha a descrição da figura. Preparei 400 novas revisões com assistência de IA, usando os cadernos e recortes locais. A primeira extração omitiu linhas iniciais de 22 questões de 2020. Recuperei essas linhas pelos cabeçalhos do PDF. Na questão 161 do ENEM 2023, o recorte incluía parte da questão seguinte. Separei os enunciados e as alternativas. O primeiro lote cobre os 290 casos de 450 caracteres. O segundo inclui 110 casos, entre eles oito cortes de 451 a 454 caracteres com escapes de Markdown.
- As novas versões de 154 questões usam texto e as outras 246 mantêm a imagem com descrição. As 127 questões com alternativas apenas visuais ganharam opções em texto. A cópia versionada conserva a declaração de direitos dos lotes de origem. Os arquivos privados com direitos pendentes ficam no acervo local. [Lotes e restauração](ACERVO_PROVAS_COMPLETAS.md#revisões-de-acessibilidade-de-27122026)
- PASS em `questions:import` com `--actor=3 --dry-run`, aplicação e repetição dos dois lotes em PostgreSQL 18. As 400 revisões foram publicadas na instância local autorizada. A repetição retornou 290 e 110 registros `sem_mudanca`. A consulta de elegibilidade encontrou 3.078 questões. A contagem das versões atuais encontrou 247 questões com imagem, nenhuma descrição de 450 caracteres e nenhuma opção genérica “Alternativa A”.
- Atualizei a sequência de `questions:restore-archive` e o manifesto. PASS em `sha256sum -c --quiet SHA256SUMS` nos 687 arquivos. O primeiro banco isolado usou um host fora da lista de testes e o Laravel recusou a conexão. Configurei uma rede exclusiva com o alias `db-test`. PASS em `questions:restore-archive --actor=3 --apply` para 3.619 revisões e 650 mídias, seguido de 110 publicações e 3.619 registros sem mudança. A repetição confirmou 3.729 registros `sem_mudanca`.
- A primeira consulta de conferência usou o hash editorial no lugar do hash de importação. Corrigi a comparação com `import_records`. PASS nos dois bancos para os hashes, os enunciados, as projeções de busca e as 1.991 alternativas das 400 revisões. Conferi a ordem, as posições dos gabaritos, os UUIDs e as fontes. Na busca local pela questão 161 do ENEM 2023, “financiamento” encontrou um item e “vigilante” retornou zero. A questão 113 de 2024 apareceu na busca por “desnitrificantes”.
- PASS em `php artisan test --compact --no-ansi` com 149 testes e 2.073 asserções em PHP 8.5.14 e PostgreSQL 18, `composer lint`, `composer types` e `git diff --check`. O build no contêiner Alpine falhou com o módulo nativo do Rolldown instalado para GNU/Linux. PASS em `node node_modules/vite/bin/vite.js build --emptyOutDir=false --outDir` com Node 24.24.0 e saída em diretório temporário.
- PASS no roteiro `tests/Browser/study-smoke.mjs` em Chromium e Firefox a 320 e 1.280 px. O roteiro de conferência do acervo exigiu um contexto explícito para o Axe. A execução simultânea com a restauração aguardou o lock e excedeu o tempo de navegação. Repeti após a finalização da transação. PASS em 14 questões por navegador, em Chromium a 390 px e Firefox a 1.280 px. Conferi o catálogo, as imagens e descrições, as opções, a ausência de gabarito antes do envio, o teclado, a correção e as regras selecionadas do Axe.
- NOT RUN para revisão humana independente, leitor de tela, dispositivos físicos, PHP 8.4, CI remoto e deploy. Próximo passo editorial é conferir as descrições e os valores aproximados dos gráficos com o caderno original, em especial as projeções espaciais e as alternativas ilustradas. A prévia publicada permanece na revisão de 26/12.

## 27/12/2026 — Publicação das 400 revisões de acessibilidade

- A pedido do mantenedor, enviei a `origin/main` os commits `bdd65e3` e `1e606b7`. PASS na comparação dos hashes Git dos dois lotes com o GitHub e no CI de Docker, PHP 8.4 e 8.5, PostgreSQL, Chromium e Firefox. [Execução do CI](https://github.com/otavio-esteves/questions/actions/runs/52129122039)
- Na [prévia de desenvolvimento](https://debian.tail2cf92e.ts.net/questions), guardei o `pg_dump -Fc` em `release-access-20261227-qy8d1GEm/before/database.dump` no diretório privado. PASS em `pg_restore --exit-on-error` em PostgreSQL 18 isolado. A cópia do lote para a prévia usa a autorização própria desse ambiente. Conferi a origem, os direitos, as referências, a ordem das opções e os gabaritos das 400 questões.
- Reuni as duas remessas em um lote privado para aplicar as 400 revisões em uma transação. PASS em `questions:import --actor=5 --publish --dry-run` e na aplicação na cópia restaurada e na prévia. A primeira conferência esperava uma chave de mídia nos enunciados exclusivamente textuais. Ajustei o verificador para aceitar a lista vazia. A repetição da importação na prévia retornou 400 registros `sem_mudanca`.
- PASS na comparação dos hashes editoriais das 3.078 questões elegíveis com a cópia restaurada, nas 3.729 revisões importadas, nas 650 mídias e nas projeções de busca. As 1.146 referências de itens de sessão do backup conservam suas revisões. A prévia tem 247 questões com imagem, zero descrições de 450 caracteres e zero alternativas genéricas. PASS em `php artisan migrate:status`.
- PASS por HTTPS em Chromium a 390 px e Firefox a 1.280 px, com seis questões do ENEM, Caraguatatuba e INSS. Conferi a busca, o texto das alternativas, o teclado, o envio, a correção e as regras selecionadas do Axe. Outro navegador recebeu 404 para as imagens de sessão. NOT RUN para leitores de tela, dispositivos físicos e revisão humana independente. A conferência editorial das descrições visuais segue pendente.

## 27/12/2026 — Mapas de questões e controles de resposta

- A grade do simulado e das correções usa quadrados de 3 rem com mínimo de 44 px. O número ocupa a primeira linha e os símbolos ficam abaixo. O componente Blade de resposta compartilha o rádio **Deixar em branco** e a caixa **Marcar para conferir** entre simulado e treino.
- No treino, a escolha em branco usa o avanço da questão pulada. A marcação é gravada na mesma transação da resposta ou do salto, usando a coluna existente em `session_items`. A correção indica as marcações com estrela e rótulo acessível. A intenção inclui a marcação quando ativa para preservar o hash dos envios anteriores sem marcação.
- FAIL inicial em `composer types` na tipagem das listas de posições. Reindexei as listas. A execução isolada de PracticeTest e ExamTest falhou por depender de funções de CatalogTest. Na suíte completa, o novo teste detectou um erro de seleção persistente após o avanço. Limpei a validação após a mutação e repeti o caso e a suíte.
- PASS em `php artisan test --compact --no-ansi` com 150 testes e 2.091 asserções em PHP 8.5 e PostgreSQL 18, `composer lint`, `composer types` e `node node_modules/vite/bin/vite.js build --emptyOutDir=false`. PASS em uma grade de teste com 180 botões a 320, 390 e 1.280 px em Chromium e Firefox, com quadrados de 48 px e colunas alinhadas.
- PASS em `node tests/Browser/study-smoke.mjs` em Chromium e Firefox a 320 e 1.280 px. Conferi o alinhamento dos mapas de 12 questões, o teclado, a marcação após navegação pelas setas, o envio único da questão em branco, a estrela na correção e as regras selecionadas do Axe. PASS em `git diff --check`.
- NOT RUN em leitores de tela, dispositivos físicos, PHP 8.4 e CI remoto. A leitura dos rótulos com tecnologia assistiva é a próxima verificação de acessibilidade.

## 27/12/2026 — Deploy dos mapas e dos controles de resposta

- O mantenedor autorizou o deploy após cada alteração. Registrei a instrução em `AGENTS.md` para a [prévia de desenvolvimento](https://debian.tail2cf92e.ts.net/questions). Guardei os arquivos anteriores em `release-map-20261227-QXtzseNZ/before` no diretório privado da prévia. A cópia do CSS fonte era da revisão `b971822`. Sincronizei o fonte com a aplicação e o CSS compilado.
- PASS na comparação dos arquivos do projeto com a cópia publicada. Apliquei sete arquivos da aplicação, o CSS compilado e o manifesto. PASS em `php artisan view:cache`, recarga do PHP-FPM com `USR2`, `php artisan migrate:status` e comparação por HTTPS dos cinco arquivos do manifesto.
- PASS em Chromium a 390 px e Firefox a 1.280 px por HTTPS. Em cada navegador, concluí um treino de uma questão em branco e marcada, abri a correção e finalizei um simulado de 12 questões. Verifiquei as estrelas em uma resposta e em uma questão em branco, as colunas dos três mapas e o tamanho de 48 × 48 px dos botões. A próxima verificação é a leitura dos rótulos com tecnologia assistiva.

## 27/12/2026 — Auditoria do projeto em ded95a0

- Registrei cinco falhas reproduzidas, os critérios de correção e a reavaliação dos sete achados anteriores. A prioridade é rejeitar alternativas repetidas no fluxo editorial. O treino também apresentou denominador incorreto após anulação, título de conclusão após encerramento voluntário, expiração somente na leitura e perda da identificação do segundo caderno. [Auditoria](AUDITORIA_DED95A0.md)
- PASS em `composer validate --strict`, `composer check-platform-reqs --lock`, `composer install`, `composer lint`, `composer types`, `composer audit --locked`, `npm ci`, `npm audit`, `npm run build` e `php artisan view:cache`. PASS em `php artisan test --compact --no-ansi` com 150 testes e 2.091 asserções por versão em PHP 8.4.29 e 8.5.14, PostgreSQL 18.7. PASS em `npm run test:browser` e `QUESTIONS_BROWSER=firefox npm run test:browser` a 320 e 1.280 px.
- PASS em `sha256sum -c --quiet SHA256SUMS` para 687 arquivos e em duas execuções de `questions:restore-archive --actor=3 --apply` no laboratório isolado. A segunda confirmou 3.729 revisões sem mudança e 650 mídias. A primeira sondagem do INSS encontrou 111 itens depois da anulação de um deles. Isolei a anulação em outra edição e confirmei o fechamento de 112 itens.
- PASS por HTTPS nos cinco assets e na troca de dia e edição em Chromium e Firefox após repetir o acesso pela rede do host. O fonte de `interface.js` na prévia está defasado e o bundle publicado coincide com o build limpo. A entrega é documental e dispensou deploy.
- NOT RUN para avaliação humana do acervo, leitor de tela, zoom nativo, dispositivos físicos, carga, recuperação operacional, e-mail, ambiente de destino e CI remoto. Próximo passo técnico é cobrir a unicidade das alternativas na autoria, revisão e publicação de Q-003 e Q-004.

## 27/12/2026 — Correções dos cinco achados da auditoria

- A autoria e a edição identificam no campo original a alternativa repetida, inclusive depois de campos opcionais vazios. O envio, o parecer e a publicação revalidam a unicidade com a normalização Unicode, de espaços e de caixa do importador. A primeira sondagem de publicação direta usou um rascunho alheio e a Policy recusou o acesso. Repeti com um rascunho do administrador e confirmei o erro de validação. [Validação editorial](../app/Editorial/EditorialRevision.php#L77) · [Testes](../tests/Feature/EditorialTest.php#L59)
- O placar do treino usa o total válido, incluindo questões em branco. A ausência de itens válidos mostra **Nota indisponível**. A anulação, a retirada e a perda de acesso a imagens alteram o placar atual e preservam as tentativas e o tamanho original da sessão. A reabertura de um treino abandonado exibe **Treino encerrado**. A leitura vencida grava a expiração com o relógio do PostgreSQL após os bloqueios. Uma aba antiga recebe o estado terminal sem nova tentativa. [Treino](../app/Actions/Practice/PracticeItem.php#L61) · [Concorrência](../tests/Feature/PostgresConcurrencyTest.php#L205)
- A numeração do caderno tipo 2 usa a referência da revisão pinada no catálogo, na retomada, no treino e no simulado. Conferi a correção e a seleção filtrada com posição diferente do número da prova. O PHPStan identificou uma união de tipos no argumento da edição. Ajustei a conversão e repeti a análise. [Mapeamento](../app/Actions/Catalog/ListEligibleQuestions.php#L51) · [Testes](../tests/Feature/CatalogTest.php#L69)
- PASS em `composer validate --strict`, `composer lint`, `composer types`, `composer audit --locked`, `npm audit`, `npm run build`, `php artisan view:cache` e `git diff --check`. PASS em `php artisan test --compact --no-ansi` com 159 testes e 2.202 asserções por versão em PHP 8.4.29 e 8.5.14 com PostgreSQL 18.7 isolado. PASS em `npm run test:browser` e `QUESTIONS_BROWSER=firefox npm run test:browser` em 320 e 1.280 px. Conferi o foco no campo repetido, o placar, o encerramento e as regras selecionadas do Axe.
- A restauração inicial com `--actor=3` foi recusada. Consultei o administrador do banco descartável após a suíte e repeti `php artisan questions:restore-archive --actor=178 --apply`. PASS em 3.078 questões, 3.729 revisões e 650 mídias.
- Na [prévia de desenvolvimento](https://debian.tail2cf92e.ts.net/questions), guardei a versão anterior em `release-audit-20261227-dev77IgS/before` no diretório privado. Publiquei oito arquivos PHP, cinco templates Blade e o fonte atualizado de `resources/js/interface.js`. PASS na comparação dos 14 arquivos, do manifesto e dos cinco assets com a cópia validada, em `php artisan view:cache`, na recarga do PHP-FPM com `USR2` e em `php artisan migrate:status`. Os cinco assets servidos por HTTPS coincidiram com o build.
- A primeira sondagem HTTPS do Axe exigiu um contexto explícito de navegador. Ajustei o roteiro e repeti. PASS em Chromium a 390 px e Firefox a 1.280 px para treino, retomada, resposta em branco, placar, encerramento, simulado e correção. A questão 1 do caderno tipo 2 de Motorista II mostrou a referência à questão 15 do tipo 1. Outro contexto recebeu 404 para o treino.
- NOT RUN para revisão humana do acervo, leitor de tela, dispositivos físicos, carga, recuperação operacional e CI remoto. A próxima verificação de acessibilidade é a leitura dos rótulos e das mensagens de estado com tecnologia assistiva. [Auditoria de origem](AUDITORIA_DED95A0.md)

## 27/12/2026 — Publicação da revisão 40cb9d0

- A pedido do mantenedor, enviei `dfcb3a7`, `e38d0b8` e `40cb9d0` a `origin/main`. PASS em `git diff --check ded95a0 HEAD` e na conferência do SHA pelo Git e pelo GitHub. [Revisão](https://github.com/otavio-esteves/questions/commit/40cb9d02fec440fb5f12d1854474eea9452311c7) · [CI](https://github.com/otavio-esteves/questions/actions/runs/52143709845)
- Gerei o build com `git archive HEAD` e `npm run build`. Guardei a cópia anterior em `release-40cb9d0-Q8LxXcVv/before` no diretório privado da prévia. Os 14 arquivos da aplicação, o manifesto e os cinco assets já coincidiam com o commit e o build. PASS em `php artisan view:cache`, recarga do PHP-FPM com `USR2`, `php artisan migrate:status` e comparação dos 20 arquivos após a recarga.
- PASS por HTTPS nos cinco assets e nos percursos de visitante em Chromium a 390 px e Firefox a 1.280 px. Conferi o número do segundo caderno, a referência do primeiro, a retomada, o placar em branco, o encerramento, a correção e o isolamento entre visitantes. As regras selecionadas do Axe passaram nas telas verificadas. A leitura com tecnologia assistiva e a conferência humana do acervo seguem pendentes.
