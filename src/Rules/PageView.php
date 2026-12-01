<?php

namespace SimpleStatsIo\PhpClient\Rules;

/**
 * The header and status based rules that decide whether a request is a page view a person
 * actually saw. Framework specific signals (Inertia, Livewire, Turbo, htmx, ...) are left to
 * the caller.
 *
 * Headers are passed with lowercase names. A value may be a string or a list of strings
 * (Symfony HeaderBag::all(), PSR-7 getHeaders()), only the first one is read.
 */
final class PageView
{
    /**
     * The full rule for a plain page request, for callers that only see headers and status
     * (e.g. hits forwarded by an edge function).
     *
     * @param  array<string, mixed>  $headers
     */
    public static function qualifies(string $method, int $status, ?string $contentType, array $headers): bool
    {
        return strtoupper($method) === 'GET'
            && ! self::isSpeculative($headers)
            && self::isDocumentRequest($headers)
            && self::isPageResponse($status, $contentType);
    }

    /**
     * Browsers speculatively prefetch or prerender pages the visitor may never see.
     *
     * @param  array<string, mixed>  $headers
     */
    public static function isSpeculative(array $headers): bool
    {
        $secPurpose = (string) self::header($headers, 'sec-purpose');

        return str_contains($secPurpose, 'prefetch')
            || str_contains($secPurpose, 'prerender')
            || self::header($headers, 'purpose') === 'prefetch'
            || self::header($headers, 'x-moz') === 'prefetch';
    }

    /**
     * Browsers without Sec-Fetch headers (old ones, plain http clients) are judged by what
     * they accept.
     *
     * @param  array<string, mixed>  $headers
     */
    public static function isDocumentRequest(array $headers): bool
    {
        $dest = self::header($headers, 'sec-fetch-dest');

        if ($dest !== null) {
            return $dest === 'document';
        }

        return self::header($headers, 'x-requested-with') !== 'XMLHttpRequest'
            && str_contains((string) self::header($headers, 'accept'), 'text/html');
    }

    /**
     * Chromium sends Sec-Fetch headers with every request since v76, so a modern Chrome user
     * agent without them is a script with a faked user agent. Safari and Firefox are not
     * checked, their Sec-Fetch support arrived late and is less consistent.
     *
     * @param  array<string, mixed>  $headers
     */
    public static function hasInconsistentBrowserHeaders(?string $userAgent, array $headers): bool
    {
        return preg_match('/Chrome\/(\d+)/', (string) $userAgent, $matches) === 1
            && (int) $matches[1] >= 80
            && self::header($headers, 'sec-fetch-mode') === null;
    }

    /**
     * A 304 makes the browser show its cached copy and may carry no Content-Type.
     */
    public static function isPageResponse(int $status, ?string $contentType): bool
    {
        if ($status === 304) {
            return ($contentType ?? '') === '' || self::isHtml($contentType);
        }

        return self::isSuccessfulStatus($status) && self::isHtml($contentType);
    }

    public static function isSuccessfulStatus(int $status): bool
    {
        return $status >= 200 && $status <= 299 && $status !== 204 && $status !== 205;
    }

    public static function isHtml(?string $contentType): bool
    {
        return str_starts_with(strtolower((string) $contentType), 'text/html');
    }

    /**
     * @param  array<string, mixed>  $headers
     */
    private static function header(array $headers, string $name): ?string
    {
        $value = $headers[$name] ?? null;

        if (is_array($value)) {
            $value = $value[0] ?? null;
        }

        return is_scalar($value) ? (string) $value : null;
    }
}
