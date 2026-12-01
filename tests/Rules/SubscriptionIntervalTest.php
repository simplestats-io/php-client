<?php

use SimpleStatsIo\PhpClient\Rules\SubscriptionInterval;

it('keeps the wire values and period lengths', function () {
    expect(array_map(fn (SubscriptionInterval $interval): array => [$interval->value, $interval->months()], SubscriptionInterval::cases()))
        ->toBe([['month', 1], ['quarter', 3], ['year', 12]]);
});

it('maps a billing cycle to its interval', function (?string $unit, int $count, ?SubscriptionInterval $expected) {
    expect(SubscriptionInterval::fromBillingCycle($unit, $count))->toBe($expected);
})->with([
    'one month' => ['month', 1, SubscriptionInterval::Month],
    'three months, plural' => ['months', 3, SubscriptionInterval::Quarter],
    'twelve months' => ['month', 12, SubscriptionInterval::Year],
    'one year' => ['Year', 1, SubscriptionInterval::Year],
    'weekly' => ['week', 1, null],
    'six months' => ['month', 6, null],
    'two years' => ['year', 2, null],
    'unknown unit' => [null, 1, null],
]);
