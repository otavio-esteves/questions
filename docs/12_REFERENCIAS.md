# 12 — Referências e limites

Referências de partida preservadas; ver abaixo o escopo da nova consulta em 12/12/2026. Fontes primárias/revisões e documentação oficial. As decisões de escopo, limites de desempenho, intervalos de revisão e arquitetura são propostas de produto, não conclusões dos artigos.

## Pedagogia

- Yang, C.; Luo, L.; Vadillo, M. A.; Yu, R.; Shanks, D. R. (2021). Testing (quizzing) boosts classroom learning: A systematic and meta-analytic review. Psychological Bulletin, 147(4), 399–435. https://doi.org/10.1037/bul0000309 — https://pubmed.ncbi.nlm.nih.gov/33683913/
- Dunlosky, J. (2013). Strengthening the Student Toolbox: Study Strategies to Boost Learning. https://www.aft.org/ae/fall2013/dunlosky — síntese aplicada de técnicas de aprendizagem.
- Donoghue, G. M.; Hattie, J. A. C. (2021). A Meta-Analysis of Ten Learning Techniques. Frontiers in Education, 6, 581216. https://doi.org/10.3389/feduc.2021.581216
- Cepeda, N. J. et al. (2006). Distributed practice in verbal recall tasks: A review and quantitative synthesis. Psychological Bulletin, 132(3), 354–380. https://doi.org/10.1037/0033-2909.132.3.354
- Butler, A. C.; Roediger, H. L. (2008). Feedback enhances the positive effects and reduces the negative effects of multiple-choice testing. Memory & Cognition, 36(3), 604–616. https://doi.org/10.3758/mc.36.3.604
- Butler, A. C.; Karpicke, J. D.; Roediger, H. L. (2007). The effect of type and timing of feedback on learning from multiple-choice tests. J Exp Psychol Appl, 13(4), 273–281. https://doi.org/10.1037/1076-898X.13.4.273
- NBME. Item-Writing Guide (6ª edição): https://www.nbme.org/institutions/nbme-item-writing-guide/ — página de apresentação; guia completo não analisado neste pacote. Princípios de autoria em 06 são regras editoriais propostas, não transcrição do guia.

## Engenharia, acessibilidade e legislação

- Laravel 13 release notes: https://laravel.com/php/docs/releases — Laravel 13 lançado em 17/03/2026, PHP 8.3–8.6; verificar compatibilidade de dependências no setup.
- Livewire 4 installation: https://livewire.laravel.com/docs/4.x/installation — Alpine integrado.
- Livewire properties: https://livewire.laravel.com/docs/4.x/properties — tratar propriedades públicas como entrada não confiável.
- Livewire Locked: https://livewire.laravel.com/docs/4.x/attribute-locked — proteção adicional, não substitui autorização.
- Laravel Sanctum: https://laravel.com/php/docs/13.x/sanctum — autenticação por token de dispositivo.
- Android Developers, offline-first: https://developer.android.com/topic/architecture/data-layer/offline-first — persistência local, filas, sincronização.
- W3C, WCAG 2.2: https://www.w3.org/TR/WCAG22/ — alvo AA e critérios verificáveis.
- Lei 13.709/2018, LGPD (texto compilado): https://planalto.gov.br/ccivil_03/_ato2015-2018/2018/lei/l13709compilado.htm
- Lei 9.610/1998, direitos autorais: https://planalto.gov.br/ccivil_03/leis/l9610.htm

## Limitações

Não houve acesso a repositório de implementação Questions ou protótipo. Houve ambiente local para executar apenas os verificadores de especificação de tooling/. Não houve instalação/resolução de pacotes Laravel, teste de PostgreSQL/Livewire, benchmark ou auditoria de interface. Revisão científica inicial baseada nas fontes consultadas, não revisão sistemática própria; validar resultados com usuários. Política jurídica, nome comercial/domínio, titular de licenças, direitos de conteúdo e tratamento de menores requerem decisão/revisão antes de lançamento. Não publicar automaticamente conteúdo de exemplo. O pacote orienta desenvolvimento, não comprova conformidade WCAG/LGPD nem substitui parecer profissional.


## Verificações adicionais desta revisão

| Fonte | Endereço | Uso e limite |
|---|---|---|
| Laravel releases | https://laravel.com/php/docs/releases | Linha 13 e faixa PHP documentada; não prova compatibilidade de todos os pacotes |
| PHP — Supported Versions | https://www.php.net/supported-versions.php | 8.4: suporte ativo até 31/12/2026, segurança até 31/12/2028; 8.5: ativo até 31/12/2027. Preferência 8.5 é decisão de engenharia, não obrigação da fonte |
| PostgreSQL 17 — Date/Time | https://www.postgresql.org/docs/17/functions-datetime.html | now()/transaction_timestamp vs clock_timestamp; hora após locks para nosso contrato de prazo |
| Livewire 4 — Security | https://livewire.laravel.com/docs/4.x/security | Actions/propriedades não confiáveis, autorização; DTOs são decisão de implementação |
| Livewire 4 — CSP | https://livewire.laravel.com/docs/4.x/csp | Modo compatível com CSP; configuração deve ser testada no starter real |
| JSON Schema Draft 2020-12 validation | https://json-schema.org/draft/2020-12/json-schema-validation | format pode depender de suporte/configuração; ativar verificação e testar negativos |
| KaTeX — Security | https://katex.org/docs/security.html | trust/maxExpand/maxSize, cuidado com mensagens de erro, compatibilidade de sanitização com saída gerada |
| WCAG 2.2 | https://www.w3.org/TR/WCAG22/ | Alvo de requisitos; não houve auditoria de conformidade |
| ANPD — ECA Digital | https://www.gov.br/anpd/pt-br/assuntos/eca-digital | Vigência e orientações, incluindo Lei 15.211/2025 e Decreto 12.880/2026 |
| ANPD — guia de fornecedores | https://www.gov.br/anpd/pt-br/assuntos/noticias/anpd-publica-guia-que-esclarece-quem-deve-cumprir-e-quais-sao-as-responsabilidades-das-plataformas-na-protecao-de-criancas-e-adolescentes | Notícia oficial publicada em 28/10/2026; acesso provável e obrigações proporcionais. Consultada a notícia, não feita análise integral do PDF do guia |
| Lei 9.610/1998 | https://www.planalto.gov.br/ccivil_03/leis/l9610.htm | Texto oficial consultado; aplicação a acervo específico continua exigindo avaliação |

O registro bibliográfico/resumo de Yang foi reconferido em busca no PubMed (222 estudos; 48.478 participantes); a página direta apresentou verificação de navegador. Não foi refeito levantamento sistemático nem leitura integral de todos os artigos. As demais referências pedagógicas de partida foram preservadas como base declarada, não apresentadas como novas leituras integrais.

Corrigida a atribuição da tabela pedagógica para “Dunlosky (2013, síntese aplicada)”, pois o item realmente listado é de autor único, não o artigo coletivo de revisão. Não se trocou a fonte sem avisar.

A tentativa de reabrir o texto LGPD no Planalto retornou erro nesta revisão; a referência de partida foi preservada. Não se inferem mudanças legais a partir dessa indisponibilidade. Nenhuma configuração ou checklist constitui parecer jurídico.

A correção de Big-O/Θ é uma análise matemática do próprio exemplo: um limite superior não é necessariamente justo. A recorrência está no exemplo corrigido. Os demais detalhes novos (estados, geração, sequência, limites e backlog) são decisões propostas de projeto, não fatos atribuídos às fontes.
