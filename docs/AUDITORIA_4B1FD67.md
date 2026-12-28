# Auditoria do Questions em 27/12/2026

**Revisão** `4b1fd673ec59d0f142982f9c6f3e04867c1400ad` em `main`. A árvore estava limpa. Examinei o P0 com foco na seleção de provas, na continuidade do estudo, na autorização do conteúdo e na integridade do acervo. Usei duas instâncias descartáveis de PostgreSQL, com contas e questões fictícias. Na prévia, consultei páginas e apliquei filtros por HTTPS.

**Parecer.** Corrigir primeiro a falha nos filtros do ENEM. Ela bloqueia a página inteira e também atinge a configuração de simulados. O segundo achado exige duas abas do mesmo treino. A suíte regular passou nos dois PHP e nos dois navegadores. Os dois casos adicionais falharam. O beta público segue condicionado aos critérios do P0. [Backlog](14_BACKLOG_EXECUTAVEL.md) · [Checklist](16_CHECKLIST_DE_LANCAMENTO.md)

## 1. Alta · Um filtro válido do ENEM interrompe o catálogo e o simulado

**FAIL em FR01, FR08 e T01.** Na prévia, abra **Questões**, selecione **ENEM 2024**, **1º dia · Inglês** e, em **Refinar filtros**, escolha **Inglês** no campo **Assunto**. Deixe **Área** em **Todos**. Ao aplicar, Chromium e Firefox receberam HTTP 500. O acervo contém cinco questões nesse recorte. A mesma seleção com **Área** definida como **Linguagens** retornou HTTP 200 e as cinco questões.

