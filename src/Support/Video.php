<?php

namespace Foorintodev\Popups\Support;

/**
 * Lien YouTube ou Vimeo → adresse du lecteur intégré, en mode respectueux de la vie privée
 * (youtube-nocookie.com, Vimeo avec dnt=1).
 *
 * L'adresse est reconstruite à partir de l'identifiant de la vidéo seulement : rien d'autre
 * du lien collé par le rédacteur n'arrive dans la page. Statamic a une classe équivalente
 * depuis la 6.4x, absente des versions 6 plus anciennes : d'où celle-ci.
 *
 * Le lecteur n'est chargé qu'au clic du visiteur (popups.js) : aucune requête vers YouTube
 * ou Vimeo avant.
 */
class Video
{
    private const YOUTUBE_HOSTS = ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'music.youtube.com', 'youtube-nocookie.com', 'www.youtube-nocookie.com'];

    private const VIMEO_HOSTS = ['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'];

    /** @return array{provider: string, provider_name: string, privacy_url: string, id: string, src: string}|null */
    public static function embed(?string $url): ?array
    {
        $url = trim((string) $url);

        if ($url === '') {
            return null;
        }

        if (! preg_match('#^[a-z][a-z0-9+.-]*://#i', $url)) {
            $url = 'https://'.$url;
        }

        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';
        parse_str($parts['query'] ?? '', $query);

        if ($host === 'youtu.be' || in_array($host, self::YOUTUBE_HOSTS, true)) {
            return static::youtube($host, $path, $query, $parts['fragment'] ?? '');
        }

        if (in_array($host, self::VIMEO_HOSTS, true)) {
            return static::vimeo($path, $query);
        }

        return null;
    }

    private static function youtube(string $host, string $path, array $query, string $fragment): ?array
    {
        $id = match (true) {
            $host === 'youtu.be' => explode('/', ltrim($path, '/'))[0],
            (bool) preg_match('#^/(?:embed|shorts|live|v)/([^/]+)#', $path, $m) => $m[1],
            default => $query['v'] ?? null,
        };

        if (! is_string($id) || ! preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) {
            return null;
        }

        $params = ['autoplay' => 1, 'rel' => 0];

        // Début de la vidéo : ?t=90, ?t=1m30s, ?start=90 ou #t=90.
        $start = static::seconds($query['start'] ?? $query['t'] ?? (preg_match('/^t=(.+)$/', $fragment, $f) ? $f[1] : null));

        if ($start) {
            $params['start'] = $start;
        }

        return [
            'provider' => 'youtube',
            'provider_name' => 'YouTube',
            'privacy_url' => 'https://policies.google.com/privacy',
            'id' => $id,
            'src' => 'https://www.youtube-nocookie.com/embed/'.$id.'?'.http_build_query($params),
        ];
    }

    private static function vimeo(string $path, array $query): ?array
    {
        $segments = array_values(array_filter(explode('/', $path), 'strlen'));
        $hash = null;
        $id = null;

        foreach ($segments as $index => $segment) {
            if (ctype_digit($segment)) {
                $id = $segment;
                // Vidéo non répertoriée : vimeo.com/<id>/<hash>.
                $next = $segments[$index + 1] ?? null;
                $hash = $next !== null && preg_match('/^[A-Za-z0-9]+$/', $next) ? $next : null;
                break;
            }
        }

        if (! $id) {
            return null;
        }

        $hash ??= is_string($query['h'] ?? null) && preg_match('/^[A-Za-z0-9]+$/', $query['h']) ? $query['h'] : null;

        $params = array_filter(['h' => $hash, 'dnt' => 1, 'autoplay' => 1]);

        return [
            'provider' => 'vimeo',
            'provider_name' => 'Vimeo',
            'privacy_url' => 'https://vimeo.com/privacy',
            'id' => $id,
            'src' => 'https://player.vimeo.com/video/'.$id.'?'.http_build_query($params),
        ];
    }

    /** « 90 », « 90s », « 1m30s », « 1h2m3s » → secondes ; null sinon. */
    private static function seconds(mixed $value): ?int
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        if (ctype_digit($value)) {
            return (int) $value ?: null;
        }

        if (! preg_match('/^(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s)?$/', $value, $m) || $m[0] === '') {
            return null;
        }

        return ((int) ($m[1] ?? 0) * 3600 + (int) ($m[2] ?? 0) * 60 + (int) ($m[3] ?? 0)) ?: null;
    }
}
