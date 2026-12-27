<?php

namespace App\Editorial;

use App\Models\QuestionRevision;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class EditorialMedia
{
    public function __construct(private readonly EditorialMarkdown $markdown) {}

    public static function serializePublication(): void
    {
        // A retirada precisa descobrir todos os vínculos publicados antes de bloquear questões e imagens.
        DB::statement('select pg_advisory_xact_lock(135011101, 1)');
    }

    /** @param list<string> $ids */
    public static function lockAvailable(array $ids): bool
    {
        DB::table('media_assets')->whereIn('public_id', $ids)->orderBy('public_id')->lock('FOR SHARE')->get(['public_id']);

        return count(self::available($ids)) === count($ids);
    }

    /**
     * @param  list<string>  $prompt
     * @param  list<string>  $feedback
     * @param  list<string>  $reusable
     * @return array{prompt: list<string>, feedback: list<string>}
     */
    public function bindings(string $owner, array $prompt, array $feedback, array $reusable = []): array
    {
        $bindings = ['prompt' => [], 'feedback' => []];
        foreach (['prompt' => $prompt, 'feedback' => $feedback] as $scope => $fields) {
            foreach ($fields as $field) {
                foreach ($this->markdown->assetReferences($field) as $reference) {
                    if ($reference['id'] === '' || $reference['alt'] === '' || mb_strlen($reference['alt']) > 500) {
                        throw ValidationException::withMessages(['media' => __('Use uma chave de imagem válida e forneça uma descrição alternativa de até 500 caracteres.')]);
                    }
                    $bindings[$scope][$reference['id']] = $reference['id'];
                }
            }
            sort($bindings[$scope], SORT_STRING);
        }

        $idList = array_values(array_unique([...$bindings['prompt'], ...$bindings['feedback']]));
        if (count($idList) > 24) {
            throw ValidationException::withMessages(['media' => __('Uma revisão pode usar até 24 imagens.')]);
        }
        if ($idList !== [] && DB::table('media_assets')->whereIn('public_id', $idList)
            ->whereNotIn('public_id', DB::table('media_withdrawals')->select('asset_id'))
            ->where(fn ($query) => $query->where('owner_identity', $owner)->orWhereIn('public_id', $reusable))->count() !== count($idList)) {
            throw ValidationException::withMessages(['media' => __('Uma imagem está ausente ou pertence a outro autor.')]);
        }

        return $bindings;
    }

    /** @param array{prompt: list<string>, feedback: list<string>} $bindings
     * @return list<string>
     */
    public static function ids(array $bindings): array
    {
        return array_values(array_unique([...$bindings['prompt'], ...$bindings['feedback']]));
    }

    /** @param list<string> $ids
     * @return list<string>
     */
    public static function available(array $ids): array
    {
        return array_keys(self::details($ids));
    }

    /** @param list<string> $ids
     * @return array<string, array{width: int, height: int, attribution: string}>
     */
    public static function details(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $images = [];
        foreach (self::authorizedAssets()->whereIn('public_id', $ids)->orderBy('public_id')
            ->get(['public_id', 'width', 'height', 'attribution']) as $image) {
            $images[$image->public_id] = [
                'width' => $image->width, 'height' => $image->height, 'attribution' => $image->attribution,
            ];
        }

        return $images;
    }

    public static function authorizedAssets(): Builder
    {
        return DB::table('media_assets')
            ->when(! QuestionRevision::allowsLocalContent(), fn ($assets) => $assets->where('license_code', '<>', 'pending'))
            ->when(config('questions.public_preview'), fn ($assets) => $assets->where(fn ($policy) => $policy
                ->where('license_code', '<>', 'permission-specific')
                ->when(config('questions.preview_papers'), fn ($allowed) => $allowed->orWhere('rights_evidence', config('questions.preview_authorization')))))
            ->whereNotIn('public_id', DB::table('media_withdrawals')->select('asset_id'));
    }
}
