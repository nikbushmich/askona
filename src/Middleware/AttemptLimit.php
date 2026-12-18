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
            return Response::error(500, 'internal_error', 'Internal server error');
        }

        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $since = $now->modify('-' . AuthAttemptRepository::WINDOW_SECONDS . ' seconds');
        $this->attempts->forgetOlderThan($since);
        $count = $this->attempts->countSince($ip, $this->action, $since);
        if ($count >= AuthAttemptRepository::LIMIT) {
            return Response::error(429, 'too_many_requests', 'Too many attempts', [
                'Retry-After' => (string) $this->attempts->lockSeconds(
                    $this->attempts->oldestSince($ip, $this->action, $since),
                    $now,
                ),
            ]);
        }

        if ($this->record) {
            $this->attempts->add($ip, $this->action, $now);
        }

        return $next($request);
    }
}
