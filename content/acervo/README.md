# Acervo de provas do Questions

Este diretório reúne 3.078 questões de 15 entradas, com gabaritos, fontes, atribuições e 650 imagens. Os 11 lotes iniciais, as 227 revisões em texto e as 424 revisões de acessibilidade somam 3.729 revisões. Para consultar a versão atual, use o maior valor de `revision` de cada `id`. A alternativa correta tem `is_correct: true`.

| Provas | Lotes iniciais | Questões |
|---|---|---:|
| CNH | `cnh1.json`, `cnh2.json` | 1.486 |
| ENEM | `enem2020.json`, `enem2022.json`, `enem2023.json`, `enem2024.json`, `enem2025.json` | 917 |
| OAB | `oab.json` | 319 |
| CPNU | `cpnu.json` | 156 |
| INSS | `inss.json` | 112 |
| Caraguatatuba | `transito.json` | 88 |

Depois dos lotes iniciais, a restauração aplica `texto-v2.json`, `texto-v2-complemento.json`, `texto-v2-formatacao.json`, `acessibilidade-v2.json`, `acessibilidade-v2-complemento.json` e `acessibilidade-v2-figuras.json`. Os dois últimos lotes incluem 400 revisões com transcrições e descrições visuais preparadas com assistência de IA. As 127 questões que apresentavam alternativas apenas em imagens agora têm as opções em texto. A revisão humana das descrições está pendente.

As revisões atuais de 247 questões usam 246 imagens distintas. Os arquivos `*-tax.json` descrevem as classificações e os objetivos de cada lote. Os arquivos `*-media.json` associam cada UUID à atribuição da imagem em `media/<UUID>.png`. O arquivo `order.json` registra a ordem do segundo caderno das provas de Caraguatatuba.

## Verificação

Execute na raiz do repositório para conferir os 687 arquivos de dados.

```sh
(cd content/acervo && sha256sum --check --quiet SHA256SUMS)
```

Os lotes seguem o [contrato de conteúdo 1.1](../README.md). O campo `rights` da cópia pública altera os hashes de importação. Para restaurar um banco que já contém a edição local ou a da prévia, use os [lotes próprios desse ambiente](../../docs/ACERVO_PROVAS_COMPLETAS.md). O importador rejeita um mesmo par de identidade e revisão com hash diferente.

## Restauração em laboratório

Com o ambiente Docker configurado, use um banco de teste descartável novo. O comando confere o manifesto e a ordem dos cadernos, prepara a taxonomia, recodifica os PNGs com os UUIDs originais e importa as revisões em sequência. A verificação padrão reverte a transação. O parâmetro `--apply` grava o acervo. A repetição deve informar 3.729 registros `sem_mudanca`.

```sh
docker compose run --rm php-test php artisan migrate
docker compose run --rm php-test php artisan db:seed --class=EditorialLaboratorySeeder
docker compose exec -T db-test psql -U questions_test -d questions_test -Atc "select id from users where role = 'admin' and email = 'admin@editorial.example.test'"
docker compose run --rm php-test php artisan questions:restore-archive --actor=3
docker compose run --rm php-test php artisan questions:restore-archive --actor=3 --apply
```

Substitua `3` pelo ID retornado. O comando exige `APP_ENV=testing`, a conexão isolada e um administrador verificado. A comprovação de direitos e a revisão humana permanecem etapas editoriais.

## Escopo da publicação

O mantenedor determinou a publicação das questões, dos gabaritos e das imagens no repositório público `otavio-esteves/questions` em 26/12/2026 e assumiu a responsabilidade pelas autorizações. O valor `permission-specific` registra essa decisão para esta cópia. A licença MIT cobre o software. Os direitos de cada questão e imagem seguem as respectivas fontes e atribuições. A publicação no GitHub não concede licença geral de reutilização.
