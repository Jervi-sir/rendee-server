<?php

namespace App\Http\Controllers\V2\Partner;

use App\Http\Controllers\Controller;
use App\Models\Partner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    /**
     * GET /api/v2/partner/profile
     */
    public function show(Request $request): JsonResponse
    {
        $partner = $this->resolvePartner($request);
        if ($partner instanceof JsonResponse) {
            return $partner;
        }

        $lang = $this->resolveLang($request);
        $partner->load(['user', 'partnerType', 'partnerSpeciality', 'wilaya', 'commune']);

        return response()->json([
            'success' => true,
            'lang' => $lang,
            'profile' => $this->formatProfile($partner, $lang),
        ]);
    }

    /**
     * PUT/PATCH /api/v2/partner/profile
     */
    public function update(Request $request): JsonResponse
    {
        $partner = $this->resolvePartner($request);
        if ($partner instanceof JsonResponse) {
            return $partner;
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'full_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'partner_type_code' => ['sometimes', 'nullable', 'string', Rule::exists('partner_types', 'code')],
            'partner_speciality_code' => ['sometimes', 'nullable', 'string', Rule::exists('partner_specialities', 'code')],
            'custom_speciality' => ['sometimes', 'nullable', 'string', 'max:255'],
            'wilaya_code' => ['sometimes', 'nullable', 'string', Rule::exists('wilayas', 'code')],
            'commune_id' => ['sometimes', 'nullable', 'integer', Rule::exists('communes', 'id')],
            'license_number' => ['sometimes', 'nullable', 'string', 'max:100'],
            'years_experience' => ['sometimes', 'nullable', 'string', 'max:50'],
            'phone_public' => ['sometimes', 'nullable', 'string', 'max:50'],
            'bio' => ['sometimes', 'nullable', 'string'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
            'lat' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'lng' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
            'is_available' => ['sometimes', 'boolean'],
            'emergency_24_7' => ['sometimes', 'boolean'],
            'is_on_duty' => ['sometimes', 'boolean'],
            'profile_completed' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($request, $partner, $validated): void {
            $user = $request->user();
            $userUpdates = [];

            if (array_key_exists('full_name', $validated)) {
                $userUpdates['full_name'] = $validated['full_name'];
            }
            if (array_key_exists('profile_completed', $validated)) {
                $userUpdates['profile_completed'] = $validated['profile_completed'];
            }

            if ($userUpdates !== []) {
                $user->update($userUpdates);
            }

            $partnerUpdates = collect($validated)
                ->except(['full_name', 'profile_completed'])
                ->all();

            if ($partnerUpdates !== []) {
                $partner->update($partnerUpdates);
            }
        });

        $lang = $this->resolveLang($request);
        $partner->refresh()->load(['user', 'partnerType', 'partnerSpeciality', 'wilaya', 'commune']);

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully.',
            'lang' => $lang,
            'profile' => $this->formatProfile($partner, $lang),
        ]);
    }

    private function resolvePartner(Request $request): Partner|JsonResponse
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

        return $user->partner;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatProfile(Partner $partner, string $lang): array
    {
        return [
            'id' => $partner->id,
            'user_id' => $partner->user_id,
            'name' => $partner->name,
            'full_name' => $partner->user?->full_name,
            'email' => $partner->user?->email,
            'phone_number' => $partner->user?->phone_number,
            'image_url' => $partner->user?->full_image_url,
            'profile_completed' => (bool) $partner->user?->profile_completed,
            'partner_type_code' => $partner->partner_type_code,
            'partner_type_label' => $this->pickLang($partner->partnerType, $lang),
            'partner_speciality_code' => $partner->partner_speciality_code,
            'partner_speciality_label' => $this->pickLang($partner->partnerSpeciality, $lang),
            'custom_speciality' => $partner->custom_speciality,
            'wilaya_code' => $partner->wilaya_code,
            'wilaya_name' => $this->pickLang($partner->wilaya, $lang),
            'commune_id' => $partner->commune_id,
            'commune_name' => $this->pickLang($partner->commune, $lang),
            'license_number' => $partner->license_number,
            'years_experience' => $partner->years_experience,
            'phone_public' => $partner->phone_public,
            'bio' => $partner->bio,
            'address' => $partner->address,
            'city' => $partner->city,
            'lat' => $partner->lat !== null ? (float) $partner->lat : null,
            'lng' => $partner->lng !== null ? (float) $partner->lng : null,
            'is_available' => (bool) $partner->is_available,
            'emergency_24_7' => (bool) $partner->emergency_24_7,
            'is_on_duty' => (bool) $partner->is_on_duty,
            'is_active' => (bool) $partner->is_active,
        ];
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
        $lang = strtolower(substr((string) ($request->input('lang') ?? $request->header('Accept-Language', 'ar')), 0, 2));

        return in_array($lang, ['ar', 'fr', 'en'], true) ? $lang : 'ar';
    }
}
