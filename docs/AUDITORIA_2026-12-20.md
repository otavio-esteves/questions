# Auditoria do Questions em 20/12/2026

A revisão cobre o P0 na árvore de trabalho sobre `29db879`, incluindo as correções locais da rodada anterior, a nova migração e o setup Docker. Os ensaios usaram cópias descartáveis, PostgreSQL real e dados fictícios. O acervo privado e o ambiente de desenvolvimento ficaram fora da execução. [Auditoria anterior](AUDITORIA_29DB879.md) · [Backlog P0](14_BACKLOG_EXECUTAVEL.md)

## Achados

### 1. Alta · Avisos de segurança em oito dependências de runtime

`composer audit --locked` retornou 33 avisos, dos quais 13 altos, 16 médios e quatro baixos. O resultado reprova a etapa do CI que verifica o lockfile na matriz PHP 8.5. A consulta identifica versões afetadas. A aplicabilidade de cada aviso aos caminhos da aplicação e à infraestrutura de destino ficou sem avaliação. [Lockfile](../composer.lock) · [CI](../.github/workflows/ci.yml#L74) · [Aviso do Guzzle](https://github.com/guzzle/guzzle/security/advisories/GHSA-jxpx-53gf-mvvw) · [Aviso do Symfony Serializer](https://symfony.com/cve-2026-149613)

| Dependência | Versão auditada | Avisos | Versão resolvida em cópia descartável |
|---|---|---:|---|
| `guzzlehttp/guzzle` | 8.7.0 | 1 | 8.8.1 |
| `symfony/error-handler` | 8.0.15 | 1 | 7.4.27 |
| `symfony/http-foundation` | 7.4.26 | 8 | 7.4.27 |
| `symfony/http-kernel` | 7.4.26 | 6 | 7.4.27 |
| `symfony/mailer` | 7.4.26 | 2 | 7.4.27 |
| `symfony/mime` | 7.4.26 | 5 | 7.4.27 |
| `symfony/routing` | 7.4.26 | 3 | 7.4.27 |
| `symfony/serializer` | 7.4.26 | 7 | 7.4.27 |

A resolução direcionada com `--with-all-dependencies --minimal-changes --no-install` também alterou `guzzlehttp/psr7` de 3.6.1 para 3.7.0. O `composer audit --locked` da cópia atualizada retornou zero avisos com a restrição de plataforma PHP 8.4.0 do manifesto. A correção exige aplicar a atualização ao projeto e repetir o CI com as dependências instaladas. [Restrição de plataforma](../composer.json#L49)

O lockfile atual contém 12 componentes de runtime no Symfony 8.0, série cujo suporte terminou em julho de 2026. A atualização direcionada resolve os avisos de hoje e ainda deixa 11 componentes nessa série. A migração das dependências restantes para séries mantidas precisa de validação própria. [Versões mantidas do Symfony](https://symfony.com/releases)

### 2. Alta · A retomada de exclusões pode deixar pedidos mais novos sem processamento

O comando agendado seleciona sempre os 100 pedidos pendentes mais antigos. Se esse conjunto continuar pendente, por exemplo após falhas persistentes dos jobs, a retomada ignora o pedido 101. O risco afeta pedidos cujo disparo original também se perdeu ou falhou. O reagendamento de arquivos implementado nesta árvore cobre a limpeza de exportações expiradas. [Comando](../app/Console/Commands/ResumePrivacyRequests.php#L24) · [Confirmação da exclusão](../app/Actions/Privacy/AccountPrivacy.php#L43)

Em duas execuções com 101 pedidos pendentes e a fila interceptada no teste, houve 200 agendamentos para os mesmos 100 pedidos. O aceite deve verificar que a retomada encaminha um pedido saudável além da primeira página durante falhas persistentes, preserva os pedidos anteriores para nova tentativa e sinaliza os erros recorrentes.

### 3. Média · Falhas persistentes impedem o fechamento agendado de simulados seguintes

O comando trata falhas por simulado e continua dentro do lote. A próxima execução volta a selecionar os 100 mais antigos. Com o lote inteiro falhando, um simulado vencido e saudável permanece em andamento até ser aberto ou entrar em um lote posterior. [Comando](../app/Console/Commands/ExpireExams.php#L17) · [Fechamento ao abrir](../app/Actions/Exam/ExamSession.php#L38)

Em duas execuções com falha de gravação simulada para os 100 primeiros, o 101º ficou ativo e sem resultado. O mesmo simulado foi finalizado quando ficou elegível para o primeiro lote. O aceite deve verificar que simulados saudáveis são finalizados mesmo com um lote anterior em falha e que cada resultado é materializado uma única vez.

### 4. Média · O catálogo do ENEM oferece provas incompatíveis com o filtro fixo

Ao abrir o catálogo pela trilha de Matemática do ENEM, o formulário conserva a série ENEM em um campo oculto. O seletor oferece provas de todo o acervo. Aplicar uma prova de outra série abre um catálogo vazio, embora a prova tenha questões disponíveis no mesmo tema. A correção deve manter as opções compatíveis com a série ou indicar a troca de série ao selecionar outra prova. [Opções de prova](../app/Http/Controllers/Catalog/CatalogController.php#L28) · [Formulário](../resources/views/catalog/index.blade.php#L20)

### 5. Baixa · Retomar simulado pode voltar a uma questão anterior à última visitada

O mapa muda a posição no componente, e a retomada volta ao cursor gravado pela última operação de salvar. Em um simulado novo, navegar da questão 1 para a 2 e reabrir faz a tela voltar à questão 1. As respostas salvas permanecem disponíveis. O aceite deve definir o cursor de retomada e cobrir a saída depois de navegar com o mapa ou as setas. [Navegação](../app/Livewire/ExamRoom.php#L85) · [Retomada](../app/Livewire/ExamRoom.php#L54) · [Gravação de cursor](../app/Actions/Exam/ExamSession.php#L154)

## Condições de lançamento

Os comandos passaram a exigir parecer independente para novas publicações fora de `local` e `testing`. Uma revisão oficial já publicada diretamente com licença verificada pode se tornar elegível ao levar a base local para outro ambiente. Antes do piloto, o inventário deve conferir direitos, atribuição e parecer humano por hash para as revisões servidas e deixar de fora as que não têm a evidência exigida. A elegibilidade exclui itens com direitos pendentes fora do uso local autorizado. [Publicação](../app/Actions/Editorial/PublishQuestionRevision.php#L37) · [Elegibilidade](../app/Models/QuestionRevision.php#L41) · [Checklist](16_CHECKLIST_DE_LANCAMENTO.md)

## Evidências

| Estado | Verificação |
|---|---|
| FAIL no lockfile atual | `composer audit --locked` retornou código 1, com 33 avisos em oito pacotes. A resolução direcionada em uma cópia do lockfile retornou zero avisos. |
| PASS | `sh docker/setup.sh` em cópia sem arquivos de ambiente ou dependências instaladas. Aplicação em PHP 8.5.13, migrations em PostgreSQL 18.6, `composer install`, `npm ci`, `npm run build` e catálogo respondendo em HTTP. |
| PASS | `php artisan test --compact` em PHP 8.5.13 e PHP 8.4.28 com PostgreSQL 18.6, com 114 testes e 1.477 asserções em cada versão. A suíte inclui as regressões de expurgo de exportações, elegibilidade de revisão, recorte ENEM e simulação da importação. O PHP 8.4 usou uma imagem local existente e uma montagem de `vendor/` somente leitura. O Pest retornou código 0 e avisou que não conseguiu gravar seu cache de resultados. |
| PASS | `composer lint`, `composer types`, `composer validate --strict`, `composer check-platform-reqs`, `actionlint`, `docker compose config --quiet` e `sh -n docker/setup.sh`. |
| PASS | `npm audit` retornou zero avisos. |
| PASS | `npm run test:browser` no Chromium e `QUESTIONS_BROWSER=firefox npm run test:browser` no Firefox, ambos a 320 e 1.280 CSS px, com Axe nas telas cobertas pelo roteiro. |
| PASS após triagem | Gitleaks sem alertas no diff de código rastreado. A varredura do histórico retornou os mesmos quatro alertas já triados, correspondentes a checksums e a um trecho documental. [Triagem](AUDITORIA_DO_PROJETO.md#verificações-da-publicação-de-referência) |
| PASS na reprodução | Quatro testes temporários em PHP 8.5.13 com PostgreSQL 18.6 confirmaram os comportamentos descritos nos achados 2 a 5, com 23 asserções. |
| PASS | `python -m unittest discover -s tooling/tests`, com 126 verificações auxiliares e paridade PHP no mesmo contêiner. `git diff --check` e os links locais do relatório passaram. |
| NOT RUN | Testes de aplicação com as dependências candidatas instaladas. Direitos, qualidade pedagógica, revisão humana e inventário do acervo privado. Leitor de tela manual, dispositivo físico, carga de referência, restauração, deploy e verificações de HTTPS, e-mail, fila e monitoramento na infraestrutura de destino. |
