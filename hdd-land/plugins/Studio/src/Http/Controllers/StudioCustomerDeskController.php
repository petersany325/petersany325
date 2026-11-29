<?php

namespace Plugins\Studio\src\Http\Controllers;

use App\Support\StudioCustomerDesk;
use App\Support\StudioOffers;
use App\Support\StudioPay;
use App\Support\StudioPlugins;
use App\Support\StudioStaffDesk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Plugins\Studio\Plugin as StudioPlugin;
use Symfony\Component\HttpFoundation\Response;

class StudioCustomerDeskController
{
    public function dispatchPath(Request $request, string $path): Response
    {
        $tab = trim(substr($path, strlen('/account')), '/');
        if ($tab === '') {
            $tab = 'home';
        }
        if (preg_match('#^tickets/([^/]+)/reply$#', $tab, $match) && $request->isMethod('post')) {
            return $this->replyTicket($request, rawurldecode($match[1]));
        }
        if (preg_match('#^tickets/([^/]+)$#', $tab, $match) && $request->isMethod('get')) {
            return $this->showTicket(rawurldecode($match[1]));
        }

        if ($request->isMethod('post')) {
            return match ($tab) {
                'tickets', 'support' => $this->storeTicket($request),
                'sell', 'buy' => $this->storeSale($request),
                default => redirect()->to(url('/account')),
            };
        }

        return match ($tab) {
            'buy', 'shop' => $this->screen('buy', 'خرید'),
            'sell' => $this->screen('sell', 'فروش و ثبت سفارش'),
            'orders' => $this->screen('orders', 'سفارش‌ها'),
            'invoices' => $this->screen('invoices', 'فاکتورها'),
            'tickets' => $this->screen('tickets', 'تیکت‌ها'),
            'support' => $this->screen('support', 'پشتیبانی'),
            'wallet' => $this->screen('wallet', 'کیف پول'),
            'serials' => $this->screen('serials', 'سریال‌ها و گارانتی'),
            'prices' => $this->screen('prices', 'قیمت‌ها'),
            default => $this->screen('home', 'کارتابل مشتری'),
        };
    }

    public function home(): Response
    {
        $path = '/'.ltrim(request()->path(), '/');

        return $this->dispatchPath(request(), $path);
    }

    public function storeTicket(Request $request): RedirectResponse
    {
        $gate = $this->guard();
        if ($gate instanceof RedirectResponse) {
            return $gate;
        }
        $user = Auth::user();
        $subject = trim((string) $request->input('subject', ''));
        $body = trim((string) $request->input('body', ''));
        $department = (string) $request->input('department', 'support');
        $priority = (string) $request->input('priority', 'normal');
        if ($subject === '' || $body === '') {
            return back()->with('error', 'موضوع و متن را بنویسید.');
        }
        $ticket = StudioPlugins::openTicket(
            (int) ($user->id ?? 0),
            (string) ($user->name ?? 'مشتری'),
            (string) ($user->phone ?? ''),
            $subject,
            $body,
            $department,
            $priority
        );

        return redirect()->to(url('/account/tickets/'.rawurlencode((string) $ticket['id'])))->with('success', 'تیکت ثبت شد و پیامک برای شما و پشتیبان ارسال می‌شود.');
    }

    public function showTicket(string $id): Response
    {
        $gate = $this->guard();
        if ($gate instanceof RedirectResponse) {
            return $gate;
        }
        $ticket = $this->ownTicket($id);
        if ($ticket === null) {
            return redirect()->to(url('/account/tickets'))->with('error', 'این تیکت برای حساب شما نیست.');
        }

        return response()->view('studio::ticket', [
            'ticket' => $ticket,
            'mode' => 'customer',
            'replyUrl' => url('/account/tickets/'.rawurlencode($id).'/reply'),
            'listUrl' => url('/account/tickets'),
        ]);
    }

