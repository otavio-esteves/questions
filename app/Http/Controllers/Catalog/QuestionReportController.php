<?php

namespace App\Http\Controllers\Catalog;

use App\Actions\Catalog\ListEligibleQuestions;
use App\Actions\Catalog\ReportQuestion;
use App\Actions\Catalog\ResolveQuestionReport;
use App\Actions\Exam\ExamSession;
use App\Actions\Practice\PracticeItem;
use App\Actions\Privacy\ReportPrivacy;
use App\Editorial\EditorialMarkdown;
use App\Http\StudyActorFromRequest;
use App\Models\Question;
use App\Models\QuestionReport;
use App\Models\QuestionRevision;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

final class QuestionReportController
{
    public function create(Question $question): View
    {
        $revision = QuestionRevision::query()->eligible()->where('question_id', $question->id)->firstOrFail([
            'id', 'question_id', 'revision_no', 'stem_md', 'taxonomy_snapshot', 'type', 'difficulty', 'origin', 'attribution', 'import_metadata',
        ]);
        $revision->setRelation('question', $question);

        return view('catalog.report', ['item' => ListEligibleQuestions::summary($revision)]);
    }

    public function store(Question $question, Request $request, ReportQuestion $action): RedirectResponse
    {
        $actor = $request->user();
        $action->handle($question, $actor instanceof User ? $actor : null, $request->only('revision', 'category', 'description'));

        return to_route('catalog.index')->with('status', __('Denúncia enviada para análise.'));
    }

    public function studyCreate(string $mode, string $session, int $position, Request $request, PracticeItem $practice, ExamSession $exam): View
    {
        $feedback = $this->studyFeedback($mode, $session, $position, $request, $practice, $exam);

        return view('catalog.report', [
            'item' => ['id' => $feedback['question'], 'revision' => $feedback['revision'], 'prompt' => $feedback['prompt']],
            'action' => route('study.report.store', compact('mode', 'session', 'position')),
            'back' => $this->studyReturnUrl($mode, $session, $position),
        ]);
    }

    public function studyStore(string $mode, string $session, int $position, Request $request, PracticeItem $practice, ExamSession $exam, ReportQuestion $action): RedirectResponse
    {
        $feedback = $this->studyFeedback($mode, $session, $position, $request, $practice, $exam);
        $question = Question::query()->where('public_id', $feedback['question'])->firstOrFail();
        $actor = $request->user();
        $action->handle($question, $actor instanceof User ? $actor : null, $request->only('revision', 'category', 'description'), $feedback['revision']);

        return redirect()->to($this->studyReturnUrl($mode, $session, $position))
            ->with('status', __('Denúncia enviada para análise.'));
    }

    private function studyReturnUrl(string $mode, string $session, int $position): string
    {
        return route($mode === 'treino' ? 'practice.show' : 'exam.show', ['session' => $session, 'questao' => $position]);
    }

    /** @return array{question: string, revision: int, prompt: string} */
    private function studyFeedback(string $mode, string $session, int $position, Request $request, PracticeItem $practice, ExamSession $exam): array
    {
        $actor = StudyActorFromRequest::resolve($request);
        $view = $mode === 'treino' ? $practice->view($actor, $session, $position) : $exam->view($actor, $session, $position, true);
        $reviewable = $mode === 'treino'
            ? $view['phase'] === 'answered' || ($view['phase'] === 'skipped' && ($view['completed'] ?? false))
            : $view['phase'] === 'correction';
        abort_unless(
            $reviewable && isset($view['question_id'], $view['revision'], $view['stem']),
            404,
        );

        return [
            'question' => $view['question_id'],
            'revision' => $view['revision'],
            'prompt' => Str::limit(app(EditorialMarkdown::class)->promptText($view['stem']), 280),
        ];
    }

    public function index(): View
    {
        Gate::authorize('viewAny', QuestionReport::class);

        return view('editorial.reports', [
            'reports' => QuestionReport::query()->with('revision:id,revision_no')->orderBy('status')->latest('id')->paginate(20),
        ]);
    }

    public function resolve(QuestionReport $report, Request $request, ResolveQuestionReport $action): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $action->handle($actor, $report, $request->input('resolution'));

        return to_route('editorial.reports')->with('status', __('Triagem registrada.'));
    }

    public function redact(QuestionReport $report, Request $request, ReportPrivacy $privacy): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $privacy->redact($actor, $report);

        return to_route('editorial.reports')->with('status', __('Texto da denúncia removido.'));
    }
}
