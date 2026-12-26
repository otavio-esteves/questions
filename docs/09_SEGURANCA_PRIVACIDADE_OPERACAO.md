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

O JSON tem uma projeção explícita. A versão 2 inclui preferências de conta, sessões próprias com filtros e datas, itens com alternativa persistida e marcação, resultado original do simulado, tentativas, favoritos, ações de revisão e de caderno de erros e denúncias próprias. As seleções são identificadores públicos de alternativas escolhidas. Tentativas e resultados aparecem quando registrados pelo fluxo de estudo. Arquivos no formato anterior continuam disponíveis até o prazo original e o titular pode pedir um novo.

Ao confirmar eliminação: deletion_pending, revogar sessões/tokens/exportações e bloquear novas mutações; apagar dados pessoais de estudo e derivados em job idempotente com progresso, sem falsa anonimização. Exceção de retenção precisa de finalidade/base documentada. Processo interrompido retoma, não reativa conta.

Registro mínimo de eliminações/retiradas deve sobreviver ao backup restaurado por mecanismo separado e proporcional. Antes de reabrir tráfego após restore, reaplicar eliminações/retiradas, expirar exportações e revogar acessos antigos quando necessário. Backup não pode ressuscitar conta ou conteúdo removido.

## Operação e proteção adicionais

CSP-safe mode compatível com Livewire/Alpine é testado no M0; Report-Only não equivale a bloqueio. Nada de unsafe-eval como solução silenciosa. Revalidar MFA/papel nos updates Livewire e nas Actions, não só no mount. Política de cache nunca contorna autorização, restrição de conteúdo ou propriedade da conta.

Guest tem identidade aleatória no servidor e TTL, não IP como identidade. Jobs são idempotentes, com retry limitado, monitoração e disparo após commit; retirada bloqueia leitura sincronicamente antes de qualquer limpeza assíncrona. Um procedimento de incidente tem responsável real, evidências mínimas e verificação dos prazos vigentes, não promessas genéricas de conformidade.

A orientação oficial adicional consultada é a notícia da ANPD de **28/10/2026**, que explica o guia de fornecedores e a avaliação conjunta dos critérios de acesso provável. Não se afirmou ter analisado integralmente o PDF do guia. A necessidade de avaliação proporcional está registrada em 12/16, sem presumir igual obrigação para um app educacional e uma grande rede social.

## Procedimento de operação e restauração

Use PostgreSQL separado para cada ambiente, a imagem PHP com GD e o build do Vite. No ambiente atendido por HTTPS, configure URL, cookie seguro, envio de e-mail, `APP_DEBUG=false` e fila `database`. Mantenha a chave da aplicação em armazenamento protegido. O editorial fora do laboratório fica fechado por padrão. Habilite `QUESTIONS_EDITORIAL_ENABLED` somente após associar contas verificadas a identidades editoriais reais e confirmar MFA. O endpoint `/up` permite checar o processo web. Monitore separadamente a conectividade do banco e a fila.

