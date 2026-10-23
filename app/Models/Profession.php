<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Profession extends Model
{
    public const DOCTOR = 'doctor';

    public const PSYCHOLOGIST = 'psychologist';

    public const DENTIST = 'dentist';

    public const PHARMACY = 'pharmacy';

    protected $primaryKey = 'code';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'code',
        'en',
        'fr',
        'ar',
        'hex',
        'icon_svg_dark',
        'icon_svg_light',
    ];

    /**
     * Get the full URL for the dark SVG icon.
     */
    public function getIconSvgDarkUrlAttribute(): ?string
    {
        if (! $this->icon_svg_dark) {
            return null;
        }

        return str_starts_with($this->icon_svg_dark, 'http')
            ? $this->icon_svg_dark
            : url($this->icon_svg_dark);
    }

    /**
     * Get the full URL for the light SVG icon.
     */
    public function getIconSvgLightUrlAttribute(): ?string
    {
        if (! $this->icon_svg_light) {
            return null;
        }

        return str_starts_with($this->icon_svg_light, 'http')
            ? $this->icon_svg_light
            : url($this->icon_svg_light);
    }

    public function partners(): HasMany
    {
        return $this->hasMany(Partner::class, 'profession_code', 'code');
    }

    public function specialities(): HasMany
    {
        return $this->hasMany(Speciality::class, 'profession_code', 'code');
    }

    public function professionals(): HasMany
    {
        return $this->partners();
    }
}
