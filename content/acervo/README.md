# Acervo de provas do Questions

Este diretório reúne 3.078 questões de 15 entradas, com gabaritos, fontes, atribuições e 650 imagens. Os 11 lotes iniciais e as 227 revisões em texto somam 3.305 revisões. Para consultar a versão atual, use o maior valor de `revision` de cada `id`. A alternativa correta tem `is_correct: true`.

| Provas | Lotes iniciais | Questões |
|---|---|---:|
| CNH | `cnh1.json`, `cnh2.json` | 1.486 |
| ENEM | `enem2020.json`, `enem2022.json`, `enem2023.json`, `enem2024.json`, `enem2025.json` | 917 |
| OAB | `oab.json` | 319 |
| CPNU | `cpnu.json` | 156 |
| INSS | `inss.json` | 112 |
| Caraguatatuba | `transito.json` | 88 |

As revisões seguintes estão em `texto-v2.json`, `texto-v2-complemento.json` e `texto-v2-formatacao.json`. Os arquivos `*-tax.json` descrevem as classificações e os objetivos de cada lote. Os arquivos `*-media.json` associam cada UUID à atribuição da imagem em `media/<UUID>.png`. O arquivo `order.json` registra a ordem do segundo caderno das provas de Caraguatatuba.

## Verificação

Execute na raiz do repositório para conferir os 684 arquivos de dados.

```sh
(cd content/acervo && sha256sum --check --quiet SHA256SUMS)
```

Os lotes seguem o [contrato de conteúdo 1.1](../README.md). O campo `rights` da cópia pública altera os hashes de importação. Para restaurar um banco que já contém a edição local ou a da prévia, use os [lotes próprios desse ambiente](../../docs/ACERVO_PROVAS_COMPLETAS.md). O importador rejeita um mesmo par de identidade e revisão com hash diferente.

## Escopo da publicação

O mantenedor determinou a publicação das questões, dos gabaritos e das imagens no repositório público `otavio-esteves/questions` em 26/12/2026 e assumiu a responsabilidade pelas autorizações. O valor `permission-specific` registra essa decisão para esta cópia. A licença MIT cobre o software. Os direitos de cada questão e imagem seguem as respectivas fontes e atribuições. A publicação no GitHub não concede licença geral de reutilização.
