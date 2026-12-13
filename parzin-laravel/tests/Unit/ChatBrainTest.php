<?php

namespace Tests\Unit;

use App\Services\ChatBrain;
use App\Services\Installer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatBrainTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Installer::markInstalled();
        $this->seed(\Database\Seeders\CmsSeeder::class);
    }

    public function test_welcome_introduces_the_assistant(): void
    {
        $this->assertStringContainsString('دستیار هوشمند', ChatBrain::welcome());
    }

    public function test_price_question_points_to_quote(): void
    {
        $reply = ChatBrain::reply('قیمت پنجره آلومینیومی چقدر است', 'علی');
        $this->assertStringContainsString('/quote', $reply);
    }

    public function test_contact_question_includes_email(): void
    {
        $reply = ChatBrain::reply('ایمیل و آدرس شرکت چیست');
        $this->assertStringContainsString('ایمیل', $reply);
    }
}
