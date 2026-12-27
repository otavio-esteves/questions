<?php

namespace App\Http\Controllers\Catalog;

use App\Actions\Catalog\ListEligibleQuestions;
use App\Models\Subject;
use App\Study\StudyPaths;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class CatalogController
{
    public function __invoke(Request $request, ListEligibleQuestions $action): View|RedirectResponse
    {
        try {
            $page = $action->handle($request->query());
        } catch (ValidationException $exception) {
            return to_route('catalog.index')->withErrors($exception->validator);
        }

        $context = StudyPaths::navigation($request->query());
        $lastPage = $page['questions']->lastPage();
        if ($page['questions']->currentPage() > $lastPage) {
            return to_route('catalog.index', $page['filters'] + $context + ($lastPage > 1 ? ['page' => $lastPage] : []));
        }

        $editions = $action->editions(Arr::only($page['filters'], isset($context['edition_identity']) ? ['exam_series'] : ['exam_series', 'year', 'organization']))
            ->selectRaw(ListEligibleQuestions::EXAM_EXPRESSION.' as edition')
            ->groupByRaw(ListEligibleQuestions::EXAM_EXPRESSION)->orderBy('edition')
            ->toBase()->paginate(50, ['*'], 'edition_page')->appends($page['filters']);
        if ($editions->currentPage() > $editions->lastPage()) {
            return redirect()->to($editions->url($editions->lastPage()));
        }
        $ambiguous = isset($page['filters']['exam']) && $action->ambiguousEdition($action->filtered($page['filters'])[0]);
        $page['questions']->appends($context);
        $editions->appends($context);
        $back = null;
        if (isset($context['atividade'])) {
            $back = route('study.activity', $context + Arr::only($page['filters'], ['exam_day', 'language', 'paper_type']));
        } elseif (isset($page['filters']['exam'])) {
            $back = route('paper.edition', $page['filters']);
        }

        return view('catalog.index', [
            ...$page,
            'back' => $back,
            'context' => $context,
            'days' => $action->dayChoices($page['filters']),
            'subjects' => Subject::query()->with('parent.parent')->orderBy('label')->limit(500)->get()->groupBy('kind'),
            'editions' => $editions,
            'ambiguous' => $ambiguous,
        ]);
    }
}
