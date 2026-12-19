<?php

declare(strict_types=1);

if (! function_exists('asset_url')) {
    /**
     * URL of a file under public/, with its modification time appended so a
     * browser fetches it again after a deploy instead of serving a stale copy.
     */
    function asset_url(string $path): string
    {
        $path = ltrim($path, '/');
        $file = FCPATH . $path;

        return base_url($path) . (is_file($file) ? '?v=' . filemtime($file) : '');
    }
}
