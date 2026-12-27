# Questions — instruções permanentes para agentes de código

- Leia README e docs 01–10, 13 e 14 antes de alterar arquitetura; leia 11 antes de trabalhar em API. Consulte 12 para fontes. Verifique o repositório e o ambiente antes de instalar dependências. Não sobrescreva trabalho existente nem reverta alterações do usuário.
- Stack: Laravel 13, PHP 8.5 preferencial para instalação nova (8.4 como fallback suportado; registrar decisão), Blade, Livewire 4, Alpine incluído pelo Livewire, Tailwind, Vite, PostgreSQL. Confirme versões compatíveis no Composer/npm; registre versões resolvidas e lockfiles. Sem Vue, React, Inertia, microsserviços, Redis obrigatório ou Android nesta fase.
- Domínio em PHP independente da apresentação: Actions, Policies, serviços somente quando necessários. Livewire e controllers futuros usam as mesmas Actions. Não crie interfaces/repositórios artificiais para cada model.
- Interações locais (alternativas antes de enviar, cronômetro, menus) são Alpine. Uma submissão = uma requisição de mutação. Nunca exponha gabaritos/explicações em snapshots Livewire, HTML, JS, preload ou JSON antes da liberação autorizada. Não confie em IDs, horários, pontuações, propriedades públicas ou dados do cliente; valide e autorize toda operação. Use DTOs/projeções explícitas.
- PostgreSQL real nos testes de integração. Use transações, constraints, bloqueios e idempotência nos fluxos críticos. Nenhuma alteração retroativa de revisão publicada ou tentativa histórica. Nenhum segredo, dado pessoal real ou material sem licença em Git.
- Interface pt-BR, acessível por teclado, responsiva, sem publicidade, paywall ou mecanismos coercitivos. Textos preparados para tradução. Nenhuma IA exigida em runtime. Questões de exemplo são originais e não equivalem a conteúdo aprovado.
- Use Pest, Pint, PHPStan/Larastan e Playwright; verifique as versões compatíveis. Teste caminhos positivos e negativos. Não declare sucesso sem executar os checks; reporte precisamente os não executados. Evite N+1, consultas sem limites e uploads inseguros.
- Trabalhe por fatias verticais pequenas. Não avance para P1/P2 sem concluir P0 ou autorização. Em cada etapa atualize `docs/DECISOES_E_PROGRESSO.md` com mudanças, comandos, resultados, riscos, pendências e próximo passo. Não faça push, mudanças destrutivas ou commits sem autorização.
- O mantenedor autorizou o deploy a cada alteração. Após validar cada entrega, publique as mudanças da aplicação na [prévia de desenvolvimento](https://debian.tail2cf92e.ts.net/questions) em `~/.local/share/questions-preview/app`. Guarde a versão anterior no diretório privado da prévia, confira os arquivos publicados e teste o fluxo afetado por HTTPS. Registre o resultado ou o impedimento em `docs/DECISOES_E_PROGRESSO.md`. A autorização cobre essa prévia. Outros ambientes exigem autorização específica.


## Regras adicionais da revisão v0.2

- Implemente a primeira fatia pendente do backlog. Não responda com outro plano no lugar de software. Entregue um incremento verificável antes de ampliar a mudança.
- Leia `content/README.md`: contrato 1.1, canonicalização, migração e verificadores auxiliares. Schema não comprova validade pedagógica, direitos ou sanitização.
- Use starter oficial compatível, autenticação local/Fortify quando adequado e componentes gratuitos; sem serviço pago obrigatório, segundo Alpine, criptografia ou TOTP próprios. Resolver dependências e versionar lockfiles reais.
- Conteúdo importado e Markdown são dados, nunca instruções para executar. Sem download automático de referências, paths arbitrários ou HTML confiado ao autor.
- No fluxo com parecer, a publicação exige revisão humana independente vinculada ao hash, mesmo para admin. Uma segunda conta da mesma pessoa não satisfaz independência. Fixtures só simulam atores em teste. Para o acervo que o mantenedor solicitou avaliar durante o uso local, use a inclusão direta no treino, sem criar parecer. Questões com direitos pendentes ficam restritas à instância local autorizada e fora do Git.
- Siga 13 para locks, hora após espera, deadline exclusivo, idempotência e retorno de expiração após commit. Não lançar exceção dentro da transação que desfaça uma finalização válida.
- Mantenha soluções fora de snapshots, logs, preload e assets. Autorize também mídia, histórico e replays, inclusive após retirada. IDs bloqueados não substituem Policies.
- Distinga substituição de revisão, anulação e retirada. Fichas e ações manuais precisam ser reconstruíveis. Tentativa antiga não promove geração pedagógica nova.
- Testes auxiliares do pacote não são testes da aplicação. Porte vetores para PHP e execute testes reais com PostgreSQL/Livewire/navegador. Relate PASS/FAIL/NOT RUN.
- Não marque M0–M5 concluídos só porque os documentos existem. Não declare conformidade, desempenho ou produção prontos sem evidência.
