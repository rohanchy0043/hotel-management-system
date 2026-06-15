<?php

namespace App\Http\Controllers;

abstract class Controller
{
    protected function safeLocalRedirectPath(mixed $path): ?string
    {
        if (! is_string($path)
            || ! str_starts_with($path, '/')
            || str_starts_with($path, '//')
            || preg_match('/[\x00-\x20\x7f]/', $path)) {
            return null;
        }

        $parts = parse_url($path);
        if ($parts === false
            || isset($parts['scheme'])
            || isset($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])) {
            return null;
        }

        $decodedPath = rawurldecode($parts['path'] ?? '');
        if (! str_starts_with($decodedPath, '/')
            || str_starts_with($decodedPath, '//')
            || str_contains($decodedPath, '\\')
            || preg_match('/[\x00-\x20\x7f]/', $decodedPath)) {
            return null;
        }

        return $path;
    }
}
