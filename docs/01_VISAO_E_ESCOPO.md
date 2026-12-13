# 01 — Visão e escopo

## Propósito

Questions permite aprender respondendo questões, entendendo alternativas e revisitando lacunas. Êxito não equivale a tempo de tela: a pessoa deve compreender e transferir conhecimento. Conteúdo e funções educacionais centrais são gratuitos. O código usa a licença MIT. A proposta para material original é CC BY 4.0 mediante autorização do titular de cada item. Os direitos de terceiros precisam ser verificados. [Licença do código](../LICENSE)

## Públicos e casos de uso

- Concurseiro: filtrar banca, ano, cargo, assunto; treinar e simular provas.
- Estudante: praticar disciplinas, compreender erros, usar matemática e imagens.
- Candidato a emprego: revisar conceitos e situações profissionais; inicialmente por questões objetivas.
- Autor/revisor: criar, revisar, versionar e corrigir conteúdo com fontes.
- Visitante: consultar catálogo e treinar sem conta; conta opcional para histórico persistente, simulados e revisões.

A mesma modelagem atende ENEM, vestibulares, certificações, concursos, graduação e conhecimentos gerais. Não prometer questões oficiais ou cobertura de áreas que não tenham conteúdo validado.

## Escopo

**P0:** web responsiva pt-BR; catálogo e filtros; questões de resposta única (inclusive certo/errado como duas opções); treino com feedback por alternativa; contas e histórico; favoritos e caderno de erros; simulado personalizado de pontuação simples; revisão espaçada simples; administração com workflow editorial, importação validada, denúncia; acessibilidade, privacidade, segurança, backup e CI.

**P1:** contribuição pública moderada, agrupamento de questões por texto-base, múltiplas respostas, discursivas e rubricas, notas de corte específicas, relatórios avançados, importação em massa com interface, pesquisa textual refinada, localização e PWA instalável se útil.

**P2:** Android Kotlin/Compose; API pública completa e offline, conteúdo sincronizado; entrevistas abertas/programação executável (sandbox separado se aprovado); adaptação avançada e integrações. API não é pré-requisito para o MVP, mas domínio reutilizável é.

## Primeiro conteúdo

Proposta: começar com lógica/programação e matemática elementar, incluindo alguns itens demonstrativos de língua portuguesa. Meta editorial de piloto: 100 itens originais revisados, pelo menos 30 em cada uma das duas primeiras disciplinas, antes de anunciar cobertura ampla. Meta não bloqueia implementação local. Sem banco oficial na primeira entrega. Se não houver revisão humana suficiente, publicar menos com escopo explícito ou adiar abertura pública.

## Métricas

Medir taxa de respostas válidas, erros por tema, desempenho na primeira tentativa, revisões concluídas e acertos em itens distintos após intervalo; também abandono de sessão e relatórios de problemas. Não medir domínio com número bruto de respostas. Sem ranking global, streak punitivo, publicidade ou notificações compulsivas. Dados agregados minimizados; nenhuma telemetria externa por padrão. Metas pedagógicas quantitativas dependem de piloto e validação.

## Etapas de validação e limites da promessa

M0–M2 devem produzir um ciclo local utilizável antes de relatórios sofisticados. Um laboratório local usa fixtures identificadas e dados descartáveis. Um piloto com pessoas reais, mesmo privado, já exige controles aplicáveis de privacidade, segurança e direitos. Beta público depende de M0–M5 e do checklist de 16.

Desenvolvimento solo não equivale a revisão editorial independente: o lançamento continua dependendo de outro humano revisor. Não contornar essa exigência com segunda conta própria ou outro modelo. A cobertura do acervo deve ser comunicada honestamente; 100 itens é meta de cobertura, não prova de qualidade nem requisito para começar código.

Métricas de aprendizagem devem distinguir repetição do mesmo item, primeira tentativa respondida e desempenho em itens diferentes. Registrar decisões novas em ADR; não ampliar o produto para cursos, rede social, pagamentos ou geração online de questões no P0.
