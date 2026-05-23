<?php

/**
 * Standalone media server for school branding assets.
 *
 * Public safety constraints:
 * - Serves only approved image extensions.
 * - Serves only files under approved roots via canonical realpath checks.
 * - Never serves arbitrary files from public root.
 */

declare(strict_types=1);

$allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
$path = (string) ($_GET['path'] ?? '');
$school = (int) ($_GET['school'] ?? 0);
$kind = strtolower(trim((string) ($_GET['kind'] ?? '')));

$scriptDir = __DIR__;
$domainRoot = dirname($scriptDir);
$approvedRoots = resolveApprovedRoots($scriptDir, $domainRoot);

if ($path !== '') {
    $relative = sanitizeRelativePath($path);
    if ($relative === null) {
        notFound();
    }

    $resolved = resolveFromRelativePath($relative, $approvedRoots, $allowedExtensions);
    if ($resolved === null) {
        notFound();
    }

    serveFile($resolved);
    exit;
}

if ($school > 0 && $kind !== '') {
    $resolved = resolveBySchoolAndKind($school, $kind, $approvedRoots, $allowedExtensions);
    if ($resolved !== null) {
        serveFile($resolved);
        exit;
    }

    // Return transparent 1x1 PNG as fallback instead of 404.
    http_response_code(200);
    header('Content-Type: image/png');
    header('Cache-Control: public, max-age=86400');
    header('Content-Length: 67');
    echo base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    exit;
}

http_response_code(400);
echo 'Missing path or school+kind';
exit;

function resolveApprovedRoots(string $scriptDir, string $domainRoot): array
{
    $roots = [];

    if (basename($scriptDir) === 'public_html') {
        $roots[] = $domainRoot.'/elearn/storage/app/public';
        $roots[] = $scriptDir.'/storage';
        $roots[] = $scriptDir.'/images/schools';
    } else {
        $appRoot = dirname($scriptDir);
        $roots[] = $appRoot.'/storage/app/public';
        $roots[] = $scriptDir.'/storage';
        $roots[] = $scriptDir.'/images/schools';
        $roots[] = dirname($appRoot).'/public_html/storage';
        $roots[] = dirname($appRoot).'/public_html/images/schools';

        if (is_dir($domainRoot.'/elearn/storage/app/public')) {
            $roots[] = $domainRoot.'/elearn/storage/app/public';
        }
    }

    $normalized = [];
    foreach (array_unique($roots) as $root) {
        $real = realpath($root);
        if ($real !== false && is_dir($real)) {
            $normalized[] = rtrim(str_replace('\\', '/', $real), '/');
        }
    }

    return array_values(array_unique($normalized));
}

function sanitizeRelativePath(string $path): ?string
{
    $candidate = str_replace('\\', '/', rawurldecode($path));
    $candidate = preg_replace('#/+#', '/', $candidate ?? '');
    $candidate = trim((string) $candidate, '/');

    if ($candidate === '' || str_contains($candidate, '..')) {
        return null;
    }

    foreach (['storage/app/public/', 'public/storage/', 'storage/'] as $prefix) {
        if (str_starts_with($candidate, $prefix)) {
            $candidate = ltrim(substr($candidate, strlen($prefix)), '/');
            break;
        }
    }

    return $candidate === '' ? null : $candidate;
}

function resolveFromRelativePath(string $relative, array $approvedRoots, array $allowedExtensions): ?string
{
    foreach ($approvedRoots as $root) {
        $full = $root.'/'.$relative;
        $resolved = realpath($full);
        if ($resolved === false || ! is_file($resolved)) {
            continue;
        }
        if (! isWithinApprovedRoot($resolved, $approvedRoots)) {
            continue;
        }
        if (! hasAllowedExtension($resolved, $allowedExtensions)) {
            continue;
        }

        return $resolved;
    }

    return null;
}

function resolveBySchoolAndKind(int $school, string $kind, array $approvedRoots, array $allowedExtensions): ?string
{
    $namePatterns = match ($kind) {
        'logo' => ['logo'],
        'cover' => ['cover'],
        'footer-logo', 'footer_logo', 'footer' => ['footer-logo', 'footer_logo'],
        'seal' => ['school logo', 'school-logo', 'school_logo', 'edu_logo'],
        default => [],
    };

    if ($namePatterns === []) {
        return null;
    }

    $schoolRoots = [];
    foreach ($approvedRoots as $root) {
        $schoolRoots[] = $root.'/schools/'.$school;
    }

    foreach ($schoolRoots as $dir) {
        $resolvedDir = realpath($dir);
        if ($resolvedDir === false || ! is_dir($resolvedDir)) {
            continue;
        }
        if (! isWithinApprovedRoot($resolvedDir, $approvedRoots)) {
            continue;
        }

        $files = @scandir($resolvedDir);
        if (! is_array($files)) {
            continue;
        }

        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }

            $fullPath = $resolvedDir.'/'.$file;
            if (! is_file($fullPath) || ! hasAllowedExtension($fullPath, $allowedExtensions)) {
                continue;
            }

            $nameNoExt = strtolower((string) pathinfo($file, PATHINFO_FILENAME));
            foreach ($namePatterns as $pattern) {
                if ($nameNoExt === strtolower($pattern)) {
                    return $fullPath;
                }
            }
        }
    }

    return null;
}

function isWithinApprovedRoot(string $path, array $approvedRoots): bool
{
    $normalized = rtrim(str_replace('\\', '/', $path), '/');
    foreach ($approvedRoots as $root) {
        if ($normalized === $root || str_starts_with($normalized, $root.'/')) {
            return true;
        }
    }

    return false;
}

function hasAllowedExtension(string $path, array $allowedExtensions): bool
{
    $extension = strtolower((string) pathinfo($path, PATHINFO_EXTENSION));

    return in_array($extension, $allowedExtensions, true);
}

function notFound(): void
{
    http_response_code(404);
    echo 'Not found';
    exit;
}

function serveFile(string $absolutePath): void
{
    $ext = strtolower((string) pathinfo($absolutePath, PATHINFO_EXTENSION));
    $mimeMap = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'svg' => 'image/svg+xml',
    ];

    if (! isset($mimeMap[$ext])) {
        notFound();
    }

    $etag = '"'.md5($absolutePath.filemtime($absolutePath).filesize($absolutePath)).'"';
    if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && trim((string) $_SERVER['HTTP_IF_NONE_MATCH']) === $etag) {
        http_response_code(304);

        return;
    }

    header('X-Content-Type-Options: nosniff');
    header('Content-Type: '.$mimeMap[$ext]);
    header('Content-Length: '.filesize($absolutePath));
    header('ETag: '.$etag);
    header('Cache-Control: public, max-age=300, must-revalidate');
    readfile($absolutePath);
}
