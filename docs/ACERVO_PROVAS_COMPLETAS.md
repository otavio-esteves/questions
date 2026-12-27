# Provas e simulados no Questions

O Questions tem **3.078 questões oficiais em 15 entradas**. Na [prévia pública](https://debian.tail2cf92e.ts.net/questions/provas), o visitante escolhe a edição e, quando aplicável, o dia, o idioma ou o caderno. Em **Montar simulado**, pode ajustar quantidade e tempo e ver a correção no final. O treino oferece correção imediata. **Ver questões** abre o [catálogo](https://debian.tail2cf92e.ts.net/questions/questoes), com filtros de prova, área, banca e cargo e acesso por número nas provas numeradas.

Na [instância local](http://localhost:18080/provas), o simulado exige conta verificada. A prévia pública usa sessões temporárias de visitante e a autorização específica do mantenedor para o acervo de desenvolvimento.

A correção informa a alternativa certa, o localizador e a fonte. A CNH inclui comentários oficiais. Para as provas com gabarito, o link da banca aparece após solicitar a correção ou concluir o simulado. A pontuação é a contagem de acertos entre os itens válidos. As provas com conteúdo visual trazem os recortes do caderno e permitem ampliar a imagem.

## ENEM

As cinco edições incluem os dois dias da aplicação regular, nos cadernos azuis 1 e 7. O banco soma **917 questões objetivas** porque inclui as duas línguas estrangeiras. No primeiro dia, escolha inglês ou espanhol. Cada opção inclui as cinco questões da língua escolhida e os 85 itens comuns. O segundo dia exclui os itens anulados pelo Inep. O tempo sugerido é de 330 e 300 minutos, respectivamente. A redação fica fora do treino objetivo. [Provas e gabaritos do Inep](https://www.gov.br/inep/pt-br/areas-de-atuacao/avaliacao-e-exames-educacionais/enem/provas-e-gabaritos)

| Edição | Banco | 1º dia | 2º dia | Anuladas |
|---|---:|---:|---:|---|
| 2020 | 183 | 90 | 88 | 135, 157 |
| 2022 | 184 | 90 | 89 | 157 |
| 2023 | 184 | 90 | 89 | 164 |
| 2024 | 184 | 90 | 89 | 129 |
| 2025 | 182 | 90 | 87 | 123, 132, 174 |

## OAB, CNH e concursos

| Banco ou edição | Questões | Cobertura |
|---|---:|---|
| 44º, 45º e 46º Exames de Ordem | 240 | Primeira fase, caderno branco tipo 1, 80 questões por edição. [44º](https://www.oab.org.br/noticia/63314/divulgado-o-gabarito-preliminar-da-1-fase-do-44-exame-de-ordem-unificado) · [45º](https://www.oab.org.br/noticia/63747/confira-o-gabarito-preliminar-da-prova-objetiva-do-45-eou) · [46º](https://oab.fgv.br/NovoSec.aspx?codSec=5136&key=OR4zDmS%2FuHY%3D) |
| 47º Exame de Ordem | 79 | Primeira fase, tipo 1, com a questão 47 anulada. Os quatro simulados da OAB sugerem 300 minutos. [OAB](https://examedeordem.oab.org.br/EditaisProvas?NumeroExame=18197) |
| CNH | 1.486 | Banco Nacional de Questões v1.0, quatro módulos. A seleção elimina 11 enunciados repetidos e três itens com referência visual insuficiente. Cada simulado sorteia 30 questões em 60 minutos, com sete ou oito por módulo. [Biblioteca do Detran-RS](https://biblioteca.detran.rs.gov.br/cgi-bin/koha/opac-detail.pl?biblionumber=1861) |
| CPNU 2025 | 156 | Bloco 3, Ciência, dados e tecnologia, 89 questões. Bloco 9, Regulação, 67. Tipo 1, com as questões 51 e 38 anuladas nos respectivos blocos. [FGV](https://conhecimento.fgv.br/cpnu2) |
| INSS 2022 | 112 | Técnico do Seguro Social, 49 itens básicos e 63 específicos, inclusive os itens com figuras. Excluídos 49, 54, 65, 68, 72, 74, 104 e 106. [Básicos](https://cdn.cebraspe.org.br/concursos/INSS_22/arquivos/GAB_DEFINITIVO_760_INSS_CB1_01.PDF) · [Específicos](https://cdn.cebraspe.org.br/concursos/INSS_22/arquivos/GAB_DEFINITIVO_760_INSS_001_01.PDF) |
| Caraguatatuba 2024 | 88 | Motorista II, 40 questões. Agente de Fiscalização de Trânsito, 48, após anulação da 12 e da 40 no tipo 1. Ambos têm os cadernos tipo 1 e tipo 2. [FGV](https://conhecimento.fgv.br/concursos/prefcaraguatatuba/1) |

A ordem do tipo 2 é uma permutação das questões do tipo 1. O simulado grava a ordem escolhida e a correção mantém a referência ao caderno usado na importação. Treinos, histórico e revisão usam uma identidade por questão.

## Acesso e restauração

A [cópia versionada do acervo](../content/acervo/README.md) reúne os 11 lotes originais, as revisões em texto e de acessibilidade, os gabaritos, as taxonomias, a ordem dos cadernos e as 650 imagens referenciadas. A publicação segue a instrução do mantenedor de 26/12/2026, que assumiu a responsabilidade pelas autorizações. A cópia pública usa `permission-specific` e registra essa decisão em `rights.evidence`. Os hashes abaixo correspondem aos arquivos locais.

Os lotes, imagens, fontes e manifesto SHA-256 ficam em `storage/app/private/acervo-local`, ignorado pelo Git. A instância local usa `QUESTIONS_LOCAL_CONTENT=true` no banco `questions_dev` com as revisões originais de licença pendente. Em 25/12/2026, o mantenedor autorizou a distribuição e a inclusão direta na prévia pública de desenvolvimento. A prévia usa seu próprio banco e registra a autorização como `permission-specific`, com referência privada ao inventário das questões e imagens autorizadas. A declaração do mantenedor é a base registrada para essa distribuição. A prévia tem zero pareceres para esse acervo.

Para verificar o acervo nesta máquina, execute o comando abaixo. O modo `check` valida e reverte a transação. O modo `apply` aplica o lote no banco local autorizado. Cada lote inclui sua taxonomia e as mídias referenciadas. O importador verifica a identidade e os hashes já registrados.

```sh
docker compose exec -T php php storage/app/private/acervo-local/import.php check enem2024
```

Os lotes são `cnh1`, `cnh2`, `oab`, `cpnu`, `inss`, `transito`, `enem2020`, `enem2022`, `enem2023`, `enem2024` e `enem2025`. Para restaurar em uma instância local vazia, preserve o diretório privado e a configuração, aplique as migrations e execute `apply` para cada lote. A reimportação recupera o acervo. A restauração de contas, tentativas e retiradas exige o backup do banco e os registros de recuperação. [Contrato de conteúdo](../content/README.md) · [Procedimento de recuperação](09_SEGURANCA_PRIVACIDADE_OPERACAO.md)

## Revisões em texto

Em 25/12/2026, a instância local e a prévia pública passaram a usar 227 revisões em texto, 215 do ENEM e 12 de trânsito. Cada banco mantém as 3.078 identidades. Os 424 enunciados que ainda usam recortes incluem questões com figuras, fórmulas e casos pendentes de conferência. As versões originais permanecem disponíveis para as sessões e tentativas vinculadas a elas.

Na prévia pública, os lotes privados de `release-text-20261225/content` registram a autorização específica da prévia. O arquivo `revisions.json` associa as revisões ao inventário original e `expected.json` registra os hashes conferidos. Para reproduzir a atualização na cópia da prévia com as revisões originais, monte esse diretório em `/release` e execute `php /release/update.php check`, `php /release/update.php apply` e `php /release/update.php verify` no ambiente de console autorizado.

Na restauração local, depois dos lotes originais, valide e importe os três arquivos privados `texto-v2.json`, `texto-v2-complemento.json` e `texto-v2-formatacao.json`. Substitua `ID_DO_OPERADOR` pelo identificador do operador autorizado na instância de destino. Repita o comando para cada arquivo e retire `--dry-run` após a validação.

```sh
docker compose exec -T php php artisan questions:import storage/app/private/acervo-local/texto-v2.json --actor=ID_DO_OPERADOR --dry-run
```

| Lote | Questões | SHA-256 |
|---|---:|---|
| `texto-v2.json` | 206 | `468d694c644a1d647d1d89533305cb5c7b76c15bf3c0eb254362ddb10d5458b4` |
| `texto-v2-complemento.json` | 14 | `1cd90af97c76290ebe0f818358c68e5da284a0cf0c8fa7104a64e824683fc0bc` |
| `texto-v2-formatacao.json` | 7 | `7d8ce1e47793904948a8da79d556b05bd7bd5710abaefc0bfdd07cd8e1c45a34` |

Em 26/12/2026, o lote `acessibilidade-v2.json` acrescentou 24 revisões ao acervo local, à cópia versionada e à prévia pública. São 23 enunciados em texto e a questão 91 do ENEM 2024 com texto e descrição da figura. A versão local conserva os direitos pendentes, o lote público registra a autorização do repositório e a prévia usa sua própria autorização. Cada ambiente tem 3.078 questões e 3.329 revisões do acervo. [Restauração do laboratório](../content/acervo/README.md#restauração-em-laboratório)

O lote local tem SHA-256 `aff3bc75ec65f287e34740508984abacbb4543c6009096b3aff81c5105382d87`. Para restaurá-lo, use o comando de importação acima com o nome desse lote depois dos anteriores.

## Revisões de acessibilidade de 27/12/2026

As 401 questões que continham imagens em 26/12 incluem a questão 91 do ENEM 2024, revisada naquele dia. Para as outras 400, preparei dois lotes com transcrições e descrições visuais com assistência de IA. Na restauração local, importe os arquivos abaixo na ordem indicada depois de `acessibilidade-v2.json`, usando o mesmo procedimento de simulação e aplicação.

| Lote local | Questões | SHA-256 |
|---|---:|---|
| `acessibilidade-v2-complemento.json` | 290 | `99b34747397ea7eba925914551892357b5b8ea401839d8b66eebacedab2c675d` |
| `acessibilidade-v2-figuras.json` | 110 | `75378db0bb37862023ec162daa46a31e3a766b5b29820fcde5a91d3d08a30aae` |

O primeiro lote cobre as descrições com 450 caracteres. O segundo cobre as outras 90 questões do ENEM, 15 de Caraguatatuba, três do INSS e duas do CPNU. As alternativas visuais de 127 questões ganharam texto. Os gabaritos e a ordem das opções foram conferidos com as revisões anteriores.

A instância local e a cópia versionada têm 3.078 questões e 3.729 revisões. As versões atuais de 247 questões usam 246 imagens distintas. As demais imagens continuam vinculadas às revisões históricas. As descrições de gráficos, diagramas, fórmulas e alternativas visuais aguardam conferência humana. Os dois lotes estão disponíveis para avaliação local.
