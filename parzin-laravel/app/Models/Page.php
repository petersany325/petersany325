<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Page extends Model
{
    protected $fillable = [
        'title', 'slug', 'excerpt', 'body', 'blocks', 'is_published', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'sort_order' => 'integer',
            'blocks' => 'array',
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function blocksList(): array
    {
        $blocks = $this->blocks;

        return is_array($blocks) ? array_values($blocks) : [];
    }

    protected static function booted(): void
    {
        static::saving(function (Page $page) {
            if (blank($page->slug) && filled($page->title)) {
                $page->slug = Str::slug($page->title) ?: Str::random(8);
            }
        });
    }
}
