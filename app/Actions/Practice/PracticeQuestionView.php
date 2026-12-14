<?php

namespace App\Actions\Practice;

use App\Editorial\EditorialMedia;
use App\Models\Option;
use App\Models\QuestionRevision;

final class PracticeQuestionView
{
    /** @return array{type: string, stem: string, topic: string, revision: int, prompt_media: list<string>, feedback_kind: string, reference_locator?: string} */
    public static function prompt(QuestionRevision $revision): array
    {
        return [
            'type' => $revision->type, 'stem' => $revision->stem_md,
            'topic' => $revision->taxonomy_snapshot['topic']['label'], 'revision' => $revision->revision_no,
            'prompt_media' => EditorialMedia::available($revision->media_bindings['prompt'] ?? []),
            'feedback_kind' => $revision->feedbackKind(),
        ] + ($revision->origin === 'official_exam' ? ['reference_locator' => $revision->reference_locator] : []);
    }

    /** @return list<array{id: string, text: string}> */
    public static function options(QuestionRevision $revision): array
    {
        return array_values($revision->options()->get(['public_id', 'text_md'])
            ->map(fn (Option $option): array => ['id' => $option->public_id, 'text' => $option->text_md])->all());
    }

    /** @return array{selected: ?string, feedback_media: list<string>, explanation: string, reference_title: string, reference_locator: string, options: list<array{id: string, text: string, correct: bool, explanation: string}>} */
    public static function feedback(QuestionRevision $revision, int|string|null $selected): array
    {
        $options = $revision->options()->get(['id', 'public_id', 'text_md', 'is_correct', 'explanation_md']);

        return [
            'selected' => is_int($selected) ? $options->firstWhere('id', $selected)?->public_id : $selected,
            'feedback_media' => EditorialMedia::available($revision->media_bindings['feedback'] ?? []),
            'explanation' => $revision->explanation_md, 'reference_title' => $revision->reference_title,
            'reference_locator' => $revision->reference_locator,
            'options' => array_values($options->map(fn (Option $option): array => [
                'id' => $option->public_id, 'text' => $option->text_md,
                'correct' => $option->is_correct, 'explanation' => $option->explanation_md,
            ])->all()),
        ];
    }
}
