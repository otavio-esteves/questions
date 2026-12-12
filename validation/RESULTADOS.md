# Resultados executados — Questions v0.2

Data da revisão: 12/12/2026. Escopo: **contratos de conteúdo e funções de referência da especificação**. A aplicação Laravel não foi fornecida nem implementada neste pacote.

## Resumo

| Verificação | Resultado | Evidência |
|---|---|---|
| Suíte auxiliar Python | **PASS — 126 testes, zero falhas e zero skips** | `unittest.log`; última execução: 4,120 s |
| Metavalidação dos três JSON Schemas | PASS, dentro da suíte | question, question-batch e taxonomy, Draft 2020-12 |
| Exemplo de busca binária | PASS como rascunho | `busca-binaria-validation.json` |
| Exemplo certo/errado | PASS como rascunho | `certo-errado-validation.json` |
| Lote com os dois exemplos | PASS como rascunhos | `lote-validation.json` |
| Exemplo legado no contrato 1.1 | **Rejeitado como esperado**, exit code 1 | `legacy-rejection.json` |
| Canonicalização Python/PHP | PASS, cinco vetores fixos na suíte | `content/fixtures/canonical-vectors.json`, testes de contrato |
| Sintaxe do comparador PHP | PASS | `php-lint.log` |

Os testes incluem casos válidos e inválidos, formatos, identidade, taxonomia, limites, parsing estrito, idempotência de funções de referência, revisão simple-v1, fronteira de prazo, pontuação, métricas e ações manuais. Os vetores de serialização abrangem Unicode, caracteres de controle, U+2028/U+2029 e diferença entre objeto e array. Não se trata de teste de concorrência de banco ou de transporte HTTP.

Todos os relatórios dos exemplos têm **`publication_authorized: false`**. Direitos permanecem `pending`. Aprovar o contrato não comprova veracidade pedagógica, direito de publicação, validade das referências, sanitização Markdown ou segurança da aplicação. Nenhum exemplo foi publicado.

## Ambiente efetivamente usado

- Python 3.13.5.
- PHP 8.4.24 CLI, build de 31/07/2026, usado somente para comparação de hash/sintaxe.
- Dependências Python instaladas no ambiente, registradas em `tooling/requirements.txt`.
- Composer não disponível. A preferência documental por PHP 8.5 não foi testada nem significa que esse runtime tenha sido instalado.

A suíte usou o ambiente já disponível. **Não foi feita uma instalação limpa com pip**, nem foi comprovada a resolução de dependências PHP/JavaScript em outro ambiente.

## Comandos executados

Executados a partir da raiz `questions_v0.2/`:

```bash
python -m unittest discover -s tooling/tests -v > validation/unittest.log 2>&1
php -l tooling/canonical.php > validation/php-lint.log
python tooling/validate_content.py content/examples/busca-binaria.json > validation/busca-binaria-validation.json
python tooling/validate_content.py content/examples/certo-errado.json > validation/certo-errado-validation.json
python tooling/validate_content.py content/examples/lote.json > validation/lote-validation.json
python tooling/validate_content.py content/fixtures/legacy-busca-binaria.v1.0.json > validation/legacy-rejection.json
```

Os cinco primeiros comandos terminaram com exit code 0. O último terminou com 1, resultado esperado para demonstrar que o contrato novo não aceita silenciosamente o legado. Os logs foram preservados, não substituídos por resultados inventados.

## Não executado / não demonstrado

| Área | Status e motivo |
|---|---|
| Laravel, Livewire, Fortify, Composer/npm e build web | NOT RUN — aplicação/dependências não instaladas |
| Migrations, FKs, locks e disputas reais em PostgreSQL | NOT RUN — nenhuma aplicação/banco de integração implementado |
| Pint, PHPStan/Larastan, Pest, Playwright e axe da aplicação | NOT RUN — a suíte auxiliar não os substitui |
| Autorização, CSRF, IDOR, XSS, CSP, mídia e não vazamento em HTTP/Livewire | NOT RUN — regras especificadas, exigem implementação e testes reais |
| Fluxos completos de autenticação, e-mail, MFA, exportação e exclusão | NOT RUN |
| Benchmark, carga, backup/restore e deploy | NOT RUN |
| Auditoria jurídica, conformidade WCAG/LGPD/ECA Digital e revisão editorial independente | NÃO COMPROVADAS — decisões e verificações humanas pendentes |
| Validação experimental do algoritmo de aprendizagem | NÃO REALIZADA — simple-v1 continua hipótese de produto |

## Rastreabilidade

`ORIGINAIS_SHA256.json` identifica os 18 anexos de partida. `ALTERACOES.diff` compara cada original com sua versão revisada, incluindo os caminhos reorganizados. Arquivos novos aparecem na relação do pacote e são explicados em `docs/15_RELATORIO_DE_REVISAO.md`. `PACOTE_SHA256.json` lista os arquivos distribuídos e seus hashes, exceto o próprio manifesto.

**Conclusão:** os contratos e as funções auxiliares testadas são coerentes com seus casos de teste. M0–M7 continuam não implementados neste material; o primeiro passo no repositório é Q-001, seguido de Q-002. Não confundir verificação de especificação com aprovação de lançamento.
