<?php

namespace Plugins\Studio\src\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\StudioPay;
use App\Support\StudioWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class StudioOpsController extends Controller
{
    public function edit(): View
    {
        $staff = [];
        $staffCount = 0;
        try {
            if (Schema::hasTable('staff_members')) {
                $staff = DB::table('staff_members')->orderBy('name')->limit(20)->get();
                $staffCount = (int) DB::table('staff_members')->where('is_active', 1)->count();
            }
        } catch (\Throwable) {
            $staff = [];
        }

        return view('studio::admin.ops', [
            'report' => StudioWorkflow::salesReport(),
            'purchases' => StudioWorkflow::purchasesFor(0, true),
            'licenses' => StudioWorkflow::licensesFor(0, true),
            'gateways' => StudioPay::gateways(),
            'staff' => $staff,
            'staffCount' => $staffCount,
            'staffCap' => StudioWorkflow::STAFF_CAP,
        ]);
    }

    public function approve(Request $request): RedirectResponse
    {
        $id = (string) $request->input('id', '');
        $status = $request->input('status') === 'rejected' ? 'rejected' : 'approved';
        $row = StudioWorkflow::setPurchaseStatus($id, $status);
        if ($row === null) {
            return back()->with('error', 'این درخواست پیدا نشد.');
        }

        return back()->with('success', 'درخواست '.$id.' '.($status === 'approved' ? 'تأیید شد.' : 'رد شد.'));
    }

    public function install(Request $request): RedirectResponse
    {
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
}
