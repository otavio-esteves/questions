# 06 — Padrão de conteúdo e pipeline editorial

## Item canônico

Um item avalia um objetivo específico. Contrato de intercâmbio 1.1; campos obrigatórios no JSON Schema em `content/schema` e migração em `content/README.md`. Identidade externa UUID estável, revision inteiro incremental, tipo, idioma pt-BR no P0, enunciado Markdown restrito, objetivo e objective_key estável, change_kind, taxonomia, dificuldade editorial (easy/medium/hard), alternativas com IDs estáveis por revisão, uma correta, explicação geral e de cada alternativa, origem, direitos, fontes. `difficulty` é julgamento editorial, não medida psicométrica. `official_exam` exige banca/organizador, exame, ano, número e `locator` explícito, gabarito definitivo verificável, prova e permissão documentada; cargo opcional. `adapted` exige autorização ou base jurídica verificada; marcar adaptação e diferenças. `original` não pode ser apresentado como prova real.

## Qualidade

O editor, a revisão, a publicação e o importador verificam se os textos das alternativas são distintos após normalização Unicode, compactação de espaços e comparação sem distinguir maiúsculas e minúsculas. O formulário aponta a alternativa repetida. A revisão humana confere se alternativas com redações diferentes expressam a mesma resposta.

1. Enunciado autocontido, premissas claras, linguagem adequada ao público, uma resposta inequivocamente melhor; evitar truques, pistas pela extensão ou gramática, dupla negação, “todas as anteriores”, “nenhuma das anteriores”. Não randomizar opções cuja ordem é semântica; P0 preserva ordem editorial, sem embaralhamento até suporte explícito.
2. Distratores plausíveis, fundamentados em erros comuns; não ensinar falsidade sem correção. Explicação geral desenvolve raciocínio e alternativa a alternativa explica o erro/acerto específico, inclusive condições em que outra seria válida.
3. Matemática: unidades, precisão e convenções; resolver independentemente. Programação: linguagem/versão, código mínimo, saída e complexidade verificadas; snippets apenas texto, não execução web. Legislação: jurisdição, artigo, versão/data de vigência; nunca afirmar vigência sem fonte. Imagens: alt e licença próprios; não usar imagem como única alternativa a texto salvo acessibilidade equivalente.
4. Evitar discriminação e estereótipos, conteúdo sensível desnecessário, perguntas pessoais ou vazadas de entrevistas confidenciais. Não reproduzir textos de cursos pagos ou bancos concorrentes. Fonte não prova direito de redistribuição.

## Markdown seguro

CommonMark com subset de parágrafos, listas, ênfase, código, links HTTPS e fórmulas `$...$`/`$$...$$` fora de código. Bloquear HTML cru, iframes, JS, SVG arbitrário e imagens remotas automáticas; mídia em storage controlado e referenciada por chave. Sanitizar saída, KaTeX trust=false, limitar tamanho/complexidade. P0: enunciado <= 20k caracteres, explicação geral <= 30k, opção e explicação <= 5k, até 6 opções; uploads <= 5 MiB, PNG/JPEG/WebP, validar MIME real e dimensões <= 4096x4096. Não gerar HTML seguro por confiança no autor.

## Workflow

No fluxo com parecer, `draft -> in_review -> approved -> published`. Um item devolvido pode voltar a rascunho, e uma alteração invalida a aprovação. A publicação pela interface e pelos comandos exige aprovação independente da revisão fora dos ambientes `local` e `testing`. Nesses dois ambientes, o operador pode publicar diretamente um lote com direitos verificados. Com a configuração local autorizada, as questões oficiais com direitos pendentes entram no treino para avaliação pelo mantenedor. Esse recorte fica fora do Git e de distribuições públicas. A publicação fixa o conteúdo por hash e registra o responsável e a data.

Na prévia de desenvolvimento `APP_ENV=preview`, a decisão do mantenedor de 25/12/2026 autoriza a inclusão direta do acervo oficial identificado por `QUESTIONS_PREVIEW_AUTHORIZATION`. O operador autorizado usa o console com licença `permission-specific` e evidência correspondente à referência privada da autorização. O catálogo da prévia seleciona esse acervo. O fluxo com parecer continua obrigatório em produção. Para revisão posterior, o procedimento editorial usa nova versão e preserva a publicação anterior.

Na prévia, a leitura de uma sessão já iniciada verifica a autorização atual da revisão e das mídias com permissão específica. A troca do lote oculta o conteúdo anterior nas projeções de estudo e preserva o resultado original. A remoção da autorização desativa os simulados de visitante e exclui os itens com permissão específica do treino da prévia.

Cada nova versão substitui o ponteiro sem apagar a anterior. Anulação e retirada registram motivo, ator e data. Uma denúncia não altera o gabarito automaticamente. Priorize risco jurídico, privacidade ou gabarito incorreto, depois ambiguidade e apresentação.

## Produção assistida por IA (offline)

Planejar lote por objetivo → escolher fonte autorizada → escrever original ou extrair material permitido → validar JSON e referências → resolver independentemente (script/teste para itens objetivos quando possível) → detector de duplicidade exata e aproximação sinalizada → revisão humana → importar rascunho → aprovação e publicação. Não aceitar autoaprovação por outro modelo como revisão humana. Não inventar DOI, URL, banca ou artigo. Registrar proveniência, ferramentas/modelo se conhecidos e data; IA não é autora legal por presunção. Nenhum custo de geração por resposta do estudante.

## Importação

