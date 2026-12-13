<?php

namespace App\Http\Controllers\Review;

use App\Actions\Practice\StartStudySession;
use App\Actions\Review\ReviewAgenda;
use App\Models\Question;
use App\Models\User;
use App\Study\StudyActor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class ReviewController
{
    public function index(Request $request, ReviewAgenda $agenda): View
    {
        $user = $this->user($request);

        $recalculating = $agenda->refresh($user);

        return view('review.index', ['cards' => $agenda->queue($user), 'due' => $agenda->dueQuestions($user), 'recalculating' => $recalculating]);
    }

    public function start(Request $request, ReviewAgenda $agenda, StartStudySession $start): RedirectResponse
    {
        $user = $this->user($request);
        $agenda->refresh($user);
        try {
            $study = $start->handle(StudyActor::forUser($user), [], 'review', $agenda->dueQuestions($user));
        } catch (ValidationException $error) {
            if (! isset($error->errors()['sessions'])) {
                throw $error;
            }

            return to_route('practice.index')->withErrors($error->errors());
        }

        return to_route('practice.show', $study->public_id)->with('study_entrance', $study->public_id);
    }

    public function suspend(Question $question, Request $request, ReviewAgenda $agenda): RedirectResponse
    {
        $agenda->suspend($this->user($request), $question, true);

        return to_route('review.index');
    }

    public function reactivate(Question $question, Request $request, ReviewAgenda $agenda): RedirectResponse
    {
        $agenda->suspend($this->user($request), $question, false);

        return to_route('review.index');
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
