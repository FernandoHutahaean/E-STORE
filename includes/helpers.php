<?php
// includes/helpers.php

if (!function_exists('formatRupiah')) {
    function formatRupiah($angka) {
        return 'Rp ' . number_format((float)$angka, 0, ',', '.');
    }
}

if (!function_exists('e')) {
    function e($value) {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('safe_image_ext')) {
    function safe_image_ext($tmp_path) {
        if (!is_file($tmp_path) || !@getimagesize($tmp_path)) {
            return null;
        }
        $mime = '';
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = finfo_file($finfo, $tmp_path) ?: '';
                finfo_close($finfo);
            }
        } elseif (function_exists('mime_content_type')) {
            $mime = mime_content_type($tmp_path) ?: '';
        }
        $map = [
            'image/jpeg' => 'jpg',
            'image/pjpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
        ];
        return $map[$mime] ?? null;
    }
}

if (!function_exists('safe_url')) {
    function safe_url($url, $fallback = '#') {
        $url = trim((string)($url ?? ''));
        if ($url === '') {
            return $fallback;
        }
        if (preg_match('/^\s*(javascript|data|vbscript):/i', $url)) {
            return $fallback;
        }
        return $url;
    }
}

if (!function_exists('safe_redirect_path')) {
    function safe_redirect_path($redirect, $fallback = 'index.php') {
        $redirect = trim((string)($redirect ?? ''));
        if ($redirect === '' || preg_match('#^(?:[a-z][a-z0-9+.-]*:|//)#i', $redirect) || strpos($redirect, "\r") !== false || strpos($redirect, "\n") !== false) {
            return $fallback;
        }
        return ltrim($redirect, '/');
    }
}
?>
