<?php

namespace App\Livewire;

use App\Actions\Practice\PracticeItem;
use App\Editorial\EditorialMarkdown;
use App\Http\StudyActorFromRequest;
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
    public string $intentId;

    public ?string $selection = null;

    #[Locked]
    public ?string $activityTitle = null;

    /** @var PracticeView|null */
    private ?array $initial = null;

    public function mount(string $publicId, PracticeItem $action, ?string $activityTitle = null): void
    {
        $this->publicId = $publicId;
        $this->activityTitle = $activityTitle;
        $this->initial = $action->view(StudyActorFromRequest::resolve(request()), $publicId);
        $this->position = $this->initial['position'];
        $this->intentId = (string) Str::uuid();
    }

    public function submit(PracticeItem $action): void
    {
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
        $this->readingPosition = $position === $this->initial['cursor'] ? null : $position;
        $this->dispatch('practice-updated');
    }

    public function render(PracticeItem $action, EditorialMarkdown $markdown): View
    {
        $current = $this->initial ?? $action->view(StudyActorFromRequest::resolve(request()), $this->publicId, $this->readingPosition);

        return view('livewire.practice-session', ['current' => $current, 'markdown' => $markdown]);
    }

    private function answer(PracticeItem $action, string $kind, ?string $selection): void
    {
        abort_if($this->readingPosition !== null, 409);
        $this->position = $action->submit(StudyActorFromRequest::resolve(request()), $this->publicId, $this->position, $this->intentId, $kind, $selection);
        $this->afterMutation();
    }

    private function advance(PracticeItem $action, bool $skip): void
    {
        abort_if($this->readingPosition !== null, 409);
        $this->position = $action->advance(StudyActorFromRequest::resolve(request()), $this->publicId, $this->position, $this->intentId, $skip);
        $this->afterMutation();
    }

    private function afterMutation(): void
    {
        $this->selection = null;
        $this->intentId = (string) Str::uuid();
        $this->dispatch('practice-updated');
    }
}
