<?php

namespace App\Http\Controllers\V2\Partner;

use App\Http\Controllers\Controller;
use App\Models\Partner;
use App\Models\PartnerSchedule;
use App\Models\PartnerService;
use App\Models\User;
use App\Models\UserContact;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OnboardingController extends Controller
{
    /**
     * GET /api/v2/partner/onboarding
     */
    public function index(Request $request): JsonResponse
    {
        $resolved = $this->resolveUserAndPartner($request);
        if ($resolved instanceof JsonResponse) {
            return $resolved;
        }
        [$user, $partner] = $resolved;

        $lang = $this->resolveLang($request);
        $partner->load([
            'partnerType',
            'partnerSpeciality',
            'wilaya',
            'commune',
            'services',
            'schedules',
            'contacts',
        ]);

        $stepStatus = $this->calculateStepStatus($user, $partner, $lang);
        $isComplete = $stepStatus['is_completed'];

        if ($user->profile_completed !== $isComplete) {
            $user->profile_completed = $isComplete;
            $user->save();
        }

        return response()->json([
            'success' => true,
            'lang' => $lang,
            'is_completed' => $isComplete,
            'current_step' => $stepStatus['current_step'],
            'total_steps' => 5,
            'sections' => $stepStatus['sections'],
            'steps' => $stepStatus['steps'],
            'data' => [
                'partner_type_code' => $partner->partner_type_code,
                'partner_type_label' => $this->pickLang($partner->partnerType, $lang),
                'partner_speciality_code' => $partner->partner_speciality_code,
                'custom_speciality' => $partner->custom_speciality,
                'speciality_label' => $this->pickLang($partner->partnerSpeciality, $lang) ?? $partner->custom_speciality,
                'license_number' => $partner->license_number,
                'years_experience' => $partner->years_experience,
                'bio' => $partner->bio,
                'wilaya_code' => $partner->wilaya_code,
                'wilaya_name' => $this->pickLang($partner->wilaya, $lang),
                'commune_id' => $partner->commune_id,
                'commune_name' => $this->pickLang($partner->commune, $lang),
                'city' => $partner->city,
                'address' => $partner->address,
                'lat' => $partner->lat !== null ? (float) $partner->lat : null,
                'lng' => $partner->lng !== null ? (float) $partner->lng : null,
                'phone_public' => $partner->phone_public,
                'services_count' => $partner->services->count(),
                'schedules_count' => $partner->schedules->where('is_active', true)->count(),
                'contacts_count' => $partner->contacts->count(),
            ],
        ]);
    }

    /**
     * POST /api/v2/partner/onboarding/complete
     */
    public function complete(Request $request): JsonResponse
    {
        $resolved = $this->resolveUserAndPartner($request);
        if ($resolved instanceof JsonResponse) {
            return $resolved;
        }
        [$user, $partner] = $resolved;

        $lang = $this->resolveLang($request);
        $partner->load(['services', 'schedules', 'contacts']);

        $stepStatus = $this->calculateStepStatus($user, $partner, $lang);
        $isComplete = $stepStatus['is_completed'];

        $user->profile_completed = $isComplete;
        $user->save();

        $message = $isComplete
            ? $this->tr([
                'ar' => 'تم إكمال إعداد الحساب بنجاح',
                'fr' => 'Configuration du compte terminée avec succès',
                'en' => 'Onboarding completed successfully',
            ], $lang)
            : $this->tr([
                'ar' => 'تم حفظ بيانات الإعداد',
                'fr' => 'Informations enregistrées',
                'en' => 'Onboarding saved',
            ], $lang);

        return response()->json([
            'success' => true,
            'lang' => $lang,
            'message' => $message,
            'is_completed' => $isComplete,
            'current_step' => $stepStatus['current_step'],
            'total_steps' => 5,
            'sections' => $stepStatus['sections'],
            'steps' => $stepStatus['steps'],
        ]);
    }

    /**
     * POST /api/v2/partner/onboarding/speciality
     */
    public function stepSpeciality(Request $request): JsonResponse
    {
        $resolved = $this->resolveUserAndPartner($request);
        if ($resolved instanceof JsonResponse) {
            return $resolved;
        }
        [$user, $partner] = $resolved;

        $validated = $request->validate([
            'partner_type_code' => ['nullable', 'string', Rule::exists('partner_types', 'code')],
            'partner_speciality_code' => ['nullable', 'string', Rule::exists('partner_specialities', 'code')],
            'custom_speciality' => ['nullable', 'string', 'max:255'],
            'license_number' => ['nullable', 'string', 'max:100'],
            'years_experience' => ['nullable', 'string', 'max:50'],
            'bio' => ['nullable', 'string'],
        ]);

        foreach (['partner_type_code', 'partner_speciality_code', 'custom_speciality', 'license_number', 'years_experience', 'bio'] as $field) {
            if (array_key_exists($field, $validated)) {
                $partner->{$field} = $validated[$field];
            }
        }
        $partner->save();

        return $this->buildOnboardingResponse(
            $request,
            $user,
            $partner,
            'Speciality details saved successfully.'
        );
    }

    /**
     * POST /api/v2/partner/onboarding/location
     */
    public function stepLocation(Request $request): JsonResponse
    {
        $resolved = $this->resolveUserAndPartner($request);
        if ($resolved instanceof JsonResponse) {
            return $resolved;
        }
        [$user, $partner] = $resolved;

        $validated = $request->validate([
            'wilaya_code' => ['required', 'string', Rule::exists('wilayas', 'code')],
            'commune_id' => ['nullable', 'integer', Rule::exists('communes', 'id')],
            'city' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:255'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $partner->wilaya_code = $validated['wilaya_code'];
        if (array_key_exists('commune_id', $validated)) {
            $partner->commune_id = $validated['commune_id'];
        }
        $partner->city = $validated['city'];
        $partner->address = $validated['address'];
        if (array_key_exists('lat', $validated)) {
            $partner->lat = $validated['lat'];
        }
        if (array_key_exists('lng', $validated)) {
            $partner->lng = $validated['lng'];
        }
        $partner->save();

        return $this->buildOnboardingResponse(
            $request,
            $user,
            $partner,
            'Location details saved successfully.'
        );
    }

    /**
     * POST /api/v2/partner/onboarding/services
     */
    public function stepServices(Request $request): JsonResponse
    {
        $resolved = $this->resolveUserAndPartner($request);
        if ($resolved instanceof JsonResponse) {
            return $resolved;
        }
        [$user, $partner] = $resolved;

        $validated = $request->validate([
            'services' => ['required', 'array', 'min:1'],
            'services.*.id' => ['nullable', 'integer'],
            'services.*.partner_service_category_code' => ['nullable', 'string', Rule::exists('partner_service_categories', 'code')],
            'services.*.name' => ['required', 'string', 'max:255'],
            'services.*.description' => ['nullable', 'string'],
            'services.*.price' => ['nullable', 'numeric', 'min:0'],
            'services.*.duration_minutes' => ['nullable', 'integer', 'min:5', 'max:480'],
            'services.*.is_active' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($partner, $validated): void {
            foreach ($validated['services'] as $svcItem) {
                $attributes = [
                    'partner_service_category_code' => $svcItem['partner_service_category_code'] ?? null,
                    'name' => $svcItem['name'],
                    'description' => $svcItem['description'] ?? null,
                    'price' => $svcItem['price'] ?? null,
                    'duration_minutes' => $svcItem['duration_minutes'] ?? 30,
                    'is_active' => $svcItem['is_active'] ?? true,
                ];

                if (! empty($svcItem['id'])) {
                    $existing = $partner->services()->find($svcItem['id']);
                    if ($existing) {
                        $existing->update($attributes);
                        continue;
                    }
                }

                PartnerService::updateOrCreate(
                    [
                        'partner_id' => $partner->id,
                        'name' => $svcItem['name'],
                    ],
                    $attributes
                );
            }
        });

        return $this->buildOnboardingResponse(
            $request,
            $user,
            $partner,
            'Services saved successfully.'
        );
    }

    /**
     * POST /api/v2/partner/onboarding/schedule
     */
    public function stepSchedule(Request $request): JsonResponse
    {
        $resolved = $this->resolveUserAndPartner($request);
        if ($resolved instanceof JsonResponse) {
            return $resolved;
        }
        [$user, $partner] = $resolved;

        $validated = $request->validate([
            'schedules' => ['required', 'array', 'min:1'],
            'schedules.*.day_of_week' => ['required', 'integer', 'between:0,6'],
            'schedules.*.start_time' => ['nullable', 'string'],
            'schedules.*.end_time' => ['nullable', 'string'],
            'schedules.*.is_active' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($partner, $validated): void {
            foreach ($validated['schedules'] as $sch) {
                PartnerSchedule::updateOrCreate(
                    [
                        'partner_id' => $partner->id,
                        'day_of_week' => (int) $sch['day_of_week'],
                    ],
                    [
                        'start_time' => $sch['start_time'] ?? '08:00',
                        'end_time' => $sch['end_time'] ?? '17:00',
                        'is_active' => (bool) $sch['is_active'],
                    ]
                );
            }
        });

        return $this->buildOnboardingResponse(
            $request,
            $user,
            $partner,
            'Schedule saved successfully.'
        );
    }

    /**
     * POST /api/v2/partner/onboarding/contacts
     */
    public function stepContacts(Request $request): JsonResponse
    {
        $resolved = $this->resolveUserAndPartner($request);
        if ($resolved instanceof JsonResponse) {
            return $resolved;
        }
        [$user, $partner] = $resolved;

        $validated = $request->validate([
            'phone_public' => ['nullable', 'string', 'max:50'],
            'contacts' => ['nullable', 'array'],
            'contacts.*.platform_code' => ['required', 'string', Rule::exists('contact_platforms', 'code')],
            'contacts.*.url' => ['required', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($user, $partner, $validated): void {
            if (array_key_exists('phone_public', $validated)) {
                $partner->phone_public = $validated['phone_public'];
                $partner->save();
            }

            if (! empty($validated['contacts'])) {
                foreach ($validated['contacts'] as $c) {
                    UserContact::updateOrCreate(
                        [
                            'user_id' => $user->id,
                            'platform_code' => $c['platform_code'],
                        ],
                        [
                            'url' => $c['url'],
                            'target_user_type' => $user->user_role_code ?? 'partner',
                        ]
                    );
                }
            }
        });

        return $this->buildOnboardingResponse(
            $request,
            $user,
            $partner,
            'Contacts saved successfully.'
        );
    }

    /**
     * @return array{0: User, 1: Partner}|JsonResponse
     */
    private function resolveUserAndPartner(Request $request): array|JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if (! $user->partner) {
            return response()->json([
                'success' => false,
                'message' => 'Partner profile not found.',
            ], 403);
        }

        return [$user, $user->partner];
    }

    /**
     * @return array<string, mixed>
     */
    private function calculateStepStatus(User $user, Partner $partner, string $lang): array
    {
        $hasProfile = ! empty($user->full_name)
            && ! empty($user->email)
            && (! empty($user->phone_number) || ! empty($partner->phone_public))
            && (! empty($partner->address) || ! empty($partner->city));
        $hasSchedule = $partner->schedules()->where('is_active', true)->count() > 0;
        $hasServices = $partner->services()->count() > 0;
        $hasLocation = $partner->lat !== null && $partner->lng !== null;

        $sections = [
            'profile' => [
                'completed' => $hasProfile,
                'missing_count' => $hasProfile ? 0 : 1,
            ],
            'schedule' => [
                'completed' => $hasSchedule,
                'missing_count' => $hasSchedule ? 0 : 1,
            ],
            'services' => [
                'completed' => $hasServices,
                'missing_count' => $hasServices ? 0 : 1,
            ],
            'location' => [
                'completed' => $hasLocation,
                'missing_count' => $hasLocation ? 0 : 1,
            ],
        ];

        $step1Speciality = ! empty($partner->partner_speciality_code)
            || ! empty($partner->custom_speciality)
            || ! empty($partner->license_number);
        $step2Location = $hasLocation;
        $step3Services = $hasServices;
        $step4Schedule = $hasSchedule;
        $step5Contacts = ! empty($partner->phone_public)
            || $partner->contacts()->count() > 0
            || ! empty($user->phone_number);

        $steps = [
            1 => [
                'name' => 'speciality',
                'title' => $this->tr(['ar' => 'التخصص والترخيص', 'fr' => 'Spécialité & Licence', 'en' => 'Specialty & License'], $lang),
                'is_completed' => $step1Speciality,
            ],
            2 => [
                'name' => 'location',
                'title' => $this->tr(['ar' => 'الولاية وعنوان العيادة', 'fr' => 'Wilaya & Adresse du cabinet', 'en' => 'Wilaya & Clinic Address'], $lang),
                'is_completed' => $step2Location,
            ],
            3 => [
                'name' => 'services',
                'title' => $this->tr(['ar' => 'الخدمات والأسعار', 'fr' => 'Prestations & Tarifs', 'en' => 'Services & Pricing'], $lang),
                'is_completed' => $step3Services,
            ],
            4 => [
                'name' => 'schedule',
                'title' => $this->tr(['ar' => 'أوقات العمل', 'fr' => 'Horaires d\'ouverture', 'en' => 'Opening Hours'], $lang),
                'is_completed' => $step4Schedule,
            ],
            5 => [
                'name' => 'contacts',
                'title' => $this->tr(['ar' => 'رقم الاستقبال ومعلومات الاتصال', 'fr' => 'Téléphone public & Coordonnées', 'en' => 'Public Phone & Contacts'], $lang),
                'is_completed' => $step5Contacts,
            ],
        ];

        $currentStep = 5;
        for ($i = 1; $i <= 5; $i++) {
            if (! $steps[$i]['is_completed']) {
                $currentStep = $i;
                break;
            }
        }

        $allCompleted = $hasProfile && $hasSchedule && $hasServices && $hasLocation;

        return [
            'is_completed' => $allCompleted,
            'current_step' => $currentStep,
            'sections' => $sections,
            'steps' => $steps,
        ];
    }

    private function buildOnboardingResponse(
        Request $request,
        User $user,
        Partner $partner,
        string $message
    ): JsonResponse {
        $lang = $this->resolveLang($request);
        $partner->load([
            'partnerType',
            'partnerSpeciality',
            'wilaya',
            'commune',
            'services',
            'schedules',
            'contacts',
        ]);

        $stepStatus = $this->calculateStepStatus($user, $partner, $lang);
        $isComplete = $stepStatus['is_completed'];

        $user->profile_completed = $isComplete;
        $user->save();

        return response()->json([
            'success' => true,
            'lang' => $lang,
            'message' => $message,
            'is_completed' => $isComplete,
            'current_step' => $stepStatus['current_step'],
            'total_steps' => 5,
            'sections' => $stepStatus['sections'],
            'steps' => $stepStatus['steps'],
        ]);
    }

    private function resolveLang(Request $request): string
    {
        $lang = strtolower(substr((string) ($request->input('lang') ?? $request->header('Accept-Language', 'ar')), 0, 2));

        return in_array($lang, ['ar', 'fr', 'en'], true) ? $lang : 'ar';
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

    /**
     * @param array<string, string> $translations
     */
    private function tr(array $translations, string $lang): string
    {
        return $translations[$lang] ?? $translations['ar'] ?? '';
    }
}
