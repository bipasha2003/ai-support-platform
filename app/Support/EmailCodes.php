<?php

namespace App\Support;

use App\Mail\OneTimeCodeMail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Six-digit codes that prove someone can read an email address.
 *
 * A code works once, for ten minutes, and allows five guesses. Only a keyed
 * hash is stored, so the cache never contains a usable code.
 */
class EmailCodes
{
    public const int MINUTES_VALID = 10;

    private const int MAX_GUESSES = 5;

    /**
     * @param  string  $purpose  Keeps a code for one place from working in another
     * @return bool False if too many codes were requested
     */
    public function send(string $purpose, string $email, string $senderName): bool
    {
        // Per address, so nobody's inbox can be flooded. Per IP, so nobody can try many addresses.
        $limits = ["email-code:{$this->key($purpose, $email)}" => 5, 'email-code-ip:'.request()->ip() => 20];

        foreach ($limits as $key => $maximum) {
            if (RateLimiter::tooManyAttempts($key, $maximum)) {
                return false;
            }
        }

        foreach (array_keys($limits) as $key) {
            RateLimiter::hit($key, decaySeconds: 3600);
        }

        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);
        $key = $this->key($purpose, $email);

        Cache::put("{$key}:guesses", 0, now()->addMinutes(self::MINUTES_VALID));
        Cache::put("{$key}:hash", $this->hash($key, $code), now()->addMinutes(self::MINUTES_VALID));

        Mail::to($email)->queue(new OneTimeCodeMail($senderName, $code));

        return true;
    }

    public function check(string $purpose, string $email, string $code): bool
    {
        $key = $this->key($purpose, $email);
        $hash = Cache::get("{$key}:hash");

        if (! is_string($hash)) {
            return false;
        }

        // Counted before comparing, so guesses sent at the same moment all count.
        if (Cache::increment("{$key}:guesses") > self::MAX_GUESSES) {
            Cache::forget("{$key}:hash");

            return false;
        }

        // Only one request can remove the hash, so only one can use the code.
        return hash_equals($hash, $this->hash($key, $code)) && Cache::forget("{$key}:hash");
    }

    private function key(string $purpose, string $email): string
    {
        return $purpose.':'.hash('sha256', Str::lower($email));
    }

    private function hash(string $key, string $code): string
    {
        return hash_hmac('sha256', $key.$code, config('app.key'));
    }
}
