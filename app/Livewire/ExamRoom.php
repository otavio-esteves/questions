<?php

namespace App\Livewire;

use App\Actions\Exam\ExamSession;
use App\Editorial\EditorialMarkdown;
use App\Http\StudyActorFromRequest;
use App\Study\StudyActor;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** @phpstan-import-type ExamView from ExamSession */
final class ExamRoom extends Component
{
    #[Locked]
    public string $publicId;

    #[Locked]
    public int $position;

    #[Locked]
    public int $version = 0;

    #[Locked]
    public string $intentId;

    #[Locked]
    public ?string $savedSelection = null;

    #[Locked]
    public bool $savedMark = false;

    #[Locked]
    public bool $confirming = false;

    #[Locked]
    public bool $correction = false;

    #[Locked]
    public string $notice = '';

    #[Locked]
    public bool $saveRequired = false;

    public ?string $selection = null;

    public bool $marked = false;

    #[Locked]
    public ?string $activityTitle = null;

    /** @var ExamView|null */
    private ?array $page = null;

    public function mount(string $publicId, ExamSession $exam, ?string $activityTitle = null, int $questionPosition = 0): void
    {
        $this->publicId = $publicId;
        $this->activityTitle = $activityTitle;
        $this->position = $exam->position($this->actor(), $publicId);
        $this->sync($exam);
        if (($this->page['phase'] ?? null) === 'result' && $questionPosition >= 1 && $questionPosition <= $this->page['total']) {
            $this->correction = true;
            $this->position = $questionPosition;
            $this->sync($exam);
        }
    }

    public function save(ExamSession $exam, bool $advance = false): void
    {
        $savedPosition = $this->position;
        $selection = $this->selection === '' ? null : $this->selection;
        $status = $exam->save($this->actor(), $this->publicId, $this->position, $this->version, $selection, $this->marked, $this->intentId, $advance);
        if ($status === 'saved' && $advance) {
            $this->position = $exam->position($this->actor(), $this->publicId);
            $this->dispatch('exam-updated');
        }
        $this->sync($exam);
        if (! $advance) {
            $this->dispatch('exam-updated');
        }
        $this->notice = match ($status) {
            'saved' => __('Questão :number salva.', ['number' => $savedPosition]),
            'conflict' => __('A resposta mudou em outra aba. Confira a versão salva e selecione novamente se quiser alterá-la.'),
            'unavailable' => __('Esta questão ficou indisponível.'),
            default => __('O simulado foi encerrado.'),
        };
    }

    public function jump(int $position, ExamSession $exam): void
    {
        if ($this->dirty()) {
            $this->notice = __('Salve ou desfaça as alterações antes de mudar de questão.');
            $this->saveRequired = true;
            $this->dispatch('exam-save-required');

            return;
        }

        $this->position = $position;
        $this->confirming = false;
        $this->sync($exam, rememberPosition: true);
        $this->dispatch('exam-updated');
    }

    public function discard(ExamSession $exam): void
    {
        $this->sync($exam);
        $this->notice = __('Seleção não salva descartada.');
        $this->dispatch('exam-draft-discarded');
    }

    public function finish(ExamSession $exam): void
    {
        if ($this->dirty()) {
            $this->notice = __('Salve ou desfaça as alterações antes de finalizar.');
            $this->saveRequired = true;
            $this->dispatch('exam-save-required');

            return;
        }

        $this->confirming = $exam->finalize($this->actor(), $this->publicId, $this->confirming) === 'confirm';
        $this->sync($exam);
        $this->confirming = $this->confirming && array_any($this->page['items'] ?? [], fn (array $item): bool => $item['state'] === 'blank')
            && in_array($this->page['phase'] ?? null, ['active', 'unavailable'], true);
        $this->dispatch($this->confirming ? 'exam-confirmation' : 'exam-updated');
    }

    public function cancelConfirmation(): void
    {
        $this->confirming = false;
        $this->dispatch('exam-review');
    }

    public function seeCorrection(ExamSession $exam, int $position = 1): void
    {
        $current = $exam->view($this->actor(), $this->publicId, $this->position);
        abort_unless($current['phase'] === 'result', 403);
        $this->correction = true;
        $this->position = $position;
        $this->sync($exam);
        $this->dispatch('exam-updated');
    }

    public function showResult(ExamSession $exam): void
    {
        $this->correction = false;
        $this->sync($exam);
        $this->dispatch('exam-updated');
    }

    public function render(ExamSession $exam, EditorialMarkdown $markdown): View
    {
        return view('livewire.exam-room', [
            'current' => $this->page ?? $exam->view($this->actor(), $this->publicId, $this->position, $this->correction),
            'markdown' => $markdown,
        ]);
    }

    private function sync(ExamSession $exam, bool $rememberPosition = false): void
    {
        $this->page = $exam->view($this->actor(), $this->publicId, $this->position, $this->correction, $rememberPosition);
        $this->savedSelection = $this->selection = $this->page['selection'] ?? null;
        $this->savedMark = $this->marked = $this->page['marked'] ?? false;
        $this->version = $this->page['version'] ?? 0;
        $this->intentId = (string) Str::uuid();
        $this->notice = '';
        $this->saveRequired = false;
    }

    private function dirty(): bool
    {
        return $this->savedSelection !== ($this->selection === '' ? null : $this->selection) || $this->savedMark !== $this->marked;
    }

    private function actor(): StudyActor
    {
        return StudyActorFromRequest::resolve(request());
    }
}
