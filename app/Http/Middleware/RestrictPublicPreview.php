<?php

namespace App\Http\Middleware;

use App\Models\GuestActor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RestrictPublicPreview
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        if (config('questions.public_preview')) {
            if (config('questions.preview_papers')) {
                // A prévia só admite visitantes. A sessão guarda o vínculo com a identidade até seu vencimento.
                config(['session.lifetime' => GuestActor::LIFETIME_MINUTES, 'session.expire_on_close' => false]);
                if ($request->routeIs('exam.*')) {
                    return $next($request);
                }
            }

            abort_unless($request->routeIs('home', 'study.selection', 'study.activity', 'catalog.index', 'paper.index', 'paper.edition',
                'practice.*', 'study.media', 'livewire.update', 'default-livewire.update'), 404);
        }

        return $next($request);
    }
}
