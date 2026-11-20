<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Resolve request language (`lang` param or `Accept-Language` header)
     * and set the application & Carbon locale for the current request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $raw = $request->input('lang') ?? $request->header('Accept-Language', 'ar');
        $lang = strtolower(substr((string) $raw, 0, 2));

        if (! in_array($lang, ['ar', 'fr', 'en'], true)) {
            $lang = 'ar';
        }

        app()->setLocale($lang);
        Carbon::setLocale($lang);

        return $next($request);
    }
}
