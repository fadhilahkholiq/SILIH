<?php

namespace App\Http\Middleware;

use App\Actions\System\RunInstaller;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureInstalled
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('install', 'install/*', 'up', 'locale')) {
            return $next($request);
        }

        if (! RunInstaller::isInstalled()) {
            return redirect()->route('install.index');
        }

        return $next($request);
    }
}
