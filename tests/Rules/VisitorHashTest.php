<?php

use SimpleStatsIo\PhpClient\Rules\VisitorHash;
use SimpleStatsIo\PhpClient\VisitorHashGenerator;

// Computed with the backend's and the Laravel client's implementation before the rule moved
// here. Any change of this value splits every visitor of the day: it is a breaking change.
const FIXED_VISITOR_HASH = 'a1f61d33f4153f43f79c0a0fdd6a5690';

it('keeps the hash byte-identical to the backend and the Laravel client', function () {
    expect(VisitorHash::make('203.0.113.50', 'Mozilla/5.0 (Macintosh)', '2026-12-01', 'base64:fixed-test-key'))
        ->toBe(FIXED_VISITOR_HASH)
        ->and(VisitorHashGenerator::generate('203.0.113.50', 'Mozilla/5.0 (Macintosh)', 'base64:fixed-test-key', '2026-12-01'))
        ->toBe(FIXED_VISITOR_HASH);
});

it('treats a missing ip or user agent as an empty string', function () {
    expect(VisitorHash::make(null, null, '2026-12-01', 'salt'))
        ->toBe(VisitorHash::make('', '', '2026-12-01', 'salt'));
});
