<?php

namespace App\Study;

use App\Actions\Catalog\ListEligibleQuestions;
use Illuminate\Support\Str;

/**
 * @phpstan-type Activity array{title: string, filter: array{area?: string, topic?: string, exam?: string, exam_series?: string}, exam_count?: int, exam_duration?: int}
 * @phpstan-type Profession array{title: string, activities: array<string, Activity>}
 * @phpstan-type Goal array{title: string, description: string, activities?: array<string, Activity>, professions?: array<string, Profession>}
 * @phpstan-type Source array{title: string, description: string, url: string, key_url?: string}
 */
final class StudyPaths
{
    /** @return list<Source> */
    public static function sources(string $activity): array
    {
        /** @var array<string, list<Source>> $sources */
        $sources = config('study_sources');

        return $sources[$activity] ?? [];
    }

    /** @return array<string, Goal> */
    public static function goals(): array
    {
        return [
            'enem' => [
                'title' => 'ENEM', 'description' => 'Questões por área e por edição',
                'activities' => [
                    'matematica' => ['title' => 'Matemática', 'filter' => ['area' => 'matematica', 'exam_series' => 'enem']],
                    'ciencias-da-natureza' => ['title' => 'Ciências da natureza', 'filter' => ['area' => 'ciencias-da-natureza', 'exam_series' => 'enem']],
                    'linguagens' => ['title' => 'Linguagens', 'filter' => ['area' => 'linguagens', 'exam_series' => 'enem']],
                    'ciencias-humanas' => ['title' => 'Ciências humanas', 'filter' => ['area' => 'ciencias-humanas', 'exam_series' => 'enem']],
                    'enem-2025' => ['title' => 'ENEM 2025', 'filter' => ['exam' => 'ENEM 2025']],
                    'enem-2024' => ['title' => 'ENEM 2024', 'filter' => ['exam' => 'ENEM 2024']],
                    'enem-2023' => ['title' => 'ENEM 2023', 'filter' => ['exam' => 'ENEM 2023']],
                    'enem-2022' => ['title' => 'ENEM 2022', 'filter' => ['exam' => 'ENEM 2022']],
                    'enem-2020' => ['title' => 'ENEM 2020', 'filter' => ['exam' => 'ENEM 2020']],
                ],
            ],
            'oab' => [
                'title' => 'OAB', 'description' => 'Provas da 1ª fase do Exame de Ordem',
                'activities' => [
                    '47-exame' => ['title' => '47º Exame de Ordem', 'filter' => ['exam' => '47º Exame de Ordem Unificado'], 'exam_count' => 79, 'exam_duration' => 300],
                    '46-exame' => ['title' => '46º Exame de Ordem', 'filter' => ['exam' => '46º Exame de Ordem Unificado'], 'exam_count' => 80, 'exam_duration' => 300],
                    '45-exame' => ['title' => '45º Exame de Ordem', 'filter' => ['exam' => '45º Exame de Ordem Unificado'], 'exam_count' => 80, 'exam_duration' => 300],
                    '44-exame' => ['title' => '44º Exame de Ordem', 'filter' => ['exam' => '44º Exame de Ordem Unificado'], 'exam_count' => 80, 'exam_duration' => 300],
                ],
            ],
            'cnh' => [
                'title' => 'CNH', 'description' => 'Prova teórica de habilitação',
                'activities' => [
                    'prova-teorica' => ['title' => 'Prova teórica da CNH', 'filter' => ['exam' => ListEligibleQuestions::CNH_BANK], 'exam_count' => 30, 'exam_duration' => 60],
                    'sinalizacao' => ['title' => 'Placas, cores e caminhos', 'filter' => ['topic' => 'sinalizacao-e-circulacao']],
                    'direcao-segura' => ['title' => 'Na direção da segurança', 'filter' => ['topic' => 'na-direcao-da-seguranca']],
                    'convivencia' => ['title' => 'Escolhas e consequências', 'filter' => ['topic' => 'escolhas-e-consequencias']],
                    'cuidados' => ['title' => 'Cuidar, agir e preservar', 'filter' => ['topic' => 'cuidar-agir-e-preservar']],
                ],
            ],
            'concurso-x' => [
                'title' => 'Concursos públicos', 'description' => 'CPNU, INSS, Caraguatatuba e assuntos',
                'activities' => [
                    'cpnu-3' => ['title' => 'CPNU 2025 · Ciência, dados e tecnologia', 'filter' => ['exam' => 'CPNU 2025 · Bloco 3 · Ciência, dados e tecnologia'], 'exam_count' => 89, 'exam_duration' => 300],
                    'cpnu-9' => ['title' => 'CPNU 2025 · Regulação', 'filter' => ['exam' => 'CPNU 2025 · Bloco 9 · Regulação'], 'exam_count' => 67, 'exam_duration' => 210],
                    'agente-de-transito' => ['title' => 'Agente de Fiscalização de Trânsito · Caraguatatuba 2024', 'filter' => ['exam' => ListEligibleQuestions::AGENTE_TRANSITO], 'exam_count' => 48, 'exam_duration' => 180],
                    'motorista' => ['title' => 'Motorista II · Caraguatatuba 2024', 'filter' => ['exam' => ListEligibleQuestions::MOTORISTA], 'exam_count' => 40, 'exam_duration' => 180],
                    'inss-2022' => ['title' => ListEligibleQuestions::INSS_2022, 'filter' => ['exam' => ListEligibleQuestions::INSS_2022], 'exam_count' => 112, 'exam_duration' => 210],
                    'raciocinio-logico' => ['title' => 'Raciocínio lógico', 'filter' => ['topic' => 'raciocinio-logico']],
                    'lingua-portuguesa' => ['title' => 'Língua portuguesa', 'filter' => ['area' => 'lingua-portuguesa']],
                ],
            ],
            'concurso-y' => [
                'title' => 'Informática e problemas práticos', 'description' => 'Preparação para concursos',
                'activities' => [
                    'informatica' => ['title' => 'Informática', 'filter' => ['area' => 'computacao']],
                    'resolucao-de-problemas' => ['title' => 'Resolução de problemas', 'filter' => ['topic' => 'resolucao-de-problemas']],
                ],
            ],
            'entrevista' => [
                'title' => 'Entrevista', 'description' => 'Perguntas e fontes públicas por profissão',
                'professions' => [
                    'desenvolvimento-de-software' => [
                        'title' => 'Desenvolvimento de software',
                        'activities' => [
                            'algoritmos' => ['title' => 'Algoritmos', 'filter' => ['topic' => 'busca-binaria']],
                            'estruturas-de-dados' => ['title' => 'Estruturas de dados', 'filter' => ['topic' => 'estruturas-de-dados']],
                            'testes-e-depuracao' => ['title' => 'Testes e depuração', 'filter' => ['topic' => 'testes-e-depuracao']],
                            'entrevista-comportamental' => ['title' => 'Entrevista comportamental', 'filter' => ['topic' => 'entrevista-comportamental']],
                        ],
                    ],
                    'design-de-produto' => [
                        'title' => 'Design de produto',
                        'activities' => [
                            'pesquisa-com-usuarios' => ['title' => 'Pesquisa com usuários', 'filter' => ['topic' => 'pesquisa-com-usuarios']],
                            'acessibilidade' => ['title' => 'Acessibilidade', 'filter' => ['topic' => 'acessibilidade']],
                        ],
                    ],
                    'analise-de-dados' => [
                        'title' => 'Análise de dados',
                        'activities' => [
                            'sql' => ['title' => 'SQL', 'filter' => ['topic' => 'sql']],
                            'analise-de-metricas' => ['title' => 'Análise de métricas', 'filter' => ['topic' => 'analise-de-metricas']],
                        ],
                    ],
                ],
            ],
        ];
    }

