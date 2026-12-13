<?php

namespace Tests\Feature;

use App\Models\ChatMessage;
use App\Models\Page;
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

    public function test_login_screen_uses_3d_fields(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('auth-input')
            ->assertSee('auth-orb')
            ->assertSee('چت آنلاین');
    }
}
