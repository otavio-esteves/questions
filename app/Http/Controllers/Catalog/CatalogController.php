<?php

namespace App\Http\Controllers\Catalog;

use App\Actions\Catalog\ListEligibleQuestions;
use App\Models\Subject;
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

        $lastPage = $page['questions']->lastPage();
        if ($page['questions']->currentPage() > $lastPage) {
            return to_route('catalog.index', $page['filters'] + ($lastPage > 1 ? ['page' => $lastPage] : []));
        }

        [$editions] = $action->filtered(Arr::only($page['filters'], ['exam_series']));

        return view('catalog.index', [
            ...$page,
            'subjects' => Subject::query()->with('parent.parent')->orderBy('label')->limit(500)->get()->groupBy('kind'),
            'editions' => $editions->whereNotNull('import_metadata->source->exam')
                ->selectRaw(ListEligibleQuestions::EXAM_EXPRESSION.' as edition')
                ->distinct()->orderBy('edition')->limit(250)->toBase()->pluck('edition'),
        ]);
    }
}
