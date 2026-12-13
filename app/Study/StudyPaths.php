<?php

namespace App\Study;

/**
 * @phpstan-type Activity array{title: string, filter: array{area?: string, topic?: string}}
 * @phpstan-type Profession array{title: string, activities: array<string, Activity>}
 * @phpstan-type Goal array{title: string, description: string, activities?: array<string, Activity>, professions?: array<string, Profession>}
 */
final class StudyPaths
{
    /** @return array<string, Goal> */
    public static function goals(): array
    {
        return [
            'enem' => [
                'title' => 'ENEM', 'description' => 'Simulados por área',
                'activities' => [
                    'matematica' => ['title' => 'Matemática', 'filter' => ['area' => 'matematica']],
                    'ciencias-da-natureza' => ['title' => 'Ciências da natureza', 'filter' => ['area' => 'ciencias-da-natureza']],
                ],
            ],
            'concurso-x' => [
                'title' => 'Concurso X', 'description' => 'Raciocínio lógico e português',
                'activities' => [
                    'raciocinio-logico' => ['title' => 'Raciocínio lógico', 'filter' => ['topic' => 'raciocinio-logico']],
                    'lingua-portuguesa' => ['title' => 'Língua portuguesa', 'filter' => ['area' => 'lingua-portuguesa']],
                ],
            ],
            'concurso-y' => [
                'title' => 'Concurso Y', 'description' => 'Informática e problemas práticos',
                'activities' => [
                    'informatica' => ['title' => 'Informática', 'filter' => ['area' => 'computacao']],
                    'resolucao-de-problemas' => ['title' => 'Resolução de problemas', 'filter' => ['topic' => 'resolucao-de-problemas']],
                ],
            ],
            'entrevista' => [
                'title' => 'Entrevista', 'description' => 'Treino por profissão e tema',
                'professions' => [
                    'desenvolvimento-de-software' => [
                        'title' => 'Desenvolvimento de software',
                        'activities' => [
                            'algoritmos' => ['title' => 'Algoritmos', 'filter' => ['topic' => 'busca-binaria']],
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

    /** @param array<string, mixed> $input */
    public static function title(array $input): ?string
    {
        $selected = self::activity($input);

        return $selected === null ? null : __($selected['group']).' · '.__($selected['activity']['title']);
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
