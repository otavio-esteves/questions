# Auditoria do Questions em 27/12/2026

**Revisão** `99d445543ad23eabb1a7430ad9db9eef81fb9433` em `main`, com árvore limpa no início. Examinei o P0, com foco na recuperação de conta, na continuidade do estudo, nos filtros e no acervo. Usei duas cópias de `git archive HEAD`, dependências locais e bancos PostgreSQL descartáveis em redes privadas. Na prévia, fiz consultas por HTTPS como visitante.

**Parecer.** A suíte regular passou. Quatro cenários adicionais exigem correção. A prioridade é revogar sessões após redefinir a senha e impedir a recuperação de contas sem titularidade comprovada na transição da prévia. A configuração atual da prévia mantém a recuperação fechada. O beta continua condicionado aos critérios de lançamento. [Q-016](14_BACKLOG_EXECUTAVEL.md#q-016--reativar-a-confirmação-de-e-mail-na-prévia) · [Checklist](16_CHECKLIST_DE_LANCAMENTO.md)

## 1. Alta · A sessão anterior continua válida após a troca de senha

**FAIL em FR02, FR18 e T02.** No laboratório com sessões em PostgreSQL, entrei em uma conta fictícia verificada no Chromium. Em outro contexto do navegador, redefini a senha com um token emitido pelo broker do Laravel. O POST retornou 302 para `/entrar`. A nova senha permitiu entrar. Antes desse novo login, a primeira sessão abriu `/historico` com HTTP 200. Repeti o caso em Pest, recriando o armazenamento de sessão e o guard.

Uma pessoa que já tenha acesso à sessão mantém acesso ao estudo pessoal após a recuperação da conta. A Action grava a senha e o Fortify renova o token de acesso lembrado. O armazenamento de sessões verifica o estado da conta, que continua ativa. O teste existente cobre a invalidação do token de redefinição após uso. [Redefinição](../app/Actions/Fortify/ResetUserPassword.php#L21) · [Sessões](../app/Http/ActiveAccountSessionHandler.php#L19) · [Teste](../tests/Feature/PasswordResetTest.php)

**Aceite.** Invalidar as sessões anteriores na redefinição e impedir que uma requisição iniciada antes da troca grave novamente uma sessão revogada. Testar duas sessões, uma gravação concorrente, a rejeição de um update Livewire antigo e o novo login. Conferir também a revogação do acesso lembrado.

## 2. Alta · A configuração de e-mail libera a recuperação antes da confirmação

**FAIL no cenário de transição de Q-016.** Em Pest, habilitei a prévia autorizada, configurei `mail.default=smtp` e interceptei as notificações com `Notification::fake()`. Uma conta fictícia sem confirmação recebeu a notificação de redefinição. O token permitiu trocar a senha, entrar e abrir o histórico com HTTP 200. O campo `email_verified_at` continuou vazio.

O risco surge quando um endereço usado no cadastro pertence a outra pessoa. A disponibilidade do transporte abre as quatro rotas de recuperação. O middleware verifica se a conta pode entrar, condição que admite estudantes ativos sem confirmação na prévia. Na prévia atual, `MAIL_MAILER=array` e `/recuperar-senha` retornou 404 por HTTPS. [Rotas](../app/Http/Middleware/RestrictPublicPreview.php#L12) · [Validação da conta](../app/Http/Middleware/LockFortifyAccount.php#L55) · [Estudo pessoal](../app/Models/User.php#L54)

**Aceite.** Controlar a ativação da recuperação independentemente do transporte. Exigir endereço confirmado na emissão e no consumo do token durante a transição. Invalidar tokens anteriores à mudança de endereço. Testar contas antigas, novas, verificadas e pendentes. Manter a mesma resposta pública para pedidos de endereços desconhecidos ou pendentes.

## 3. Média · Repetir o início de um treino ocupa duas vagas

**FAIL no reenvio do formulário de início.** Em Chromium e Firefox, enviei duas vezes o mesmo POST de `/treino` com uma questão e o mesmo token CSRF, no mesmo contexto de visitante. Ambos retornaram 302 para endereços distintos. A página **Sessões** mostrou dois treinos ativos. Outro visitante recebeu 404 ao abrir o primeiro.

Uma repetição após perda da resposta pode consumir duas das três vagas do visitante. A Action serializa a criação por proprietário, verifica a cota e gera um UUID novo a cada chamada. A idempotência das respostas já tem cobertura própria. [Formulário](../resources/views/catalog/index.blade.php#L161) · [Criação](../app/Actions/Practice/StartStudySession.php#L81) · [Contrato](13_CONTRATOS_E_ESTADOS.md#5-idempotência)

**Aceite.** Vincular a intenção de início ao formulário e ao proprietário. Repetir o mesmo pedido deve retomar a sessão criada. Uma intenção nova deve permitir outro treino. Cobrir o primeiro acesso de visitante, a perda da resposta, o duplo clique e a concorrência. Verificar também o início de simulados, que usa a mesma Action.

## 4. Média · Datas invertidas exibem uma chave de tradução e apagam a seleção

**FAIL em FR05, FR12, FR19 e NFR10.** Em Chromium e Firefox a 390 × 844 px, selecionei **De** 21/12/2026 e **Até** 20/12/2026 em **Histórico** e **Desempenho**. As duas telas exibiram `validation.after_or_equal`. O histórico esvaziou os campos e o desempenho voltou ao período padrão. O campo **Até** estava sem associação à mensagem de erro.

A validação rejeita o intervalo. O catálogo de tradução carece da mensagem para a regra e as views usam os valores da nova consulta após o redirecionamento. [Traduções](../lang/pt_BR/validation.php) · [Histórico](../resources/views/study/history.blade.php#L7) · [Desempenho](../resources/views/study/performance.blade.php#L15)

**Aceite.** Exibir uma mensagem em português, preservar as datas enviadas, abrir o formulário e associar o erro ao campo. Conferir a correção pelo teclado e a aceitação de um intervalo de um único dia.

## Evidências da rodada

| Resultado | Verificação |
|---|---|
| PASS | `php artisan test --compact --no-ansi` com 163 testes e 2.367 asserções em cada versão, PHP 8.4.29 e 8.5.14. PostgreSQL 18.7 independente por versão. A suíte inclui Livewire, concorrência, privacidade, publicação e expiração. |
| PASS | `composer validate --strict`, `composer check-platform-reqs --lock` nos dois PHP, `composer lint` em 180 arquivos, `composer types -- --no-progress`, `composer audit --locked` e `npm audit`. Os dois últimos retornaram zero avisos. |
| PASS | `npm run build` em Node 24, `npm run test:browser` e `QUESTIONS_BROWSER=firefox npm run test:browser` a 320 e 1.280 px. A suíte cobre teclado, Axe, CSRF, perda de resposta, treino, simulado e conta. [Percursos](../tests/Browser/study-smoke.mjs) |
| PASS | `sha256sum --check --quiet SHA256SUMS` em `content/acervo` para 687 arquivos. Conferi 3.078 questões, 3.729 revisões únicas e contíguas, uma alternativa correta por revisão e 650 imagens referenciadas. As revisões atuais incluem 1.592 gabaritos e 1.486 comentários oficiais. |
| PASS | `questions:restore-archive --actor=182 --apply` no banco descartável com o administrador do laboratório. O PostgreSQL confirmou 3.729 revisões publicadas. A repetição em modo de simulação informou 3.729 registros sem mudança e zero novas publicações. [Acervo](../content/acervo/README.md) |
| PASS | Prévia por HTTPS em Chromium e Firefox. O ENEM 2024 com assunto Inglês apresentou cinco itens no catálogo e no simulado. O segundo dia mostrou 89 e o primeiro dia em Espanhol, 90. A troca de idioma preservou o rascunho de três questões e 12 minutos. |
| PASS | A prévia apresentou cookie de sessão com `Secure`, `HttpOnly` e `SameSite=Lax`. O histórico de visitante redirecionou ao login. Editorial e recuperação retornaram 404. O manifesto e os cinco assets ativos coincidiram com a compilação. Os cinco arquivos também coincidiram por HTTPS. |
| FAIL | Quatro cenários adicionais descritos acima, executados em cópias temporárias. |
| NOT RUN | CI remoto, entrega real de e-mail, carga, recuperação de backup operacional, auditoria de infraestrutura de destino, leitor de tela, zoom nativo, dispositivos físicos e revisão humana do acervo. |

Entre os 226 arquivos versionados comparados da aplicação, 225 coincidiram com a prévia. A única ausência foi o comando de restauração exclusivo do laboratório, `app/Console/Commands/RestoreArchive.php`. Encontrei 20 assets de versões anteriores fora do manifesto ativo. A auditoria se limitou à leitura da prévia. [Prévia](https://debian.tail2cf92e.ts.net/questions)

As primeiras tentativas usaram nomes de bancos fora da lista permitida e uma imagem Node baseada em Alpine com dependências compiladas para glibc. Repeti com o alias `db-test` em redes distintas e Node 24 Bookworm. A primeira conferência do manifesto usou a pasta errada. Repeti no diretório do acervo. O navegador precisou da rede do host para acessar a prévia. Após uma interrupção de rede, repeti os percursos HTTPS completos.

O acervo versionado usa `permission-specific`. A conferência dos arquivos e a restauração cobrem integridade técnica. A revisão humana das descrições visuais, as autorizações para o beta e as decisões de governança continuam pendentes. [Padrão editorial](06_PADRAO_DE_CONTEUDO.md) · [Lançamento](16_CHECKLIST_DE_LANCAMENTO.md)
