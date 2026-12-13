<?php

namespace Tests\Feature;

use App\Models\ChatMessage;
use App\Models\Menu;
use App\Models\Page;
use App\Models\User;
use App\Services\Installer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageBuilderAndChatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Installer::markInstalled();
        $this->seed(\Database\Seeders\CmsSeeder::class);
        $this->seed(\Database\Seeders\MenuSeeder::class);
        $this->seed(\Database\Seeders\PageBuilderSeeder::class);
    }

    public function test_about_page_renders_sample_builder_blocks(): void
    {
        $this->get('/about')
            ->assertOk()
            ->assertSee('گروه تولیدی و بازرگانی پرزین')
            ->assertSee('تماس با ما')
            ->assertSee('info@parzin.ir');
    }

    public function test_product_builder_page_is_published(): void
    {
        $page = Page::query()->where('slug', 'products')->first();
        $this->assertNotNull($page);
        $this->get('/p/products')
            ->assertOk()
            ->assertSee('سیستم‌های آلومینیومی پرزین');
    }

    public function test_chat_plugin_accepts_a_message(): void
    {
        $this->post('/chat/messages', [
            'name' => 'علی',
            'message' => 'سلام، استعلام پنجره',
        ])->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertDatabaseHas('chat_messages', [
            'name' => 'علی',
            'message' => 'سلام، استعلام پنجره',
            'is_staff' => 0,
        ]);

        $this->assertTrue(
            ChatMessage::query()->where('is_staff', true)->where('message', 'like', '%ثبت شد%')->exists()
        );
    }

    public function test_chat_keeps_latest_messages_and_session(): void
    {
        $this->post('/chat/messages', [
            'name' => 'علی',
            'message' => 'پیام اول تست چت',
        ])->assertOk()
            ->assertJsonMissingPath('session');

        $this->post('/chat/messages', [
            'name' => 'علی',
            'message' => 'پیام دوم تست چت',
        ])->assertOk()
            ->assertJsonFragment(['message' => 'پیام دوم تست چت']);

        $list = $this->get('/chat/messages')
            ->assertOk()
            ->json('messages');

        $texts = array_column($list, 'message');
        $this->assertContains('پیام اول تست چت', $texts);
        $this->assertContains('پیام دوم تست چت', $texts);
    }

    public function test_chat_ignores_client_supplied_session_id(): void
    {
        $this->post('/chat/messages', [
            'name' => 'علی',
            'message' => 'secret-thread-aaa',
        ])->assertOk();

        $sid = (string) ChatMessage::query()->value('session_id');

        $this->flushSession();
        $this->get('/chat/messages?session='.$sid)
            ->assertOk()
            ->assertJsonMissing(['message' => 'secret-thread-aaa']);

        $this->withHeader('X-Chat-Session', $sid)
            ->post('/chat/messages', [
                'name' => 'مهمان',
                'message' => 'تلاش برای ربایش نشست',
                'session' => $sid,
            ])->assertOk();

        $this->assertFalse(
            ChatMessage::query()->where('session_id', $sid)->where('message', 'تلاش برای ربایش نشست')->exists()
        );
    }

    public function test_admin_password_uses_generic_login_error(): void
    {
        User::query()->create([
            'name' => 'مدیر',
            'email' => 'admin@example.com',
            'password' => 'AdminPass123',
            'is_admin' => true,
            'role' => 'admin',
        ]);

        $this->from('/login')->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'AdminPass123',
        ])->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'ایمیل یا رمز عبور نادرست است.']);

        $this->assertGuest();
    }

    public function test_footer_menu_drops_header_parent(): void
    {
        $root = Menu::query()->create([
            'location' => 'header',
            'label' => 'ریشه',
            'url' => '/p/products',
            'style' => 'regular',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $child = Menu::query()->create([
            'parent_id' => $root->id,
            'location' => 'header',
            'label' => 'فرزند',
            'url' => '/p/windows',
            'style' => 'regular',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $child->update(['location' => 'footer']);

        $this->assertNull($child->fresh()->parent_id);
    }

    public function test_login_screen_uses_3d_fields(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('auth-input')
            ->assertSee('auth-orb')
            ->assertSee('چت آنلاین');
    }
}
