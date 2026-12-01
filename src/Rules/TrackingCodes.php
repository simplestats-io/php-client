<?php

namespace SimpleStatsIo\PhpClient\Rules;

final class TrackingCodes
{
    /**
     * The query parameters read per tracking code, the first non-empty one wins. The referer
     * is no tracking code: it comes from the Referer header, never from the query.
     */
    public const DEFAULTS = [
        'source' => ['utm_source', 'ref'],
        'medium' => ['utm_medium', 'adGroup', 'adGroupId'],
        'campaign' => ['utm_campaign'],
        'term' => ['utm_term'],
        'content' => ['utm_content'],
    ];

    /**
     * @param  array<string, mixed>  $query
     * @param  array<string, list<string>>  $aliases
     * @return array<string, string|null> keyed like $aliases
     */
    public static function resolve(array $query, array $aliases = self::DEFAULTS): array
    {
        $codes = [];

        foreach ($aliases as $code => $names) {
            $codes[$code] = null;

            foreach ($names as $name) {
                $value = $query[$name] ?? null;

                if (! empty($value) && is_scalar($value)) {
                    $codes[$code] = (string) $value;

                    break;
                }
            }
        }

        return $codes;
    }
}
