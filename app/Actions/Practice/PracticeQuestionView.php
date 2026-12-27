<?php

namespace App\Actions\Practice;

use App\Actions\Catalog\ListEligibleQuestions;
use App\Editorial\EditorialMedia;
use App\Models\Option;
use App\Models\QuestionRevision;

final class PracticeQuestionView
{
    /** @return array{type: string, stem: string, topic: string, revision: int, attribution: string, prompt_media: list<string>, prompt_images: array<string, array{width:int, height:int, attribution:string}>, prompt_credits: list<string>, feedback_kind: string, reference_locator?: string, edition?: string, paper_locator?: string} */
    public static function prompt(QuestionRevision $revision, int $paperType = 1): array
    {
        $images = EditorialMedia::details($revision->media_bindings['prompt'] ?? []);
        $source = $revision->origin === 'official_exam' ? $revision->import_metadata?->source : null;
        $locator = $source->locator ?? null;
        $edition = $source->exam ?? null;
        $paper = [];
        if ($paperType === 2 && is_string($edition) && is_string($source->number ?? null) && ctype_digit($source->number)) {
            $number = ListEligibleQuestions::typeTwoNumber($edition, (int) $source->number);
            if ($number !== null) {
                $paper['paper_locator'] = __('Caderno tipo 2 · Questão :number', ['number' => $number]);
                $locator ??= __('Tipo 1, questão :number', ['number' => $source->number]);
            }
        }

        return [
            'type' => $revision->type, 'stem' => $revision->stem_md,
            'topic' => $revision->taxonomy_snapshot['topic']['label'], 'revision' => $revision->revision_no,
            'attribution' => $revision->attribution ?? '',
            'prompt_media' => array_keys($images), 'prompt_credits' => array_column($images, 'attribution'),
            'prompt_images' => $images,
            'feedback_kind' => $revision->feedbackKind(),
        ] + $paper + (is_string($locator) ? ['reference_locator' => $locator] : [])
            + (is_string($edition) ? ['edition' => $edition] : []);
    }

    /** @return list<array{id: string, text: string}> */
    public static function options(QuestionRevision $revision): array
    {
        return array_values($revision->options()->get(['public_id', 'text_md'])
            ->map(fn (Option $option): array => ['id' => $option->public_id, 'text' => $option->text_md])->all());
    }

    /** @return array{selected: ?string, feedback_media: list<string>, feedback_images: array<string, array{width:int, height:int, attribution:string}>, feedback_credits: list<string>, explanation: string, reference_title: string, reference_locator: string, official_key_url?: string, options: list<array{id: string, text: string, correct: bool, explanation: string}>} */
    public static function feedback(QuestionRevision $revision, int|string|null $selected): array
    {
        $options = $revision->options()->get(['id', 'public_id', 'text_md', 'is_correct', 'explanation_md']);
        $images = EditorialMedia::details($revision->media_bindings['feedback'] ?? []);
        $keyUrl = $revision->import_metadata?->source->official_key_url ?? null;

        return [
            'selected' => is_int($selected) ? $options->firstWhere('id', $selected)?->public_id : $selected,
            'feedback_media' => array_keys($images), 'feedback_credits' => array_column($images, 'attribution'),
            'feedback_images' => $images,
            'explanation' => $revision->explanation_md, 'reference_title' => $revision->reference_title,
            'reference_locator' => $revision->reference_locator,
            'options' => array_values($options->map(fn (Option $option): array => [
                'id' => $option->public_id, 'text' => $option->text_md,
                'correct' => $option->is_correct, 'explanation' => $option->explanation_md,
            ])->all()),
        ] + ($revision->feedbackKind() === 'official_key' && is_string($keyUrl) && str_starts_with($keyUrl, 'https://')
            ? ['official_key_url' => $keyUrl] : []);
    }
}
