<?php

$enemPaper = 'https://download.inep.gov.br/enem/provas_e_gabaritos/2024_PV_impresso_D2_CD7.pdf';
$enemKey = 'https://download.inep.gov.br/enem/provas_e_gabaritos/2024_GB_impresso_D2_CD7.pdf';
$cpnuKey = 'https://conhecimento.fgv.br/sites/default/files/concursos/cpnu_gabarito_oficial_definitivo_retificado_21.11.2025.pdf';
$enadePaper = 'https://download.inep.gov.br/enade/provas_e_gabaritos/2021_PV_bacharelado_ciencia_computacao.pdf#page=41';
$enadeKey = 'https://download.inep.gov.br/enade/provas_e_gabaritos/2021_GB_bacharelado_ciencias_computacao.pdf';

return [
    'matematica' => [
        [
            'title' => 'ENEM 2024 · Matemática',
            'description' => 'Inep, segundo dia, caderno 7 (azul). Questões 136 a 180. Comece pela 139, sobre comparação de custos.',
            'url' => $enemPaper.'#page=17', 'key_url' => $enemKey,
        ],
    ],
    'ciencias-da-natureza' => [
        [
            'title' => 'ENEM 2024 · Ciências da natureza',
            'description' => 'Inep, segundo dia, caderno 7 (azul). Questões 91 a 135.',
            'url' => $enemPaper.'#page=2', 'key_url' => $enemKey,
        ],
    ],
    'raciocinio-logico' => [
        [
            'title' => 'CPNU 2025 · Raciocínio lógico',
            'description' => 'FGV, bloco 9 (Regulação), prova tipo 1. Comece pela questão 35, de probabilidade.',
            'url' => 'https://conhecimento.fgv.br/sites/default/files/concursos/b9901.pdf#page=11', 'key_url' => $cpnuKey,
        ],
    ],
    'lingua-portuguesa' => [
        [
            'title' => 'CPNU 2025 · Língua portuguesa',
            'description' => 'FGV, bloco 9 (Regulação), prova tipo 1. Comece pela questão 1, de interpretação de texto.',
            'url' => 'https://conhecimento.fgv.br/sites/default/files/concursos/b9901.pdf#page=3', 'key_url' => $cpnuKey,
        ],
    ],
    'informatica' => [
        [
            'title' => 'CPNU 2025 · Ciência, dados e tecnologia',
            'description' => 'FGV, bloco 3, prova tipo 1. Comece pela questão 69, sobre integração de dados por programa.',
            'url' => 'https://conhecimento.fgv.br/sites/default/files/concursos/b3301.pdf#page=21', 'key_url' => $cpnuKey,
        ],
    ],
    'resolucao-de-problemas' => [
        [
            'title' => 'ENADE 2021 · Ciência da computação',
            'description' => 'Inep, bacharelado. Questão 32, sobre desempenho do quicksort.',
            'url' => $enadePaper, 'key_url' => $enadeKey,
        ],
    ],
    'algoritmos' => [
        [
            'title' => 'Amazon · Preparação para avaliação técnica',
            'description' => 'Veja os tópicos que a Amazon orienta revisar para vagas de desenvolvimento, incluindo estruturas de dados e algoritmos.',
            'url' => 'https://www.amazon.jobs/content/en/how-we-hire/university/sde-oa',
        ],
        [
            'title' => 'ENADE 2021 · Ordenação em prova',
            'description' => 'Pratique com a questão 32 da prova de Ciência da Computação do Inep, sobre desempenho do quicksort.',
            'url' => $enadePaper, 'key_url' => $enadeKey,
        ],
    ],
    'entrevista-comportamental' => [
        [
            'title' => 'OPM · Como você lidou com uma pessoa em situação difícil?',
            'description' => 'Exemplo publicado de entrevista estruturada. Ao responder, explique o que você fez e qual foi o resultado.',
            'url' => 'https://www.opm.gov/policy-data-oversight/assessment-and-selection/examples/structured-interview-example.pdf',
        ],
        [
            'title' => 'GitLab · O que você busca na próxima vaga?',
            'description' => 'Pergunta publicada no guia de candidatura para a primeira conversa com recrutamento.',
            'url' => 'https://handbook.gitlab.com/handbook/hiring/candidate-faq/',
        ],
        [
            'title' => 'GitLab · Qual é sua experiência com uma habilidade exigida pela vaga?',
            'description' => 'Escolha uma habilidade da descrição da vaga e prepare um exemplo concreto de como você a usou.',
            'url' => 'https://handbook.gitlab.com/handbook/hiring/candidate-faq/',
        ],
    ],
    'pesquisa-com-usuarios' => [
        [
            'title' => 'GitLab · Estudo de caso em design de produto',
            'description' => 'Consulte as etapas públicas da entrevista e prepare um caso para explicar seu processo de pesquisa e como chegou às decisões de design.',
            'url' => 'https://handbook.gitlab.com/handbook/upstream-studios/product-design/hiring-product-designers/',
        ],
        [
            'title' => 'GOV.UK · Teste de usabilidade moderado',
            'description' => 'Guia de prática do governo britânico para preparar tarefas, conduzir sessões e observar como as pessoas usam um serviço.',
            'url' => 'https://www.gov.uk/service-manual/user-research/using-moderated-usability-testing',
        ],
    ],
    'acessibilidade' => [
        [
            'title' => 'GitLab · Critérios de design acessível',
            'description' => 'Consulte as responsabilidades e os conhecimentos de acessibilidade descritos para a função de design de produto.',
            'url' => 'https://handbook.gitlab.com/job-description-library/product/product-designer/',
        ],
        [
            'title' => 'DWP · Pesquisa com pessoas com deficiência',
            'description' => 'Orientação do governo britânico sobre recrutamento inclusivo e adaptação das sessões às necessidades de participantes.',
            'url' => 'https://accessibility-manual.dwp.gov.uk/guidance-for-your-job-role/user-researcher',
        ],
    ],
];
