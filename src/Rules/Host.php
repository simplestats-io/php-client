<?php

namespace SimpleStatsIo\PhpClient\Rules;

final class Host
{
    /**
     * Reduces a url, host or source value to its bare, lowercased host without a leading
     * "www.". Subdomains are kept. Returns an empty string when no host can be derived.
     */
    public static function extract(?string $value): string
    {
        if (empty($value)) {
            return '';
        }

        $host = parse_url($value, PHP_URL_HOST)
            ?? parse_url('https://'.$value, PHP_URL_HOST)
            ?? '';

        if (! is_string($host)) {
            return '';
        }

        $host = function_exists('mb_strtolower') ? mb_strtolower($host, 'UTF-8') : strtolower($host);

        return str_starts_with($host, 'www.') ? substr($host, 4) : $host;
    }

    /**
     * Only the exact host counts as own: a subdomain (docs.my-app.com) may be a separate
     * property whose traffic to the app is a legitimate referer.
     *
     * @param  iterable<mixed>  $ownDomains  urls or hosts, non-strings are ignored
     */
    public static function isOwn(?string $value, iterable $ownDomains): bool
    {
        $host = self::extract($value);

        if ($host === '') {
            return false;
        }

        foreach ($ownDomains as $domain) {
            if (is_string($domain) && self::extract($domain) === $host) {
                return true;
            }
        }

        return false;
    }
}
