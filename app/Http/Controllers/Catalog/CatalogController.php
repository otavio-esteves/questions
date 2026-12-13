<?php

namespace App\Http\Controllers\Catalog;

use App\Actions\Catalog\ListEligibleQuestions;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        return view('catalog.index', [
            ...$page,
            'subjects' => Subject::query()->orderBy('label')->limit(500)->get(['kind', 'slug', 'label'])->groupBy('kind'),
        ]);
    }
}
