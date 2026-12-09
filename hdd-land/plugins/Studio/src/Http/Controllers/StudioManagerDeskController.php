<?php

namespace Plugins\Studio\src\Http\Controllers;

use App\Support\StudioManagerChat;
use App\Support\StudioManagerDesk;
use App\Support\StudioNotify;
use App\Support\StudioPay;
use App\Support\StudioStaffDesk;
use App\Support\StudioWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Plugins\Studio\Plugin as StudioPlugin;

class StudioManagerDeskController
{
    public function home(): View|RedirectResponse
    {
        return $this->screen('home', 'میز کار مدیر');
    }

    public function tickets(): View|RedirectResponse
    {
        return $this->screen('tickets', 'تیکت‌های پشتیبانی');
    }

    public function orders(): View|RedirectResponse
    {
        return $this->screen('orders', 'سفارش‌های خرید');
    }

    public function licenses(): View|RedirectResponse
    {
        return $this->screen('licenses', 'درخواست اکتیو لایسنس');
    }

    public function support(): View|RedirectResponse
    {
        return $this->screen('support', 'پشتیبانی مشتری');
    }

    public function chat(): View|RedirectResponse
    {
        return $this->screen('chat', 'چت آنلاین مدیر');
    }

    public function showChat(string $id): View|RedirectResponse
    {
        $gate = $this->guard();
        if ($gate instanceof RedirectResponse) {
            return $gate;
        }
        $thread = StudioManagerChat::find($id);
        if ($thread === null) {
            return redirect()->to(url('/manager/desk/chat'))->with('error', 'این گفتگو پیدا نشد.');
        }
        StudioPlugin::ensureBooted();

        return view('studio::manager-desk', $this->basePayload('chat-thread', 'گفتگو '.$id) + [
            'thread' => $thread,
            'chatThreads' => StudioManagerChat::threads(false),
        ]);
    }

    public function replyChat(Request $request, string $id): RedirectResponse
    {
        $gate = $this->guard();
        if ($gate instanceof RedirectResponse) {
            return $gate;
        }
        $user = Auth::user();
        $body = trim((string) $request->input('body', ''));
        $saved = StudioManagerChat::append(
            $id,
            'manager',
            (string) ($user->name ?? 'مدیر'),
            $body,
            null,
            (int) ($user->id ?? 0)
        );
        if ($saved === null) {
            return back()->with('error', 'پاسخ ذخیره نشد.');
        }

        return redirect()->to(url('/manager/desk/chat/'.rawurlencode($id)))->with('success', 'پاسخ برای مشتری ارسال شد.');
    }

    public function closeChat(string $id): RedirectResponse
    {
        $gate = $this->guard();
        if ($gate instanceof RedirectResponse) {
            return $gate;
        }
        $user = Auth::user();
        $saved = StudioManagerChat::close($id, (int) ($user->id ?? 0), (string) ($user->name ?? 'مدیر'));
        if ($saved === null) {
            return back()->with('error', 'بستن گفتگو ممکن نشد.');
        }

        return redirect()->to(url('/manager/desk/chat'))->with('success', 'گفتگو بسته شد.');
    }

    public function pollChat(Request $request, string $id): JsonResponse
    {
        $gate = $this->guard();
        if ($gate instanceof RedirectResponse) {
            return response()->json(['error' => 'auth'], 401);
        }
        $thread = StudioManagerChat::find($id);
        if ($thread === null) {
            return response()->json(['error' => 'missing'], 404);
        }
        $after = (string) $request->query('after', '');

        return response()->json([
            'status' => $thread['status'] ?? 'open',
            'messages' => StudioManagerChat::messagesAfter($thread, $after),
        ]);
    }