| Consulta na prévia | Resultado |
|---|---|
| [ENEM 2024 com assunto Inglês](https://debian.tail2cf92e.ts.net/questions/questoes?exam=ENEM+2024&exam_day=1&language=ingles&topic=ingles) | 500 |
| [ENEM 2024 com disciplina Língua estrangeira](https://debian.tail2cf92e.ts.net/questions/questoes?exam=ENEM+2024&discipline=linguagens-lingua-estrangeira) | 500 |
| [ENEM 2024 com cargo Inglês](https://debian.tail2cf92e.ts.net/questions/questoes?exam=ENEM+2024&exam_day=1&language=ingles&role=Ingl%C3%AAs) | 500 |
| [Simulado com assunto Inglês](https://debian.tail2cf92e.ts.net/questions/simulados?exam=ENEM+2024&exam_day=1&language=ingles&topic=ingles) | 500 |
| [Mesmo assunto com área Linguagens](https://debian.tail2cf92e.ts.net/questions/questoes?exam=ENEM+2024&exam_day=1&language=ingles&topic=ingles&area=linguagens) | 200, cinco questões |
| [Assunto Inglês sem edição](https://debian.tail2cf92e.ts.net/questions/questoes?topic=ingles) | 200, 25 questões |

**Causa.** Quando falta a área, `dayChoices()` procura as áreas compatíveis com a disciplina, o assunto ou o cargo. O PostgreSQL devolve a expressão JSON sem alias sob o nome `?column?`. O Laravel procura a propriedade `taxonomy_snapshot->area->key` e lança `Undefined property: stdClass::$taxonomy_snapshot->area->key` quando encontra uma linha. No laboratório, o ENEM fictício de 2099 falhou com `topic=divisibilidade` e `discipline=aritmetica`. A consulta com assunto sem correspondência retornou 200. [Consulta](../app/Actions/Catalog/ListEligibleQuestions.php#L132) · [Catálogo](../app/Http/Controllers/Catalog/CatalogController.php#L51) · [Simulado](../app/Http/Controllers/Exam/ExamController.php#L88)

**Aceite.** Dar um alias explícito à expressão e ler esse campo. A consulta isolada com `as area_key` e `pluck('area_key')` devolveu `matematica` nos dois casos do laboratório. Cobrir a página de questões e a configuração de simulado com cada filtro isolado, resultados vazios e troca de dia ou idioma. Conferir o número de itens e a preservação dos filtros compatíveis. [Teste atual do ENEM](../tests/Feature/QuestionImportTest.php#L371)

## 2. Média · A aba do treino mostra uma questão e envia a posição anterior

**FAIL em FR03 e T03.** Em Chromium e Firefox a 390 × 844 px, iniciei um treino de dez itens e abri o mesmo endereço em duas abas do mesmo navegador.

1. Na aba A, respondi à questão 1 e avancei para a 2.
2. Na aba B, recarreguei a página, respondi à questão 2 e avancei para a 3.
3. Na aba A, usei **Questão anterior** uma vez e **Questão seguinte** duas vezes. A página mostrou a questão 3. O estado Livewire ainda tinha `position=2` e `readingPosition=null`.
4. Selecionei uma alternativa e usei **Enviar resposta**. O servidor retornou HTTP 409. A página pediu atualização. A seleção ficou marcada até recarregar. Após a atualização, precisei escolher novamente. O envio retornou 200.

O PostgreSQL registrou três tentativas em três itens distintos, uma na posição 3, em cada execução. A proteção contra gravação na posição errada funcionou. A falha está na sincronização da interface. `read()` atualiza a posição de leitura, mas `answer()` e `advance()` usam a posição anterior do componente. A Action exige que a posição enviada coincida com o cursor da sessão. [Leitura](../app/Livewire/PracticeSession.php#L97) · [Envio](../app/Livewire/PracticeSession.php#L171) · [Validação](../app/Actions/Practice/PracticeItem.php#L210)

**Aceite.** Ao alcançar o cursor vigente, sincronizar a posição e a intenção da questão. Preservar o rascunho quando a pessoa volta ao mesmo item e impedir que uma seleção anterior seja aplicada a outro. Testar as duas abas, o retorno ao mesmo item, o envio, o pulo e a repetição após perda de resposta. Manter a checagem do cursor e a unicidade da tentativa.

## Verificações

| Resultado | Evidência |
|---|---|
| PASS | `php artisan test --compact --no-ansi` em PHP 8.5.14 e 8.4.29, cada um com 159 testes e 2.223 asserções em PostgreSQL 18.7. A suíte inclui concorrência, autorização, revisão, privacidade e expiração. |
| PASS | `composer validate --strict`, `composer check-platform-reqs --lock` em PHP 8.4, `composer lint` em 179 arquivos e `composer types -- --no-progress`. Laravel 13.46.0, Livewire 4.4.12, Fortify 1.45.0, Pest 4.7.8, Pint 1.32.3 e Larastan 3.16.0. |
| PASS | `composer audit --locked` e `npm audit` retornaram zero avisos conhecidos. |
| PASS | `npm run build` com Node 24.24.0 e Vite 8.4.2. O manifesto e os cinco assets da compilação de `git archive HEAD` coincidiram com os arquivos da prévia e os cinco assets servidos por HTTPS. |
| PASS | `npm run test:browser` e `QUESTIONS_BROWSER=firefox npm run test:browser` com Playwright 1.58.2 a 320 e 1.280 px. Incluíram os estados de teclado, foco, reenvio e Axe previstos no roteiro. [Roteiro](../tests/Browser/study-smoke.mjs) |
| PASS | No laboratório, a resposta Livewire do envio omitiu o marcador “Alternativa correta”. A solicitação de explicação o exibiu. Ambas usaram `private, no-store`. Na prévia, as páginas de questões, provas e configuração de simulado retornaram 200 com CSP e `private, no-store` nos recortes de controle. |
| PASS | `sha256sum --check --quiet SHA256SUMS` em 687 arquivos. A leitura dos lotes confirmou 3.078 identidades, 3.729 pares únicos de questão e revisão, uma alternativa correta por revisão e 650 mídias referenciadas. As revisões atuais incluem 1.592 gabaritos e 1.486 comentários oficiais. [Acervo](../content/acervo/README.md) |
| FAIL | Os filtros do ENEM e o envio na segunda aba descritos acima. Os roteiros adicionais foram executados fora da árvore de trabalho. |

Os testes usaram dependências já instaladas. A primeira preparação da cópia deixou o diretório de views ausente e o Pint incluiu arquivos de backup fora do escopo. Recriei os diretórios e movi o backup para fora da cópia antes de repetir. O CSS da cópia parcial divergiu do publicado. O build da árvore versionada inteira reproduziu o arquivo da prévia. A rede isolada recusou a primeira conexão dos navegadores à prévia. Repeti a leitura HTTPS pela rede do host.

**NOT RUN** para CI remoto, instalação limpa das dependências, restauração integral, carga, entrega de e-mail, operações de escrita na prévia, leitor de tela, zoom nativo e dispositivos físicos. A conferência do acervo foi estrutural. A avaliação humana das questões, das descrições e dos direitos, a governança e os ensaios na infraestrutura de destino continuam pendentes. [Matriz de testes](10_TESTES_E_QUALIDADE.md) · [Critérios editoriais](06_PADRAO_DE_CONTEUDO.md)
