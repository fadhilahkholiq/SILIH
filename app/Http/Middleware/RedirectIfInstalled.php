<?php

namespace App\Http\Middleware;

use App\Actions\System\RunInstaller;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfInstalled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (RunInstaller::isInstalled()) {
            abort(404);
        }

        return $next($request);
    }
}
