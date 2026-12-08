<?php

namespace Plugins\Studio\src\Http\Controllers;

use App\Support\StudioNotify;
use App\Support\StudioOffers;
use App\Support\StudioPay;
use App\Support\StudioStaffDesk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Plugins\Studio\Plugin as StudioPlugin;
use Plugins\Studio\src\Support\StudioSms;

class StudioStaffDeskController
{
    public function home(): View|RedirectResponse
    {
        return $this->screen('home', 'میز کار نماینده');
    }

    public function buy(): View|RedirectResponse
    {
        return $this->screen('buy', 'خرید نرم‌افزار');
    }

    public function sell(): View|RedirectResponse
    {
        return $this->screen('sell', 'فروش نرم‌افزار');
    }

    public function prices(): View|RedirectResponse
    {
        return $this->screen('prices', 'قیمت‌های فروش');
    }

    public function sales(): View|RedirectResponse
    {
        return $this->screen('sales', 'فروش‌های من');
    }

    public function invoices(): View|RedirectResponse
    {
        return $this->screen('invoices', 'فاکتورها');
    }

    public function reps(): View|RedirectResponse
    {
        return $this->screen('reps', 'لیست نمایندگان');
    }

    public function tickets(): View|RedirectResponse
    {
        return $this->screen('tickets', 'تیکت‌ها');
    }

    public function users(): View|RedirectResponse
    {
        return $this->screen('users', 'جستجوی کاربر');
    }

    public function showUser(int $id): View|RedirectResponse
    {
        $gate = $this->guard();
        if ($gate instanceof RedirectResponse) {
            return $gate;
        }
        $profile = StudioStaffDesk::findUser($id);
        if ($profile === null) {
            return redirect()->to(url('/staff/desk/users'))->with('error', 'این کاربر پیدا نشد.');
        }
        StudioPlugin::ensureBooted();

        return view('studio::staff-desk', [
            'tab' => 'user',
            'title' => 'پروفایل '.$profile['name'],
            'menu' => StudioStaffDesk::menu(),
            'mobileMenu' => StudioStaffDesk::mobileMenu(),
            'profile' => $profile,
            'profileTickets' => StudioStaffDesk::ticketsFor((int) $profile['id'], false),
            'profilePurchases' => class_exists(\App\Support\StudioWorkflow::class)
                ? \App\Support\StudioWorkflow::purchasesFor((int) $profile['id'], false)
                : [],
            'profileLicenses' => class_exists(\App\Support\StudioWorkflow::class)
                ? \App\Support\StudioWorkflow::licensesFor((int) $profile['id'], false)
                : [],
            'userQuery' => '',
            'userHits' => [],
            'offers' => [],
            'selected' => '',
            'isAdmin' => Auth::user() && method_exists(Auth::user(), 'isAdmin') && Auth::user()->isAdmin(),
            'designOffers' => [],
            'sales' => [],
            'tickets' => [],
            'reps' => [],
            'balance' => StudioStaffDesk::balance((int) (Auth::id() ?? 0)),
            'gateways' => StudioPay::gateways(),
            'sms' => [],
            'user' => Auth::user(),
        ]);
    }

    public function sms(): View|RedirectResponse
    {
        return $this->screen('sms', 'پیامک کارتابل');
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
            return back()->with('error', 'موضوع و متن تیکت را بنویسید.');
        }
        $phone = '';
        try {
            $phone = StudioSms::normalizePhone((string) ($user->phone ?? $request->input('phone', '')));
        } catch (\Throwable) {
        }
        $ticket = \App\Support\StudioPlugins::openTicket(
            (int) ($user->id ?? 0),
            (string) ($user->name ?? 'نماینده'),
            $phone,
            $subject,
            $body,
            $department,
            $priority
        );

