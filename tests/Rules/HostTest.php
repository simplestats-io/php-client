<?php

use SimpleStatsIo\PhpClient\Rules\Host;

it('reduces a value to its bare lowercased host', function (?string $value, string $expected) {
    expect(Host::extract($value))->toBe($expected);
})->with([
    'url' => ['https://www.Example.com/path?x=1', 'example.com'],
    'bare host' => ['example.com', 'example.com'],
    'www host' => ['WWW.example.com', 'example.com'],
    'subdomain is kept' => ['https://docs.example.com', 'docs.example.com'],
    'www in the middle is kept' => ['https://app.www.example.com', 'app.www.example.com'],
    'port is dropped' => ['http://localhost:8000/x', 'localhost'],
    'non ascii is lowercased' => ['https://MÜNCHEN.de', 'münchen.de'],
    'empty' => ['', ''],
    'zero' => ['0', ''],
    'null' => [null, ''],
]);

it('treats only the exact own host as own', function (?string $value, array $ownDomains, bool $expected) {
    expect(Host::isOwn($value, $ownDomains))->toBe($expected);
})->with([
    'same host' => ['https://example.com/a', ['https://example.com'], true],
    'www is ignored' => ['www.example.com', ['https://example.com'], true],
    'any of several' => ['https://shop.example.org', ['https://example.com', 'shop.example.org'], true],
    'subdomain is foreign' => ['https://docs.example.com', ['https://example.com'], false],
    'substring is foreign' => ['https://notexample.com', ['https://example.com'], false],
    'no own domain' => ['https://example.com', [null, ''], false],
    'non string own domain' => ['https://example.com', [['example.com'], 42], false],
    'empty value' => ['', ['https://example.com'], false],
]);
