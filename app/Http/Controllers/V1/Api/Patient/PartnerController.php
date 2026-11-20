<?php

namespace App\Http\Controllers\V1\Api\Patient;

use App\Http\Controllers\Controller;
use App\Http\Controllers\V1\Api\Concerns\ResolvesLocale;
use App\Models\Partner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PartnerController extends Controller
{
    use ResolvesLocale;
    /**
     * GET /api/v1/patient/partners/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $partner = Partner::with([
            'user',
            'profession',
            'speciality',
            'wilaya',
            'commune',
            'schedules',
            'services.catalog',
            'contacts.platform',
        ])->find($id);

        if (! $partner) {
            return response()->json([
                'message' => 'Partner not found.',
            ], 404);
        }

        $displayName = $partner->name ?? $partner->user?->full_name ?? $partner->user?->name ?? 'شريك';
        $professionCode = $partner->profession_code ?? 'doctor';
        $lang = $this->resolveLang();
        $professionLabel = $this->pickLang($partner->profession, $lang)
            ?? match ($professionCode) {
                'center' => $this->tr(['ar' => 'مركز طبي', 'fr' => 'Centre médical', 'en' => 'Medical Center'], $lang),
                'pharmacy', 'pharmacist' => $this->tr(['ar' => 'صيدلية', 'fr' => 'Pharmacie', 'en' => 'Pharmacy'], $lang),
                default => $this->tr(['ar' => 'طبيب / أخصائي', 'fr' => 'Médecin / Spécialiste', 'en' => 'Doctor / Specialist'], $lang),
            };

        // Location
        $communeLabel = $this->pickLang($partner->commune, $lang) ?? $partner->city;
        $wilayaLabel = $this->pickLang($partner->wilaya, $lang);
        $locationLabel = implode(', ', array_filter([$partner->address, $communeLabel, $wilayaLabel])) ?: $this->tr(['ar' => 'الجزائر', 'fr' => 'Algérie', 'en' => 'Algeria'], $lang);
        $lat = $partner->lat !== null ? (float) $partner->lat : null;
        $lng = $partner->lng !== null ? (float) $partner->lng : null;

        // Phone numbers
        $phoneNumbers = array_values(array_filter([
            $partner->phone_public,
            $partner->user?->phone_number,
        ]));

        // Contacts
        $contacts = $partner->contacts->map(function ($contact) {
            $val = $contact->url ?? $contact->value ?? '';

            return [
                'id' => $contact->id,
                'platform' => $contact->platform_code ?? $contact->platform?->code ?? 'phone',
                'value' => $val,
                'url' => $val,
            ];
        })->filter(fn ($c) => ! empty($c['value']))->values()->toArray();

        // Services
        $services = $partner->services->map(function ($service, $index) use ($lang) {
            return [
                'id' => (int) ($service->id ?? ($index + 1)),
                'service_catalog_code' => $service->service_catalog_code,
                'title' => $this->pickLang($service->catalog, $lang) ?? $service->name ?? $this->tr(['ar' => 'خدمة طبية', 'fr' => 'Service médical', 'en' => 'Medical service'], $lang),
                'label' => $service->description ?? $this->pickLang($service->catalog, $lang) ?? $this->tr(['ar' => 'خدمة متخصصة', 'fr' => 'Service spécialisé', 'en' => 'Specialized service'], $lang),
                'price' => (string) ($service->price ?? '1500'),
                'duration_minutes' => (int) ($service->duration_minutes ?? 30),
            ];
        })->values()->toArray();

        if (empty($services)) {
            $services = [];
        }

        // Scheduel
        $daysMap = [
            0 => $this->tr(['ar' => 'الأحد', 'fr' => 'Dimanche', 'en' => 'Sunday'], $lang),
            1 => $this->tr(['ar' => 'الاثنين', 'fr' => 'Lundi', 'en' => 'Monday'], $lang),
            2 => $this->tr(['ar' => 'الثلاثاء', 'fr' => 'Mardi', 'en' => 'Tuesday'], $lang),
            3 => $this->tr(['ar' => 'الأربعاء', 'fr' => 'Mercredi', 'en' => 'Wednesday'], $lang),
            4 => $this->tr(['ar' => 'الخميس', 'fr' => 'Jeudi', 'en' => 'Thursday'], $lang),
            5 => $this->tr(['ar' => 'الجمعة', 'fr' => 'Vendredi', 'en' => 'Friday'], $lang),
            6 => $this->tr(['ar' => 'السبت', 'fr' => 'Samedi', 'en' => 'Saturday'], $lang),
        ];

        $scheduel = $partner->schedules->map(function ($sch) use ($daysMap, $lang) {
            $dayName = $daysMap[$sch->day_of_week] ?? ($this->tr(['ar' => 'اليوم ', 'fr' => 'Jour ', 'en' => 'Day '], $lang).$sch->day_of_week);

            if (! $sch->is_active) {
                return [
                    'day' => $dayName,
                    'hour_range' => $this->tr(['ar' => 'مغلق', 'fr' => 'Fermé', 'en' => 'Closed'], $lang),
                    'is_open' => false,
                ];
            }

            $ranges = [];
            if ($sch->morning_is_active && $sch->morning_start_time && $sch->morning_end_time) {
                $mStart = substr($sch->morning_start_time, 0, 5);
                $mEnd = substr($sch->morning_end_time, 0, 5);
                $ranges[] = "{$mStart} - {$mEnd}";
            }
            if ($sch->evening_is_active && $sch->evening_start_time && $sch->evening_end_time) {
                $eStart = substr($sch->evening_start_time, 0, 5);
                $eEnd = substr($sch->evening_end_time, 0, 5);
                $ranges[] = "{$eStart} - {$eEnd}";
            }

            if (empty($ranges)) {
                $ranges[] = '08:30 - 17:00';
            }

            return [
                'day' => $dayName,
                'hour_range' => implode(' | ', $ranges),
                'is_open' => true,
            ];
        })->values()->toArray();

        if (empty($scheduel)) {
            $scheduel = [];
        }

        // Certificates
        $certificates = [
            [
                'name' => $this->tr(['ar' => 'شهادة الاعتماد الطبي', 'fr' => "Certificat d'agrément médical", 'en' => 'Medical Accreditation Certificate'], $lang),
                'type' => $this->tr(['ar' => 'طبي', 'fr' => 'Médical', 'en' => 'Medical'], $lang),
            ],
        ];

        $imageUrl = $this->formatImageUrl($partner->user?->image_url);

        $specialityLabel = $this->pickLang($partner->speciality, $lang)
            ?? $partner->custom_speciality
            ?? $partner->display_speciality
            ?? $professionLabel;

        $specialityCode = $partner->speciality_code ?? ($partner->custom_speciality ? 'custom' : null);

        $response = [
            'id' => (int) $partner->id,
            'name' => $displayName,
            'image_url' => $imageUrl,
            'profile_pic' => $imageUrl,
            'avatar' => $imageUrl,
            'image' => $imageUrl,
            'bio' => $partner->bio ?? $this->tr(['ar' => 'لا يوجد وصف حالياً.', 'fr' => 'Aucune description disponible.', 'en' => 'No description available.'], $lang),
            'phone_numbers' => $phoneNumbers,
            'location' => [
                'label' => $locationLabel,
                'address' => $partner->address,
                'city' => $partner->city ?? $communeLabel,
                'commune_id' => $partner->commune_id,
                'commune_code' => $partner->commune?->code,
                'wilaya' => $wilayaLabel,
                'wilaya_code' => $partner->wilaya_code,
                'lat' => $lat,
                'lng' => $lng,
            ],
            'profession' => [
                'code' => $professionCode,
                'label' => $professionLabel,
                'hex' => $partner->profession?->hex,
            ],
            'speciality' => [
                'code' => $specialityCode,
                'label' => $specialityLabel,
            ],
            'contacts' => $contacts,
            'services' => $services,
            'scheduel' => $scheduel,
            'certificates' => $certificates,
        ];

        return response()->json($response);
    }

    /**
     * Format image URL to always return an absolute/full URL.
     */
    private function formatImageUrl(?string $imageUrl): ?string
    {
        if (! $imageUrl) {
            return null;
        }

        if (str_starts_with($imageUrl, 'http://') || str_starts_with($imageUrl, 'https://')) {
            return $imageUrl;
        }

        return url($imageUrl);
    }
}
