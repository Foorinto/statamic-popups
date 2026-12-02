<?php

namespace Foorintodev\Popups\Stats;

use Illuminate\Support\Carbon;

/**
 * Compteurs des pop-ups, sans aucune donnée personnelle : pour chaque pop-up et chaque jour,
 * un nombre d'affichages, de fermetures, d'actions (bouton ou lien suivi) et de formulaires
 * envoyés. Ni visiteur, ni adresse IP, ni page, ni appareil : rien qui permette de suivre ou
 * de reconnaître quelqu'un.
 *
 * Un fichier JSON par pop-up (storage/app/statamic-popups/stats/<id>.json), écrit sous verrou :
 * petit (un an de jours), et deux pop-ups ne s'attendent pas. Les jours de plus de KEEP_DAYS
 * sont oubliés ; le total depuis le début reste.
 */
final class Stats
{
    /** Événements comptés, dans l'ordre des compteurs d'un jour. */
    public const EVENTS = ['open', 'close', 'action', 'form'];

    public const KEEP_DAYS = 400;

    public static function directory(): string
    {
        return storage_path('app/statamic-popups/stats');
    }

    public static function path(string $id): string
    {
        return static::directory().'/'.static::safeId($id).'.json';
    }

    /** Identifiant utilisable comme nom de fichier (id d'entrée Statamic : UUID). */
    public static function isValidId(mixed $id): bool
    {
        return is_string($id) && preg_match('/^[A-Za-z0-9_-]{1,64}$/', $id) === 1;
    }

    public static function record(string $id, string $event, ?Carbon $at = null): void
    {
        $index = array_search($event, static::EVENTS, true);

        if ($index === false || ! static::isValidId($id)) {
            return;
        }

        static::update($id, function (array $data) use ($index, $at) {
            $day = ($at ?? Carbon::now())->toDateString();

            $data['since'] ??= $day;
            $data['total'] = static::counters($data['total'] ?? null);
            $data['total'][$index]++;
            $data['days'] = is_array($data['days'] ?? null) ? $data['days'] : [];
            $data['days'][$day] = static::counters($data['days'][$day] ?? null);
            $data['days'][$day][$index]++;

            // Oublie les jours trop anciens (le total les garde).
            $limit = Carbon::parse($day)->subDays(static::KEEP_DAYS)->toDateString();
            $data['days'] = array_filter($data['days'], fn ($key) => $key > $limit, ARRAY_FILTER_USE_KEY);
            ksort($data['days']);

            return $data;
        });
    }

    /** Efface les compteurs d'une pop-up (remise à zéro, pop-up supprimée). */
    public static function forget(string $id): void
    {
        if (static::isValidId($id)) {
            @unlink(static::path($id));
        }
    }

    /**
     * Totaux d'une pop-up : sur les X derniers jours (aujourd'hui compris) et depuis le début.
     *
     * @param  int[]  $periods  nombres de jours
     * @return array{since: ?string, periods: array<int, array<string, int>>, total: array<string, int>}
     */
    public static function summary(string $id, array $periods = [7, 30, 90], ?Carbon $now = null): array
    {
        $data = static::read($id);
        $today = ($now ?? Carbon::now())->startOfDay();
        $result = ['since' => $data['since'] ?? null, 'periods' => [], 'total' => static::named($data['total'] ?? null)];

        foreach ($periods as $days) {
            $from = $today->copy()->subDays($days - 1)->toDateString();
            $sum = [0, 0, 0, 0];

            foreach ($data['days'] ?? [] as $day => $counters) {
                if ($day >= $from && $day <= $today->toDateString()) {
                    foreach (static::counters($counters) as $i => $count) {
                        $sum[$i] += $count;
                    }
                }
            }

            $result['periods'][$days] = static::named($sum);
        }

        return $result;
    }

    public static function read(string $id): array
    {
        if (! static::isValidId($id) || ! is_file($path = static::path($id))) {
            return [];
        }

        $data = json_decode((string) @file_get_contents($path), true);

        return is_array($data) ? $data : [];
    }

    private static function update(string $id, callable $change): void
    {
        $file = static::path($id);

        if (! is_dir(dirname($file))) {
            @mkdir(dirname($file), 0755, true);
        }

        $handle = @fopen($file, 'c+');

        if (! $handle) {
            return;
        }

        try {
            flock($handle, LOCK_EX);

            $data = json_decode((string) stream_get_contents($handle), true);
            $data = $change(is_array($data) ? $data : []);

            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, json_encode($data, JSON_UNESCAPED_SLASHES));
            fflush($handle);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    /** Quatre compteurs entiers positifs, quoi que contienne le fichier. */
    private static function counters(mixed $value): array
    {
        $value = is_array($value) ? array_values($value) : [];

        return array_map(fn ($i) => max(0, (int) ($value[$i] ?? 0)), array_keys(static::EVENTS));
    }

    private static function named(mixed $value): array
    {
        return array_combine(static::EVENTS, static::counters($value));
    }

    private static function safeId(string $id): string
    {
        return static::isValidId($id) ? $id : md5($id);
    }
}
