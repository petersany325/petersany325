<?php

namespace App\Support;

final class PageBlocks
{
    /**
     * @param  array<string, mixed>  $block
     */
    public static function type(array $block): string
    {
        $type = $block['type'] ?? 'text';

        return is_string($type) && $type !== '' ? $type : 'text';
    }

    /**
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>
     */
    public static function data(array $block): array
    {
        $data = $block['data'] ?? [];

        return is_array($data) ? $data : [];
    }
}
