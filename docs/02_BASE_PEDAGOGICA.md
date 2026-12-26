# 02 — Base pedagógica

## Evidências e decisões

| Evidência | Aplicação | Limitação |
|---|---|---|
| Yang et al. (2021), meta-análise de 222 estudos / 48.478 estudantes, efeito médio g=0,499 | recuperação ativa antes de feedback; questões frequentes de baixo risco | efeito médio não garante resultado individual ou transferência a todo público |
| Dunlosky (2013, síntese aplicada); Donoghue e Hattie (2021) | prática de testes e distribuição temporal prioritárias | eficácia varia por tarefa, conteúdo e desenho |
| Cepeda et al. (2006), síntese de espaçamento | revisões em dias distintos, intervalos ajustáveis | não determina calendário universal |
| Butler e Roediger (2008); Butler et al. (2007) | feedback corretivo, prevenção da memorização de distratores | timing ideal depende do contexto |

Referências completas em 12. Regras abaixo são escolhas de engenharia informadas pela literatura, não algoritmos clinicamente/experimentalmente validados para Questions.

## Modos

**Treino:** escolher filtros, responder sem ver gabarito, receber o resultado textual e consultar a explicação da resposta sob demanda ou no resultado final. Sem cronômetro obrigatório. Permitir indicar confiança (P1), nunca obrigar texto explicativo. Botão “não sei” em P0 registra tentativa sem escolha, incorreta para revisão e separada nas métricas. Pular sem responder não gera tentativa nem erro. A explicação da questão pulada fica disponível ao concluir o treino. Oferecer questão diferente do mesmo objetivo antes de repetir a mesma. Se não houver outra, explicitar indisponibilidade.

**Simulado:** lista e ordem congeladas, navegar/alterar resposta até finalizar, marcar para rever, tempo opcional; sem feedback até finalizar/expirar. Pontuação simples: acertos / total de itens válidos (inclui em branco); sem penalidade. Questão anulada após início é excluída do denominador quando resultado é apresentado como corrigido, sem modificar o resultado histórico. Exibir original e nota corrigida quando aplicável. Se todos anulados, nota indisponível. Resultados mostram acertos, erros, brancos e questões invalidadas separadamente. Não declarar equivalência a prova oficial.

**Revisão:** uma ficha por usuário e questão estável, ligada à geração pedagógica atual. Algoritmo `simple-v1`, intervalos `[1,3,7,14,30,60]`, em períodos de 24 horas UTC; a interface usa o fuso escolhido. São escolhas de produto a validar, não um calendário comprovado especificamente para Questions.

| Evento elegível | Efeito |
|---|---|
| Primeira resposta certa ou errada | estágio 0; due = effective_at + 24h |
| Erro ou “não sei”, inclusive antecipado | estágio 0; due = effective_at + 24h |
| Acerto devido (`effective_at >= due_at`) | stage = min(stage+1,5); due = effective_at + intervalo do novo estágio |
| Acerto antecipado | preservar estágio e vencimento |
| Branco, inválido, evento duplicado | não alterar agenda |
| Ficha suspensa | registrar processamento sem alterar nem reativar a ficha |
| Resultado de geração pedagógica anterior | manter histórico, sem promover/resetar a geração atual |

`effective_at` é a aceitação de treino/revisão ou finalização de simulado. Nunca usar hora do cliente ou a hora atual de um job de reconstrução. Eventos têm sequência por usuário e são aplicados com lock, na transação da tentativa/finalização, uma vez por tentativa.

Primeira publicação define geração 1. Mudança substantiva aumenta `learning_generation`; editorial conserva. A decisão é revisada por humano e vinculada ao hash. Enunciado/opções/gabarito/objetivo/taxonomia avaliativa alterados presumem mudança substantiva; ajuste somente de apresentação exige comparação para admitir editorial.

Na nova geração, uma ficha existente normaliza para estágio 0 e `due_at=min(due_anterior, published_at+24h)`, preservando suspensão. Não criar ficha de quem nunca estudou. A consulta da fila considera esse reset mesmo antes do job; job e leitura precisam concordar. Tentativa pinada em geração anterior não altera a ficha nova. Revisões anteriores válidas continuam avaliáveis, mas não transferem automaticamente progresso.

“Remover da fila” no P0 significa suspender. Reativar conserva agenda normalizada; vencida aparece imediatamente. Fila ordenada por vencimento e ID, lote padrão 10, sem obrigação de zerar diariamente. Anulação/retirada exige reconstrução determinística dos derivados a partir de eventos elegíveis e ações manuais, não decremento improvisado de estágio. Regras completas em 13.

## Explicações

Uma resposta precisa ensinar: conclusão, raciocínio passo a passo quando útil, justificativa de cada alternativa, erro conceitual frequente e referências verificáveis. A linguagem deve respeitar o nível do estudante; explicar termos antes de depender deles. Distratores são plausíveis e incorretos sob as premissas. Não usar “porque é a correta” como justificativa. Separar o que é regra geral, hipótese ou exceção. Conteúdos mutáveis (legislação, tecnologia) precisam de data e versão.

## Métricas de aprendizagem

Histórico bruto inclui todas as tentativas. O indicador chama-se **primeira tentativa respondida registrada**, não primeira exposição: selecionar a primeira tentativa finalizada, válida e não branca por questão estável em todo o histórico e só depois aplicar o filtro de período. Ver/pular ou estudar fora da aplicação não é exposição mensurada. Brancos de simulado não são erros de treino nem alimentam revisão; 'não sei' explícito no treino conta como incorreto. Métrica por assunto exibe denominador e período; abaixo de 5 itens distintos exibir amostra pequena. Desempenho não é diagnóstico nem certificação. Avaliar em piloto com itens não vistos e retenção tardia, não somente repetição de questão idêntica. Ajustes no algoritmo exigem ADR e testes.

## Fórmulas e caderno de erros

Simulado: `total=correct+incorrect+blank+invalid`; `valid_total=total-invalid`; `score=correct/valid_total` ou null se zero. Brancos entram no denominador do simulado; “não sei” é incorreta no treino. Arredondar só na apresentação. Exemplo: 6 acertos, 2 erros, 2 brancos = 60%; invalidar um erro produz resultado corrigido 6/9 = 66,67%, com resultado original preservado.

Taxa geral de respostas = correct/(correct+incorrect), excluindo brancos e inválidas, identificados separadamente. Usar taxonomia da revisão respondida e período `[início,fim)` convertido do fuso do usuário para UTC. Nenhum denominador significa “sem dados”, não 0%.

Ao desativar o acervo local, os indicadores excluem as tentativas de revisões com licença pendente antes de selecionar a primeira resposta por questão. A agenda e o caderno de erros aplicam o mesmo critério à revisão respondida. A reativação autorizada volta a incluir essas tentativas nos cálculos. A reconstrução conserva as decisões manuais de suspensão e reativação.

Erro reabre/incrementa entrada da geração atual; acerto posterior resolve; resolução manual tem evento próprio. Anulação e reconstrução devem preservar ações manuais e suspensão. Não misturar contagens de gerações diferentes como lacuna atual; histórico antigo continua consultável conforme direitos.