No artefato de destino, execute `php artisan optimize` depois de configurar o ambiente. Renove os caches no próximo deploy após trocar configuração, rotas ou views. O ambiente de teste do Pest roda com configuração sem cache. [Guia de deploy do Laravel](https://laravel.com/docs/13.x/deployment#optimization)

```sh
php artisan migrate:status
php artisan schedule:list
php artisan queue:work database --tries=3 --timeout=90
```

Execute o worker sob supervisão. Agende `php artisan schedule:run` a cada minuto em uma instância. Observe `queue:failed`, o atraso da fila, a expiração de simulados e os pedidos de exclusão. Use uma conta de teste para conferir o recebimento do e-mail de verificação e da redefinição de senha no ambiente de destino.

A mídia já recodificada fica no PostgreSQL privado. O dump preserva as imagens, vínculos e direitos junto ao conteúdo. O caminho `QUESTIONS_PRIVACY_PATH` guarda exportações temporárias e os registros mínimos de eliminações e retiradas. Mantenha esse caminho fora da área pública, em volume persistente, e preserve os registros mais recentes em armazenamento separado do dump. O PostgreSQL registra a decisão e a entrada de recuperação na mesma transação. O disco recebe o registro confirmado após o commit. O scheduler tenta novamente a cada minuto se a cópia imediata falhar. Monitore o atraso dessa cópia, pois uma perda do banco antes da sincronização também perde os registros ainda pendentes. A cópia externa deve incluir os registros, com acesso restrito e criptografia, enquanto os arquivos de exportação temporários ficam fora do conjunto de recuperação.

Antes de copiar os registros para o armazenamento externo, execute `php artisan questions:sync-recovery-ledger --drain` no banco de origem. Após a migração inicial, esse comando recria os registros antigos comprovados pelo PostgreSQL como arquivos da versão 2. Caso reste algum arquivo legado sem confirmação, separe-o para conferência com a auditoria original antes de abrir tráfego. Os comandos de restauração rejeitam arquivos legados. Registre início, fim, contagens e falhas de cada ensaio.

O agendamento processa até 100 registros por execução. Uma falha de cópia adia a próxima tentativa daquele registro por cinco minutos e permite avançar no lote. O modo `--drain` tenta cada pendência existente no início da execução uma vez, inclusive as que aguardam nova tentativa. Se ainda houver pendências ao final, o comando retorna erro. Confirme a sincronização antes de copiar os arquivos para o armazenamento externo.

Com o ambiente de recuperação isolado e o tráfego fechado, restaure o arquivo com `pg_restore --exit-on-error` para um banco novo e aponte os processos para ele. Confira o destino antes de executar os comandos de recuperação.

```sh
php artisan migrate --force
php artisan questions:reapply-erasures --force
php artisan questions:reapply-withdrawals --force
php artisan questions:revoke-restored-access --force
php artisan questions:resume-privacy
php artisan questions:expire-exams
php artisan queue:restart
```

Compare contagens e hashes de uma amostra de mídias. Confirme que as contas eliminadas e o conteúdo retirado continuam inacessíveis, que as exportações antigas estão revogadas ou expiradas e que as sessões antigas foram invalidadas quando aplicável. Faça um percurso de login, treino, simulado e envio de e-mail antes de reabrir.

Antes de trocar uma versão, guarde o artefato da aplicação anterior e confirme o backup. Para reverter código, retorne ao artefato compatível e reinicie os workers. Para uma migração incompatível, mantenha a manutenção, recupere em banco isolado e reaplique os registros privados antes de trocar a conexão. O ensaio local registra o tempo de dump e restore. RPO e RTO da infraestrutura dependem do destino, da cópia externa e do exercício de recuperação completos.

## Controles confirmados nesta rodada

O início de treino admite 12 pedidos por minuto por conta verificada. Para visitantes e contas sem verificação, os limites são 6 por minuto por sessão, 30 por minuto e 120 por hora por IP. O limite aplica-se ao POST, inclusive às requisições com filtros inválidos. Use o IP reconhecido pelo Laravel e valide a configuração de proxy no destino antes de ajustar limites para redes compartilhadas. [Configuração](../app/Providers/AppServiceProvider.php)

A confirmação de exclusão revoga sessões PostgreSQL, acesso lembrado, MFA, tokens de redefinição e exportações. Mantenha as sessões na mesma base PostgreSQL que contém as contas. A retomada horária reserva até cem exclusões por execução antes de enfileirar os jobs. Um pedido que continuar pendente volta a ficar disponível para a retomada uma hora após a reserva. O worker mantém suas próprias tentativas.

A expiração reserva até cem simulados vencidos por execução. Um simulado que continuar ativo volta a ficar disponível para a próxima tentativa cinco minutos após a reserva. Abrir um simulado vencido continua usando a mesma regra de finalização. Monitore a idade dos pedidos pendentes, o prazo mais antigo dos simulados e os códigos de retorno. As falhas de expiração registram o identificador interno do simulado e o tipo da exceção.

O worker de banco tem timeout de 90 segundos e a fila permite nova entrega após 120 segundos por padrão. Ao configurar `DB_QUEUE_RETRY_AFTER`, preserve uma margem acima do timeout. [Fila](../config/queue.php) · [Worker](../compose.yaml)

O comando de privacidade reserva até 100 exportações pendentes com pelo menos 15 minutos de idade e dentro da validade. A reserva dura uma hora e o despacho ocorre após a transação. Pedidos ainda sem reserva têm prioridade sobre os que aguardaram uma nova tentativa. O job confere o estado e o titular sob bloqueio antes de escrever o arquivo. Falhas de despacho são registradas e o lote continua.

Na manutenção de privacidade, cada exportação vencida é limpa em uma transação independente. Se a remoção falhar, o comando registra o identificador da exportação e o tipo da falha, continua o lote e o expurgo de visitantes, e retorna código de falha após processá-los. O registro da exportação que falhou permanece para nova tentativa.

| Dado | Tratamento técnico | Evidência ainda exigida no lançamento |
|---|---|---|
| Conta, preferências, histórico e derivados | exportação autenticada, pedido de eliminação, exclusão física ou identidade editorial minimizada | finalidade, base, controlador, operadores e retenção da auditoria |
| Sessões, credenciais temporárias e exportação | revogação na confirmação; exportação temporária de até 24 h | cookies e TTL de sessão, entrega de e-mail, operações do worker e acessos ao storage |
| Texto livre da denúncia | texto próprio incluído na exportação antes da confirmação. Desvinculação na confirmação, até 30 dias de triagem autorizada, remoção antecipada em presença de dados pessoais ou fim da necessidade e eliminação no scheduler. A resolução deve registrar a decisão sem copiar dados pessoais | responsável pela triagem, revisão dos registros legados já desvinculados, política e revisão jurídica |
| Registros mínimos de recuperação | manter cópia separada do dump, incluindo `report-redaction-ledger`, e reaplicar no restore antes de tráfego | chaves, acessos, cópias externas e prazo de retenção aprovado |
| Logs e backups | guardar e verificar em acesso restrito, com expiração definida para o ambiente | políticas e prazos aprovados, armazenamento, alarmes, evidência de recuperação |

Ao recuperar um backup anterior à migração que inclui a política de denúncias, aplique as migrations antes de reaplicar os eventos. O cálculo conserva a data original de confirmação. Para retorno de versão, preserve a migração e os registros de recuperação e mantenha o ambiente em manutenção até validar um artefato com a política de retenção ativa. O ensaio de retorno local pode verificar a leitura com um artefato antigo em isolamento.

### Reproduzir a carga local

Use uma base PostgreSQL descartável nova com o nome `questions_test`, aplique as migrations e rode `StudyLaboratorySeeder`. A fixture de carga verifica a base e insere 9.940 questões sintéticas adicionais, 20 contas de teste e 100.000 tentativas. A fixture escreve diretamente no banco para preparar o volume e só serve ao laboratório. O fluxo medido consulta o catálogo, abre um treino de uma questão, responde, fecha, e consulta desempenho e histórico. Cada operação aguarda de 3,4 a 5,6 segundos antes de medir HTTP.

```sh
psql -v ON_ERROR_STOP=1 -d questions_test -f tooling/benchmark/fixture.sql
QUESTIONS_BENCHMARK_URL=http://127.0.0.1:18085 node tooling/benchmark/study.cjs 20 300
psql -d questions_test -c 'select count(*) as attempts, count(distinct session_item_id) as unique_items from attempts'
```

Anote os limites de CPU e memória do web e do banco, os caminhos temporários, os caches e a configuração de OPcache que os processos HTTP carregaram. Compare o aumento de tentativas com as submissões aceitas. Registre erro e latência separadamente. [Fixture SQL](../tooling/benchmark/fixture.sql) · [Percurso de carga](../tooling/benchmark/study.cjs)

Quando TLS terminar no proxy, informe seus IPs ou CIDRs específicos em `QUESTIONS_TRUSTED_PROXIES`, separados por vírgula. O proxy preserva o `Host` validado, sobrescreve `X-Forwarded-Proto` para a conexão externa e fornece o IP por `X-Forwarded-For`. Configure no proxy os hosts aceitos, a política de cache e o acesso ao servidor interno. O Laravel aceita apenas os dois cabeçalhos encaminhados por origens confiáveis. Refaça o cache de configuração após alterar o ambiente. [Configuração](../config/trustedproxy.php) · [Laravel 13 sobre proxies](https://laravel.com/docs/13.x/requests#configuring-trusted-proxies)
