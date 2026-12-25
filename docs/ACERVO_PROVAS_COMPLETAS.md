# Provas e simulados no Questions

A página [Provas e simulados](http://localhost:18080/provas) lista edições com questões liberadas no banco. **Montar simulado** abre a seleção da quantidade de itens e **Praticar questões** abre o catálogo da edição. Os dois fluxos apresentam os enunciados e as alternativas no Questions. O simulado mostra a pontuação e a revisão depois de finalizar. O treino libera a explicação após a resposta.

O texto das questões oficiais foi preparado a partir dos cadernos ou da transcrição preservada. A referência da banca fica vinculada ao item para consulta e o gabarito aparece na correção. A nota do simulado é a contagem de acertos nas questões válidas.

O catálogo de provas e as trilhas por edição usam questões de origem oficial. A OAB sugere 300 minutos para as 80 questões das edições 44 a 46 e para os 79 itens válidos da edição 47. A CNH sugere 30 questões em 60 minutos. A quantidade inicial respeita os itens disponíveis. É possível ajustar a quantidade ou deixar o tempo em branco.

## Edições no banco local

| Banco ou edição | Questões | Origem e recorte |
|---|---:|---|
| ENEM 2020, 2022 e 2023 | 171 | Seleções de 50, 63 e 58 questões das edições, respectivamente. [Inep · provas e gabaritos](https://www.gov.br/inep/pt-br/areas-de-atuacao/avaliacao-e-exames-educacionais/enem/provas-e-gabaritos) |
| 44º, 45º e 46º Exames de Ordem | 240 | Primeira fase, caderno branco tipo 1, com 80 questões de cada edição. [OAB · 44º](https://oab.fgv.br/home.aspx?key=647) · [OAB · 45º](https://oab.fgv.br/home.aspx?key=648) · [OAB · 46º](https://oab.fgv.br/NovoSec.aspx?codSec=5136&key=OR4zDmS%2FuHY%3D) |
| 47º Exame de Ordem | 79 | Primeira fase, caderno branco tipo 1, com os 79 itens válidos após a anulação da questão 47. [OAB · 47º](https://examedeordem.oab.org.br/EditaisProvas?NumeroExame=18197) |
| INSS 2022 | 109 | Aplicação de 27/11 para Técnico do Seguro Social. São 63 itens válidos de Conhecimentos Específicos e 46 de Conhecimentos Básicos. O recorte básico deixa de fora um item anulado e três dependentes de figuras. [Básicos](https://cdn.cebraspe.org.br/concursos/INSS_22/arquivos/GAB_DEFINITIVO_760_INSS_CB1_01.PDF) · [Específicos](https://cdn.cebraspe.org.br/concursos/INSS_22/arquivos/GAB_DEFINITIVO_760_INSS_001_01.PDF) |
| Banco Nacional de Questões da CNH | 117 | Seleção dos quatro módulos para treino e geração de simulados. [Biblioteca do Detran-RS](https://www.detran.rs.gov.br/) |
| Entrevistas | 56 | Cenários originais comentados em oito temas para desenvolvimento de software, design de produto e análise de dados. Entrada em **Estudar → Entrevista**. |

## Acesso e restauração

O acervo local tem 772 questões. Os lotes e suas taxonomias ficam no diretório privado ignorado pelo Git. A instância de desenvolvimento usa a autorização local do mantenedor. A prévia usa outro banco na mesma máquina e restringe o acesso às contas de demonstração habilitadas. O titular vê enunciados e correção dentro do aplicativo.

O importador da instância local fica em `storage/app/private/acervo-local/import.php`. Ele verifica a configuração local e o nome do banco, usa os validadores do contrato 1.1, preserva as identidades e só aplica uma mudança em modo `apply`. Os lotes aceitos são `provas`, `entrevistas`, `oab` e `inss`. Os textos com direitos pendentes permanecem fora de distribuições públicas. [Contrato de conteúdo](../content/README.md) · [Fluxo editorial](06_PADRAO_DE_CONTEUDO.md)
