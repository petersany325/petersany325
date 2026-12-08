<?php

namespace App\Http\Middleware;

use App\Support\SiteHost;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Plugins\Studio\src\Http\Controllers\StudioCustomerDeskController;
use Symfony\Component\HttpFoundation\Response;

/**
 * On the studio host, /account* is the customer desk (tickets, buy, sell, support).
 * Guests go to SMS login, not the broken shop /login page.
 */
class StudioAccountBridge
{
    public function handle(Request $request, Closure $next): Response
    {
        if (SiteHost::isReceiptHost($request) || SiteHost::isShop($request)) {
            return $next($request);
        }
        $path = '/'.ltrim($request->path(), '/');
        if ($path !== '/account' && ! str_starts_with($path, '/account/')) {
            return $next($request);
        }
        if (! Auth::check()) {
            return redirect()->to(url('/auth/customer'))->with('error', 'برای کارتابل مشتری وارد شوید.');
        }
        if ($path === '/account/tickets' || str_starts_with($path, '/account/tickets/')) {
            try {
                return app(StudioCustomerDeskController::class)->dispatchPath($request, $path);
            } catch (\Throwable $e) {
                try {
                    \Illuminate\Support\Facades\Log::warning('studio account desk failed', ['type' => $e::class]);
                } catch (\Throwable) {
                }

                return response()->view('errors.plain', [
                    'message' => 'تیکت الان باز نشد. یک بار دیگر از کارتابل وارد شوید.',
                ], 200);
            }
        }
        $ours = [
            '/account', '/account/buy', '/account/sell', '/account/shop',
            '/account/orders', '/account/invoices', '/account/tickets',
            '/account/support', '/account/wallet', '/account/serials', '/account/prices',
            '/account/license', '/account/files',
        ];
        if (! in_array($path, $ours, true)) {
            return $next($request);
        }

        try {
            return app(StudioCustomerDeskController::class)->dispatchPath($request, $path);
        } catch (\Throwable $e) {
            try {
                \Illuminate\Support\Facades\Log::warning('studio account desk failed', ['type' => $e::class]);
            } catch (\Throwable) {
            }

            return response()->view('errors.plain', [
                'message' => 'وارد حساب شدید، ولی کارتابل الان باز نشد. یک بار دیگر از ورود کاربر وارد شوید.',
            ], 200);
        }
    }
}
