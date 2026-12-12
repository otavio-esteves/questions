<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class NormalizeAccountEmail
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $email = $request->input('email');

        if ($request->isMethod('POST') && is_string($email)) {
            $request->merge(['email' => Str::lower($email)]);
        }

        return $next($request);
    }
}
