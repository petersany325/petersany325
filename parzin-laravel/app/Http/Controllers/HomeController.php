<?php

namespace App\Http\Controllers;

use App\Models\GalleryItem;
use App\Models\Order;
use App\Models\Post;
use App\Models\Service;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $services = Service::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $posts = Post::query()
            ->published()
            ->latest('published_at')
            ->latest('id')
            ->limit(3)
            ->get();

        $galleryItems = GalleryItem::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit(9)
            ->get();

        $settings = [
            'site_name' => Setting::get('site_name', 'گروه تولیدی و بازرگانی پرزین'),
            'site_tagline' => Setting::get('site_tagline', 'PARZIN Aluminium Systems'),
            'phone' => Setting::get('phone', ''),
            'address' => Setting::get('address', ''),
            'hours' => Setting::get('hours', ''),
            'about_title' => Setting::get('about_title', ''),
            'about_text' => Setting::get('about_text', ''),
            'hero_lead' => Setting::get('hero_lead', 'سیستم‌های آلومینیومی دقیق برای درب، پنجره و نما — از تولید تا اجرا.'),
        ];

        return view('site.home', compact('services', 'settings', 'posts', 'galleryItems'));
    }

    public function order(Request $request): RedirectResponse
    {
        if (filled($request->input('website'))) {
            return redirect()->route('quote')->with('success', 'درخواست شما ثبت شد.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', 'min:8', 'max:30'],
            'type' => ['required', 'string', 'max:120'],
            'message' => ['nullable', 'string', 'max:5000'],
            'email' => ['nullable', 'email', 'max:190'],
        ]);

        Order::query()->create([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'type' => $data['type'],
            'message' => $data['message'] ?? null,
            'status' => 'pending',
        ]);

        return redirect()->route('quote')->with('success', 'سفارش/استعلام شما ثبت شد. به‌زودی تماس می‌گیریم.');
    }

    public function quote(): View
    {
        return view('site.quote');
    }
}