    public function replyTicket(Request $request, string $id): RedirectResponse
    {
        $gate = $this->guard();
        if ($gate instanceof RedirectResponse) {
            return $gate;
        }
        $ticket = $this->ownTicket($id);
        if ($ticket === null) {
            return redirect()->to(url('/account/tickets'))->with('error', 'این تیکت برای حساب شما نیست.');
        }
        $body = trim((string) $request->input('body', ''));
        if (mb_strlen($body) < 2) {
            return back()->with('error', 'متن پاسخ را بنویسید.');
        }
        $user = Auth::user();
        $saved = StudioStaffDesk::replyTicket($id, (int) ($user->id ?? 0), (string) ($user->name ?? 'مشتری'), false, $body);
        if ($saved && class_exists(\App\Support\StudioNotify::class)) {
            \App\Support\StudioNotify::ticketReply($saved, false, $body);
        }

        return redirect()->to(url('/account/tickets/'.rawurlencode($id)))->with('success', 'پاسخ ثبت شد و پیامک برای پشتیبان ارسال می‌شود.');
    }

    /** @return array<string, mixed>|null */
    protected function ownTicket(string $id): ?array
    {
        $ticket = StudioStaffDesk::findTicket($id);
        $user = Auth::user();
        if ($ticket === null || (int) ($ticket['user_id'] ?? 0) !== (int) ($user->id ?? 0)) {
            return null;
        }

        return $ticket;
    }

    public function storeSale(Request $request): RedirectResponse
    {
        $gate = $this->guard();
        if ($gate instanceof RedirectResponse) {
            return $gate;
        }
        $sku = trim((string) $request->input('sku', ''));
        $offer = StudioOffers::find($sku) ?? StudioPlugins::shopOffer($sku);
        if ($offer === null) {
            return back()->with('error', 'این مورد در فهرست خرید نیست.');
        }
        $gateway = $request->input('gateway') === 'melli' ? 'melli' : 'zarinpal';
        $buyer = trim((string) $request->input('buyer', (string) (Auth::user()->name ?? 'مشتری')));

        return redirect()->to(url('/pay/start?sku='.urlencode($sku).'&gateway='.$gateway.'&buyer='.urlencode($buyer).'&for=customer'));
    }

    protected function screen(string $tab, string $title): Response
    {
        $gate = $this->guard();
        if ($gate instanceof RedirectResponse) {
            return $gate;
        }
        try {
            StudioPlugin::ensureBooted();
        } catch (\Throwable) {
        }
        $user = Auth::user();
        $uid = (int) ($user->id ?? 0);
        $pick = function (callable $fn, mixed $fallback): mixed {
            try {
                return $fn();
            } catch (\Throwable) {
                return $fallback;
            }
        };

        return response()->view('studio::customer-desk', [
            'tab' => $tab,
            'title' => $title,
            'menu' => $pick(fn () => StudioCustomerDesk::menu(), []),
            'offers' => $pick(fn () => array_merge(StudioOffers::software(), StudioOffers::design()), []),
            'shopOffers' => $pick(fn () => StudioPlugins::shopProducts(), []),
            'orders' => $pick(fn () => StudioPlugins::orders($uid), []),
            'invoices' => $pick(fn () => StudioPlugins::invoices($uid), []),
            'tickets' => $pick(fn () => StudioPlugins::tickets($uid), []),
            'serials' => $pick(fn () => StudioPlugins::serials($uid), []),
            'wallet' => $pick(fn () => StudioPlugins::wallet($uid), ['balance' => 0, 'ready' => false]),
            'gateways' => $pick(fn () => StudioPay::gateways(), []),
            'cartCount' => $pick(fn () => StudioPlugins::cartCount(), 0),
            'cartUrl' => $pick(fn () => StudioPlugins::cartUrl(), '/account/buy'),
            'checkoutUrl' => $pick(fn () => StudioPlugins::checkoutUrl(), '/account/buy'),
            'ticketsReady' => $pick(fn () => StudioPlugins::ticketsReady(), false),
            'user' => $user,
        ]);
    }

    protected function guard(): ?RedirectResponse
    {
        if (! Auth::check()) {
            return redirect()->to(url('/auth/customer'))->with('error', 'ورود مشتری با پیامک لازم است.');
        }

        return null;
    }
}
