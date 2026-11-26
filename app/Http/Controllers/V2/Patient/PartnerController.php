<?php

namespace App\Http\Controllers\V2\Patient;

use App\Http\Controllers\Controller;
use App\Models\LikedPartner;
use App\Models\Partner;
use App\Models\PartnerPatientNote;
use App\Models\PartnerSchedule;
use App\Models\PartnerService;
use App\Models\UserContact;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PartnerController extends Controller
{
    private const DAYS = [
        0 => ['ar' => 'الأحد', 'fr' => 'Dimanche', 'en' => 'Sunday'],
        1 => ['ar' => 'الاثنين', 'fr' => 'Lundi', 'en' => 'Monday'],
        2 => ['ar' => 'الثلاثاء', 'fr' => 'Mardi', 'en' => 'Tuesday'],
        3 => ['ar' => 'الأربعاء', 'fr' => 'Mercredi', 'en' => 'Wednesday'],
        4 => ['ar' => 'الخميس', 'fr' => 'Jeudi', 'en' => 'Thursday'],
        5 => ['ar' => 'الجمعة', 'fr' => 'Vendredi', 'en' => 'Friday'],
        6 => ['ar' => 'السبت', 'fr' => 'Samedi', 'en' => 'Saturday'],
    ];

    /**
     * GET /api/v2/patient/partners/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'lang' => ['nullable', 'string', 'in:ar,fr,en'],
        ]);

        $lang = $validated['lang'] ?? $this->resolveLang($request);

        $partner = Partner::with([
            'user',
            'partnerType',
            'partnerSpeciality',
            'wilaya',
            'commune',
            'schedules' => fn ($q) => $q->orderBy('day_of_week'),
            'services' => fn ($q) => $q->where('is_active', true)->with('partnerServiceCategory'),
            'contacts.platform',
        ])
            ->withCount('likes')
            ->find($id);

        if (! $partner) {
            return response()->json([
                'success' => false,
                'message' => 'Partner not found.',
            ], 404);
        }

        $user = $request->user();
        $isLiked = $user
            ? LikedPartner::where('user_id', $user->id)->where('partner_id', $partner->id)->exists()
            : false;

        $lat = $partner->lat !== null ? (float) $partner->lat : ($partner->commune?->latitude ?? $partner->wilaya?->lat);
        $lng = $partner->lng !== null ? (float) $partner->lng : ($partner->commune?->longitude ?? $partner->wilaya?->lng);

        $partnerTypeLabel = $this->pickLang($partner->partnerType, $lang);
        $specialityLabel = $this->pickLang($partner->partnerSpeciality, $lang)
            ?? $partner->custom_speciality
            ?? $partnerTypeLabel;

        $wilayaName = $this->pickLang($partner->wilaya, $lang);
        $communeName = $this->pickLang($partner->commune, $lang);
        $locationLabel = implode(', ', array_filter([$partner->address, $communeName ?? $partner->city, $wilayaName])) ?: null;

        $patientNotes = [];
        if ($user?->patient) {
            $patientNotes = PartnerPatientNote::query()
                ->where('partner_id', $partner->id)
                ->where('patient_id', $user->patient->id)
                ->where('is_private', false)
                ->latest()
                ->get(['id', 'booking_id', 'title', 'content', 'created_at'])
                ->map(fn (PartnerPatientNote $note) => [
                    'id' => $note->id,
                    'booking_id' => $note->booking_id,
                    'title' => $note->title,
                    'content' => $note->content,
                    'created_at' => $note->created_at?->toIso8601String(),
                ])
                ->all();
        }

        return response()->json([
            'success' => true,
            'lang' => $lang,
            'partner' => [
                'id' => (int) $partner->id,
                'user_id' => (int) $partner->user_id,
                'name' => $partner->name ?? $partner->user?->full_name ?? $partner->user?->name,
                'image_url' => $partner->user?->full_image_url,
                'bio' => $partner->bio,
                'license_number' => $partner->license_number,
                'years_experience' => $partner->years_experience,
                'phone_public' => $partner->phone_public ?? $partner->user?->phone_number,
                'is_available' => (bool) $partner->is_available,
                'is_on_duty' => (bool) $partner->is_on_duty,
                'emergency_24_7' => (bool) $partner->emergency_24_7,
                'is_active' => (bool) $partner->is_active,
                'is_liked' => $isLiked,
                'likes_count' => (int) ($partner->likes_count ?? 0),
                'partner_type' => $partner->partnerType ? [
                    'code' => $partner->partnerType->code,
                    'label' => $partnerTypeLabel,
                    'hex' => $partner->partnerType->hex,
                    'icon_svg_dark_url' => $partner->partnerType->icon_svg_dark_url,
                    'icon_svg_light_url' => $partner->partnerType->icon_svg_light_url,
                ] : null,
                'partner_speciality' => $partner->partnerSpeciality ? [
                    'code' => $partner->partnerSpeciality->code,
                    'label' => $this->pickLang($partner->partnerSpeciality, $lang),
                ] : null,
                'speciality_label' => $specialityLabel,
                'location' => [
                    'label' => $locationLabel,
                    'address' => $partner->address,
                    'city' => $partner->city ?? $communeName,
                    'commune_id' => $partner->commune_id,
                    'commune_name' => $communeName,
                    'wilaya_code' => $partner->wilaya_code,
                    'wilaya_name' => $wilayaName,
                    'lat' => $lat,
                    'lng' => $lng,
                ],
                'contacts' => $partner->contacts
                    ->filter(fn (UserContact $contact) => ! empty($contact->url))
                    ->map(fn (UserContact $contact) => [
                        'id' => $contact->id,
                        'platform_code' => $contact->platform_code,
                        'platform_label' => $this->pickLang($contact->platform, $lang),
                        'url' => $contact->url,
                        'target_user_type' => $contact->target_user_type,
                    ])
                    ->values()
                    ->all(),
                'services' => $partner->services
                    ->map(fn (PartnerService $service) => [
                        'id' => $service->id,
                        'name' => $service->name,
                        'description' => $service->description,
                        'price' => $service->price !== null ? (float) $service->price : null,
                        'duration_minutes' => $service->duration_minutes,
                        'category' => $service->partnerServiceCategory ? [
                            'code' => $service->partnerServiceCategory->code,
                            'label' => $this->pickLang($service->partnerServiceCategory, $lang),
                        ] : null,
                    ])
                    ->values()
                    ->all(),
                'schedules' => $partner->schedules
                    ->map(fn (PartnerSchedule $schedule) => [
                        'id' => $schedule->id,
                        'day_of_week' => $schedule->day_of_week,
                        'day_label' => self::DAYS[$schedule->day_of_week][$lang] ?? self::DAYS[$schedule->day_of_week]['ar'] ?? null,
                        'start_time' => $schedule->start_time ? substr($schedule->start_time, 0, 5) : null,
                        'end_time' => $schedule->end_time ? substr($schedule->end_time, 0, 5) : null,
                        'is_active' => (bool) $schedule->is_active,
                    ])
                    ->values()
                    ->all(),
                'patient_notes' => $patientNotes,
            ],
        ]);
    }

    private function pickLang(?object $model, string $lang): ?string
    {
        if (! $model) {
            return null;
        }

        return match ($lang) {
            'fr' => $model->fr ?? $model->en ?? $model->ar ?? null,
            'en' => $model->en ?? $model->fr ?? $model->ar ?? null,
            default => $model->ar ?? $model->fr ?? $model->en ?? null,
        };
    }

    private function resolveLang(Request $request): string
    {
        $lang = strtolower(substr((string) $request->header('Accept-Language', 'ar'), 0, 2));

        return in_array($lang, ['ar', 'fr', 'en'], true) ? $lang : 'ar';
    }
}
