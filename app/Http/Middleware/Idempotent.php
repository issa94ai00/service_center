<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets the offline outbox resend a create safely.
 *
 * A device that saved a repair, expense or receipt while offline replays it
 * once the connection is back — and a dropped response means it may replay it
 * again. The request carries the key it was queued under; the first success is
 * remembered (per user, in the shop's own cache) and every repeat gets that
 * same answer back instead of a second record.
 *
 * Requests without the header pass through untouched.
 */
class Idempotent
{
    private const TTL_DAYS = 30;

    public function handle(Request $request, Closure $next): Response
    {
        $key = (string) $request->header('Idempotency-Key', '');

        if ($key === '' || ! $request->user()) {
            return $next($request);
        }

        if (! preg_match('/^[A-Za-z0-9-]{8,64}$/', $key)) {
            return response()->json(['message' => 'مفتاح الإرسال غير صالح.'], Response::HTTP_BAD_REQUEST);
        }

        $cacheKey = sprintf('idem:%d:%s:%s', $request->user()->id, $request->path(), $key);

        if ($replay = $this->replay($cacheKey)) {
            return $replay;
        }

        // Two replays racing (two tabs coming back online together) must not
        // both get through: the loser waits briefly, then reads the winner's answer.
        $lock = Cache::lock($cacheKey.':lock', 30);

        if (! $lock->get()) {
            try {
                $lock->block(10);
            } catch (\Illuminate\Contracts\Cache\LockTimeoutException) {
                // Not a rejection: the outbox keeps the entry and tries again.
                return response()->json(['message' => 'جارٍ حفظ هذا السجل، أعد المحاولة بعد قليل.'], Response::HTTP_SERVICE_UNAVAILABLE, ['Retry-After' => 10]);
            }
        }

        try {
            if ($replay = $this->replay($cacheKey)) {
                return $replay;
            }

            $response = $next($request);

            // Only a success is final. A validation error or a business rule is
            // answered afresh, so a corrected resend under the same key can pass.
            if ($response->isSuccessful()) {
                Cache::put($cacheKey, [
                    'status' => $response->getStatusCode(),
                    'body' => $response->getContent(),
                ], now()->addDays(self::TTL_DAYS));
            }

            return $response;
        } finally {
            $lock->release();
        }
    }

    private function replay(string $cacheKey): ?Response
    {
        $stored = Cache::get($cacheKey);

        if (! is_array($stored)) {
            return null;
        }

        return response($stored['body'], $stored['status'], [
            'Content-Type' => 'application/json',
            'Idempotent-Replayed' => 'true',
        ]);
    }
}
