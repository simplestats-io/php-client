<?php

namespace SimpleStatsIo\PhpClient;

use DeviceDetector\Cache\CacheInterface;
use GuzzleHttp\HandlerStack;
use SimpleStatsIo\PhpClient\Cache\FileCache;
use SimpleStatsIo\PhpClient\Exceptions\ConfigurationException;

final class Config
{
    public readonly string $apiUrl;

    public readonly string $apiToken;

    public readonly int $timeout;

    public readonly int $maxRetries;

    public readonly bool $enabled;

    public readonly ?HandlerStack $handler;

    public readonly ?CacheInterface $botDetectionCache;

    /**
     * @param  array{
     *     api_token: string,
     *     api_url?: string,
     *     timeout?: int,
     *     max_retries?: int,
     *     enabled?: bool,
     *     handler?: HandlerStack,
     *     bot_detection_cache?: CacheInterface
     * }  $config
     */
    public function __construct(array $config)
    {
        if (empty($config['api_token'])) {
            throw new ConfigurationException('The "api_token" configuration is required.');
        }

        $this->apiToken = $config['api_token'];
        $this->apiUrl = rtrim($config['api_url'] ?? 'https://simplestats.io/api/v1/', '/').'/';
        $this->timeout = $config['timeout'] ?? 5;
        $this->maxRetries = $config['max_retries'] ?? 3;
        $this->enabled = $config['enabled'] ?? true;
        $this->handler = $config['handler'] ?? null;
        // a file cache by default, so PHP-FPM does not parse the detector rules in every request
        $this->botDetectionCache = $config['bot_detection_cache'] ?? new FileCache;
    }
}
