<?php

namespace App\Livewire;

use App\Actions\Practice\PracticeItem;
use App\Actions\Study\PersonalStudyRecords;
use App\Editorial\EditorialMarkdown;
use App\Http\StudyActorFromRequest;
use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** @phpstan-import-type PracticeView from PracticeItem */
final class PracticeSession extends Component
{
    #[Locked]
    public string $publicId;

    #[Locked]
    public int $position;

    #[Locked]
    public ?int $readingPosition = null;

    #[Locked]
    public bool $explanationVisible = false;

    #[Locked]
    public string $intentId;

    public ?string $selection = null;

    public bool $marked = false;

    #[Locked]
    public ?string $activityTitle = null;

    #[Locked]
    public ?string $catalogUrl = null;

    /** @var PracticeView|null */
    private ?array $initial = null;

    public function mount(string $publicId, PracticeItem $action, ?string $activityTitle = null, int $questionPosition = 0, ?string $catalogUrl = null): void
    {
        $this->publicId = $publicId;
        $this->activityTitle = $activityTitle;
        $this->catalogUrl = $catalogUrl;
        $actor = StudyActorFromRequest::resolve(request());
        $this->initial = $action->view($actor, $publicId);
        $this->position = $this->initial['position'];
        $this->intentId = (string) Str::uuid();
        if ($this->initial['completed'] && $questionPosition >= 1 && $questionPosition <= $this->initial['cursor']) {
            $this->initial = $action->view($actor, $publicId, $questionPosition, explain: true);
            $this->readingPosition = $questionPosition;
            $this->explanationVisible = isset($this->initial['explanation']);

            return;
        }

        if ($questionPosition >= 1 && $questionPosition < $this->initial['cursor']
            && in_array($this->initial['phase'], ['pending', 'answered', 'unavailable', 'skipped'], true)) {
            $this->initial = $action->view($actor, $publicId, $questionPosition);
            $this->readingPosition = $questionPosition;
        }
    }

    public function submit(PracticeItem $action): void
    {
        if ($this->selection === '') {
            $this->skip($action);

            return;
        }

        $this->answer($action, 'selected', $this->selection);
    }

    public function unknown(PracticeItem $action): void
    {
        $this->answer($action, 'unknown', null);
    }

    public function skip(PracticeItem $action): void
    {
        $this->advance($action, true);
    }

    public function next(PracticeItem $action): void
    {
        $this->advance($action, false);
    }

    public function read(int $position, PracticeItem $action): void
    {
        $this->initial = $action->view(StudyActorFromRequest::resolve(request()), $this->publicId, $position);
        $this->readingPosition = ! $this->initial['completed'] && $position === $this->initial['cursor'] ? null : $position;
        $this->explanationVisible = false;
        $this->dispatch('practice-updated');
    }

    public function explain(PracticeItem $action, ?int $completedPosition = null): void
    {
        $view = $action->view(StudyActorFromRequest::resolve(request()), $this->publicId, $completedPosition ?? $this->readingPosition, explain: true);
        if ($this->showClosedSession($view)) {
            return;
        }
        abort_unless(($completedPosition === null || $view['completed'])
            && (isset($view['explanation']) || ($view['completed'] && $view['phase'] === 'unavailable')), 404);
        $this->initial = $view;
        if ($completedPosition !== null) {
            $this->readingPosition = $completedPosition;
        }
        $this->explanationVisible = isset($view['explanation']);
        $this->dispatch($this->explanationVisible ? 'practice-explained' : 'practice-updated');
    }

    public function saveBookmark(PracticeItem $action, PersonalStudyRecords $records): void
    {
        $user = request()->user();
        abort_unless($user instanceof User && ! config('questions.public_preview'), 403);
        $view = $action->view(StudyActorFromRequest::resolve(request()), $this->publicId, $this->readingPosition);
        if ($this->showClosedSession($view)) {
            return;
        }
        abort_unless(isset($view['question_id']) && ($view['phase'] === 'answered' || $view['completed']), 404);
        $question = Question::query()->where('public_id', $view['question_id'])->firstOrFail();
        $records->bookmark($user, $question, true);
        session()->flash('status', __('Questão salva nos favoritos.'));
        $this->dispatch('practice-bookmarked');
    }

    public function hideExplanation(): void
    {
        $this->explanationVisible = false;
        $this->dispatch('practice-explanation-hidden');
    }

    public function showResults(): void
    {
        $position = $this->readingPosition;
        $this->readingPosition = null;
        $this->explanationVisible = false;
        $this->dispatch('practice-result-opened', position: $position);
    }

    public function render(PracticeItem $action, EditorialMarkdown $markdown): View
    {
        $current = $this->initial ?? $action->view(StudyActorFromRequest::resolve(request()), $this->publicId, $this->readingPosition, $this->explanationVisible);

        // A leitura de um item anterior pode revelar que outra aba avançou o cursor.
        if ($this->position !== $current['cursor']) {
            $this->position = $current['cursor'];
            $this->resetDraft();
        }

        return view('livewire.practice-session', ['current' => $current, 'markdown' => $markdown]);
    }

    /** @param PracticeView $view */
    private function showClosedSession(array $view): bool
    {
        if (! in_array($view['phase'], ['expired', 'abandoned'], true)) {
            return false;
        }

        $this->initial = $view;
        $this->explanationVisible = false;
        $this->dispatch('practice-updated');

        return true;
    }

    private function answer(PracticeItem $action, string $kind, ?string $selection): void
    {
        abort_if($this->readingPosition !== null, 409);
        $this->position = $action->submit(StudyActorFromRequest::resolve(request()), $this->publicId, $this->position, $this->intentId, $kind, $selection, $this->marked);
        $this->afterMutation();
    }

    private function advance(PracticeItem $action, bool $skip): void
    {
        abort_if($this->readingPosition !== null, 409);
        $this->position = $action->advance(StudyActorFromRequest::resolve(request()), $this->publicId, $this->position, $this->intentId, $skip, $skip && $this->marked);
        $this->afterMutation();
    }

    private function afterMutation(): void
    {
        $this->resetDraft();
        $this->dispatch('practice-updated');
    }

    private function resetDraft(): void
    {
        $this->resetValidation('selection');
        $this->selection = null;
        $this->marked = false;
        $this->explanationVisible = false;
        $this->intentId = (string) Str::uuid();
    }
}
