<?php

namespace SimpleStatsIo\PhpClient\Rules;

/**
 * Entry pages and page views must read the same path, so every side normalizes with this.
 * Case is kept on purpose: entry pages were never lowercased and stored data must not move.
 * Query strings, fragments and length limits are up to the caller.
 */
final class PagePath
{
    public const NON_PAGE_EXTENSIONS = [
        // images
        'jpg', 'jpeg', 'png', 'apng', 'gif', 'bmp', 'webp', 'svg', 'tif', 'tiff', 'avif', 'ico',
        // documents
        'css', 'js', 'js.map', 'json', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'xml', 'yaml',
        // media
        'mp3', 'wav', 'flac', 'mp4', 'avi', 'mov', 'mkv', 'webm', 'ogg', 'wmv',
        // archive
        'zip', 'tar', 'gz', '7z', 'rar', 'bak', 'sql', 'tgz',
        // server
        'env', 'ini', 'sh', 'inc', 'exe', 'settings', 'back', 'fileupload', 'conf',
    ];

    /**
     * Returns null for paths of files that are no pages (images, assets, documents, ...).
     */
    public static function normalize(?string $path): ?string
    {
        if ($path === null) {
            return null;
        }

        if ($path !== '/' && str_ends_with($path, '/')) {
            $path = substr($path, 0, -1);
        }

        if (self::hasNonPageExtension($path)) {
            return null;
        }

        return $path;
    }

    /**
     * Matches only a dotted extension of the last path segment, so slugs that merely end in
     * those letters (e.g. "/accept-json", "/commit-hash", "/holding-you-back") stay pages.
     */
    public static function hasNonPageExtension(string $path): bool
    {
        $slash = strrpos($path, '/');
        $lastSegment = strtolower($slash === false ? $path : substr($path, $slash + 1));

        foreach (self::NON_PAGE_EXTENSIONS as $extension) {
            if (str_ends_with($lastSegment, '.'.$extension)) {
                return true;
            }
        }

        return false;
    }
}
