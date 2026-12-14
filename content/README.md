# Conteúdo — contrato 1.1

O pacote documental é v0.2; o intercâmbio de questões é **1.1**. Os schemas usam Draft 2020-12. Registre os três `$id` URN localmente no validador, sem resolução remota. `question.schema.json` valida um item; `question-batch.schema.json` item ou array (1–1.000); `taxonomy.schema.json` valida o catálogo auxiliar.

## Executar verificações auxiliares

Da raiz do pacote, com Python 3.11+:

```bash
python -m venv .venv
# Ative a venv conforme seu sistema.
python -m pip install -r tooling/requirements.txt
python tooling/validate_content.py content/examples/busca-binaria.json
python tooling/validate_content.py content/examples/certo-errado.json
python tooling/validate_content.py content/examples/lote.json
python -m unittest discover -s tooling/tests -v
```

PHP 8.3+ é usado pelo teste opcional de paridade de hash. A suíte informa SKIP se não existir; não trata isso como PASS. Os comandos não importam banco nem publicam. Python é ferramenta auxiliar, não dependência do servidor Laravel.

Validação cobre estrutura, formatos, invariantes puras, taxonomia local e identidade dentro do lote. Não prova existência de URL, licença, revisão humana, sanitização, segurança do servidor ou invariantes de banco. O programa sempre informa `publication_authorized=false`.

`feedback_kind` é opcional para questões de prova oficial. Use `official_key` quando a fonte oferece somente o gabarito e `official_comment` quando há um comentário oficial sem análise individual das alternativas. Os dois formatos seguem os mesmos momentos de liberação da correção. Sem esse campo, a correção mostra a explicação completa.

## Mudanças incompatíveis de 1.0

| Mudança | Tratamento |
|---|---|
| schema_version=1.1 | não aceitar 1.0 silenciosamente |
| objective_key obrigatório | atribuir chave de objetivo já existente; não derivar equivalência de texto automaticamente |
| change_kind obrigatório | initial na revisão 1; editorial/substantive depois, com revisão humana |
| source.position → source.locator | verificar significado original: localizador vai em locator, cargo em role; sem renomeação cega |
| truth_value em true_false | um true e um false, independentemente do gabarito; single_choice não aceita o campo |
| UUID minúsculo canônico e slugs | validar/migrar explicitamente; não alterar IDs históricos à força |
| licença em registro explícito | seis classificações iniciais; novas exigem decisão e evolução do contrato, não string inventada |
| referência com URL exige accessed_on | data real de consulta; não inventar |
| pt-BR no contrato P0 | outros idiomas são evolução posterior |
| perfil de hash explícito | não comparar hashes antigos de algoritmo diferente como se fossem equivalentes |

O novo exemplo de busca binária tem **nova identidade de desenvolvimento e novos IDs de opções**. Não é migração automática da questão antiga. Se o exemplo 1.0 já entrou em um banco, preserve identidade/histórico e gere uma nova revisão da mesma questão após migração controlada; avalie anulação da versão ambígua. Não importe o novo exemplo como correção silenciosa. `fixtures/legacy-...` existe só para teste de rejeição do contrato antigo.

Taxonomia de exemplo não deve recriar/remover classificações de produção. As chaves são únicas por tipo/namespace; disciplina referencia área, tópico referencia disciplina, objetivo referencia tópico. Não mover hierarquia já publicada sem planejar snapshots/novas revisões.

## Perfil canônico `questions-json-v1`

Aplicável somente aos documentos aprovados estruturalmente deste contrato. Chaves são ASCII do schema; strings Unicode válidas preservadas sem normalizar NFC/NFD. Somente números inteiros JSON no intervalo seguro ±(2^53−1), sem float ou notação exponencial, mesmo 1.0/1e0. Rejeitar chave duplicada, surrogates isolados, NaN/Infinity, BOM e profundidade >32; arquivo ≤20 MiB.

Ordenar recursivamente chaves de objetos por bytes ASCII; manter ordem dos arrays. Serializar JSON compacto UTF-8, sem BOM/newline final. Não escapar barras nem Unicode; escapar aspas, barra invertida e controles segundo JSON (escapes curtos para backspace/tab/newline/formfeed/carriage return, demais como `\u00xx`). Boolean/null permanecem JSON. Não incluir espaço depois de vírgula/dois-pontos.

SHA-256 sobre esses bytes; inclui todos campos do documento, inclusive id/revision/proveniência. Campos hash/status operacionais não são aceitos no payload. Não é canonicalizador genérico RFC 8785. PHP usa objetos (stdClass) para preservar objeto vazio versus array; flags JSON_UNESCAPED_UNICODE, JSON_UNESCAPED_SLASHES, JSON_UNESCAPED_LINE_TERMINATORS e JSON_THROW_ON_ERROR. Strings são preservadas byte a byte após parsing válido; vetores verificam Unicode/escapes.

`tooling/canonical.php` é comparador de referência de hash **depois de parse validado**; não é parser seguro de importação e não detecta chaves duplicadas do JSON cru por conta própria. O importador PHP real deve rejeitá-las antes de perder essa informação.

## Validação e importação real a implementar

Parse/limites → schema com format ativo → semântica → relações/mídia/autorização → sequência/hash → plano → transação. O CLI auxiliar faz apenas o trecho independente de banco. Não busca URLs nem lê assets remotos; qualquer mídia exige catálogo autorizado real e continua pendente nesta ferramenta.

UUID+revision repetido no mesmo lote é erro (mesmo payload), para não esconder duplicação. Reimportação contra banco de payload idêntico é no-op se não houve edição local; payload diferente ou draft modificado é conflito. Sequência no banco: começa em 1, depois max+1. Um lote pode conter revisões contíguas validadas, processadas por questão/revisão; rollback do arquivo inteiro se houver falha.

Schema não aprova conteúdo: os dois exemplos têm rights.license=pending, precisam de revisão humana e confirmação de direitos. O checklist operacional de publicação fica em 06/13, nunca no JSON importado.
