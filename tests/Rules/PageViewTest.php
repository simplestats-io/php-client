<?php

use SimpleStatsIo\PhpClient\Rules\PageView;

$browser = ['sec-fetch-dest' => 'document', 'sec-fetch-mode' => 'navigate', 'accept' => 'text/html'];

it('counts a browser navigation to an html page', function () use ($browser) {
    expect(PageView::qualifies('GET', 200, 'text/html; charset=UTF-8', $browser))->toBeTrue()
        ->and(PageView::qualifies('get', 200, 'TEXT/HTML', $browser))->toBeTrue();
});

it('does not count requests that are no page view', function (string $method, int $status, ?string $contentType, array $headers) use ($browser) {
    expect(PageView::qualifies($method, $status, $contentType, [...$browser, ...$headers]))->toBeFalse();
})->with([
    'post' => ['POST', 200, 'text/html', []],
    'json' => ['GET', 200, 'application/json', []],
    'not found' => ['GET', 404, 'text/html', []],
    'redirect' => ['GET', 302, 'text/html', []],
    'no content' => ['GET', 204, 'text/html', []],
    'reset content' => ['GET', 205, 'text/html', []],
    'image request' => ['GET', 200, 'text/html', ['sec-fetch-dest' => 'image']],
    'fetch request' => ['GET', 200, 'text/html', ['sec-fetch-dest' => 'empty']],
    'speculation rules prefetch' => ['GET', 200, 'text/html', ['sec-purpose' => 'prefetch;prerender']],
    'legacy prefetch' => ['GET', 200, 'text/html', ['purpose' => 'prefetch']],
    'firefox prefetch' => ['GET', 200, 'text/html', ['x-moz' => 'prefetch']],
    '304 with a non html type' => ['GET', 304, 'application/json', []],
]);

it('counts a not modified response without or with an html content type', function () use ($browser) {
    expect(PageView::qualifies('GET', 304, null, $browser))->toBeTrue()
        ->and(PageView::qualifies('GET', 304, '', $browser))->toBeTrue()
        ->and(PageView::qualifies('GET', 304, 'text/html', $browser))->toBeTrue();
});

it('judges browsers without Sec-Fetch headers by what they accept', function () {
    expect(PageView::isDocumentRequest(['accept' => 'text/html,application/xhtml+xml']))->toBeTrue()
        ->and(PageView::isDocumentRequest(['accept' => 'text/html', 'x-requested-with' => 'XMLHttpRequest']))->toBeFalse()
        ->and(PageView::isDocumentRequest(['accept' => '*/*']))->toBeFalse()
        ->and(PageView::isDocumentRequest([]))->toBeFalse();
});

it('reads the first value of header lists', function () {
    expect(PageView::isSpeculative(['sec-purpose' => ['prefetch']]))->toBeTrue()
        ->and(PageView::isDocumentRequest(['sec-fetch-dest' => ['document']]))->toBeTrue()
        ->and(PageView::isDocumentRequest(['sec-fetch-dest' => []]))->toBeFalse();
});

it('flags a modern Chrome user agent without Sec-Fetch-Mode', function (string $userAgent, array $headers, bool $expected) {
    expect(PageView::hasInconsistentBrowserHeaders($userAgent, $headers))->toBe($expected);
})->with([
    'chrome without' => ['Mozilla/5.0 Chrome/120.0.0.0 Safari/537.36', [], true],
    'chrome with' => ['Mozilla/5.0 Chrome/120.0.0.0 Safari/537.36', ['sec-fetch-mode' => 'navigate'], false],
    'old chrome' => ['Mozilla/5.0 Chrome/79.0 Safari/537.36', [], false],
    'safari' => ['Mozilla/5.0 (Macintosh) Version/17.0 Safari/605.1.15', [], false],
    'firefox' => ['Mozilla/5.0 Gecko/20100101 Firefox/120.0', [], false],
]);