    /** @param array<string, mixed> $input
     * @return array{objetivo?: string, profissao?: string, atividade?: string}
     */
    public static function context(array $input): array
    {
        $goalId = $input['objetivo'] ?? null;
        if ($goalId === 'cnh' && in_array($input['atividade'] ?? null, ['motorista', 'agente-de-transito'], true)) {
            $goalId = 'concurso-x';
        }
        if (! is_string($goalId) || ! isset(self::goals()[$goalId])) {
            return [];
        }

        $goal = self::goals()[$goalId];
        $context = ['objetivo' => $goalId];
        $activities = $goal['activities'] ?? [];
        $professionId = $input['profissao'] ?? null;
        if (is_string($professionId) && isset($goal['professions'][$professionId])) {
            $context['profissao'] = $professionId;
            $activities = $goal['professions'][$professionId]['activities'];
        }
        $activityId = $input['atividade'] ?? null;
        if (is_string($activityId) && isset($activities[$activityId])) {
            $context['atividade'] = $activityId;
        }

        return $context;
    }

    /** @return Activity|null */
    public static function examPreset(string $edition): ?array
    {
        foreach (self::goals() as $goal) {
            foreach ($goal['activities'] ?? [] as $activity) {
                if (($activity['filter']['exam'] ?? null) === $edition) {
                    return $activity;
                }
            }
        }

        return null;
    }

