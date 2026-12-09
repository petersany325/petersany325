<?php

namespace Plugins\Studio\src\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\StudioAgents;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudioAgentsController extends Controller
{
    public function edit(Request $request): View
    {
        $state = StudioAgents::state();
        $editId = trim((string) $request->query('edit', ''));
        $edit = $editId !== '' ? StudioAgents::find($editId) : null;

        return view('studio::admin.agents', [
            'state' => $state,
            'edit' => $edit,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $action = (string) $request->input('action', 'save');
        $state = StudioAgents::state();

        if ($action === 'delete') {
            $id = (string) $request->input('id', '');
            $state['items'] = array_values(array_filter(
                $state['items'],
                fn ($row) => (string) ($row['id'] ?? '') !== $id
            ));
            if (! StudioAgents::save($state)) {
                return back()->with('error', 'حذف ذخیره نشد.');
            }

            return redirect()->to(url('/admin/studio-agents'))->with('success', 'نماینده حذف شد.');
        }

        if ($action === 'save_meta') {
            $state['apply_enabled'] = $request->boolean('apply_enabled');
            $state['apply_note'] = (string) $request->input('apply_note', $state['apply_note']);
            if (! StudioAgents::save($state)) {
                return back()->with('error', 'تنظیمات ذخیره نشد.');
            }

            return back()->with('success', 'تنظیمات صفحه نمایندگان ذخیره شد.');
        }

        $row = StudioAgents::normalize([
            'id' => (string) $request->input('id', ''),
            'name' => (string) $request->input('name', ''),
            'province' => (string) $request->input('province', ''),
            'city' => (string) $request->input('city', ''),
            'phone' => (string) $request->input('phone', ''),
            'whatsapp' => (string) $request->input('whatsapp', ''),
            'scopes' => (string) $request->input('scopes', ''),
            'active' => $request->boolean('active'),
            'sort' => (int) $request->input('sort', 0),
        ]);
        if ($row['name'] === '') {
            return back()->with('error', 'نام نماینده لازم است.');
        }

        $found = false;
        foreach ($state['items'] as $i => $item) {
            if ((string) ($item['id'] ?? '') === $row['id']) {
                $state['items'][$i] = $row;
                $found = true;
                break;
            }
        }
        if (! $found) {
            $state['items'][] = $row;
        }
        if (! StudioAgents::save($state)) {
            return back()->withInput()->with('error', 'ذخیره نماینده انجام نشد.');
        }

        return redirect()->to(url('/admin/studio-agents'))->with('success', $found ? 'نماینده به‌روز شد.' : 'نماینده اضافه شد.');
    }
}
