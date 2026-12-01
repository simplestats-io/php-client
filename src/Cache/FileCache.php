<?php

namespace SimpleStatsIo\PhpClient\Cache;

use DeviceDetector\Cache\CacheInterface;
use DeviceDetector\DeviceDetector;
use Throwable;

/**
 * Keeps device-detector's parsed rules on disk between requests, so PHP-FPM does not parse
 * the YAML again in every request. The files only return a var_export array, which OPcache
 * keeps as an immutable array in shared memory. They are included, so a directory or file
 * another user created or can write to is never read (isUsable()). Every failure counts as
 * a cache miss, so the detector simply parses again.
 */
final class FileCache implements CacheInterface
{
    private readonly string $directory;

    public function __construct(?string $directory = null)
    {
        $this->directory = rtrim($directory ?? self::defaultDirectory(), '/\\').DIRECTORY_SEPARATOR.DeviceDetector::VERSION;
    }

    public function fetch(string $id)
    {
        try {
            if (! $this->isUsable()) {
                return false;
            }

            $path = $this->path($id);

            if (! is_file($path) || ! $this->isOwn($path)) {
                return false;
            }

            return include $path;
        } catch (Throwable) {
            return false;
        }
    }

    public function contains(string $id): bool
    {
        return $this->isUsable() && is_file($this->path($id)) && $this->isOwn($this->path($id));
    }

    public function save(string $id, $data, int $lifeTime = 0): bool
    {
        try {
            if (! is_dir($this->directory) && ! $this->createDirectory() && ! is_dir($this->directory)) {
                return false;
            }

            if (! $this->isUsable()) {
                return false;
            }

            // written to a temporary file first, so a parallel request never reads half a file
            $temporary = $this->path($id).'.'.bin2hex(random_bytes(4)).'.tmp';

            if (@file_put_contents($temporary, '<?php return '.var_export($data, true).';') === false) {
                return false;
            }

            if (@rename($temporary, $this->path($id))) {
                return true;
            }

            @unlink($temporary);

            return false;
        } catch (Throwable) {
            return false;
        }
    }

    public function delete(string $id): bool
    {
        return ! is_file($this->path($id)) || @unlink($this->path($id));
    }

    public function flushAll(): bool
    {
        foreach (glob($this->directory.DIRECTORY_SEPARATOR.'*.php') ?: [] as $file) {
            @unlink($file);
        }

        return true;
    }

    private function path(string $id): string
    {
        return $this->directory.DIRECTORY_SEPARATOR.hash('xxh128', $id).'.php';
    }

    /**
     * A directory another user created or can write to could hold manipulated rules.
     */
    private function isUsable(): bool
    {
        if (! is_dir($this->directory) || ! is_writable($this->directory)) {
            return false;
        }

        $permissions = @fileperms($this->directory);

        return $this->isOwn($this->directory) && $permissions !== false && ($permissions & 0o022) === 0;
    }

    // An error handler instead of @, which a host app with a strict error handler still sees.
    private function createDirectory(): bool
    {
        set_error_handler(static fn (): bool => true);

        try {
            return mkdir($this->directory, 0700, true);
        } finally {
            restore_error_handler();
        }
    }

    private function isOwn(string $path): bool
    {
        return ! function_exists('posix_geteuid') || @fileowner($path) === posix_geteuid();
    }

    private static function defaultDirectory(): string
    {
        $user = function_exists('posix_geteuid') ? (string) posix_geteuid() : get_current_user();

        return sys_get_temp_dir().DIRECTORY_SEPARATOR.'simplestats-device-detector-'.preg_replace('/[^A-Za-z0-9_-]/', '', $user);
    }
}
