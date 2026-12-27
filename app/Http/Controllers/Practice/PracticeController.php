<?php

namespace App\Http\Controllers\Practice;

use App\Actions\Practice\PracticeItem;
use App\Actions\Practice\StartStudySession;
use App\Http\StudyActorFromRequest;
use App\Study\InsufficientPracticeQuestions;
use App\Study\StudyPaths;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class PracticeController
{
    public function start(Request $request, StartStudySession $action): RedirectResponse|Response
    {
        $input = $request->except('_token');
        $path = StudyPaths::activity($input);
        try {
            $session = StudyActorFromRequest::start($request, $action, StudyPaths::selection($input));
        } catch (InsufficientPracticeQuestions $shortage) {
            return response()->view('practice.confirm-count', [
                'requested' => $shortage->requested,
                'available' => $shortage->available,
                'fields' => $shortage->filters + StudyPaths::navigation($input) + $request->only('catalog_page'),
            ], 409, ['Cache-Control' => 'private, no-store']);
        } catch (ValidationException $error) {
            if (! isset($error->errors()['sessions'])) {
                throw $error;
            }

            return to_route('practice.index')->withErrors($error->errors());
        }

        return to_route('practice.show', ['session' => $session->public_id] + ($path['context'] ?? []));
    }

    public function index(Request $request): View
    {
        $actor = StudyActorFromRequest::existingActor($request);

        return view('practice.index', ['sessions' => $actor?->activeSessions() ?? []]);
    }

    public function abandon(string $session, Request $request, PracticeItem $action): RedirectResponse
    {
        $action->abandon(StudyActorFromRequest::resolve($request), $session);

        return to_route('practice.index')->with('status', __('Sessão encerrada. Suas respostas registradas foram preservadas.'));
    }

    public function show(string $session, Request $request): View
    {
        $study = StudyActorFromRequest::resolve($request)->sessions()->whereIn('mode', ['practice', 'review'])
            ->where('public_id', $session)->firstOrFail();
        $context = $study->filters + $request->query();
        $catalogUrl = $study->catalogUrl();

        return view('practice.show', [
            'publicId' => $session,
            'activityTitle' => StudyPaths::title($context),
            'catalogUrl' => $catalogUrl,
            'back' => $study->returnUrl('practice.index'),
        ]);
    }
}
