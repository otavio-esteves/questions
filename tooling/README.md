# Verificadores auxiliares, não a aplicação

Os comandos estão em `content/README.md`. Dependências Python fixadas conforme o ambiente efetivamente testado, sem necessidade de rede durante a execução dos testes já instalados. Não se instalou nem testou um ambiente novo com pip neste trabalho; a reprodução em outra máquina requer instalar as dependências.

| Arquivo | Função / limite |
|---|---|
| validate_content.py | Parse limitado, JSON Schema com formatos ativos, regras locais, taxonomia e hash. Não é importador Laravel, sanitizador Markdown ou gate de direitos. |
| reference_rules.py | Funções puras de agenda simple-v1, normalização de geração, score/deadline, primeira tentativa, caderno de erros e allowlist ilustrativa. Não implementa toda reconstrução de revisão, transações ou Policy. |
| canonical.php | Comparação de serialização/hash após JSON validado. Não detecta chaves duplicadas do JSON cru; não usar como parser de importação. |
| tests/ | Casos estruturais, negativos, vetor por vetor e propriedades simples; integração com CLI local e PHP de hash. Nenhum teste de servidor Laravel/PostgreSQL/navegador. |

Para código Laravel, portar os vetores sem chamar Python em runtime. As regras da aplicação continuam em docs 02/05/06/13. A função de projeção é um exemplo de allowlist, não uma barreira de segurança completa: renderização, contexto de mídia, autoria de conteúdo e autorização são testes da aplicação.

Fixtures `official_contract_only` são artificiais e usam example.invalid; sua aceitação demonstra somente formato. O legado 1.0 deve falhar. Exemplo com licença pending pode passar como draft e nunca é autorizado para publicar.
