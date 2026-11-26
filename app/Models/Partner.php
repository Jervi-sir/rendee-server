<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'user_id',
    'name',
    'partner_type_code',
    'partner_speciality_code',
    'custom_speciality',
    'wilaya_code',
    'commune_id',
    'license_number',
    'years_experience',
    'phone_public',
    'bio',
    'address',
    'city',
    'lat',
    'lng',
    'is_available',
    'emergency_24_7',
    'is_on_duty',
    'is_active',
])]
class Partner extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'lat' => 'decimal:8',
            'lng' => 'decimal:8',
            'is_available' => 'boolean',
            'emergency_24_7' => 'boolean',
            'is_on_duty' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function partnerType(): BelongsTo
    {
        return $this->belongsTo(PartnerType::class, 'partner_type_code', 'code');
    }

    public function partnerSpeciality(): BelongsTo
    {
        return $this->belongsTo(PartnerSpeciality::class, 'partner_speciality_code', 'code');
    }

    public function wilaya(): BelongsTo
    {
        return $this->belongsTo(Wilaya::class, 'wilaya_code', 'code');
    }

    public function commune(): BelongsTo
    {
        return $this->belongsTo(Commune::class, 'commune_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(PartnerSchedule::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(PartnerService::class);
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(UserContact::class, 'user_id', 'user_id');
    }

    public function likes(): HasMany
    {
        return $this->hasMany(LikedPartner::class);
    }

    public function patientNotes(): HasMany
    {
        return $this->hasMany(PartnerPatientNote::class);
    }

    /**
     * TODO: might be deprecated
     * Format partner details for patient-facing APIs.
     */
    // public function formatForPatient(bool $detailed = false): array
    // {
    //     $lang = app()->getLocale();
    //     $lang = in_array($lang, ['ar', 'fr', 'en'], true) ? $lang : 'ar';

    //     $rawImage = $this->user?->image_url;
    //     $imageUrl = $rawImage
    //         ? (str_starts_with($rawImage, 'http') ? $rawImage : url($rawImage))
    //         : null;

    //     $data = [
    //         'id' => $this->id,
    //         'user_id' => $this->user_id,
    //         'partner_type_code' => $this->partner_type_code,
    //         'partner_speciality_code' => $this->partner_speciality_code,
    //         'custom_speciality' => $this->custom_speciality,
    //         'name' => $this->name,
    //         'license_number' => $this->license_number,
    //         'years_experience' => $this->years_experience,
    //         'phone_public' => $this->phone_public,
    //         'bio' => $this->bio,
    //         'address' => [
    //             'street' => $this->address,
    //             'city' => $this->city,
    //             'wilaya' => [
    //                 'code' => $this->wilaya_code,
    //                 'label' => $this->wilaya?->{$lang} ?? $this->wilaya?->en,
    //             ],
    //             'commune' => [
    //                 'id' => $this->commune_id,
    //                 'code' => $this->commune?->code,
    //                 'label' => $this->commune?->{$lang} ?? $this->commune?->en,
    //             ],
    //             'map' => [
    //                 'lat' => $this->lat !== null ? (float) $this->lat : ($this->commune?->lat ?? $this->wilaya?->lat),
    //                 'lng' => $this->lng !== null ? (float) $this->lng : ($this->commune?->lng ?? $this->wilaya?->lng),
    //             ],
    //         ],
    //         'is_available' => (bool) $this->is_available,
    //         'emergency_24_7' => (bool) $this->emergency_24_7,
    //         'is_on_duty' => (bool) $this->is_on_duty,
    //         'is_active' => (bool) $this->is_active,
    //         'user' => $this->user ? [
    //             'id' => $this->user->id,
    //             'name' => $this->user->name,
    //             'full_name' => $this->user->full_name,
    //             'email' => $this->user->email,
    //             'phone_number' => $this->user->phone_number,
    //             'image_url' => $imageUrl,
    //         ] : null,
    //     ];

    //     if ($detailed) {
    //         $data['schedules'] = $this->schedules->map(fn($sch) => [
    //             'id' => $sch->id,
    //             'day_of_week' => $sch->day_of_week,
    //             'start_time' => $sch->start_time,
    //             'end_time' => $sch->end_time,
    //             'is_active' => (bool) $sch->is_active,
    //         ]);

    //         $data['services'] = $this->services->map(fn($srv) => [
    //             'id' => $srv->id,
    //             'partner_service_category_code' => $srv->partner_service_category_code,
    //             'name' => $srv->name,
    //             'description' => $srv->description,
    //             'price' => $srv->price !== null ? (float) $srv->price : null,
    //             'duration_minutes' => $srv->duration_minutes,
    //             'is_active' => (bool) $srv->is_active,
    //         ]);

    //         $data['contacts'] = $this->contacts;
    //     }

    //     return $data;
    // }

    /**
     * Format map marker structure.
     */
    // public function formatMapMarker(int $index = 0): array
    // {
    //     $type = $this->partner_type_code ?? 'doctor';
    //     $entityType = match ($type) {
    //         'center' => 'center',
    //         'pharmacist', 'pharmacy' => 'pharmacy',
    //         default => 'professional',
    //     };

    //     return [
    //         'id' => 'm' . ($index + 1),
    //         'lat' => $this->lat ? (float) $this->lat : 35.6969,
    //         'lng' => $this->lng ? (float) $this->lng : -0.6331,
    //         'title' => $this->name ?? $this->user?->full_name ?? $this->user?->name ?? 'شريك',
    //         'city' => $this->city ?? 'وهران',
    //         'address' => $this->address ?? $this->city ?? 'الجزائر',
    //         'entity_type' => $entityType,
    //         'entity_id' => $this->id,
    //         'pin_color' => $this->partnerType?->hex ?? '#0284C7',
    //     ];
    // }
}
