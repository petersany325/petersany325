<?php

namespace Tests\Unit;

use App\Support\PageBlocks;
use PHPUnit\Framework\TestCase;

class PageBlocksTest extends TestCase
{
    public function test_watch_and_short_urls_become_embed(): void
    {
        $this->assertSame(
            'https://www.youtube.com/embed/dQw4w9wgGcQ',
            PageBlocks::youtubeEmbedUrl('https://www.youtube.com/watch?v=dQw4w9wgGcQ')
        );
        $this->assertSame(
            'https://www.youtube.com/embed/dQw4w9wgGcQ',
            PageBlocks::youtubeEmbedUrl('https://youtu.be/dQw4w9wgGcQ')
        );
        $this->assertSame(
            'https://www.youtube.com/embed/dQw4w9wgGcQ',
            PageBlocks::youtubeEmbedUrl('https://www.youtube.com/embed/dQw4w9wgGcQ')
        );
    }

    public function test_unrelated_hosts_are_not_embedded(): void
    {
        $this->assertNull(PageBlocks::youtubeEmbedUrl('https://example.com/youtube.com/watch?v=abc'));
        $this->assertNull(PageBlocks::youtubeEmbedUrl('/assets/img/project-curtain-800.webp'));
    }
}
