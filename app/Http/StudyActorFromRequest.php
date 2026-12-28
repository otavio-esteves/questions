<?php

namespace App\Http;

use App\Actions\Practice\StartStudySession;
use App\Models\GuestActor;
use App\Models\StudySession;
use App\Models\User;
use App\Study\StudyActor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class StudyActorFromRequest
{
    private const SESSION_KEY = 'study_guest_token';

    public static function prepareStart(Request $request): void
    {
        if (! $request->user()?->canStudy() && ! $request->session()->has(self::SESSION_KEY)) {
            $request->session()->put(self::SESSION_KEY, bin2hex(random_bytes(32)));
        }
    }

    public static function resolve(Request $request): StudyActor
    {
        return self::existingActor($request) ?? abort(404);
    }

    /** @param array<string, mixed> $input */
    public static function start(Request $request, StartStudySession $start, array $input, string $mode = 'practice'): StudySession
    {
        $actor = self::existingActor($request);
        if ($actor !== null) {
            return $start->handle($actor, $input, $mode);
        }

        $token = $request->session()->get(self::SESSION_KEY) ?? bin2hex(random_bytes(32));
        $session = DB::transaction(function () use ($start, $input, $token, $mode): StudySession {
            // O primeiro envio concorrente do mesmo formulário compartilha a identidade do navegador.
            GuestActor::query()->insertOrIgnore([
                'secret_hash' => hash('sha256', $token),
                'expires_at' => now()->addMinutes(GuestActor::LIFETIME_MINUTES),
            ]);
            $guest = GuestActor::query()->where('secret_hash', hash('sha256', $token))->firstOrFail();

            return $start->handle(StudyActor::forGuest($guest), $input, $mode);
        }, 3);
        $request->session()->put(self::SESSION_KEY, $token);

        return $session;
    }

    public static function existingActor(Request $request): ?StudyActor
    {
        $user = $request->user();
        if ($user instanceof User && $user->canStudy()) {
            return StudyActor::forUser($user);
        }

        $token = $request->session()->get(self::SESSION_KEY);
        $guest = is_string($token) ? GuestActor::query()->where('secret_hash', hash('sha256', $token))->first() : null;

        if ($guest !== null && ! $guest->expires_at->isFuture()) {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }

        return $guest === null ? null : StudyActor::forGuest($guest);
    }
}
