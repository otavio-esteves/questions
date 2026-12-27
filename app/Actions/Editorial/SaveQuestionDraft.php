<?php

namespace App\Actions\Editorial;

use App\Editorial\EditorialMedia;
use App\Editorial\EditorialRevision;
use App\Models\LearningObjective;
use App\Models\Option;
use App\Models\Question;
use App\Models\QuestionRevision;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SaveQuestionDraft
{
    public function __construct(private readonly EditorialMedia $media) {}

    /** @param array<string, mixed> $input */
    public function handle(User $actor, array $input, ?QuestionRevision $candidate = null): QuestionRevision
    {
        Gate::forUser($actor)->authorize($candidate === null ? 'create' : 'update', $candidate ?? QuestionRevision::class);

        $data = Validator::make($input, [
            'objective_id' => ['required', 'integer', Rule::exists('learning_objectives', 'id')],
            'difficulty' => ['required', Rule::in(['easy', 'medium', 'hard'])],
            'stem' => ['required', 'string', 'max:20000'],
            'explanation' => ['required', 'string', 'max:30000'],
            'options' => ['required', 'array', 'list', 'min:2', 'max:6'],
            'options.*' => ['required', 'array:text,explanation'],
            'options.*.text' => ['nullable', 'string', 'max:5000'],
            'options.*.explanation' => ['nullable', 'string', 'max:5000'],
            'correct' => ['required', 'integer', 'between:0,5'],
            'reference_title' => ['required', 'string', 'max:500'],
            'reference_locator' => ['required', 'string', 'max:3000'],
            'license_code' => ['required', Rule::in(EditorialRevision::LICENSES)],
            'rights_evidence' => ['nullable', 'string', 'max:3000'],
            'attribution' => ['nullable', 'string', 'max:1000'],
            'draft_version' => [$candidate === null ? 'sometimes' : 'required', 'integer', 'min:1'],
            'change_kind' => ['sometimes', Rule::in(['editorial', 'substantive'])],
        ])->validate();

        $options = $this->validOptions($data['options'], (int) $data['correct']);

        return DB::transaction(function () use ($actor, $candidate, $data, $options): QuestionRevision {
            $actor = EditorialRevision::lockActor($actor);
            $objective = LearningObjective::query()->with('topic.parent.parent')->findOrFail((int) $data['objective_id']);

            if ($candidate === null) {
                Gate::forUser($actor)->authorize('create', QuestionRevision::class);

                $question = new Question;
                $question->forceFill(['public_id' => (string) Str::uuid()])->save();
                $revision = new QuestionRevision;
                $revision->forceFill([
                    'question_id' => $question->id,
                    'author_id' => $actor->id,
                    'author_identity' => $actor->editorial_identity,
                    'revision_no' => 1,
                    'draft_version' => 1,
                ]);
                $revision->setRelation('question', $question);
            } else {
                $revision = EditorialRevision::lock($candidate);
                Gate::forUser($actor)->authorize('update', $revision);

                abort_unless($revision->draft_version === (int) $data['draft_version']
                    && in_array($revision->status, ['draft', 'rejected', 'approved'], true), 409,
                    __('O rascunho mudou. Reabra a revisão e tente novamente.'));

                $revision->draft_version++;
            }

            if ($revision->type === 'true_false' && count($options) !== 2) {
                throw ValidationException::withMessages(['options' => __('Uma questão de certo ou errado exige duas alternativas.')]);
            }

            $metadata = $revision->import_metadata;
            if ($metadata !== null) {
                $metadata->references[0]->title = $data['reference_title'];
                $metadata->references[0]->locator = $data['reference_locator'];
            }

            $bindings = $this->media->bindings(
                $actor->editorial_identity ?? throw new \LogicException('Identidade editorial ausente.'),
                [$data['stem'], ...array_column($options, 'text')],
                [$data['explanation'], ...array_column($options, 'explanation')],
                $candidate === null || $revision->media_bindings === [] ? [] : EditorialMedia::ids($revision->media_bindings),
            );

            $revision->forceFill([
                'status' => 'draft',
                'learning_objective_id' => $objective->id,
                'taxonomy_snapshot' => $objective->snapshot(),
                'stem_md' => $data['stem'],
                'explanation_md' => $data['explanation'],
                'difficulty' => $data['difficulty'],
                'reference_title' => $data['reference_title'],
                'reference_locator' => $data['reference_locator'],
                'license_code' => $data['license_code'],
                'rights_evidence' => $data['rights_evidence'] ?? null,
                'attribution' => $data['attribution'] ?? null,
                'import_metadata' => $metadata,
                'media_bindings' => EditorialMedia::ids($bindings) === [] ? [] : $bindings,
                'change_kind' => $revision->revision_no > 1 ? ($data['change_kind'] ?? $revision->change_kind) : 'initial',
                'content_hash' => str_repeat('0', 64),
            ])->save();

            $revision->options()->update(['is_correct' => false]);
            $oldOptions = $revision->options()->get()->keyBy('position');

            foreach ($options as $position => $optionData) {
                $position++;
                $option = $oldOptions->pull($position) ?? new Option;

                $option->forceFill([
                    'revision_id' => $revision->id,
                    'position' => $position,
                    'public_id' => $option->public_id ?? (string) Str::uuid(),
                    'text_md' => $optionData['text'],
                    'explanation_md' => $optionData['explanation'],
                    'is_correct' => $optionData['correct'],
                ])->save();
            }

            $revision->options()->whereKey($oldOptions->modelKeys())->delete();

            $revision->forceFill(['content_hash' => EditorialRevision::hash($revision)])->save();
            EditorialRevision::event($revision, $actor, $candidate === null ? 'draft_created' : 'draft_edited');

            return $revision;
        }, 3);
    }

    /**
     * @param  list<array{text?: ?string, explanation?: ?string}>  $options
     * @return list<array{text: string, explanation: string, correct: bool}>
     */
    private function validOptions(array $options, int $correct): array
    {
        $filled = [];
        $texts = [];

        foreach ($options as $index => $option) {
            $text = trim($option['text'] ?? '');
            $explanation = trim($option['explanation'] ?? '');

            if ($text === '' && $explanation === '') {
                continue;
            }

            if ($text === '' || $explanation === '') {
                throw ValidationException::withMessages(["options.$index.text" => __('Preencha o texto e a explicação da alternativa.')]);
            }

            $texts[$index] = $text;
            $filled[] = ['text' => $text, 'explanation' => $explanation, 'correct' => $index === $correct];
        }

        if (count($filled) < 2 || ! in_array(true, array_column($filled, 'correct'), true)) {
            throw ValidationException::withMessages(['correct' => __('Preencha pelo menos duas alternativas e marque uma delas como correta.')]);
        }

        EditorialRevision::assertDistinctOptions($texts);

        return $filled;
    }
}