        return redirect()->to(url('/staff/desk/tickets/'.rawurlencode((string) $ticket['id'])))->with('success', 'تیکت ثبت شد و پیامک ارسال می‌شود.');
    }

    public function showTicket(string $id): View|RedirectResponse
    {
        $gate = $this->guard();
        if ($gate instanceof RedirectResponse) {
            return $gate;
        }
        $ticket = StudioStaffDesk::findTicket($id);
        if ($ticket === null) {
            return redirect()->to(url('/staff/desk/tickets'))->with('error', 'این تیکت پیدا نشد.');
        }

        return view('studio::ticket', [
            'ticket' => $ticket,
            'mode' => 'staff',
            'replyUrl' => url('/staff/desk/tickets/'.rawurlencode($id).'/reply'),
            'statusUrl' => url('/staff/desk/tickets/'.rawurlencode($id).'/status'),
            'listUrl' => url('/staff/desk/tickets'),
        ]);
    }

    public function replyTicket(Request $request, string $id): RedirectResponse
    {
        $gate = $this->guard();
        if ($gate instanceof RedirectResponse) {
            return $gate;
        }
        $body = trim((string) $request->input('body', ''));
        if (mb_strlen($body) < 2) {
            return back()->with('error', 'متن پاسخ را بنویسید.');
        }
        $private = $request->boolean('private');
        $upload = $request->file('attachment');
        if ($upload && $upload->isValid()) {
            $stored = \App\Support\StudioWorkflow::storeUpload($upload, 'ticket-'.$id);
            if ($stored) {
                $body .= "\nپیوست: ".$upload->getClientOriginalName();
            }
        }
        $user = Auth::user();
        $saved = StudioStaffDesk::replyTicket($id, (int) ($user->id ?? 0), (string) ($user->name ?? 'پشتیبان'), true, $body, $private);
        if ($saved === null) {
            return redirect()->to(url('/staff/desk/tickets'))->with('error', 'این تیکت پیدا نشد.');
        }
        if (! $private && class_exists(StudioNotify::class)) {
            StudioNotify::ticketReply($saved, true, $body);
        }

        return redirect()->to(url('/staff/desk/tickets/'.rawurlencode($id)))->with(
            'success',
            $private ? 'یادداشت داخلی فقط برای کارمندان ذخیره شد.' : 'پاسخ ثبت شد و پیامک برای مشتری ارسال می‌شود.'
        );
    }

    public function statusTicket(Request $request, string $id): RedirectResponse
    {
        $gate = $this->guard();
        if ($gate instanceof RedirectResponse) {
            return $gate;
        }
        $status = (string) $request->input('status', '');
        $saved = StudioStaffDesk::setTicketStatus($id, $status);
        if ($saved === null) {
            return back()->with('error', 'وضعیت تیکت عوض نشد.');
        }
        if ($status === 'closed' && class_exists(StudioNotify::class)) {
            StudioNotify::ticketClosed($saved);
        }

        return redirect()->to(url('/staff/desk/tickets/'.rawurlencode($id)))->with('success', 'وضعیت تیکت ذخیره شد.');
    }

    public function storePrice(Request $request): RedirectResponse
    {
        $gate = $this->guard();
        if ($gate instanceof RedirectResponse) {
            return $gate;
        }
        $user = Auth::user();
        $isAdmin = $user && method_exists($user, 'isAdmin') && $user->isAdmin();
        if (! $isAdmin) {
            return back()->with('error', 'تعریف قیمت و درصد فقط برای مدیر است.');
        }
        $sku = trim((string) $request->input('sku', ''));
        $offer = StudioOffers::find($sku);
        if ($offer === null) {
            return back()->with('error', 'این نرم‌افزار در فهرست نیست.');
        }
        $rawPrice = trim((string) $request->input('price', ''));
        $rawRate = trim((string) $request->input('commission', ''));
        $existing = StudioStaffDesk::priceMap()[$sku] ?? ['price' => null, 'commission' => null];
        $price = $rawPrice === '' ? null : (int) preg_replace('/\D+/', '', $rawPrice);
        if ($price !== null && $price < 0) {
            $price = null;
        }
        $rate = $rawRate === '' ? ($existing['commission'] ?? null) : (float) str_replace(',', '.', $rawRate);
        if ($rate !== null && ($rate < 0 || $rate > 80)) {
            return back()->with('error', 'درصد سهم بین ۰ و ۸۰ است.');
        }
        StudioStaffDesk::savePrice($sku, $price, $rate);

        return back()->with('success', 'قیمت و درصد این نرم‌افزار ذخیره شد.');
    }

    public function storeSale(Request $request): RedirectResponse
    {
        $gate = $this->guard();
        if ($gate instanceof RedirectResponse) {
            return $gate;
        }
        $sku = trim((string) $request->input('sku', ''));
        $offer = StudioOffers::find($sku);
        if ($offer === null) {
            return back()->with('error', 'این نرم‌افزار در فهرست فروش نیست.');
        }
        $buyer = trim((string) $request->input('buyer', 'مشتری'));
        $gateway = $request->input('gateway') === 'melli' ? 'melli' : 'zarinpal';

        return redirect()->to(url('/pay/start?sku='.urlencode($sku).'&gateway='.$gateway.'&buyer='.urlencode($buyer)));
    }

    /** @return View|RedirectResponse */
    protected function screen(string $tab, string $title): View|RedirectResponse
    {
        $gate = $this->guard();
        if ($gate instanceof RedirectResponse) {
            return $gate;
        }
        StudioPlugin::ensureBooted();
        $user = Auth::user();
        $uid = (int) ($user->id ?? 0);
        $sms = [];
        try {
            $sms = StudioSms::adminStatus();
        } catch (\Throwable) {
            $sms = ['ready' => false];
        }

        $offers = [];
        foreach (StudioOffers::catalog() as $row) {
            if (($row['kind'] ?? '') === 'design') {
                continue;
            }
            $row['quote'] = StudioOffers::quote($row, $uid);
            $offers[] = $row;
        }

        $userQuery = trim((string) request('q', ''));
        $userHits = $tab === 'users' ? StudioStaffDesk::searchUsers($userQuery) : [];

        return view('studio::staff-desk', [
            'tab' => $tab,
            'title' => $title,
            'menu' => StudioStaffDesk::menu(),
            'mobileMenu' => StudioStaffDesk::mobileMenu(),
            'offers' => $offers,
            'selected' => trim((string) request('sku', '')),
            'isAdmin' => $user && method_exists($user, 'isAdmin') && $user->isAdmin(),
            'designOffers' => StudioOffers::design(),
            'sales' => ($tab === 'invoices' && $user && method_exists($user, 'isAdmin') && $user->isAdmin())
                ? array_reverse(StudioStaffDesk::state()['sales'] ?? [])
                : StudioStaffDesk::salesFor($uid),
            'tickets' => \App\Support\StudioPlugins::tickets($uid, true),
            'reps' => StudioStaffDesk::reps(),
            'balance' => StudioStaffDesk::balance($uid),
            'gateways' => StudioPay::gateways(),
            'sms' => $sms,
            'user' => $user,
            'userQuery' => $userQuery,
            'userHits' => $userHits,
            'profile' => null,
            'profileTickets' => [],
            'profilePurchases' => [],
            'profileLicenses' => [],
        ]);
    }

    protected function guard(): ?RedirectResponse
    {
        if (! Auth::check()) {
            return redirect()->to(url('/auth/staff'))->with('error', 'ورود کارمند با نام کاربری و کد پیامک لازم است.');
        }
        $user = Auth::user();
        try {
            if ($user && method_exists($user, 'isAdmin') && $user->isAdmin()) {
                return null;
            }
            if ($user && method_exists($user, 'isStaff') && $user->isStaff()) {
                return null;
            }
        } catch (\Throwable) {
        }

        return redirect()->to(url('/auth/staff'))->with('error', 'این حساب کارمند فعال نیست.');
    }
}
