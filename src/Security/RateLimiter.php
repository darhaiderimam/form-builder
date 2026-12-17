<?php

declare(strict_types=1);

namespace App\Security;

/**
 * Simple file-backed rate limiter suitable for single-node Docker demos.
 */
final class RateLimiter
{
    public function __construct(
        private readonly string $storageDir,
        private readonly int $limit,
        private readonly int $windowSeconds
    ) {
        if (!is_dir($this->storageDir)) {
            mkdir($this->storageDir, 0775, true);
        }
    }

    /** @return array{allowed: bool, limit: int, remaining: int, reset: int} */
    public function hit(string $key): array
    {
        $safe = preg_replace('/[^a-zA-Z0-9._-]/', '_', $key) ?: 'unknown';
        $path = $this->storageDir . '/' . $safe . '.json';
        $now = time();
        $bucket = ['start' => $now, 'count' => 0];

        if (is_file($path)) {
            $raw = json_decode((string) file_get_contents($path), true);
            if (is_array($raw) && isset($raw['start'], $raw['count'])) {
                $bucket = ['start' => (int) $raw['start'], 'count' => (int) $raw['count']];
            }
        }

        if ($now - $bucket['start'] >= $this->windowSeconds) {
            $bucket = ['start' => $now, 'count' => 0];
        }

        $bucket['count']++;
        file_put_contents($path, json_encode($bucket), LOCK_EX);

        $reset = max(1, $this->windowSeconds - ($now - $bucket['start']));
        $allowed = $bucket['count'] <= $this->limit;
        $remaining = max(0, $this->limit - $bucket['count']);

        return [
            'allowed' => $allowed,
            'limit' => $this->limit,
            'remaining' => $remaining,
            'reset' => $reset,
        ];
    }
}