    public function showTicket(string $id): View|RedirectResponse
    {
        $gate = $this->guard();
        if ($gate instanceof RedirectResponse) {
            return $gate;
        }
        $ticket = StudioStaffDesk::findTicket($id);
        if ($ticket === null) {
            return redirect()->to(url('/manager/desk/tickets'))->with('error', 'این تیکت پیدا نشد.');
        }

        return view('studio::ticket', [
            'ticket' => $ticket,
            'mode' => 'staff',
            'replyUrl' => url('/manager/desk/tickets/'.rawurlencode($id).'/reply'),
            'statusUrl' => url('/manager/desk/tickets/'.rawurlencode($id).'/status'),
            'listUrl' => url('/manager/desk/tickets'),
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
        $user = Auth::user();
        $saved = StudioStaffDesk::replyTicket($id, (int) ($user->id ?? 0), (string) ($user->name ?? 'مدیر'), true, $body, $private);
        if ($saved === null) {
            return redirect()->to(url('/manager/desk/tickets'))->with('error', 'این تیکت پیدا نشد.');
        }
        if (! $private && class_exists(StudioNotify::class)) {
            StudioNotify::ticketReply($saved, true, $body);
        }

        return redirect()->to(url('/manager/desk/tickets/'.rawurlencode($id)))->with(
            'success',
            $private ? 'یادداشت داخلی ذخیره شد.' : 'پاسخ ثبت شد و پیامک می‌رود.'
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

        return redirect()->to(url('/manager/desk/tickets/'.rawurlencode($id)))->with('success', 'وضعیت ذخیره شد.');
    }

    public function approveOrder(Request $request): RedirectResponse
    {
        $gate = $this->guard();
        if ($gate instanceof RedirectResponse) {
            return $gate;
        }
        $id = (string) $request->input('id', '');
        $status = $request->input('status') === 'rejected' ? 'rejected' : 'approved';
        $row = StudioWorkflow::setPurchaseStatus($id, $status);
        if ($row === null) {
            return back()->with('error', 'این سفارش پیدا نشد.');
        }

        return back()->with('success', 'سفارش '.$id.' '.($status === 'approved' ? 'تأیید شد.' : 'رد شد.'));
    }

    public function installLicense(Request $request): RedirectResponse
    {
        $gate = $this->guard();
        if ($gate instanceof RedirectResponse) {
            return $gate;
        }
        $id = (string) $request->input('id', '');
        $file = $request->file('install_file');
        if (! $file || ! $file->isValid()) {
            return back()->with('error', 'فایل نصب را انتخاب کنید.');
        }
        $stored = StudioWorkflow::storeUpload($file, 'install-files');
        if ($stored === null) {
            return back()->with('error', 'فایل نصب مجاز نیست.');
        }
        $row = StudioWorkflow::attachInstall($id, $stored, (string) $file->getClientOriginalName());
        if ($row === null) {
            return back()->with('error', 'درخواست لایسنس پیدا نشد.');
        }

        return back()->with('success', 'فایل نصب برای '.$id.' گذاشته شد و پیامک رفت.');
    }

    public function users(): View|RedirectResponse
    {
        return $this->screen('support', 'پشتیبانی مشتری');
    }

    public function showUser(int $id): View|RedirectResponse
    {
        $gate = $this->guard();
        if ($gate instanceof RedirectResponse) {
            return $gate;
        }
        $profile = StudioStaffDesk::findUser($id);
        if ($profile === null) {
            return redirect()->to(url('/manager/desk/support'))->with('error', 'این کاربر پیدا نشد.');
        }
        StudioPlugin::ensureBooted();

        return view('studio::manager-desk', $this->basePayload('user', 'پروفایل '.$profile['name']) + [
            'profile' => $profile,
            'profileTickets' => StudioStaffDesk::ticketsFor((int) $profile['id'], false),
            'profilePurchases' => StudioWorkflow::purchasesFor((int) $profile['id'], false),
            'profileLicenses' => StudioWorkflow::licensesFor((int) $profile['id'], false),
        ]);
    }

    /** @return View|RedirectResponse */
    protected function screen(string $tab, string $title): View|RedirectResponse
    {
        $gate = $this->guard();
        if ($gate instanceof RedirectResponse) {
            return $gate;
        }
        StudioPlugin::ensureBooted();
        $userQuery = trim((string) request('q', ''));

        return view('studio::manager-desk', $this->basePayload($tab, $title) + [
            'tickets' => StudioStaffDesk::ticketsFor(0, true),
            'purchases' => StudioWorkflow::purchasesFor(0, true),
            'licenses' => StudioWorkflow::licensesFor(0, true),
            'report' => StudioWorkflow::salesReport(),
            'gateways' => StudioPay::gateways(),
            'chatThreads' => StudioManagerChat::threads(false),
            'openChats' => StudioManagerChat::openCount(),
            'userQuery' => $userQuery,
            'userHits' => $tab === 'support' ? StudioStaffDesk::searchUsers($userQuery) : [],
            'managerCount' => StudioManagerDesk::activeManagerCount(),
            'managerCap' => StudioManagerDesk::MANAGER_CAP,
        ]);
    }

    /** @return array<string, mixed> */
    protected function basePayload(string $tab, string $title): array
    {
        return [
            'tab' => $tab,
            'title' => $title,
            'menu' => StudioManagerDesk::menu(),
            'mobileMenu' => StudioManagerDesk::mobileMenu(),
            'user' => Auth::user(),
            'thread' => null,
            'profile' => null,
            'profileTickets' => [],
            'profilePurchases' => [],
            'profileLicenses' => [],
            'tickets' => [],
            'purchases' => [],
            'licenses' => [],
            'report' => ['sold_count' => 0, 'sold_total' => 0, 'unsold_count' => 0, 'unsold_total' => 0],
            'gateways' => [],
            'chatThreads' => [],
            'openChats' => 0,
            'userQuery' => '',
            'userHits' => [],
            'managerCount' => StudioManagerDesk::activeManagerCount(),
            'managerCap' => StudioManagerDesk::MANAGER_CAP,
        ];
    }

    protected function guard(): ?RedirectResponse
    {
        if (! Auth::check()) {
            return redirect()->to(url('/auth/staff'))->with('error', 'ورود مدیر با لینک امن کارمند لازم است.');
        }
        $user = Auth::user();
        try {
            if ($user && method_exists($user, 'isAdmin') && $user->isAdmin()) {
                return null;
            }
            if ($user && method_exists($user, 'isManager') && $user->isManager()) {
                return null;
            }
        } catch (\Throwable) {
        }

        return redirect()->to(url('/staff/desk'))->with('error', 'این کارتابل فقط برای مدیر عملیات است.');
    }
}
