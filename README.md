# PHP Client for SimpleStats.io

[![Latest Version on Packagist](https://img.shields.io/packagist/v/simplestats-io/php-client.svg?style=flat-square)](https://packagist.org/packages/simplestats-io/php-client)
[![Tests](https://github.com/simplestats-io/php-client/actions/workflows/run-tests.yml/badge.svg?branch=main)](https://github.com/simplestats-io/php-client/actions/workflows/run-tests.yml)
[![Check & fix styling](https://github.com/simplestats-io/php-client/actions/workflows/fix-php-code-style-issues.yml/badge.svg?branch=main)](https://github.com/simplestats-io/php-client/actions/workflows/fix-php-code-style-issues.yml)
[![License](https://img.shields.io/packagist/l/simplestats-io/php-client.svg?style=flat-square)](https://packagist.org/packages/simplestats-io/php-client)
<!--[![Total Downloads](https://img.shields.io/packagist/dt/simplestats-io/php-client.svg?style=flat-square)](https://packagist.org/packages/simplestats-io/php-client)-->

This is the official plain PHP client to send tracking data to [https://simplestats.io](https://simplestats.io). It works with any PHP 8.2+ application, no framework required.

For Laravel applications, use the dedicated [Laravel Client](https://github.com/simplestats-io/laravel-client) instead, which provides automatic middleware, observers, and queue integration.

## Introduction

_**SimpleStats**_ is **analytics that goes beyond simple page views**. Track **visitors**, **registrations**, and **payments**. Discover which channels actually drive **revenue**, not just traffic. With server-side tracking and filtering via [UTM](https://en.wikipedia.org/wiki/UTM_parameters) codes, you get detailed analysis of **marketing** efforts and clearly see which channels drive **revenue**. Effortlessly evaluate **ROI**, identify cost-effective user acquisition channels, and pinpoint the most effective performance channels. _SimpleStats_ is fully **GDPR compliant** and unaffected by ad blockers since all tracking occurs server-side.

![screenshot](https://simplestats.io/images/screenshot.png)

## Installation

```bash
composer require simplestats-io/php-client
```

## Quick Start

```php
use SimpleStatsIo\PhpClient\SimplestatsClient;
use SimpleStatsIo\PhpClient\TrackingData;
use SimpleStatsIo\PhpClient\VisitorHashGenerator;

$client = new SimplestatsClient([
    'api_token' => 'your-api-token',
]);

// Generate a GDPR-compliant visitor hash
$visitorHash = VisitorHashGenerator::generate(
    ip: $_SERVER['REMOTE_ADDR'],
    userAgent: $_SERVER['HTTP_USER_AGENT'],
    secretKey: 'your-secret-key'
);

// Auto-extract tracking data from the current request
$trackingData = TrackingData::fromGlobals(appUrl: 'https://yourapp.com');

// Track the visitor
$client->trackVisitor($visitorHash, $trackingData);
```

## Configuration

Pass a configuration array when creating the client:

```php
$client = new SimplestatsClient([
    'api_token'   => 'your-api-token',             // Required
    'api_url'     => 'https://simplestats.io/api/v1/', // Optional (default: SaaS URL)
    'timeout'     => 5,                             // Optional, seconds (default: 5)
    'max_retries' => 3,                             // Optional (default: 3)
    'enabled'     => true,                          // Optional (default: true)
    'bot_detection_cache' => null,                  // Optional, a DeviceDetector\Cache\CacheInterface (default: file cache in the temp dir)
]);
```

| Option | Type | Default | Description |
|---|---|---|---|
| `api_token` | string | (required) | Your project API token from SimpleStats |
| `api_url` | string | `https://simplestats.io/api/v1/` | API base URL (change for self-hosted) |
| `timeout` | int | `5` | HTTP request timeout in seconds |
| `max_retries` | int | `3` | Number of retries on transient failures |
| `enabled` | bool | `true` | Set to `false` to disable all tracking |
| `bot_detection_cache` | `DeviceDetector\Cache\CacheInterface` | file cache in the temp dir | Cache for the bot detection, see [Bot Filtering](#bot-filtering) |

When tracking is disabled, all methods return an empty array without making any HTTP requests.

## Usage

### Tracking Visitors

Track anonymous visitors with optional UTM parameters and metadata:

```php
$client->trackVisitor(
    visitorHash: $visitorHash,
    trackingData: $trackingData,
    time: new DateTimeImmutable() // optional, defaults to now
);
```

#### Bot Filtering

`trackVisitor()` does not send visitors whose user agent belongs to a bot, crawler, headless browser or HTTP library (e.g. curl), and returns an empty array for them, just like when tracking is disabled. The check uses [matomo/device-detector](https://github.com/matomo-org/device-detector) and the same rules as the SimpleStats backend. A visitor without a user agent is sent, and if the detection fails for any reason, the visitor is sent as well.

By default the parsed rules are kept as small PHP files in a private directory of the system temp dir (one directory per detector version, readable only by the PHP user), so they are not parsed again in every request, and OPcache keeps them in memory. If that directory cannot be used, the rules are parsed per request and tracking keeps working. To use your own cache instead, e.g. a PSR-16 cache through device-detector's bridge:

```php
use DeviceDetector\Cache\PSR16Bridge;

$client = new SimplestatsClient([
    'api_token' => 'your-api-token',
    'bot_detection_cache' => new PSR16Bridge($yourPsr16Cache),
]);
```

### Tracking User Registrations

```php
$client->trackUser(
    id: $user->id,
    registeredAt: new DateTimeImmutable($user->created_at),
    trackingData: $trackingData, // optional
    addLogin: true               // optional, also track a login event
);
```

### Tracking Logins

```php
$client->trackLogin(
    userId: $user->id,
    userRegisteredAt: new DateTimeImmutable($user->created_at),
    ip: $_SERVER['REMOTE_ADDR'],       // optional
    userAgent: $_SERVER['HTTP_USER_AGENT'], // optional
    time: new DateTimeImmutable()       // optional, defaults to now
);
```

### Tracking Payments

Amounts must be in **cents** (e.g., 2000 = $20.00). Currency must be [ISO 4217](https://en.wikipedia.org/wiki/ISO_4217) (EUR, USD, GBP, etc.).

Associate a payment with either a user or a visitor:

```php
// Payment linked to a registered user
$client->trackPayment(
    id: $payment->id,
    gross: 2000,
    net: 1680,
    currency: 'EUR',
    time: new DateTimeImmutable($payment->created_at),
    userId: $user->id,
    userRegisteredAt: new DateTimeImmutable($user->created_at)
);

// Payment linked to an anonymous visitor (e.g., guest checkout)
$client->trackPayment(
    id: $payment->id,
    gross: 2000,
    net: 1680,
    currency: 'EUR',
    time: new DateTimeImmutable($payment->created_at),
    visitorHash: $visitorHash
);
```

### Tracking Custom Events

```php
$client->trackCustomEvent(
    id: 'evt_123',
    name: 'subscription_upgraded',
    time: new DateTimeImmutable(),  // optional, defaults to now
    userId: $user->id,              // optional
    userRegisteredAt: new DateTimeImmutable($user->created_at) // optional
);
```

## Tracking Data

The `TrackingData` class holds visitor metadata (IP, user agent, UTM parameters, referer, page entry).

### Auto-extract from the current request

```php
$trackingData = TrackingData::fromGlobals(appUrl: 'https://yourapp.com');
```

This automatically extracts:
- **IP address** from proxy-aware headers (Cloudflare, Akamai, X-Forwarded-For, X-Real-IP, REMOTE_ADDR)
- **User agent** from the request
- **UTM parameters** from query string (`utm_source`, `utm_medium`, `utm_campaign`, `utm_term`, `utm_content`, `ref`, `adGroup`, `adGroupId`)
- **Referer** domain from the HTTP referer header
- **Page entry** path (URI without query string)

### Build manually

```php
$trackingData = new TrackingData(
    ip: '203.0.113.50',
    userAgent: 'Mozilla/5.0 ...',
    referer: 'google.com',
    source: 'google',
    medium: 'cpc',
    campaign: 'spring_sale',
    term: 'analytics tool',
    content: 'banner_ad',
    pageEntry: '/pricing',
);
```

## Visitor Hash Generator

Generate GDPR-compliant anonymized visitor identifiers. The hash rotates daily to prevent long-term tracking.

```php
use SimpleStatsIo\PhpClient\VisitorHashGenerator;

$hash = VisitorHashGenerator::generate(
    ip: $_SERVER['REMOTE_ADDR'],
    userAgent: $_SERVER['HTTP_USER_AGENT'],
    secretKey: 'your-secret-key',
    date: '2024-06-15' // optional, defaults to today
);
```

The generator creates a SHA-256 hash from IP + User-Agent + date + secret key, truncated to 32 characters. The daily date rotation ensures hashes are not persistent across days, keeping visitor tracking fully anonymous.

## Tracking Rules

The `SimpleStatsIo\PhpClient\Rules` namespace holds the framework-agnostic rules that the SimpleStats backend and the [Laravel Client](https://github.com/simplestats-io/laravel-client) use as well, so all of them track identically. You can use them in your own integration:

| Class | Purpose |
|---|---|
| `Bot::isBot($userAgent, $cache = null)` | Whether a user agent is a bot, crawler, headless browser or HTTP library (empty counts as bot) |
| `VisitorHash::make($ip, $userAgent, $day, $salt)` | The daily rotating visitor hash (used by `VisitorHashGenerator`) |
| `Host::extract($url)` / `Host::isOwn($url, $ownDomains)` | Bare host without `www.`, and whether it is one of your own domains (subdomains are not) |
| `PagePath::normalize($path)` | Page path as SimpleStats stores it, `null` for assets and files that are no pages |
| `PageView::qualifies($method, $status, $contentType, $headers)` | Whether a request is a page view a person saw (no prefetch, no XHR, an HTML response) |
| `TrackingCodes::resolve($query)` | UTM parameters and their aliases from a query array |
| `SubscriptionInterval::fromBillingCycle($unit, $count)` | Maps a billing cycle (e.g. `month` x 3) to the `interval` of a subscription payment |

Headers are passed as an array with lowercase names.

## Error Handling

The client throws specific exceptions you can catch:

```php
use SimpleStatsIo\PhpClient\Exceptions\ConfigurationException;
use SimpleStatsIo\PhpClient\Exceptions\ApiRequestFailed;

try {
    $client->trackVisitor($visitorHash, $trackingData);
} catch (ConfigurationException $e) {
    // Invalid configuration (e.g., missing api_token)
} catch (ApiRequestFailed $e) {
    // API request failed after retries
    $e->getMessage();    // Error description
    $e->statusCode;      // HTTP status code
    $e->responseBody;    // Raw response body
}
```

The HTTP client automatically retries on transient failures (connection errors, 429, 5xx) with exponential backoff.

## Performance: Non-Blocking Tracking

By default, all tracking calls are **synchronous** and block the current request. In production, you should avoid adding latency to your user-facing responses. Here are a few strategies:

- **`fastcgi_finish_request()`** (recommended for PHP-FPM): Send the response to the client first, then run tracking calls afterwards. Zero dependencies, works out of the box with PHP-FPM.
- **File/SQLite queue with cron**: Write tracking data to a local file or SQLite database, then process it in the background with a cron job. Most reliable approach, but requires a worker setup.
- **Guzzle async requests**: Use Guzzle's `requestAsync()` combined with `fastcgi_finish_request()` to run multiple tracking calls in parallel after the response is sent.

```php
// Example: fastcgi_finish_request()
echo $responseBody;
fastcgi_finish_request(); // Response is delivered to the client

$client->trackVisitor($visitorHash, $trackingData); // Runs in the background
```

## Testing

```bash
composer test
```

## Documentation

- [Official SimpleStats.io Documentation](https://simplestats.io/docs)
- [API Documentation](https://simplestats.io/docs/api-documentation.html)

## Security Vulnerabilities

Please review [our security policy](../../security/policy) on how to report security vulnerabilities.

## Credits

- [Zacharias Creutznacher](https://github.com/sairahcaz)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE) for more information.
