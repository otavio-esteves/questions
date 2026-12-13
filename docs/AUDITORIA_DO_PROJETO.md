# Auditoria por área do Questions

**Referência de 13/12/2026.** Estado da implementação após as correções registradas no [histórico do projeto](DECISOES_E_PROGRESSO.md#correções-após-a-auditoria-de-13122026).

**Parecer de lançamento.** O projeto está apto ao laboratório local. A abertura do beta permanece condicionada à proteção da criação de sessões, à integridade da exclusão de contas, à avaliação manual de acessibilidade, ao acervo revisado e à validação do ambiente de destino. [Requisitos P0](03_REQUISITOS.md) · [Checklist de lançamento](16_CHECKLIST_DE_LANCAMENTO.md)

## Como ler as notas

| Nota | Significado |
|---:|---|
| 5 | A área atende aos critérios avaliados e tem evidência suficiente para seu escopo. |
| 4 | A implementação é sólida no laboratório. Faltam cenários ou evidências específicas de lançamento. |
| 3 | A área funciona, com uma lacuna técnica ou de validação relevante para o P0. |
| 2 | Há infraestrutura ou processo inicial. Uma condição essencial continua pendente. |
| 1 | A área está na especificação, com pouca implementação verificável. |
| 0 | A área está ausente do escopo avaliado. |

As notas são um parecer técnico fundamentado no código, nos testes e nos ensaios registrados. Cada área tem critérios próprios. Os bloqueios de lançamento são avaliados individualmente.

## Qualificação por área

| Área | Nota | Evidência e limite da avaliação |
|---|---:|---|
| Arquitetura e manutenção | 4 | O monólito Laravel separa controllers, Livewire, Actions e Policies. As Actions são reutilizadas pelos adaptadores e usam projeções explícitas. Há dependências de Eloquent, transações e respostas HTTP no núcleo das Actions, então a aderência à Clean Architecture estrita é parcial. [Arquitetura](04_ARQUITETURA.md) · [Ação de estudo](../app/Actions/Practice/PracticeItem.php) |
| PostgreSQL, histórico e concorrência | 4 | FKs, índices, unicidade, locks e chaves idempotentes protegem revisões, tentativas e resultados. Há ensaios com conexões independentes para decisão de prazo e para publicação/retirada. Parte da matriz de corridas e de migração em volume continua fora da suíte automatizada do CI. [Contrato transacional](13_CONTRATOS_E_ESTADOS.md) · [Proteção da propriedade](../database/migrations/2026_12_13_001700_index_attempt_ownership.php) |
| Contas e autenticação | 4 | Fortify cobre cadastro, verificação, recuperação, rate limit de login e MFA editorial. A suíte verifica conta suspensa para exclusão e segundo fator. A entrega de e-mail e a revogação de acesso no destino continuam pendentes. [Fortify](../app/Providers/FortifyServiceProvider.php) · [Teste de MFA](../tests/Feature/TwoFactorSecurityTest.php) |
| Segurança da aplicação e dependências | 3 | Há CSRF, CSP, Policies, projeções sem gabarito antecipado, autorização contextual de mídia e testes de isolamento. A criação de treinos carece de um limite de requisições anterior à criação de visitantes. As auditorias dos lockfiles verificam avisos conhecidos. A configuração de proxy, TLS e cookies precisa de evidência no destino. [Rotas](../routes/web.php) · [Limites](../app/Providers/AppServiceProvider.php) · [Autorização por requisição, OWASP](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html) |
| Catálogo, filtros e denúncias | 4 | A paginação preserva filtros. O catálogo apresenta apenas a revisão corrente elegível. Há triagem privada, limitação de denúncias e testes para retirada e ausência de solução na listagem. A utilidade dos filtros exige acervo piloto com metadados reais aprovados. [Testes de catálogo](../tests/Feature/CatalogTest.php) |
| Treino e feedback | 4 | Visitante e conta têm sessões próprias, tentativa única por item, feedback autorizado e reenvio com a mesma intenção. Navegadores exercitam perdas de resposta e recuperação. O comportamento sob redes e dispositivos reais continua por verificar. [Testes de treino](../tests/Feature/PracticeTest.php) · [Percurso em navegador](../tests/Browser/study-smoke.mjs) |
| Simulado e correção | 4 | Itens e revisões são fixados, a seleção usa versão otimista, o prazo é decidido pelo servidor e o resultado original permanece preservado. A correção respeita retirada e mostra fonte e revisão. Ainda cabe automatizar todas as corridas do cenário T17. [Testes de simulado](../tests/Feature/ExamTest.php) · [Matriz de testes](10_TESTES_E_QUALIDADE.md) |
| Revisão, caderno de erros e indicadores | 4 | A agenda separa gerações pedagógicas e reaplica ações manuais. As métricas selecionam a primeira tentativa global antes do período e identificam brancos e “Não sei”. A utilidade da agenda para retenção depende de dados de piloto. [Testes de agenda](../tests/Feature/ReviewAgendaTest.php) · [Base pedagógica](02_BASE_PEDAGOGICA.md) |
| Editorial, importação e mídia | 4 | A importação 1.1 é atômica e valida estrutura, conteúdo e relações. Publicação exige aprovação independente do hash e direitos registrados. A retirada de figura do enunciado anula revisões dependentes. Fixtures demonstram o fluxo com atores sintéticos. [Teste de importação](../tests/Feature/QuestionImportTest.php) · [Teste de mídia](../tests/Feature/EditorialMediaTest.php) |
| Acervo, direitos e pedagogia | 2 | Há exemplos originais, esquema de direitos e revisão editorial funcional. Os exemplos têm direitos pendentes, e o seeder exercita o laboratório com conteúdo sintético. Faltam recorte do piloto, autorizações por item e mídia, e revisão humana independente comprovada. [Contrato de conteúdo](../content/README.md) · [Padrão editorial](06_PADRAO_DE_CONTEUDO.md) |
| Privacidade técnica e governança | 3 | Exportação do dono, expiração, exclusão, revogação de sessões e reaplicação após restore foram demonstradas. Ainda há escritas de conta fora da regra de bloqueio durante exclusão. A retenção do texto livre das denúncias e o inventário de dados precisam de decisão documentada. Política pública, responsável e contato seguem pendentes. [Fluxo de privacidade](../app/Actions/Privacy/AccountPrivacy.php) · [Governança](09_SEGURANCA_PRIVACIDADE_OPERACAO.md#lgpd-e-governança) |
| Experiência, acessibilidade e localização | 3 | Os percursos em Chromium e Firefox cobrem teclado, foco, movimento reduzido, reflow a 320 px e feedback. Axe foi aplicado no login, catálogo e fluxo do treino. Permanecem pendentes avaliação com leitor de tela, zoom e validação manual de tempo e contraste em todos os fluxos críticos. A interface usa pt-BR e horário com fuso da conta. [Acessibilidade](07_UX_ACESSIBILIDADE.md) · [WCAG 2.2, W3C](https://www.w3.org/TR/WCAG22/) |
| Desempenho | 4 | O ensaio local com 20 usuários por 5 minutos, 10.007 questões e cerca de 100 mil tentativas atingiu p95 de até 212,1 ms nas leituras medidas e 252,0 ms na submissão. As 200 tentativas aceitas foram persistidas. O resultado foi obtido com caches do Laravel e OPcache nos processos HTTP. Falta medir o ambiente de destino e o desempenho percebido no navegador. [Ensaio e condições](DECISOES_E_PROGRESSO.md#ensaio-de-desempenho-após-as-correções) |
| Testes, build e CI | 4 | Composer e npm usam lockfiles. O workflow inclui PHP 8.4/8.5, PostgreSQL real, análise estática, auditoria de dependências e Playwright. Há evidência local de regressões antigas e dos fluxos novos. A suíte recorrente ainda carece de cobertura para partes da matriz manual, de concorrência e de restauração. [Workflow](../.github/workflows/ci.yml) · [Matriz de testes](10_TESTES_E_QUALIDADE.md) |
| Operação, backup e recuperação | 3 | Migrations, worker, scheduler e recuperação têm procedimento documentado. Dump/restore real e recuperação após falha no espelhamento foram ensaiados no laboratório. Ainda faltam infraestrutura com alertas, confirmação de RPO/RTO no destino, e tratamento de lotes de expiração com donos inelegíveis. [Procedimento operacional](09_SEGURANCA_PRIVACIDADE_OPERACAO.md#procedimento-de-operação-e-restauração) · [Expiração](../app/Console/Commands/ExpireExams.php) |
| Licença do código | 5 | MIT registrada no Composer e no `LICENSE`. O mantenedor confirmou titular e ano. O escopo desta nota é a licença do código. [LICENSE](../LICENSE) · [Metadados do Composer](../composer.json) |

Android, API pública e contribuição aberta permanecem em P1/P2. A qualificação considera as prioridades do P0. [Escopo](01_VISAO_E_ESCOPO.md) · [Backlog](14_BACKLOG_EXECUTAVEL.md)

## Verificações da publicação

| Estado | Verificação |
|---|---|
| PASS | Instalação limpa com `composer install` e `npm ci`, `npm run build` e validação estrita do Composer. |
| PASS | `composer test` em PHP 8.5.13 com PostgreSQL 18.6 isolado, com 70 testes e 686 asserções. A verificação anterior em PHP 8.4.28 também registrou 70 testes e 686 asserções. |
| PASS | Percurso Playwright reexecutado em Chromium e Firefox a 320 e 1.280 px. |
| PASS | Pint, Larastan, `actionlint`, `git diff --check`, `composer audit --locked` e `npm audit`. Os gerenciadores retornaram zero avisos conhecidos. |
| PASS após triagem | Gitleaks 8.30.1 varreu a árvore candidata à publicação e o histórico anterior. Os quatro alertas em cada varredura correspondiam a dois checksums SHA-256 e a um trecho de documentação repetido num diff histórico. [Gitleaks](https://github.com/gitleaks/gitleaks) |
| NOT RUN nesta rodada | Leitor de tela manual, segurança e operação na infraestrutura de destino e publicação de acervo de piloto. Os ensaios locais anteriores de carga, concorrência e restauração estão no [registro de validação](DECISOES_E_PROGRESSO.md#correções-após-a-auditoria-de-13122026). |

Os jobs remotos podem ser consultados pelo SHA da `main` em [GitHub Actions](https://github.com/otavio-esteves/questions/actions/workflows/ci.yml). Na inspeção, a branch estava sem proteção clássica e sem regras ativas que exigissem a aprovação de checks.

## Achados para a próxima rodada

1. **Alta — bloqueio incompleto de mutações durante exclusão.** O pedido troca o estado e revoga sessões e exportações sob lock. O token de redefinição é removido na etapa assíncrona. A redefinição de senha e a gravação de fuso ainda gravam sem revalidar o estado sob o mesmo lock. Pelo contrato, novas escritas da conta devem parar quando a solicitação é confirmada. A revisão encontrou a lacuna no código. [Solicitação e purge](../app/Actions/Privacy/AccountPrivacy.php#L39) · [Redefinição de senha](../app/Actions/Fortify/ResetUserPassword.php#L13) · [Fuso](../app/Livewire/AccountTimezone.php#L24)
2. **Alta — limite de criação de treinos.** O limite de três sessões por visitante protege o fluxo de quem já tem uma identidade de estudo. A rota de início não tem um limite próprio anterior à criação dessa identidade. O primeiro acesso válido persiste um ator; a limpeza periódica tem capacidade limitada. O controle deve cobrir a rota de entrada e ser medido no ambiente exposto. A revisão encontrou a lacuna no código. [Início do treino](../routes/web.php#L25) · [Identidade do visitante](../app/Study/StudyActor.php#L23) · [Limpeza](../app/Console/Commands/ResumePrivacyRequests.php)
3. **Média — expiração em lote pode atrasar.** O comando limita a consulta aos cem simulados vencidos antes de filtrar contas ativas e verificadas. Simulados antigos de donos inelegíveis podem ocupar a janela do lote e atrasar o fechamento dos próximos. A leitura individual continua aplicando a regra de prazo para o dono autorizado. A revisão encontrou a lacuna no código. [Comando de expiração](../app/Console/Commands/ExpireExams.php#L17) · [Contrato do simulado](13_CONTRATOS_E_ESTADOS.md#finalizeexam)
4. **Média — retenção de denúncias precisa de regra explícita.** A eliminação remove o vínculo da denúncia com a conta e conserva o texto escrito pelo usuário. Texto livre pode conter informações pessoais. A retenção, revisão e eventual redação desses dados pedem uma regra operacional testável. [Purge](../app/Actions/Privacy/AccountPrivacy.php#L60) · [Governança](09_SEGURANCA_PRIVACIDADE_OPERACAO.md#lgpd-e-governança)

Para abrir o beta, fechar os achados de prioridade alta, completar os cenários críticos em aberto e anexar ao checklist as evidências do ambiente final e do acervo. [Checklist](16_CHECKLIST_DE_LANCAMENTO.md)
