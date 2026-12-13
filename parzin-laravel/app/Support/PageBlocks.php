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

    public static function youtubeEmbedUrl(string $src): ?string
    {
        $src = trim($src);
        if ($src === '') {
            return null;
        }

        $parts = parse_url($src);
        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = (string) ($parts['path'] ?? '');
        $query = [];
        parse_str((string) ($parts['query'] ?? ''), $query);

        $id = null;
        if (in_array($host, ['youtu.be', 'www.youtu.be'], true)) {
            $id = ltrim($path, '/');
        } elseif (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com'], true)) {
            if (isset($query['v']) && is_string($query['v'])) {
                $id = $query['v'];
            } elseif (preg_match('#^/(embed|shorts)/([^/?]+)#', $path, $matches) === 1) {
                $id = $matches[2];
            }
        }

        if (! is_string($id) || preg_match('/^[A-Za-z0-9_-]{6,20}$/', $id) !== 1) {
            return null;
        }

        return 'https://www.youtube.com/embed/'.$id;
    }

    public static function isDirectVideo(string $src): bool
    {
        return (bool) preg_match('/\.(mp4|webm|ogg)(\?|$)/i', $src);
    }
}
