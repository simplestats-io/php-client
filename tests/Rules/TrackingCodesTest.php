<?php

use SimpleStatsIo\PhpClient\Rules\TrackingCodes;

it('takes the first non-empty alias per tracking code', function () {
    expect(TrackingCodes::resolve([
        'utm_source' => '',
        'ref' => 'newsletter',
        'adGroup' => 'brand',
        'adGroupId' => '42',
        'utm_campaign' => 'bf',
    ]))->toBe([
        'source' => 'newsletter',
        'medium' => 'brand',
        'campaign' => 'bf',
        'term' => null,
        'content' => null,
    ]);
});

it('never reads the referer from the query', function () {
    expect(TrackingCodes::resolve(['referer' => 'google.com', 'referrer' => 'google.com'])['source'])->toBeNull();
});

it('ignores empty and non-scalar values', function () {
    expect(TrackingCodes::resolve(['utm_source' => ['x'], 'ref' => '0', 'utm_medium' => 'cpc']))
        ->toMatchArray(['source' => null, 'medium' => 'cpc']);
});

it('accepts custom aliases', function () {
    expect(TrackingCodes::resolve(['src' => 'x'], ['source' => ['src']]))->toBe(['source' => 'x']);
});
