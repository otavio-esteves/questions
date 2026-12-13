<?php

namespace App\Http\Controllers\Practice;

use App\Actions\Practice\PracticeItem;
use App\Actions\Practice\StartStudySession;
use App\Study\StudyActor;
use App\Study\StudyPaths;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class PracticeController
{
    public function start(Request $request, StartStudySession $action): RedirectResponse
    {
        $input = $request->except('_token');
        $path = StudyPaths::activity($input);
        try {
            $session = $action->handle(StudyActor::fromRequest($request, true), ($path['activity']['filter'] ?? []) + $input);
        } catch (ValidationException $error) {
            if (! isset($error->errors()['sessions'])) {
                throw $error;
            }

            return to_route('practice.index')->withErrors($error->errors());
        }

        return to_route('practice.show', ['session' => $session->public_id] + ($path['context'] ?? []))
            ->with('study_entrance', $session->public_id);
    }

    public function index(Request $request, PracticeItem $action): View
    {
        return view('practice.index', ['sessions' => $action->activeSessions(StudyActor::fromRequest($request))]);
    }

    public function abandon(string $session, Request $request, PracticeItem $action): RedirectResponse
    {
        $action->abandon(StudyActor::fromRequest($request), $session);

        return to_route('practice.index')->with('status', __('Sessão encerrada. Suas respostas registradas foram preservadas.'));
    }

    public function show(string $session): View
    {
        return view('practice.show', ['publicId' => $session]);
    }
}
