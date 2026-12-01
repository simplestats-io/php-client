<?php

use DeviceDetector\Cache\StaticCache;
use SimpleStatsIo\PhpClient\Rules\Bot;

it('classifies user agents', function (?string $userAgent, bool $expected) {
    expect(Bot::isBot($userAgent))->toBe($expected);
})->with([
    'desktop browser' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36', false],
    'mobile browser' => ['Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1', false],
    'mobile app' => ['Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148 [FBAN/FBIOS;FBAV/440.0.0.0]', false],
    'googlebot' => ['Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)', true],
    'curl' => ['curl/8.4.0', true],
    'python-requests' => ['python-requests/2.31.0', true],
    'headless chrome' => ['Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/120.0.0.0 Safari/537.36', true],
    'headless token in any case' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36 HEADLESS', true],
    'empty' => ['', true],
    'null' => [null, true],
]);

it('uses the given cache', function () {
    $cache = new class extends StaticCache
    {
        public int $fetches = 0;

        public function fetch(string $id)
        {
            $this->fetches++;

            return parent::fetch($id);
        }
    };

    Bot::isBot('curl/8.4.0', $cache);

    expect($cache->fetches)->toBeGreaterThan(0);
});

it('has a fingerprint of the detector version and the rule itself', function () {
    expect(Bot::fingerprint())
        ->toStartWith(DeviceDetector\DeviceDetector::VERSION.':')
        ->toBe(Bot::fingerprint());
});
