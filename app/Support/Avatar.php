<?php

namespace App\Support;

class Avatar
{
    /**
     * Avatar SVG lokal (data URI) pengganti layanan eksternal ui-avatars.com.
     */
    public static function dataUri(string $name, string $bg = '#5B1A1A', string $color = '#ffffff'): string
    {
        $name = trim($name) !== '' ? trim($name) : '?';
        $parts = preg_split('/\s+/u', $name) ?: [$name];
        $initials = mb_strtoupper(mb_substr($parts[0], 0, 1));
        if (count($parts) > 1) {
            $initials .= mb_strtoupper(mb_substr($parts[count($parts) - 1], 0, 1));
        }

        $bg = preg_match('/^#[0-9A-Fa-f]{3,8}$/', $bg) ? $bg : '#5B1A1A';
        $color = preg_match('/^#[0-9A-Fa-f]{3,8}$/', $color) ? $color : '#ffffff';
        $safeInitials = htmlspecialchars($initials, ENT_QUOTES | ENT_XML1, 'UTF-8');

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="128" height="128" viewBox="0 0 128 128">'
            .'<rect width="128" height="128" fill="'.$bg.'"/>'
            .'<text x="50%" y="50%" dy=".35em" text-anchor="middle" fill="'.$color
            .'" font-family="Arial, sans-serif" font-size="52" font-weight="600">'.$safeInitials.'</text></svg>';

        return 'data:image/svg+xml;charset=UTF-8,'.rawurlencode($svg);
    }
}
