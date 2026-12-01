<?php

namespace SimpleStatsIo\PhpClient\Rules;

use DeviceDetector\Cache\CacheInterface;
use DeviceDetector\DeviceDetector;

final class Bot
{
    /**
     * Changes whenever this rule or the detector changes, so callers that cache verdicts
     * key on it instead of on a version number someone has to remember to raise.
     */
    public static function fingerprint(): string
    {
        return DeviceDetector::VERSION.':'.hash_file('xxh128', __FILE__);
    }

    /**
     * Without a cache device-detector uses its in-process StaticCache, which parses its
     * ~1.7 MB of regex YAML again in every process (every request under PHP-FPM).
     */
    public static function isBot(?string $userAgent, ?CacheInterface $cache = null): bool
    {
        if ($userAgent === null || $userAgent === '') {
            return true;
        }

        $detector = new DeviceDetector($userAgent);
        $detector->discardBotInformation();

        if ($cache !== null) {
            $detector->setCache($cache);
        }

        $detector->parse();

        if ($detector->isBot()) {
            return true;
        }

        // device-detector treats headless browsers as regular browsers, but they are
        // practically always automation, so match the User-Agent token directly.
        if (stripos($userAgent, 'headless') !== false) {
            return true;
        }

        // Real visitors come from browsers or mobile apps. HTTP libraries (curl,
        // python-requests, Go-http-client, ...), feed readers, media players and PIM
        // clients (email apps) almost always mean scripted traffic in web analytics.
        return ! $detector->isBrowser() && ! $detector->isMobileApp();
    }
}
