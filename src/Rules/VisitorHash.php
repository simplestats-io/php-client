<?php

namespace SimpleStatsIo\PhpClient\Rules;

/**
 * The backend regenerates this hash when a client omits it, so every implementation must
 * produce the same bytes. Changing it splits visitors and is a breaking change.
 */
final class VisitorHash
{
    /**
     * @param  string  $day  the visitor day as Y-m-d
     * @param  string  $salt  the secret key (Laravel: config('app.key'))
     */
    public static function make(?string $ip, ?string $userAgent, string $day, string $salt): string
    {
        return substr(hash('sha256', $ip.$userAgent.$day.$salt), 0, 32);
    }
}