    /** @param array<string, mixed> $input */
    public static function title(array $input): ?string
    {
        $selected = self::activity($input);

        return $selected === null ? null : __($selected['group']).' · '.__($selected['activity']['title']);
    }

    /** @param array<string, mixed> $filters */
    public static function scopeTitle(array $filters): ?string
    {
        $path = self::activity($filters);
        $title = $filters['exam'] ?? null;
        if ($path !== null && ! isset($filters['exam']) && ! array_diff_assoc($path['activity']['filter'], $filters)) {
            $title = self::title($filters);
        }
        $subject = $filters['topic'] ?? $filters['discipline'] ?? $filters['area'] ?? null;
        if ($subject !== null && ($title === null || isset($filters['exam']))) {
            $title = $title === null ? Str::headline($subject) : $title.' · '.Str::headline($subject);
        }
        if ($title === null && ($filters['exam_series'] ?? null) === 'enem') {
            return __('ENEM · Todas as edições');
        }

        return $title;
    }

    /** @param array<string, mixed> $input
     * @return array<string, string|int>
     */
    public static function navigation(array $input): array
    {
        $activity = self::activity($input);
        $context = $activity['context'] ?? [];
        $original = $activity['activity']['filter']['exam'] ?? null;
        if ($original !== null && $original !== ($input['exam'] ?? null)) {
            $context = [];
        }
        if (isset($input['exam']) && in_array($input['edition_identity'] ?? null, [1, '1'], true)) {
            $context['edition_identity'] = 1;
        }

        return $context;
    }

    /** @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function selection(array $input): array
    {
        // No catálogo, a trilha identifica a origem. Os filtros atuais definem a seleção.
        if (isset($input['catalog_page'])) {
            return $input;
        }

        return (self::activity($input)['activity']['filter'] ?? []) + $input;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{context: array{objetivo?: string, profissao?: string, atividade?: string}, group: string, activity: Activity}|null
     */
    public static function activity(array $input): ?array
    {
        $context = self::context($input);
        if (! isset($context['objetivo'], $context['atividade'])) {
            return null;
        }
        $goal = self::goals()[$context['objetivo']];
        $group = isset($context['profissao']) ? ($goal['professions'][$context['profissao']] ?? null) : $goal;
        $activity = $group['activities'][$context['atividade']] ?? null;

        return $activity === null || $group === null ? null : ['context' => $context, 'group' => $group['title'], 'activity' => $activity];
    }

    /** @param array<string, mixed> $input */
    public static function back(array $input, string $default = 'study.selection'): string
    {
        $context = self::context($input);
        $anchor = isset($context['atividade']) ? '#choice-'.$context['atividade'] : '';
        unset($context['atividade']);

        return $context === [] ? route($default) : route('study.selection', $context).$anchor;
    }
}
