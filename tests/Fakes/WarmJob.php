<?php

namespace Foorintodev\Popups\Tests\Fakes;

use GuzzleHttp\Psr7\Request;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use RuntimeException;

/**
 * Remplace la tâche de remise en cache de Statamic (`statamic.static_caching.warm_job`) :
 * note chaque adresse demandée, sans requête HTTP. Contrairement à StaticWarmJob, pas de
 * ShouldBeUnique : une adresse demandée deux fois est notée deux fois (doublons visibles).
 */
class WarmJob implements ShouldQueue
{
    use Dispatchable, Queueable;

    /** @var list<string> adresses demandées, jeton de remise en cache compris */
    public static array $warmed = [];

    /** Chemin dont la remise en cache échoue, comme un serveur qui ne répond pas. */
    public static ?string $failOn = null;

    public function __construct(public Request $request, public array $clientConfig) {}

    public function handle(): void
    {
        $uri = $this->request->getUri();

        if (self::$failOn !== null && $uri->getPath() === self::$failOn) {
            throw new RuntimeException("Échec de la remise en cache de {$uri->getPath()}");
        }

        self::$warmed[] = (string) $uri;
    }

    public static function reset(): void
    {
        self::$warmed = [];
        self::$failOn = null;
    }
}
