<?php

declare(strict_types=1);

function forsati_youtube_video_id(string $url): ?string
{
    $parts = parse_url(trim($url));
    if (!is_array($parts)) {
        return null;
    }

    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    $host = strtolower((string) ($parts['host'] ?? ''));
    if (!in_array($scheme, ['http', 'https'], true)) {
        return null;
    }

    $videoId = null;
    if ($host === 'youtu.be') {
        $videoId = explode('/', trim((string) ($parts['path'] ?? ''), '/'))[0] ?? null;
    } elseif (in_array($host, [
        'youtube.com',
        'www.youtube.com',
        'm.youtube.com',
        'youtube-nocookie.com',
        'www.youtube-nocookie.com',
    ], true)) {
        $path = (string) ($parts['path'] ?? '');
        if ($path === '/watch') {
            parse_str((string) ($parts['query'] ?? ''), $query);
            $videoId = $query['v'] ?? null;
        } elseif (preg_match('~^/(?:embed|shorts|live)/([^/]+)~', $path, $matches) === 1) {
            $videoId = $matches[1];
        }
    }

    return is_string($videoId) && preg_match('/\A[A-Za-z0-9_-]{11}\z/', $videoId) === 1
        ? $videoId
        : null;
}

function forsati_youtube_embed_url(string $url): ?string
{
    $videoId = forsati_youtube_video_id($url);
    return $videoId !== null
        ? 'https://www.youtube-nocookie.com/embed/' . rawurlencode($videoId)
        : null;
}
