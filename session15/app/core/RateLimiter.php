<?php
declare(strict_types=1);

namespace App\Core;

/**
 * File-based rate limiter: at most $maxAttempts hits per key (e.g. "login|<ip>") within $windowSeconds.
 * Once the limit is reached the key is locked for the whole window. State lives in
 * storage/ratelimit/<sha256(key)>.json as {"attempts": [timestamps], "locked_until": int}.
 */
final class RateLimiter
{
    public function __construct(
        private readonly string $directory,
        private readonly int $maxAttempts = 5,
        private readonly int $windowSeconds = 900,   // 15 minutes
    ) {
    }

    /** Seconds until the key is unlocked (0 = not locked). */
    public function lockedFor(string $key): int
    {
        return max(0, $this->load($key)['locked_until'] - time());
    }

    /** Whole minutes left, rounded up, for messages like "try again in 15 minutes". */
    public function minutesLeft(string $key): int
    {
        return (int) ceil($this->lockedFor($key) / 60);
    }

    /**
     * Atomically records one attempt unless the key is locked. Returns false (nothing recorded) while locked.
     * Read + update + write happen under one exclusive file lock, so parallel requests cannot slip past the limit.
     */
    public function attempt(string $key): bool
    {
        $handle = @fopen($this->file($key), 'c+');
        if ($handle === false) {
            error_log('RateLimiter: cannot write to ' . $this->directory);
            return true;
        }
        flock($handle, LOCK_EX);
        $state = $this->parse((string) stream_get_contents($handle));
        $allowed = $state['locked_until'] <= time();
        if ($allowed) {
            $state['attempts'][] = time();
            if (count($state['attempts']) >= $this->maxAttempts) {
                $state['locked_until'] = time() + $this->windowSeconds;
            }
            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, (string) json_encode($state));
            fflush($handle);
        }
        flock($handle, LOCK_UN);
        fclose($handle);
        return $allowed;
    }

    /** Forgets the key (e.g. after a successful login). */
    public function clear(string $key): void
    {
        $file = $this->file($key);
        if (is_file($file)) {
            unlink($file);
        }
    }

    /** Current state, read under a shared lock so a half-written file is never seen. */
    private function load(string $key): array
    {
        $handle = is_file($this->file($key)) ? @fopen($this->file($key), 'r') : false;
        if ($handle === false) {
            return $this->parse('');
        }
        flock($handle, LOCK_SH);
        $json = (string) stream_get_contents($handle);
        flock($handle, LOCK_UN);
        fclose($handle);
        return $this->parse($json);
    }

    /** Decodes the stored JSON and drops attempts older than the window (old entries clean themselves up). */
    private function parse(string $json): array
    {
        $data = json_decode($json, true);
        $cutoff = time() - $this->windowSeconds;
        $attempts = array_values(array_filter(
            is_array($data['attempts'] ?? null) ? $data['attempts'] : [],
            static fn($t) => is_int($t) && $t > $cutoff
        ));
        return ['attempts' => $attempts, 'locked_until' => is_int($data['locked_until'] ?? null) ? $data['locked_until'] : 0];
    }

    /** Hashing the key keeps IPs (and any odd characters) out of file names. */
    private function file(string $key): string
    {
        return $this->directory . '/' . hash('sha256', $key) . '.json';
    }
}
