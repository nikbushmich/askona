<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Http\Request;
use App\Http\Response;
use App\Repository\AuthAttemptRepository;
use DateTimeImmutable;
use DateTimeZone;

final class AttemptLimit implements Middleware
{
    public function __construct(
        private readonly AuthAttemptRepository $attempts,
        private readonly string $action,
        private readonly bool $record,
    ) {
    }

    public function process(Request $request, callable $next): Response
    {
        $ip = $request->clientIp();
        if ($ip === null) {
            return Response::error(500, 'internal_error', 'Не получилось выполнить запрос');
        }

        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->attempts->forgetOlderThan($now->modify('-' . AuthAttemptRepository::WINDOW_SECONDS . ' seconds'));
        $window = $this->attempts->windowFor($this->action);
        $since = $now->modify('-' . $window . ' seconds');
        $count = $this->attempts->countSince($ip, $this->action, $since);
        if ($count >= $this->attempts->limitFor($this->action)) {
            return Response::error(429, 'too_many_requests', 'Слишком много попыток. Подождите.', [
                'Retry-After' => (string) $this->attempts->lockSeconds(
                    $this->attempts->oldestSince($ip, $this->action, $since),
                    $now,
                    $window,
                ),
            ]);
        }

        if ($this->record) {
            $this->attempts->add($ip, $this->action, $now);
        }

        return $next($request);
    }
}
