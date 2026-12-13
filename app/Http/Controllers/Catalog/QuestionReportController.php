<?php

namespace App\Http\Controllers\Catalog;

use App\Actions\Catalog\ListEligibleQuestions;
use App\Actions\Catalog\ReportQuestion;
use App\Actions\Catalog\ResolveQuestionReport;
use App\Actions\Privacy\ReportPrivacy;
use App\Models\Question;
use App\Models\QuestionReport;
use App\Models\QuestionRevision;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

final class QuestionReportController
{
    public function create(Question $question): View
    {
        $revision = QuestionRevision::query()->eligible()->where('question_id', $question->id)->firstOrFail([
            'id', 'question_id', 'revision_no', 'stem_md', 'taxonomy_snapshot', 'type', 'difficulty', 'origin',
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