`php artisan questions:import {path} --dry-run --actor=<id>` valida sem gravar. Use `--publish` para inclusão direta com direitos verificados. Na instância local autorizada, a inclusão direta é o padrão e `--draft` guarda o lote em rascunho. P0 aceita arquivo JSON individual ou array de itens, limite inicial 1000 itens/arquivo e 20 MiB. Hash SHA-256 pelo perfil `questions-json-v1` de `content/README.md`, sobre todo documento de intercâmbio. Mesmo UUID, número e hash preservam a revisão existente. Hash diferente é conflito. A revisão seguinte exige número anterior + 1. A detecção de duplicatas sinaliza candidatos sem fundir IDs. A validação e a escrita são atômicas por arquivo. Referências de mídia devem existir no catálogo autorizado.

## Direitos e licenças

MIT para software (titular a confirmar); proposta CC BY 4.0 para conteúdo original autorizado, incluindo atribuição e aviso de alterações. Não colocar conteúdo de terceiros no repo aberto sem evidência de direito. A Lei 9.610/98 art. 8 exclui certos atos oficiais, mas não tratar automaticamente toda questão de concurso, texto-base, foto ou prova pública como livre. Licença desconhecida => bloqueia publicação; aceitar domínio público/licença aberta/permissão específica somente com registro verificável. Acesso público não equivale a licença. Remover material contestado de catálogo/cache e avaliar histórico conforme 05. Solicitar validação jurídica antes de coleções oficiais em escala. Documentação não é parecer jurídico.

## Checklist de publicação

- [ ] Questão válida e resolvida independentemente; exatamente uma correta.
- [ ] Explicações completas, objetivos e taxonomia coerentes.
- [ ] Referências conferidas, data/versão quando necessária.
- [ ] Direitos do item e mídias comprovados; atribuição exibida.
- [ ] Markdown seguro, matemática/código renderizados e alt adequado.
- [ ] Duplicatas verificadas; revisor humano independente registrado.
- [ ] Sem conteúdo pessoal indevido ou afirmação de prova oficial sem origem.

O schema é estrutural: unicidade de IDs de opções, existência da taxonomia, segurança de Markdown, direitos, validade de referências e coerência semântica de rótulos true/false (o contrato 1.1 exige truth_value distinto) precisam de validação de domínio adicional. Fora da instância local autorizada, `pending` impede a inclusão no treino. Os exemplos validam o contrato de intercâmbio.

## Correções e validação em camadas

O exemplo anterior confundia limite superior Big-O com limite assintótico justo: uma função logarítmica também pertence a O(n) e O(n²). O novo exemplo pede Θ e explicita custo constante de comparação/acesso. “Não há dois loops” não é prova de complexidade. Se conteúdo anterior já tiver sido publicado/importado, não sobrescrever histórico: ver migração de 1.0 em content/README.

Etapas: parse seguro com limite de bytes/profundidade e rejeição de chaves duplicadas → JSON Schema com format ativo → semântica/IDs → taxonomia/mídia existente e autorizada → identidade/sequência/hash → transação → drafts. Uma validação estrutural bem-sucedida não é publicação aprovada. `pending` permanece impeditivo.

Mídia Markdown usa `![descrição](asset:UUID)`; UUID declarado em media_ids, existente e autorizado. Alt é contextual por uso; imagens de solução exigem autorização de feedback. Sem URLs remotas automáticas. Upload deve ser decodificado/recodificado com orçamento de pixels/recursos, além de validar MIME/extensão/tamanho. Metadados privados são removidos.

KaTeX com limites maxExpand/maxSize e trust=false; escapar mensagens de erro. Não permitir SVG do autor, mas configurar sanitização compatível com MathML/SVG estritamente gerados pela biblioteca. Preview e publicação têm o mesmo pipeline. Testar delimitadores em código, moeda literal, fórmulas e morph repetido.

Revisão humana independente continua necessária. O checklist de aprovação referencia o hash; direitos são verificação operacional privada e não confiados a uma string no JSON. Não versionar contratos/evidências contendo PII no Git. Mostrar somente atribuição pública aprovada, nunca o campo privado evidence.

## Evidências do acervo de piloto

O responsável pelo acervo fecha o recorte e registra a quantidade de itens por objetivo e disciplina. Para cada item candidato, mantenha o registro privado de direitos com a identidade de quem pode autorizar, a origem, a licença, a atribuição e o local da evidência. Para cada imagem, confira separadamente a autorização, a atribuição, o vínculo e o texto alternativo no contexto. Use o estado de licença pendente até confirmar os documentos.

| Evidência | Registro de aceite |
|---|---|
| Inventário do piloto | questão, revisão e hash, objetivo, disciplina, cobertura divulgada |
| Direitos do item | responsável pela verificação, fonte/localizador, licença, atribuição e referência privada à autorização |
| Direitos e acesso da mídia | UUID do ativo, posição de uso, titular, autorização, licença, atribuição, alt no contexto e verificação da entrega |
| Parecer humano | identidade editorial independente, data, checklist, veredito e hash da revisão examinada |
| Publicação e retirada | referência ao evento, ator autorizado, estado visível no catálogo e verificação da mídia vinculada |

O administrador confere a presença das evidências antes de publicar. Se o item for alterado, o parecer acompanha o novo hash por uma nova revisão humana. As contas e os pareceres do laboratório servem aos testes do processo. [Política de revisão](../app/Actions/Editorial/ManageQuestionReview.php) · [Publicação](../app/Actions/Editorial/PublishQuestionRevision.php)
