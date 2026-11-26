<?php

namespace App\Http\Controllers\V2\Auth;

use App\Enums\UserRole as UserRoleEnum;
use App\Http\Controllers\Controller;
use App\Models\Partner;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MeController extends Controller
{
    /**
     * GET /api/v2/auth/me
     */
    public function __invoke(Request $request): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $relations = ['userRole'];

        if ($user->user_role_code === UserRoleEnum::PARTNER->value) {
            $relations = array_merge($relations, [
                'partner.partnerType',
                'partner.partnerSpeciality',
                'partner.wilaya',
                'partner.commune',
            ]);
        } elseif ($user->user_role_code === UserRoleEnum::PATIENT->value) {
            $relations = array_merge($relations, [
                'patient.wilaya',
                'patient.commune',
            ]);
        }

        $user->load($relations);

        $response = [
            'success' => true,
            'message' => 'Success',
            'target' => $user->user_role_code,
            'profile_completed' => (bool) $user->profile_completed,
            'user' => $this->formatUser($user),
        ];

        if ($user->user_role_code === UserRoleEnum::PARTNER->value && $user->partner) {
            $response['partner'] = $this->formatPartner($user->partner);
        } elseif ($user->user_role_code === UserRoleEnum::PATIENT->value && $user->patient) {
            $response['patient'] = $this->formatPatient($user->patient);
        }

        return response()->json($response);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'full_name' => $user->full_name,
            'email' => $user->email,
            'phone_number' => $user->phone_number,
            'image_url' => $user->full_image_url,
            'profile_completed' => (bool) $user->profile_completed,
            'user_role_code' => $user->user_role_code,
            'user_role' => $user->userRole ? [
                'code' => $user->userRole->code,
                'en' => $user->userRole->en,
                'fr' => $user->userRole->fr,
                'ar' => $user->userRole->ar,
            ] : null,
            'created_at' => $user->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatPartner(Partner $partner): array
    {
        return [
            'id' => $partner->id,
            'user_id' => $partner->user_id,
            'name' => $partner->name,
            'partner_type_code' => $partner->partner_type_code,
            'partner_type' => $partner->partnerType ? [
                'code' => $partner->partnerType->code,
                'en' => $partner->partnerType->en,
                'fr' => $partner->partnerType->fr,
                'ar' => $partner->partnerType->ar,
                'hex' => $partner->partnerType->hex,
                'icon_svg_dark_url' => $partner->partnerType->icon_svg_dark_url,
                'icon_svg_light_url' => $partner->partnerType->icon_svg_light_url,
            ] : null,
            'partner_speciality_code' => $partner->partner_speciality_code,
            'partner_speciality' => $partner->partnerSpeciality ? [
                'code' => $partner->partnerSpeciality->code,
                'en' => $partner->partnerSpeciality->en,
                'fr' => $partner->partnerSpeciality->fr,
                'ar' => $partner->partnerSpeciality->ar,
            ] : null,
            'custom_speciality' => $partner->custom_speciality,
            'wilaya_code' => $partner->wilaya_code,
            'wilaya' => $partner->wilaya ? [
                'code' => $partner->wilaya->code,
                'en' => $partner->wilaya->en,
                'fr' => $partner->wilaya->fr,
                'ar' => $partner->wilaya->ar,
            ] : null,
            'commune_id' => $partner->commune_id,
            'commune' => $partner->commune ? [
                'id' => $partner->commune->id,
                'code' => $partner->commune->code,
                'en' => $partner->commune->en,
                'fr' => $partner->commune->fr,
                'ar' => $partner->commune->ar,
            ] : null,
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

    /**
     * @return array<string, mixed>
     */
    private function formatPatient(Patient $patient): array
    {
        return [
            'id' => $patient->id,
            'user_id' => $patient->user_id,
            'date_of_birth' => $patient->date_of_birth?->format('Y-m-d'),
            'gender' => $patient->gender,
            'wilaya_code' => $patient->wilaya_code,
            'wilaya' => $patient->wilaya ? [
                'code' => $patient->wilaya->code,
                'en' => $patient->wilaya->en,
                'fr' => $patient->wilaya->fr,
                'ar' => $patient->wilaya->ar,
            ] : null,
            'commune_id' => $patient->commune_id,
            'commune' => $patient->commune ? [
                'id' => $patient->commune->id,
                'code' => $patient->commune->code,
                'en' => $patient->commune->en,
                'fr' => $patient->commune->fr,
                'ar' => $patient->commune->ar,
            ] : null,
            'address' => $patient->address,
            'city' => $patient->city,
            'blood_type' => $patient->blood_type,
            'allergies' => $patient->allergies,
            'chronic_diseases' => $patient->chronic_diseases,
            'medications' => $patient->medications,
            'emergency_contacts' => $patient->emergency_contacts,
            'medical_notes' => $patient->medical_notes,
        ];
    }
}
