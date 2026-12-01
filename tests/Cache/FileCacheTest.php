<?php

use SimpleStatsIo\PhpClient\Cache\FileCache;
use SimpleStatsIo\PhpClient\Rules\Bot;

beforeEach(function () {
    $this->directory = sys_get_temp_dir().'/simplestats-file-cache-test-'.bin2hex(random_bytes(4));
});

afterEach(function () {
    exec('rm -rf '.escapeshellarg($this->directory));
});

it('stores and reads back what device-detector saves', function () {
    $cache = new FileCache($this->directory);

    expect($cache->fetch('regexes'))->toBeFalse()
        ->and($cache->save('regexes', [['regex' => 'Chrome/(\d+)', 'name' => 'Chrome']]))->toBeTrue()
        ->and($cache->contains('regexes'))->toBeTrue()
        ->and((new FileCache($this->directory))->fetch('regexes'))->toBe([['regex' => 'Chrome/(\d+)', 'name' => 'Chrome']]);
});

it('fills the cache on the first detection and classifies the same with it', function () {
    $userAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';

    expect(Bot::isBot($userAgent, new FileCache($this->directory)))->toBeFalse()
        ->and(glob($this->directory.'/*/*.php'))->not->toBeEmpty()
        ->and(Bot::isBot($userAgent, new FileCache($this->directory)))->toBeFalse()
        ->and(Bot::isBot('curl/8.4.0', new FileCache($this->directory)))->toBeTrue();
});

it('ignores a directory other users can write to', function () {
    $cache = new FileCache($this->directory);
    $cache->save('regexes', ['a']);
    chmod(glob($this->directory.'/*')[0], 0777);

    expect($cache->fetch('regexes'))->toBeFalse()
        ->and($cache->save('regexes', ['b']))->toBeFalse();
});

it('treats an unwritable location as a cache miss', function () {
    $cache = new FileCache('/proc/simplestats-not-writable');

    expect($cache->save('regexes', ['a']))->toBeFalse()
        ->and($cache->fetch('regexes'))->toBeFalse();
});
