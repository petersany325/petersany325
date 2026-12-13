<?php

namespace App\Http\Middleware;

use App\Services\Installer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureInstallEnv
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Installer::isInstalled()) {
            Installer::ensureBootstrapEnv();
        }

        return $next($request);
    }
}
