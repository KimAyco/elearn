<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class School extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_code',
        'name',
        'short_description',
        'logo_path',
        'footer_logo_path',
        'cover_image_path',
        'theme',
        'term_system',
        'status',
        'subscription_state',
        'suspended_at',
    ];

    private function mediaPhpUrl(string $kind): string
    {
        $v = optional($this->updated_at)->timestamp ?? time();

        return url('/media.php?school='.(int) $this->id.'&kind='.urlencode($kind).'&v='.$v);
    }

    public function getLogoUrlAttribute(): ?string
    {
        if (empty($this->logo_path)) {
            return null;
        }

        return $this->mediaPhpUrl('logo');
    }

    public function getFooterLogoUrlAttribute(): ?string
    {
        if (empty($this->footer_logo_path)) {
            return null;
        }

        return $this->mediaPhpUrl('footer-logo');
    }

    public function schoolSealLogoUrl(): ?string
    {
        $schoolId = (int) $this->id;
        $sealNames = ['school logo', 'school-logo', 'school_logo', 'edu_logo'];
        $searchDirs = [
            storage_path('app/public/schools/'.$schoolId),
            public_path('storage/schools/'.$schoolId),
            public_path('images/schools/'.$schoolId),
        ];

        $parentOfBase = dirname(base_path());
        if (is_dir($parentOfBase.'/public_html')) {
            $searchDirs[] = $parentOfBase.'/public_html/storage/schools/'.$schoolId;
            $searchDirs[] = $parentOfBase.'/public_html/images/schools/'.$schoolId;
        }

        foreach ($searchDirs as $dir) {
            if (! is_dir($dir)) {
                continue;
            }
            $files = @scandir($dir);
            if (! is_array($files)) {
                continue;
            }
            foreach ($files as $file) {
                if ($file === '.' || $file === '..') {
                    continue;
                }
                $nameNoExt = strtolower(pathinfo($file, PATHINFO_FILENAME));
                foreach ($sealNames as $pattern) {
                    if ($nameNoExt === strtolower($pattern) && is_file($dir.'/'.$file)) {
                        return $this->mediaPhpUrl('seal');
                    }
                }
            }
        }

        return null;
    }

    public function getCoverImageUrlAttribute(): ?string
    {
        if (empty($this->cover_image_path)) {
            return null;
        }

        return $this->mediaPhpUrl('cover');
    }

    protected function casts(): array
    {
        return [
            'suspended_at' => 'datetime',
            'admin_appearance' => 'array',
        ];
    }

    /**
     * Resolve admin dashboard appearance with sensible defaults.
     *
     * @return array{preset:string,primary:string,sidebar:string,accent:string}
     */
    public function adminAppearanceConfig(): array
    {
        $stored = (array) ($this->admin_appearance ?? []);

        $defaults = [
            'preset' => 'default',
            'primary' => '#334155',
            'sidebar' => '#f8fafc',
            'accent' => '#475569',
        ];

        return array_merge($defaults, array_intersect_key($stored, $defaults));
    }

    public function getTermCountAttribute(): int
    {
        return match ($this->term_system ?? 'semester') {
            'semester' => 2,
            'trimester' => 3,
            'quarter' => 4,
            default => 2,
        };
    }

    public function getTermLabelsAttribute(): array
    {
        return match ($this->term_system ?? 'semester') {
            'semester' => ['1st Sem', '2nd Sem'],
            'trimester' => ['1st Tri', '2nd Tri', '3rd Tri'],
            'quarter' => ['1st Qtr', '2nd Qtr', '3rd Qtr', '4th Qtr'],
            default => ['1st', '2nd'],
        };
    }

    public function getTermCodesAttribute(): array
    {
        return match ($this->term_system ?? 'semester') {
            'semester' => ['1ST', '2ND'],
            'trimester' => ['1ST', '2ND', '3RD'],
            'quarter' => ['1ST', '2ND', '3RD', '4TH'],
            default => ['1ST', '2ND'],
        };
    }

    public function userRoles(): HasMany
    {
        return $this->hasMany(UserRole::class);
    }

    public function profile(): HasOne
    {
        return $this->hasOne(SchoolProfile::class);
    }
}
