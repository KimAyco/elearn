<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\School;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PublicSchoolController extends Controller
{
    private const ALLOWED_MEDIA_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];

    /**
     * Scan known directories for a school branding file by kind.
     *
     * @return string|null Absolute path to the first matching file.
     */
    private function findSchoolFile(int $schoolId, string $kind): ?string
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

        $searchRoots = [
            storage_path('app/public/schools/'.$schoolId),
            dirname(base_path()).'/public_html/storage/schools/'.$schoolId,
            public_path('storage/schools/'.$schoolId),
            public_path('images/schools/'.$schoolId),
            dirname(base_path()).'/public_html/images/schools/'.$schoolId,
        ];

        foreach ($searchRoots as $root) {
            if (! is_dir($root)) {
                continue;
            }

            $files = @scandir($root);
            if ($files === false) {
                continue;
            }

            foreach ($files as $file) {
                if ($file === '.' || $file === '..') {
                    continue;
                }

                $nameWithoutExt = pathinfo($file, PATHINFO_FILENAME);
                $lower = strtolower($nameWithoutExt);

                foreach ($namePatterns as $pattern) {
                    if ($lower === strtolower($pattern)) {
                        $fullPath = $root.DIRECTORY_SEPARATOR.$file;
                        if (is_file($fullPath)) {
                            return $fullPath;
                        }
                    }
                }
            }
        }

        return null;
    }

    public function schoolMedia(School $school, string $kind): BinaryFileResponse
    {
        $resolvedPath = $this->findSchoolFile((int) $school->id, trim(strtolower($kind)));

        if ($resolvedPath === null) {
            abort(404);
        }

        return response()->file($resolvedPath, [
            'Cache-Control' => 'public, max-age=1200',
        ]);
    }

    public function schoolMediaDebug(School $school): JsonResponse
    {
        if (! app()->isLocal()) {
            abort(404);
        }

        $schoolId = (int) $school->id;

        $searchRoots = [
            'storage_path' => storage_path('app/public/schools/'.$schoolId),
            'dirname_base_public_html_storage' => dirname(base_path()).'/public_html/storage/schools/'.$schoolId,
            'public_path_storage' => public_path('storage/schools/'.$schoolId),
            'public_path_images' => public_path('images/schools/'.$schoolId),
            'dirname_base_public_html_images' => dirname(base_path()).'/public_html/images/schools/'.$schoolId,
        ];

        $result = [
            'base_path' => base_path(),
            'storage_path' => storage_path(),
            'public_path' => public_path(),
            'dirname_base' => dirname(base_path()),
            'school_id' => $schoolId,
            'logo_path_db' => $school->logo_path,
            'cover_path_db' => $school->cover_image_path,
            'footer_logo_path_db' => $school->footer_logo_path,
            'directories' => [],
        ];

        foreach ($searchRoots as $label => $root) {
            $entry = [
                'path' => $root,
                'is_dir' => is_dir($root),
                'files' => [],
            ];

            if (is_dir($root)) {
                $files = @scandir($root);
                if (is_array($files)) {
                    foreach ($files as $f) {
                        if ($f === '.' || $f === '..') {
                            continue;
                        }
                        $full = $root.'/'.$f;
                        $entry['files'][] = [
                            'name' => $f,
                            'is_file' => is_file($full),
                            'size' => is_file($full) ? filesize($full) : null,
                        ];
                    }
                }
            }

            $result['directories'][$label] = $entry;
        }

        $result['resolved'] = [];
        foreach (['logo', 'cover', 'footer-logo', 'seal'] as $kind) {
            $result['resolved'][$kind] = $this->findSchoolFile($schoolId, $kind);
        }

        return response()->json($result, 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    public function publicMediaAsset(string $path): BinaryFileResponse
    {
        $relativePath = ltrim(rawurldecode($path), '/');
        if ($relativePath === '' || str_contains($relativePath, '..')) {
            abort(404);
        }

        $normalized = ltrim(str_replace('\\', '/', $relativePath), '/');
        foreach (['storage/app/public/', 'public/storage/', 'storage/'] as $prefix) {
            if (str_starts_with($normalized, $prefix)) {
                $normalized = ltrim(substr($normalized, strlen($prefix)), '/');
                break;
            }
        }

        $candidates = [
            storage_path('app/public/'.$normalized),
            dirname(base_path()).'/public_html/storage/'.$normalized,
            public_path('storage/'.$normalized),
            public_path('images/schools/'.$normalized),
            dirname(base_path()).'/public_html/images/schools/'.$normalized,
        ];

        $allowedRoots = collect([
            storage_path('app/public'),
            dirname(base_path()).'/public_html/storage',
            public_path('storage'),
            public_path('images/schools'),
            dirname(base_path()).'/public_html/images/schools',
        ])->map(function (string $root): ?string {
            $resolved = realpath($root);

            return $resolved === false ? null : str_replace('\\', '/', rtrim($resolved, '/'));
        })->filter()->values();

        foreach ($candidates as $candidate) {
            $resolved = realpath($candidate);
            if ($resolved === false || ! is_file($resolved)) {
                continue;
            }

            $normalizedResolved = str_replace('\\', '/', $resolved);
            $insideApprovedRoot = $allowedRoots->contains(function (string $root) use ($normalizedResolved): bool {
                return $normalizedResolved === $root || str_starts_with($normalizedResolved, $root.'/');
            });
            if (! $insideApprovedRoot) {
                continue;
            }

            $extension = strtolower(pathinfo($normalizedResolved, PATHINFO_EXTENSION));
            if (! in_array($extension, self::ALLOWED_MEDIA_EXTENSIONS, true)) {
                continue;
            }

            return response()->file($normalizedResolved, [
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'public, max-age=1200',
            ]);
        }

        abort(404);
    }

    public function index(): View
    {
        $schools = School::query()
            ->where('status', 'active')
            ->withCount(['userRoles as enrolled_students_count' => function ($query) {
                $query->where('is_active', true)
                    ->whereHas('role', function ($roleQuery): void {
                        $roleQuery->where('code', 'student');
                    });
            }])
            ->orderBy('name')
            ->get();

        return view('public.index', [
            'schools' => $schools,
        ]);
    }

    public function schoolLogin(string $school_code): View|RedirectResponse
    {
        $school = School::query()
            ->where('school_code', $school_code)
            ->where('status', 'active')
            ->first();

        if ($school === null) {
            return redirect('/')->with('error', 'School not found or not active.');
        }

        return view('tenant.login', [
            'prefillSchoolCode' => $school->school_code,
            'schoolName' => $school->name,
            'schoolLogoUrl' => $school->logo_url ?? $school->schoolSealLogoUrl(),
            'schoolCoverUrl' => $school->cover_image_url,
            'schoolTheme' => $school->theme,
        ]);
    }

    public function schoolEnroll(string $school_code): View|RedirectResponse
    {
        $school = School::query()
            ->with('profile')
            ->where('school_code', $school_code)
            ->where('status', 'active')
            ->first();

        if ($school === null) {
            return redirect('/')->with('error', 'School not found or not active.');
        }

        $departments = Department::query()
            ->where('school_id', (int) $school->id)
            ->where('status', 'active')
            ->with(['programs' => function ($query): void {
                $query->where('status', 'active')->orderBy('name');
            }])
            ->orderBy('name')
            ->get();

        return view('public.school-enroll', [
            'school' => $school,
            'departments' => $departments,
        ]);
    }
}
