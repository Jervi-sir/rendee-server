<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Support\TimeHelper;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'reference',
    'patient_id',
    'partner_id',
    'partner_service_id',
    'partner_schedule_id',
    'status_code',
    'patient_name',
    'patient_phone',
    'patient_age',
    'booking_date',
    'booking_time',
    'proposed_date',
    'proposed_time',
    'has_pending_proposal',
    'notes',
])]
class Booking extends Model
{
    protected function casts(): array
    {
        return [
            'status_code' => BookingStatus::class,
            'patient_age' => 'integer',
            'booking_date' => 'date:Y-m-d',
            'booking_time' => 'string',
            'proposed_date' => 'date:Y-m-d',
            'proposed_time' => 'string',
            'has_pending_proposal' => 'boolean',
        ];
    }

    protected function bookingTime(): Attribute
    {
        return Attribute::make(
            set: fn(?string $value) => TimeHelper::normalize($value),
        );
    }

    protected function proposedTime(): Attribute
    {
        return Attribute::make(
            set: fn(?string $value) => TimeHelper::normalize($value),
        );
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function partnerService(): BelongsTo
    {
        return $this->belongsTo(PartnerService::class, 'partner_service_id');
    }

    public function service(): BelongsTo
    {
        return $this->partnerService();
    }

    public function partnerSchedule(): BelongsTo
    {
        return $this->belongsTo(PartnerSchedule::class, 'partner_schedule_id');
    }

    public function bookingHistories(): HasMany
    {
        return $this->hasMany(BookingHistory::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(PartnerPatientNote::class);
    }

    /**
     * TODO: will be deprecated
     * Format booking details for patient-facing APIs.
     */
    // public function formatForPatient(bool $detailed = false): array
    // {
    //     $partnerFormatted = null;

    //     if ($this->relationLoaded('partner') && $this->partner) {
    //         if (method_exists($this->partner, 'formatForPatient')) {
    //             $partnerFormatted = $this->partner->formatForPatient($detailed);
    //         } else {
    //             $partnerFormatted = [
    //                 'id' => $this->partner->id,
    //                 'name' => $this->partner->name ?? $this->partner->user?->name ?? '',
    //             ];
    //         }
    //     }

    //     $serviceFormatted = null;
    //     if ($this->relationLoaded('service') && $this->service) {
    //         $serviceName = $this->service->serviceCatalog?->ar
    //             ?? $this->service->serviceCatalog?->en
    //             ?? $this->service->name
    //             ?? 'خدمة طبية';
    //         $serviceFormatted = [
    //             'id' => $this->service->id,
    //             'name' => $serviceName,
    //             'price' => $this->service->price ?? null,
    //             'duration_minutes' => $this->service->duration_minutes ?? null,
    //         ];
    //     }

    //     $data = [
    //         'id' => $this->id,
    //         'reference' => $this->reference,
    //         'patient_id' => $this->patient_id,
    //         'partner_id' => $this->partner_id,
    //         'partner_type' => $this->partner?->partner_type_code,
    //         'provider' => $partnerFormatted,
    //         'service' => $serviceFormatted,
    //         'patient_name' => $this->patient_name,
    //         'patient_phone' => $this->patient_phone,
    //         'booking_date' => $this->booking_date ? (is_string($this->booking_date) ? $this->booking_date : $this->booking_date->format('Y-m-d')) : null,
    //         'booking_time' => $this->booking_time,
    //         'status_code' => $this->status_code?->value,
    //         'proposed_date' => $this->proposed_date ? (is_string($this->proposed_date) ? $this->proposed_date : $this->proposed_date->format('Y-m-d')) : null,
    //         'proposed_time' => $this->proposed_time,
    //         'has_pending_proposal' => (bool) $this->has_pending_proposal,
    //         'notes' => $this->notes,
    //         'created_at' => $this->created_at?->toIso8601String(),
    //     ];

    //     if ($detailed) {
    //         $data['status'] = $this->status_code?->toArray();

    //         $data['schedule'] = $this->relationLoaded('schedule') && $this->schedule ? [
    //             'id' => $this->schedule->id,
    //             'day_of_week' => $this->schedule->day_of_week ?? null,
    //             'start_time' => $this->schedule->start_time ?? null,
    //             'end_time' => $this->schedule->end_time ?? null,
    //         ] : null;

    //         $data['histories'] = $this->relationLoaded('bookingHistories') ? $this->bookingHistories->map(function ($h) {
    //             return [
    //                 'id' => $h->id,
    //                 'status_code' => $h->status_code,
    //                 'notes' => $h->notes,
    //                 'created_at' => $h->created_at?->toIso8601String(),
    //             ];
    //         }) : [];
    //     }

    //     return $data;
    // }
}
